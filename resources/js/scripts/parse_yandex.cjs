#!/usr/bin/env node

const puppeteer = require('puppeteer');
const fs = require('fs');
const path = require('path');

function parseArgs() {
    const args = { url: '', maxReviews: 650, chromePath: '', output: '' };
    for (const a of process.argv.slice(2)) {
        if (a.startsWith('--executable-path=')) args.chromePath = a.split('=')[1];
        else if (a.startsWith('--max-reviews=')) args.maxReviews = parseInt(a.split('=')[1], 10) || 650;
        else if (a.startsWith('--output=')) args.output = a.split('=')[1];
        else if (!a.startsWith('--')) args.url = a;
    }
    return args;
}

function writeResult(result, outputPath) {
    const json = JSON.stringify(result);
    console.log(json);
    if (outputPath) {
        try {
            const dir = path.dirname(outputPath);
            if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
            fs.writeFileSync(outputPath, json, 'utf-8');
        } catch (e) {
            console.error('Failed to write output file:', e.message);
        }
    }
}

async function parseYandexMaps(url, maxReviews, chromePath) {
    const browser = await puppeteer.launch({
        headless: true,
        executablePath: chromePath,
        args: [
            '--no-sandbox', '--disable-setuid-sandbox',
            '--disable-dev-shm-usage', '--disable-gpu',
            '--window-size=1024,768',
            '--disable-background-timer-throttling',
            '--disable-renderer-backgrounding',
        ],
    });

    const page = await browser.newPage();
    await page.setDefaultTimeout(120000);
    await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36');

    const orgMatch = url.match(/^(https?:\/\/yandex\.ru\/maps\/org\/[^/]+\/\d+)/);
    const baseUrl = orgMatch ? orgMatch[1] : url.replace(/\/reviews\/?$/, '').replace(/\/+$/, '');
    const reviewsUrl = baseUrl + '/reviews/';
    const sidMatch = baseUrl.match(/(\d+)$/);
    const sid = sidMatch ? sidMatch[1] : '';

    const result = { name: null, yandex_sid: sid, average_rating: null, total_ratings: null, total_reviews: 0, reviews: [] };

    // Загружаем главную страницу организации
    await page.goto(baseUrl + '/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await new Promise(r => setTimeout(r, 1000));

    // Извлекаем мета-данные из JSON-LD скрипта
    const metaData = await page.evaluate(() => {
        for (const s of document.querySelectorAll('script')) {
            try {
                const t = s.textContent || '';
                const start = t.indexOf('{"config"');
                if (start === -1) continue;
                let depth = 0, end = start;
                for (let i = start; i < t.length; i++) {
                    if (t[i] === '{') depth++;
                    if (t[i] === '}') depth--;
                    if (depth === 0) { end = i + 1; break; }
                }
                return JSON.parse(t.substring(start, end));
            } catch {}
        }
        return null;
    });

    if (metaData) {
        const item = metaData.stack?.[0]?.results?.items?.[0];
        const title = metaData.config?.meta?.title || '';
        const nameMatch = title.match(/^([^,—]+)/u);
        result.name = nameMatch ? nameMatch[1].trim() : title;
        const rd = item?.ratingData || {};
        result.average_rating = (rd.ratingValue && rd.ratingValue > 0) ? parseFloat(rd.ratingValue) : null;
        result.total_ratings = rd.ratingCount || null;
        result.total_reviews = rd.reviewCount || 0;
    } else {
        const title = await page.title();
        const nameMatch = title.match(/^([^,—]+)/u);
        result.name = nameMatch ? nameMatch[1].trim() : title;
    }

    // Загружаем страницу отзывов
    await page.goto(reviewsUrl, { waitUntil: 'domcontentloaded', timeout: 30000 });
    await new Promise(r => setTimeout(r, 1000));
    await page.evaluate(() => { window._yandexSeenIds = []; });

    const BATCH = 2;
    const FETCH_TIMEOUT = 8000;
    const MAX_DURATION = 300000; // 5 минут
    const startTime = Date.now();
    const PER_PAGE = 10;
    const maxPages = Math.min(Math.ceil(maxReviews / PER_PAGE) + 5, 200);
    const allReviews = [];
    let stallCount = 0;
    const MAX_STALL = 5;

    for (let pageStart = 1; allReviews.length < maxReviews && pageStart <= maxPages; pageStart += BATCH) {
        if (Date.now() - startTime > MAX_DURATION) break;

        const urls = [];
        for (let i = 0; i < BATCH && pageStart + i <= maxPages; i++) {
            urls.push(reviewsUrl + '?page=' + (pageStart + i));
        }

        const batchResult = await page.evaluate(async (fetchUrls, remaining, timeout) => {
            function fetchWithTimeout(url, ms) {
                return Promise.race([
                    fetch(url, { credentials: 'include', headers: { 'Accept': 'text/html,*/*' } })
                        .then(r => r.ok ? r.text() : null),
                    new Promise(resolve => setTimeout(() => resolve(null), ms))
                ]);
            }

            function extractFromHtml(html) {
                const start = html.indexOf('{"config"');
                if (start === -1) return null;
                let depth = 0, end = start;
                for (let i = start; i < html.length; i++) {
                    if (html[i] === '{') depth++;
                    if (html[i] === '}') depth--;
                    if (depth === 0) { end = i + 1; break; }
                }
                try {
                    const data = JSON.parse(html.substring(start, end));
                    const reviews = [];
                    function walk(o) {
                        if (!o || typeof o !== 'object') return;
                        if (Array.isArray(o)) { o.forEach(walk); return; }
                        if (Array.isArray(o.reviews) && o.reviews.length > 0 && (o.reviews[0]?.reviewId || o.reviews[0]?.text)) {
                            reviews.push(...o.reviews);
                        }
                        for (const v of Object.values(o)) walk(v);
                    }
                    walk(data);
                    return reviews;
                } catch { return null; }
            }

            const seenIds = new Set(window._yandexSeenIds || []);
            const batch = [];
            let anyData = false;

            for (const fetchUrl of fetchUrls) {
                const html = await fetchWithTimeout(fetchUrl, timeout);
                if (!html) continue;
                const raw = extractFromHtml(html);
                if (!raw || raw.length === 0) continue;
                anyData = true;
                for (const r of raw) {
                    if (batch.length >= remaining) break;
                    const rid = r.reviewId;
                    if (rid && seenIds.has(rid)) continue;
                    if (rid) seenIds.add(rid);
                    batch.push({
                        author: r.author?.name || 'Аноним',
                        rating: parseInt(r.rating) || 0,
                        text: r.text || '',
                        date: (r.updatedTime || r.createdAt || '').replace('T', ' ').replace(/\..*$/, '').replace(/Z$/, ''),
                        yandex_review_id: rid || null,
                    });
                }
            }

            window._yandexSeenIds = [...seenIds];
            return { reviews: batch, anyData };
        }, urls, maxReviews - allReviews.length, FETCH_TIMEOUT);

        if (!batchResult) {
            if (++stallCount >= MAX_STALL) break;
            continue;
        }

        if (!batchResult.anyData) break;

        for (const r of batchResult.reviews) {
            if (allReviews.length >= maxReviews) break;
            allReviews.push(r);
        }

        if (batchResult.reviews.length === 0) {
            if (++stallCount >= MAX_STALL) break;
        } else {
            stallCount = 0;
        }
    }

    result.reviews = allReviews;
    result.total_reviews = Math.max(result.total_reviews, result.reviews.length);

    await browser.close();
    return result;
}

const args = parseArgs();
if (!args.url) {
    writeResult({ error: 'URL не указан' }, args.output);
    process.exit(1);
}

parseYandexMaps(args.url, args.maxReviews, args.chromePath || '')
    .then(r => writeResult(r, args.output))
    .catch(e => writeResult({ error: e.message }, args.output));
