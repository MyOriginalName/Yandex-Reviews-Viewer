<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class YandexMapsParser
{
    const MAX_TIMEOUT = 900;

    public function parse(string $url, int $maxReviews = 650): array
    {
        $sid = $this->extractSid($url);
        if (!$sid) {
            throw new \RuntimeException('Не удалось извлечь ID организации из ссылки');
        }

        $result = $this->runPuppeteer($url, $maxReviews);

        $reviews = $result['reviews'] ?? [];

        return [
            'name' => $result['name'] ?? $sid,
            'yandex_sid' => $result['yandex_sid'] ?? $sid,
            'average_rating' => $result['average_rating'] ?? null,
            'total_ratings' => $result['total_ratings'] ?? null,
            'total_reviews' => max(count($reviews), $result['total_reviews'] ?? 0),
            'reviews' => $reviews,
        ];
    }

    public function extractSid(string $url): ?string
    {
        $parsed = parse_url($url);
        parse_str($parsed['query'] ?? '', $query);
        if (!empty($query['oid'])) return $query['oid'];
        if (preg_match('#/org/(?:[^/]+/)?(\d+)#', $url, $m)) return $m[1];
        if (preg_match('#/biz/(\d+)#', $url, $m)) return $m[1];
        return null;
    }

    private function runPuppeteer(string $url, int $maxReviews = 650): array
    {
        $scriptPath = base_path('resources/js/scripts/parse_yandex.cjs');

        if (!file_exists($scriptPath)) {
            throw new \RuntimeException("Скрипт парсера не найден: {$scriptPath}");
        }

        $chromePaths = [
            'C:\Program Files\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
        ];
        $chromePath = null;
        foreach ($chromePaths as $path) {
            if (file_exists($path)) {
                $chromePath = $path;
                break;
            }
        }

        $command = "\"node\" \"{$scriptPath}\" \"" . addslashes($url) . "\" --max-reviews={$maxReviews}";
        if ($chromePath) {
            $command .= " --executable-path=\"{$chromePath}\"";
        }

        Log::debug("Running puppeteer: {$command}");

        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorspec, $pipes, null, null);

        if (!is_resource($process)) {
            throw new \RuntimeException('Не удалось запустить Node.js');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $timeout = (int) min(self::MAX_TIMEOUT, 300 + $maxReviews * 0.5);
        $interval = 100000;
        $stdout = '';
        $stderr = '';
        $timedOut = false;

        while ($timeout > 0) {
            $status = proc_get_status($process);
            if (!$status['running']) break;
            $stdout .= (string) fread($pipes[1], 8192);
            $stderr .= (string) fread($pipes[2], 8192);
            usleep($interval);
            $timeout -= 0.1;
        }

        if ($timeout <= 0) {
            $timedOut = true;
            proc_terminate($process, 9);
            usleep(200000);
        }

        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $returnCode = proc_close($process);

        if ($timedOut) {
            throw new \RuntimeException('Парсинг превысил лимит времени');
        }

        if ($returnCode !== 0 || empty(trim($stdout))) {
            $errorMsg = $stderr ?: "Код завершения: {$returnCode}";
            Log::error("Puppeteer error: {$errorMsg}");
            throw new \RuntimeException("Ошибка парсинга: {$errorMsg}");
        }

        $jsonLine = '';
        foreach (explode("\n", trim($stdout)) as $line) {
            $t = trim($line);
            if ($t && ($t[0] === '{' || $t[0] === '[')) {
                $jsonLine = $t;
            }
        }

        if (!$jsonLine) {
            $jsonLine = trim($stdout);
            $start = strpos($jsonLine, '{');
            if ($start !== false) $jsonLine = substr($jsonLine, $start);
        }

        $result = json_decode($jsonLine, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error("JSON error: " . json_last_error_msg());
            Log::error("stdout: {$stdout}");
            throw new \RuntimeException('Не удалось распарсить результат скрипта');
        }

        if (!empty($result['error'])) {
            throw new \RuntimeException($result['error']);
        }

        if (empty($result['name']) && empty($result['reviews'])) {
            throw new \RuntimeException('Не удалось получить данные организации');
        }

        return $result;
    }
}
