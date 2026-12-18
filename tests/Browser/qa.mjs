import { chromium } from 'playwright';
import fs from 'node:fs';

const base = process.env.QA_BASE_URL || 'http://127.0.0.1:8000';
const outDir = 'qa-screenshots';
fs.mkdirSync(outDir, { recursive: true });

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const page = await context.newPage();
const errors = [];
page.on('console', (msg) => { if (msg.type() === 'error') errors.push('console: ' + msg.text()); });
page.on('pageerror', (err) => errors.push('pageerror: ' + err.message));
page.on('requestfailed', (req) => errors.push('requestfailed: ' + req.url()));

const pages = [
  ['home', '/'],
  ['products', '/products'],
  ['contact', '/contact'],
  ['faq', '/faq'],
  ['blog', '/blog'],
  ['login', '/login'],
  ['track', '/track'],
];

for (const [name, path] of pages) {
  await page.goto(base + path, { waitUntil: 'networkidle' });
  await page.screenshot({ path: `${outDir}/${name}-1366.png`, fullPage: true });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
  if (overflow) errors.push(`horizontal overflow on ${path}`);
}

// Theme switcher check on home page.
await page.goto(base + '/', { waitUntil: 'networkidle' });
for (const theme of ['light', 'nexora', 'dark']) {
  const switcher = await page.locator('[data-theme-set="' + theme + '"]').first();
  if (await switcher.count()) {
    await switcher.click();
    await page.waitForTimeout(200);
    await page.screenshot({ path: `${outDir}/home-theme-${theme}.png`, fullPage: false });
  }
}

// Mobile viewport check.
await page.setViewportSize({ width: 390, height: 844 });
for (const [name, path] of [['home', '/'], ['products', '/products']]) {
  await page.goto(base + path, { waitUntil: 'networkidle' });
  await page.screenshot({ path: `${outDir}/${name}-390.png`, fullPage: true });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
  if (overflow) errors.push(`horizontal overflow (mobile) on ${path}`);
}

fs.writeFileSync(`${outDir}/report.json`, JSON.stringify({ base, errors }, null, 2));
await browser.close();
console.log(JSON.stringify({ errors }, null, 2));
if (errors.length) process.exit(1);
