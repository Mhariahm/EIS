// Captures pleine page, à comparer d'un lot à l'autre. Node 22+, sans dépendance.
//
//   CHROME=/chemin/vers/chrome-headless-shell node docs/captures-reference/capture.mjs [dossier] [url]
//
// Sans argument de dossier, les captures de référence sont REMPLACÉES.
// YouTube et Google Maps sont bloqués et leurs cadres masqués, car leur contenu
// change : la vidéo et la carte n'apparaissent donc pas. Le badge ajouté par Herd est bloqué.
// Les animations d'apparition sont terminées et les animations infinies arrêtées.
// Si une page déborde en largeur, la capture inclut le débordement.
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const outDir = process.argv[2] ?? dirname(fileURLToPath(import.meta.url));
const baseUrl = (process.argv[3] ?? 'http://eis.test').replace(/\/$/, '');
const pages = {
    accueil: '/',
    calendrier: '/academic-calendar.html',
    admissions: '/admissions.html',
};
const widths = [375, 768, 1440];
const viewportHeight = 900;

if (!process.env.CHROME) {
    console.error('Définir CHROME : chemin vers Chrome, Chromium ou chrome-headless-shell.');
    process.exit(1);
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const profile = mkdtempSync(join(tmpdir(), 'eis-captures-'));
const chrome = spawn(process.env.CHROME, [
    '--headless', '--remote-debugging-port=0', `--user-data-dir=${profile}`,
    '--hide-scrollbars', '--no-first-run', 'about:blank',
], { stdio: 'ignore' });
const chromeExited = new Promise((resolve) => chrome.once('exit', resolve));

try {
    mkdirSync(outDir, { recursive: true });
    const portFile = join(profile, 'DevToolsActivePort');
    for (let i = 0; !existsSync(portFile); i++) {
        if (i > 100) throw new Error('Chrome ne démarre pas');
        await sleep(100);
    }
    const port = readFileSync(portFile, 'utf8').split('\n')[0];
    const targets = await (await fetch(`http://127.0.0.1:${port}/json`)).json();
    const ws = new WebSocket(targets.find((t) => t.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });

    let id = 0;
    const pending = new Map();
    const listeners = new Map();
    ws.onmessage = ({ data }) => {
        const msg = JSON.parse(data);
        if (msg.id) {
            const { resolve, reject } = pending.get(msg.id);
            pending.delete(msg.id);
            msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
        } else {
            listeners.get(msg.method)?.(msg.params);
        }
    };
    const send = (method, params = {}) => new Promise((resolve, reject) => {
        pending.set(++id, { resolve, reject });
        ws.send(JSON.stringify({ id, method, params }));
    });
    const evaluate = async (expression) => {
        const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
        if (r.exceptionDetails) throw new Error(r.exceptionDetails.text);
        return r.result.value;
    };

    await send('Page.enable');
    await send('Network.enable');
    await send('Network.setBlockedURLs', { urls: ['*youtube.com*', '*google.com/maps*', '*/herd-studio/*'] });

    for (const [name, path] of Object.entries(pages)) {
        for (const width of widths) {
            await send('Emulation.setDeviceMetricsOverride', {
                width, height: viewportHeight, deviceScaleFactor: 1, mobile: width < 768,
            });
            let status = 0;
            listeners.set('Network.responseReceived', (p) => {
                if (p.type === 'Document' && p.response.url.startsWith(baseUrl)) status = p.response.status;
            });
            const loaded = new Promise((resolve, reject) => {
                const timer = setTimeout(() => reject(new Error(`Délai dépassé : ${path}`)), 30000);
                listeners.set('Page.loadEventFired', () => { clearTimeout(timer); resolve(); });
            });
            const nav = await send('Page.navigate', { url: baseUrl + path });
            if (nav.errorText) throw new Error(`${path} : ${nav.errorText}`);
            await loaded;
            if (status !== 200) throw new Error(`${path} : HTTP ${status}`);

            // L'écran de chargement disparaît au bout de 2 s au plus.
            await sleep(2500);
            const info = await evaluate(`(async () => {
                const style = document.createElement('style');
                style.textContent = '*,*::before,*::after{transition:none!important}' +
                    '#loading-screen{display:none!important}iframe{visibility:hidden!important}';
                document.head.append(style);
                document.querySelectorAll('.program-card,.news-card,.about-container,.testimonial-container,' +
                    '.calendar-card,.semester-card,.holiday-category,.exam-period,.step-card,.grade-card,' +
                    '.requirement-category').forEach((el) => el.classList.add('animate-in'));
                document.querySelectorAll('img').forEach((i) => { i.loading = 'eager'; i.decoding = 'sync'; });
                document.getAnimations().forEach((a) => {
                    a.effect.getComputedTiming().endTime === Infinity ? a.cancel() : a.finish();
                });
                await document.fonts.ready;
                await Promise.all([...document.images].map((i) => i.decode().catch(() => {})));
                return {
                    height: document.documentElement.scrollHeight,
                    scrollWidth: document.documentElement.scrollWidth,
                    hidden: [...document.querySelectorAll('.title-line,.program-card,.news-card,.testimonial-container')]
                        .filter((el) => getComputedStyle(el).opacity !== '1').length,
                    overflow: [...document.querySelectorAll('h1,h2,h3,h4,p,a,span,li,iframe')].filter((el) => {
                        if (el.closest('.nav-menu') || !el.getClientRects().length) return false;
                        const range = document.createRange();
                        range.selectNodeContents(el);
                        return Math.max(range.getBoundingClientRect().right, el.getBoundingClientRect().right) > ${width} + 1;
                    }).slice(0, 5).map((el) => el.tagName + '.' + el.className + ' ' + el.textContent.trim().slice(0, 45)),
                    broken: [...document.images].filter((i) => i.getAttribute('src') && !i.naturalWidth).map((i) => i.src),
                    icons: [...document.fonts].some((f) => f.family.includes('Font Awesome') && f.status === 'loaded'),
                    poppins: [...document.fonts].some((f) => f.family.includes('Poppins') && f.status === 'loaded'),
                };
            })()`);
            await sleep(300);
            const options = {
                format: 'png', captureBeyondViewport: true,
                clip: { x: 0, y: 0, width: Math.max(width, info.scrollWidth), height: info.height, scale: 1 },
            };
            const shot = await send('Page.captureScreenshot', options);
            const file = `${name}-${width}.png`;
            writeFileSync(join(outDir, file), Buffer.from(shot.data, 'base64'));
            console.log(file, JSON.stringify(info));
        }
    }
    ws.close();
} finally {
    chrome.kill();
    await chromeExited;
    rmSync(profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });
}
