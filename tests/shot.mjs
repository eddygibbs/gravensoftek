// Screenshot helper for visual review during development.
//   node tests/shot.mjs <out-dir> <width> <path> [path...]
// Paths are relative to BASE (default http://localhost/gravensoft/).
// Set LOGIN=student|benard to sign in to the portal first.
import { chromium } from '@playwright/test';

const [outDir, width, ...paths] = process.argv.slice(2);
const BASE = process.env.BASE || 'http://localhost/gravensoft/';
const LOGINS = {
  student: ['student@gravensoft.tech', 'Learn@Gravensoft26'],
  benard: ['benard@gravensoft.tech', 'Teach@Gravensoft26'],
  sarah: ['sarah.nambi@gravensoft.tech', 'Sarah@Academy26'],
};

const browser = await chromium.launch();
const ctx = await browser.newContext({
  viewport: { width: Number(width), height: 900 },
  deviceScaleFactor: 1,
  colorScheme: process.env.SCHEME === 'dark' ? 'dark' : 'light',
  reducedMotion: 'reduce',
});
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
page.on('pageerror', (e) => errors.push(e.message));

if (process.env.LOGIN) {
  const [email, pass] = LOGINS[process.env.LOGIN];
  await page.goto(BASE + 'learn/login.php');
  await page.fill('input[name=email]', email);
  await page.fill('input[name=password]', pass);
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
}

for (const p of paths) {
  await page.goto(BASE + p, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in')));
  // Load lazy images before a full-page capture.
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); }
    window.scrollTo(0, 0);
    await Promise.all([...document.images].map((img) => img.complete ? null : new Promise((r) => { img.onload = img.onerror = r; })));
  });
  await page.waitForTimeout(300);
  const name = p.replace(/[^a-z0-9]+/gi, '_').slice(0, 60) || 'home';
  await page.screenshot({ path: `${outDir}/${name}_${width}.png`, fullPage: process.env.FULL !== '0' });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  console.log(`${p} @${width}: overflow=${overflow}px`);
}
if (errors.length) console.log('CONSOLE ERRORS:\n' + errors.join('\n'));
await browser.close();
