// Security tests over HTTP: CSRF, throttling, redirects, IDOR, roles,
// injection, private paths, headers and session independence.
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { PHP } from './global-setup.mjs';
import { STAMP, PASSWORD, ACCOUNTS, learnerLogin, adminLogin, register, logoutLearner } from './helpers.mjs';

test.describe.configure({ mode: 'serial' });
const ids = JSON.parse(execFileSync(PHP, ['tests/e2e/ids.php'], { encoding: 'utf8' }));
const intruder = { name: 'Isaac Intruder', email: `e2e-isaac-${STAMP}@test.local` };

test('CSRF: state-changing posts without a token are refused', async ({ request }) => {
  for (const path of ['learn/login.php', 'learn/register.php', 'learn/logout.php', 'learn/checkout.php?enrolment=1', 'learn/profile.php']) {
    const r = await request.post(path, { form: { email: 'student@gravensoft.tech', password: 'x', action: 'pay' }, maxRedirects: 0 });
    expect([302, 403], path).toContain(r.status());
    if (r.status() === 302) expect(r.headers()['location'], path).toMatch(/login(?:\.php)?/);  // unauthenticated pages redirect first
  }
  const r = await request.post('learn/login.php', { form: { email: 'student@gravensoft.tech', password: 'Learn@Gravensoft26' } });
  expect(r.status()).toBe(403);
});

test('brute force: an account locks after repeated failures', async ({ page }) => {
  await register(page, intruder.name, intruder.email);
  await logoutLearner(page);
  for (let i = 0; i < 6; i++) {
    await page.goto('learn/login.php');
    await page.fill('#email', intruder.email);
    await page.fill('#password', 'wrong-password-' + i);
    await page.click('button[type=submit]');
    await expect(page.locator('.flash--error')).toBeVisible();
  }
  await page.goto('learn/login.php');
  await page.fill('#email', intruder.email);
  await page.fill('#password', PASSWORD);
  await page.click('button[type=submit]');
  await expect(page.locator('.flash--error')).toContainText('Too many');
  execFileSync(PHP, ['-r', "require 'includes/academy/bootstrap.php'; db_run('DELETE FROM rate_limits');"]);
});

test('open redirects after sign-in are neutralised', async ({ page }) => {
  for (const next of ['//evil.example/', 'https://evil.example/', '../../admin/index.php', 'javascript:alert(1)']) {
    await page.goto('learn/login.php?next=' + encodeURIComponent(next));
    await page.fill('#email', intruder.email);
    await page.fill('#password', PASSWORD);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
    expect(page.url()).toMatch(/localhost\/gravensoft\/learn\/(index(?:\.php)?)?$/);
    await logoutLearner(page);
  }
});

test('IDOR: another learner\'s objects are unreachable', async ({ page }) => {
  await learnerLogin(page, intruder.email, PASSWORD);
  await page.goto(`learn/receipt.php?id=${ids.aminaReceipt}`);
  await expect(page).toHaveURL(/billing(?:\.php)?/);
  await expect(page.locator('body')).not.toContainText('GSA-2026-00001');
  expect((await page.request.get(`learn/download.php?submission=${ids.aminaSubmission}`)).status()).toBe(404);
  expect((await page.request.get(`learn/download.php?proof=${ids.aminaPayment}`)).status()).toBe(404);
  await page.goto(`learn/lesson.php?id=${ids.fullstackLesson}`);
  await expect(page).toHaveURL(/learn\/explore_course(?:\.php)?\?slug=/);
  await page.goto(`learn/assignment.php?id=${ids.fullstackTask}`);
  await expect(page).toHaveURL(/learn\/explore_course(?:\.php)?\?slug=/);
  await page.goto(`learn/session.php?id=${ids.aminaSession}`);
  await expect(page).toHaveURL(/sessions(?:\.php)?/);
  await page.goto(`learn/checkout.php?enrolment=${ids.aminaEnrolment}`);
  await expect(page).toHaveURL(/billing(?:\.php)?/);
  await page.goto(`learn/course.php?id=${ids.benardCourse}`);
  await expect(page).toHaveURL(/learn\/explore_course(?:\.php)?\?slug=/);
  // search must not leak lessons from courses the intruder cannot open
  const res = await page.request.get('learn/search.php?q=Normalisation');
  expect(JSON.stringify(await res.json())).not.toContain('Normalisation without the jargon');
  // roles: a student cannot open the studio or the admin
  await page.goto('learn/teach/index.php');
  await expect(page).toHaveURL(/learn\/($|\?|index)/);
  const adm = await page.request.get('admin/academy/payments', { maxRedirects: 0 });
  expect(adm.status()).toBe(302);
  expect(adm.headers()['location']).toContain('login');
});

test('IDOR: an enrolled learner cannot open another intake\'s session', async ({ page }) => {
  await learnerLogin(page, ...ACCOUNTS.student);
  if (ids.otherIntakeSession) {
    await page.goto(`learn/session.php?id=${ids.otherIntakeSession}`);
    await expect(page).toHaveURL(/sessions(?:\.php)?/);
  }
  await page.goto(`learn/session.php?id=${ids.aminaSession}`);
  await expect(page.locator('h1')).toBeVisible();
  const ics = await page.request.get(`learn/session.php?id=${ids.aminaSession}&ics=1`);
  expect(ics.headers()['content-type']).toContain('text/calendar');
  const body = await ics.text();
  expect(body).toMatch(/BEGIN:VCALENDAR[\s\S]*DTSTART:\d{8}T\d{6}Z[\s\S]*END:VCALENDAR/);
});

test('instructors cannot touch other instructors\' courses', async ({ page }) => {
  await learnerLogin(page, 'gibson@gravensoft.tech', ACCOUNTS.benard[1]);
  const r = await page.request.get(`learn/teach/builder.php?id=${ids.benardCourse}`);
  expect(r.status()).toBe(404);
  const g = await page.request.get(`learn/teach/grade.php?id=${ids.aminaSubmission}`);
  expect(g.status()).toBe(404);
});

test('injection probes are treated as data', async ({ request }) => {
  const a = await request.get("academy.php?q=" + encodeURIComponent("' OR 1=1 -- ") + '&category=' + encodeURIComponent("x' UNION SELECT 1--"));
  expect(a.status()).toBe(200);
  expect(await a.text()).toContain('No course matches');
  expect((await request.get('course.php?slug=' + encodeURIComponent("x' OR '1'='1"))).status()).toBe(404);
  const v = await request.get('verify.php?code=' + encodeURIComponent("GSA-' OR '1'='1"));
  expect(await v.text()).toContain('No certificate matches');
  const x = await request.get('academy.php?q=' + encodeURIComponent('"><script>alert(1)</script>'));
  expect(await x.text()).not.toContain('<script>alert(1)</script>');
});

test('private paths are not served over HTTP', async ({ request }) => {
  for (const p of ['storage/', 'storage/private/', 'migrations/migrate.php', 'migrations/003_academy_seed.php', 'includes/config.php',
    'includes/academy/core.php', 'learn/includes/init.php', 'admin/includes/academy.php', 'database.sql', 'README.md', 'package.json',
    'tests/backend/run.php', 'tests/cleanup.php', 'assets/uploads/evil.php']) {
    const s = (await request.get(p, { maxRedirects: 0 })).status();
    expect([403, 404], p).toContain(s);
  }
});

test('portal sends strict security headers', async ({ request }) => {
  const r = await request.get('learn/login.php');
  const h = r.headers();
  expect(h['content-security-policy']).toMatch(/script-src 'self' 'nonce-/);
  expect(h['content-security-policy']).toContain("frame-ancestors 'self'");
  expect(h['content-security-policy']).not.toContain('meet.jit.si');
  expect(h['permissions-policy']).toContain('camera=()');
  expect(h['x-content-type-options']).toBe('nosniff');
  expect(h['cache-control']).toContain('no-store');
  expect(h['x-robots-tag']).toContain('noindex');
  const cookie = h['set-cookie'] || '';
  expect(cookie).toMatch(/HttpOnly/i);
  expect(cookie).toMatch(/SameSite=Lax/i);
});

test('admin and learner sign-ins are independent', async ({ page }) => {
  await adminLogin(page);
  await learnerLogin(page, intruder.email, PASSWORD);
  await logoutLearner(page);
  await page.goto('admin/academy/index.php');
  await expect(page).toHaveURL(/admin\/academy\/($|\?|index)/);
  await learnerLogin(page, intruder.email, PASSWORD);
  await page.goto('admin/logout.php');
  await page.goto('learn/index.php');
  await expect(page).toHaveURL(/learn\/($|\?|index)/);
  await expect(page.locator('.hello h1')).toContainText('Isaac');
  // GET to the learner logout does nothing
  await page.goto('learn/logout.php');
  await page.goto('learn/index.php');
  await expect(page.locator('.hello h1')).toBeVisible();
});
