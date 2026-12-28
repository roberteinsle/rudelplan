// Takes the screenshots for the start page from the running app with the example trip.
//   php artisan migrate:fresh --seed && php artisan serve
//   node scripts/start-images.cjs      (needs Playwright with Chromium and Python with Pillow)
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = process.env.BASE_URL ?? 'http://localhost:8000';
const root = path.join(__dirname, '..');
const target = path.join(root, 'resources/images/start');
const pages = [
    ['reise', ''],
    ['kochplan', '/essen'],
    ['einkauf', '/einkauf', 'main h2'], // starts at the first list, below the form
    ['kosten', '/kosten'],
];

(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport: { width: 390, height: 800 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'de-DE' });
    const page = await context.newPage();

    await page.goto(`${base}/anmelden`);
    await page.fill('input[type=email]', 'erika@example.com');
    await page.click('main button:not([type=button])');
    await page.waitForURL('**/code');
    await page.waitForTimeout(1500); // the code is written after the response
    const log = fs.readFileSync(path.join(root, 'storage/logs/laravel.log'), 'utf8');
    const code = [...log.matchAll(/\b(\d{3}) ?(\d{3})\b/g)].pop();
    await page.fill('main input:not([type=hidden])', code[1] + code[2]);
    await page.click('main button:not([type=button])');
    await page.waitForURL('**/reisen');
    const trip = await page.getAttribute('main a[href*="/reisen/"]:not([href$="neu"])', 'href');

    for (const [name, address, from] of pages) {
        await page.goto(trip + address);
        await page.evaluate(() => document.fonts.ready);
        if (from) {
            await page.evaluate(() => { document.querySelector('main').style.minHeight = '1600px'; }); // room to scroll, the start page cuts it off
            await page.locator(from).first().evaluate((heading) => scrollTo(0, heading.closest('section, .card').getBoundingClientRect().top + scrollY - 20));
        }
        const png = path.join(os.tmpdir(), `${name}.png`);
        await page.screenshot({ path: png });
        execFileSync('python3', ['-c', 'import sys; from PIL import Image; Image.open(sys.argv[1]).convert("RGB").save(sys.argv[2], quality=82, method=6)', png, path.join(target, `${name}.webp`)]);
        fs.unlinkSync(png);
    }
    await browser.close();
})();
