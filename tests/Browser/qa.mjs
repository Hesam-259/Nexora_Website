import { chromium } from 'playwright';
import fs from 'node:fs';

const base = process.env.QA_BASE_URL || 'http://127.0.0.1:8000';
const outDir = 'qa-screenshots';
fs.mkdirSync(outDir, { recursive: true });

const browser = await chromium.launch();
// Reduced motion makes scroll-reveal sections visible immediately so full-page screenshots show all content.
const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
const page = await context.newPage();
const errors = [];
page.on('console', (msg) => { if (msg.type() === 'error') errors.push('console: ' + msg.text()); });
page.on('pageerror', (err) => errors.push('pageerror: ' + err.message));
page.on('requestfailed', (req) => errors.push('requestfailed: ' + req.url()));

const publicPages = [
  ['home', '/'],
  ['products', '/products'],
  ['about', '/about'],
  ['services', '/services'],
  ['contact', '/contact'],
  ['faq', '/faq'],
  ['blog', '/blog'],
  ['support', '/support'],
  ['feedback', '/feedback'],
  ['on-site-service', '/on-site-service'],
  ['track', '/track'],
  ['cart', '/cart'],
  ['login', '/login'],
  ['register', '/register'],
];

const viewports = [390, 768, 1024, 1280, 1440];

async function checkOverflow(label) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
  if (overflow) errors.push(`horizontal overflow on ${label}`);
}

for (const width of viewports) {
  await page.setViewportSize({ width, height: width < 500 ? 844 : 900 });
  for (const [name, path] of publicPages) {
    const response = await page.goto(base + path, { waitUntil: 'networkidle' });
    if (response && response.status() >= 400) errors.push(`HTTP ${response.status()} on ${path} (${width}px)`);
    await checkOverflow(`${path} @ ${width}px`);
    if ([390, 768, 1024, 1440].includes(width)) {
      await page.screenshot({ path: `${outDir}/${name}-${width}.png`, fullPage: true });
    }
  }
}

// Theme switcher check: all three themes at desktop and mobile.
await page.setViewportSize({ width: 1280, height: 900 });
for (const theme of ['dark', 'light', 'nexora']) {
  await page.goto(base + '/', { waitUntil: 'networkidle' });
  await page.evaluate((t) => localStorage.setItem('nexora-theme', t), theme);
  await page.reload({ waitUntil: 'networkidle' });
  const switcher = page.locator('[data-theme-set="' + theme + '"]').first();
  if (await switcher.count()) {
    await switcher.click();
    await page.waitForTimeout(150);
  }
  const applied = await page.evaluate(() => document.documentElement.getAttribute('data-theme'));
  if (applied !== theme) errors.push(`theme ${theme} was not applied (got ${applied})`);
  await page.screenshot({ path: `${outDir}/home-theme-${theme}.png`, fullPage: false });
  await checkOverflow(`home theme ${theme}`);
}
for (const theme of ['dark', 'light', 'nexora']) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(base + '/', { waitUntil: 'networkidle' });
  await page.evaluate((t) => localStorage.setItem('nexora-theme', t), theme);
  await page.reload({ waitUntil: 'networkidle' });
  await checkOverflow(`home mobile theme ${theme}`);
}

// Customer login and dashboard journeys.
await page.setViewportSize({ width: 1280, height: 900 });
await page.goto(base + '/login', { waitUntil: 'networkidle' });
await page.fill('input[name="email"]', 'qa@example.test');
await page.fill('input[name="password"]', 'QaPassword123!');
await Promise.all([
  page.waitForLoadState('networkidle'),
  page.click('button[type="submit"]'),
]);
if (!page.url().includes('/dashboard')) errors.push(`login did not reach dashboard: ${page.url()}`);

for (const [name, path] of [
  ['dashboard', '/dashboard'],
  ['dashboard-orders', '/dashboard/orders'],
  ['dashboard-invoices', '/dashboard/invoices'],
  ['dashboard-licenses', '/dashboard/licenses'],
  ['dashboard-downloads', '/dashboard/downloads'],
  ['dashboard-tickets', '/dashboard/tickets'],
  ['dashboard-profile', '/dashboard/profile'],
]) {
  const response = await page.goto(base + path, { waitUntil: 'networkidle' });
  if (response && response.status() >= 400) errors.push(`HTTP ${response.status()} on ${path}`);
  await checkOverflow(`${path} @ 1280px`);
  await page.screenshot({ path: `${outDir}/${name}-1280.png`, fullPage: true });
}

// Admin pages (qa user has super_admin role).
for (const [name, path] of [
  ['admin-dashboard', '/admin'],
  ['admin-products', '/admin/products'],
  ['admin-orders', '/admin/orders'],
  ['admin-returns', '/admin/returns'],
  ['admin-invoices', '/admin/invoices'],
  ['admin-inventory', '/admin/inventory'],
  ['admin-licenses', '/admin/licenses'],
  ['admin-subscriptions', '/admin/subscriptions'],
  ['admin-users', '/admin/users'],
  ['admin-roles', '/admin/roles'],
  ['admin-tickets', '/admin/tickets'],
  ['admin-feedback', '/admin/feedback'],
  ['admin-messages', '/admin/messages'],
  ['admin-service-requests', '/admin/service-requests'],
  ['admin-pages', '/admin/pages'],
  ['admin-menus', '/admin/menus'],
  ['admin-media', '/admin/media'],
  ['admin-settings', '/admin/settings'],
  ['admin-api-tokens', '/admin/api-tokens'],
  ['admin-audit', '/admin/audit'],
  ['admin-security', '/admin/security'],
]) {
  const response = await page.goto(base + path, { waitUntil: 'networkidle' });
  if (response && response.status() >= 400) errors.push(`HTTP ${response.status()} on ${path}`);
  await checkOverflow(`${path} @ 1280px`);
  await page.screenshot({ path: `${outDir}/${name}-1280.png`, fullPage: true });
}

// Admin mobile overflow check on the most data-heavy screens.
await page.setViewportSize({ width: 390, height: 844 });
for (const [name, path] of [['admin-dashboard', '/admin'], ['admin-orders', '/admin/orders'], ['admin-users', '/admin/users'], ['admin-security', '/admin/security']]) {
  await page.goto(base + path, { waitUntil: 'networkidle' });
  await checkOverflow(`${path} @ 390px`);
  await page.screenshot({ path: `${outDir}/${name}-390.png`, fullPage: true });
}

fs.writeFileSync(`${outDir}/report.json`, JSON.stringify({ base, errors }, null, 2));
await browser.close();
console.log(JSON.stringify({ errors }, null, 2));
if (errors.length) process.exit(1);
