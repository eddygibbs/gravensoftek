// Layout at phone, tablet and desktop widths; dark mode; accessibility
// (axe); PWA installability. Screenshots land in tests/e2e/.screens.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { PHP } from './global-setup.mjs';
import { ACCOUNTS, watchConsole, learnerLogin, adminLogin, noOverflow } from './helpers.mjs';

const ids = JSON.parse(execFileSync(PHP, ['tests/e2e/ids.php'], { encoding: 'utf8' }));
const WIDTHS = [390, 768, 1366];
const SHOTS = 'tests/e2e/.screens/';

const PUBLIC = ['academy.php', 'course.php?slug=full-stack-web-development-php-mysql', 'course.php?slug=modern-web-apps-react', 'showcase.php', 'verify.php', 'learn/login.php', 'learn/register.php', 'index.php', 'team.php', 'projects.php', 'about.php', 'services.php', 'blog.php', 'contact.php', 'teach.php', 'privacy.php', 'terms.php', 'refunds.php'];
const STUDENT = ['learn/index.php', 'learn/courses.php', `learn/course.php?id=${ids.benardCourse}`, `learn/lesson.php?id=${ids.fullstackLesson}`, `learn/assignment.php?id=${ids.fullstackTask}`, 'learn/assignments.php', 'learn/sessions.php', `learn/session.php?id=${ids.aminaSession}`, 'learn/billing.php', `learn/receipt.php?id=${ids.aminaReceipt}`, 'learn/certificates.php', 'learn/profile.php', 'learn/notifications.php', 'learn/explore.php'];
const TEACH = ['learn/teach/index.php', 'learn/teach/courses.php', `learn/teach/builder.php?id=${ids.benardCourse}`, `learn/teach/builder.php?id=${ids.benardCourse}&step=path`, `learn/teach/builder.php?id=${ids.benardCourse}&step=schedule`, `learn/teach/builder.php?id=${ids.benardCourse}&step=pricing`, 'learn/teach/grading.php', 'learn/teach/roster.php', 'learn/teach/sessions.php', 'learn/teach/announcements.php', 'learn/teach/questions.php'];
const ADMIN = ['admin/academy/index.php', 'admin/academy/payments.php', 'admin/academy/courses.php', 'admin/academy/learners.php', 'admin/academy/enrolments.php', 'admin/academy/coupons.php', 'admin/academy/showcase.php', 'admin/academy/categories.php', 'admin/academy/audit.php', 'admin/settings/index.php', 'admin/academy/instructors.php', 'admin/dashboard.php', 'admin/messages/index.php', 'admin/posts/index.php'];

const name = (p, w, extra = '') => SHOTS + p.replace(/[^a-z0-9]+/gi, '_').slice(0, 70) + '_' + w + extra + '.png';

async function sweep(page, paths, width, errors) {
  await page.setViewportSize({ width, height: 900 });
  for (const p of paths) {
    const res = await page.goto(p, { waitUntil: 'networkidle' });
    expect(res.status(), p).toBeLessThan(400);
    await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in')));
    await test.step(`${p} @${width}`, async () => { await noOverflow(page); });
    await page.screenshot({ path: name(p, width), fullPage: false });
  }
  expect(errors, 'console errors').toEqual([]);
}

for (const width of WIDTHS) {
  test(`public pages @${width}`, async ({ page }) => { await sweep(page, PUBLIC, width, watchConsole(page)); });
  test(`student portal @${width}`, async ({ page }) => {
    const errors = watchConsole(page);
    await learnerLogin(page, ...ACCOUNTS.student);
    await sweep(page, STUDENT, width, errors);
  });
  test(`instructor studio @${width}`, async ({ page }) => {
    const errors = watchConsole(page);
    await learnerLogin(page, ...ACCOUNTS.benard);
    await sweep(page, TEACH, width, errors);
  });
  test(`admin academy @${width}`, async ({ page }) => {
    const errors = watchConsole(page);
    await adminLogin(page);
    await sweep(page, ADMIN, width, errors);
  });
}

test('dark mode renders the portal with dark surfaces', async ({ browser }) => {
  const ctx = await browser.newContext({ colorScheme: 'dark', viewport: { width: 1366, height: 900 } });
  const page = await ctx.newPage();
  await learnerLogin(page, ...ACCOUNTS.student);
  for (const p of ['learn/index.php', `learn/lesson.php?id=${ids.fullstackLesson}`, `learn/course.php?id=${ids.benardCourse}`]) {
    await page.goto(p, { waitUntil: 'networkidle' });
    const bg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    expect(bg, p).toBe('rgb(19, 21, 23)');
    await page.screenshot({ path: name(p, 1366, '_dark') });
  }
  // the toggle overrides the system preference and persists
  await page.click('[data-theme-toggle]');
  await page.reload();
  expect(await page.evaluate(() => document.documentElement.getAttribute('data-theme'))).toBe('light');
  await ctx.close();
});

test('accessibility: no serious or critical axe violations', async ({ page }) => {
  const pages = { public: ['academy.php', 'course.php?slug=iot-systems-esp32', 'learn/login.php', 'learn/register.php', 'verify.php', 'showcase.php'],
    student: ['learn/index.php', `learn/lesson.php?id=${ids.fullstackLesson}`, `learn/course.php?id=${ids.benardCourse}`, 'learn/billing.php', 'learn/profile.php', `learn/assignment.php?id=${ids.fullstackTask}`] };
  const report = [];
  await page.emulateMedia({ reducedMotion: 'reduce' });   // measure final colours, not mid-fade
  const scan = async (p) => {
    await page.goto(p, { waitUntil: 'networkidle' });
    await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in')));
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
    for (const v of r.violations.filter((v) => ['serious', 'critical'].includes(v.impact))) {
      report.push(`${p}: ${v.id} (${v.impact}) — ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
    }
  };
  for (const p of pages.public) await scan(p);
  await learnerLogin(page, ...ACCOUNTS.student);
  for (const p of pages.student) await scan(p);
  console.log(report.length ? 'AXE:\n' + report.join('\n') : 'AXE: clean');
  expect(report).toEqual([]);
});

test('PWA: manifest, icons and service worker', async ({ page, request }) => {
  const m = await request.get('learn/manifest.webmanifest');
  expect(m.status()).toBe(200);
  const manifest = await m.json();
  expect(manifest.display).toBe('standalone');
  expect(manifest.icons.some((i) => i.sizes === '512x512' && i.purpose === 'maskable')).toBeTruthy();
  for (const i of manifest.icons) expect((await request.get('learn/' + i.src)).status()).toBe(200);
  expect((await request.get('learn/offline.html')).status()).toBe(200);
  await learnerLogin(page, ...ACCOUNTS.student);
  await page.goto('learn/index.php', { waitUntil: 'load' });
  const scope = await page.evaluate(async () => (await navigator.serviceWorker.ready).scope);
  expect(scope).toMatch(/\/gravensoft\/learn\/$/);
});
