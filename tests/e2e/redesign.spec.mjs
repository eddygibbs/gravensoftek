// Redesign checks: the public teach page (enquiry only), admin-created
// instructor accounts with a teaching-only portal, the removed apply paths,
// the public theme toggle, house-style rules and accessibility in both themes.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { PHP } from './global-setup.mjs';
import { STAMP, PASSWORD, watchConsole, register, adminLogin } from './helpers.mjs';

const PUBLIC = ['', 'about.php', 'services.php', 'projects.php', 'project.php?slug=farm-intelligence-platform',
  'team.php', 'blog.php', 'blog-post.php?slug=the-rise-of-intelligent-dashboards', 'contact.php', 'teach.php'];

const php = (code) => execFileSync(PHP, ['-r', `require 'includes/academy/bootstrap.php'; ${code}`], { encoding: 'utf8' });

test('teach: a visitor sends an enquiry and no account is created', async ({ page }) => {
  const errors = watchConsole(page);
  const email = `e2e-teach-${STAMP}@test.local`;
  await page.goto('teach.php');
  await expect(page.locator('h1')).toContainText('Teach what you have');
  await expect(page.locator('#password')).toHaveCount(0);
  // Validation runs server-side: an empty submit keeps the visitor on the form.
  await page.click('#apply button[type=submit]');
  await expect(page.locator('#apply .alert--error')).toBeVisible();

  await page.fill('#name', 'E2E Applicant ' + STAMP);
  await page.fill('#email', email);
  await page.fill('#expertise', 'Django, PostgreSQL, payment integrations');
  await page.fill('#note', 'I would teach a backend course on Django with mobile money payments. I have shipped three production systems.');
  await page.check('input[name=terms]');
  await Promise.all([page.waitForNavigation(), page.click('#apply button[type=submit]')]);
  await expect(page.locator('#apply')).toContainText('Your enquiry is with the Academy team');
  expect(php(`echo (int) db_value("SELECT COUNT(*) FROM learners WHERE email = '${email}'");`)).toBe('0');
  expect(php(`echo (int) db_value("SELECT COUNT(*) FROM contact_messages WHERE email = '${email}' AND project_type = 'Teaching enquiry'");`)).toBe('1');
  expect(errors).toEqual([]);
});

test('teach: a signed-in learner can enquire but stays a learner', async ({ page }) => {
  const email = `e2e-teachlearner-${STAMP}@test.local`;
  await register(page, 'E2E Learner ' + STAMP, email);
  // The account menu does not offer teaching.
  await page.locator('summary.top__me').click();
  await expect(page.locator('.menu__panel:not(.menu__panel--wide)')).not.toContainText('Teach');
  // Old paths lead to the public page.
  await page.goto('learn/apply.php');
  await expect(page).toHaveURL(/teach(?:\.php)?/);
  await page.goto('learn/register.php?apply=1');
  await expect(page).toHaveURL(/teach(?:\.php)?/);

  await page.goto('teach.php#apply');
  await expect(page.locator('#email')).toHaveValue(email);
  await page.fill('#expertise', 'React, TypeScript');
  await page.fill('#note', 'A React course for people who already know JavaScript, built around one real product from start to finish.');
  await page.check('input[name=terms]');
  await Promise.all([page.waitForNavigation(), page.click('#apply button[type=submit]')]);
  await expect(page.locator('#apply')).toContainText('Your enquiry is with the Academy team');
  expect(php(`echo db_value("SELECT role FROM learners WHERE email = '${email}'");`)).toBe('student');
});

test('admin creates an instructor, who only ever sees the teaching area', async ({ browser }) => {
  const email = `e2e-inst-${STAMP}@test.local`;
  const admin = await browser.newPage();
  await adminLogin(admin);
  await admin.goto('admin/academy/instructors.php');
  await admin.fill('#in', 'E2E Instructor ' + STAMP);
  await admin.fill('#ie', email);
  await admin.fill('#ih', 'Firmware engineer');
  await Promise.all([admin.waitForLoadState('load'), admin.click('form:has(#in) button[type=submit]')]);
  const link = await admin.locator('input[aria-label="Set-password link"]').inputValue();
  expect(link).toMatch(/learn\/reset(?:\.php)?\?token=[a-f0-9]{64}$/);
  await expect(admin.locator('.a-table')).toContainText('E2E Instructor ' + STAMP);
  await admin.close();

  const page = await browser.newPage();
  const errors = watchConsole(page);
  await page.goto(link);
  await page.fill('#password', PASSWORD);
  await page.fill('#password2', PASSWORD);
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
  await page.goto('learn/login.php');
  await page.fill('#email', email);
  await page.fill('#password', PASSWORD);
  await Promise.all([page.waitForURL(/learn\/teach\/?$/), page.click('button[type=submit]')]);

  // Teaching-only shell: no learner navigation, no area switch.
  const side = page.locator('.side');
  await expect(side).toContainText('Grading');
  await expect(side).not.toContainText(/Explore courses|Certificates|Billing|Assignments|Learning/);
  await expect(page.locator('.side__switch')).toHaveCount(0);
  // Learner-only pages send the instructor back to the studio.
  for (const p of ['learn/index.php', 'learn/explore.php', 'learn/billing.php', 'learn/certificates.php', 'learn/courses.php', 'learn/sessions.php', 'learn/checkout.php?course=ai-for-business-teams']) {
    await page.goto(p);
    await expect(page, p).toHaveURL(/learn\/teach\/?$/);
  }
  // The public course page offers no enrolment to an instructor account.
  await page.goto('course.php?slug=ai-for-business-teams');
  await expect(page.locator('.pricecard:has(.pricecard__price)')).toContainText('instructor account');
  await expect(page.locator('.pricecard form[action*="checkout"]')).toHaveCount(0);
  expect(errors).toEqual([]);
});

test('only an admin can reach instructor creation', async ({ page }) => {
  const r = await page.request.get('admin/academy/instructors', { maxRedirects: 0 });
  expect([301, 302, 303]).toContain(r.status());
  expect(r.headers()['location'] || '').toMatch(/login/);
});

test('register: no teaching checkbox for learners', async ({ page }) => {
  await page.goto('learn/register.php');
  await expect(page.locator('input[name=apply]')).toHaveCount(0);
  await expect(page.locator('#application_note')).toHaveCount(0);
});

test('public theme toggle persists and is shared with the portal', async ({ browser }) => {
  const ctx = await browser.newContext({ colorScheme: 'light' });
  const page = await ctx.newPage();
  await page.goto('about.php');
  const bg = () => page.evaluate(() => getComputedStyle(document.body).backgroundColor);
  const light = await bg();
  await page.click('.nav__actions [data-theme-toggle]');
  expect(await page.evaluate(() => document.documentElement.getAttribute('data-theme'))).toBe('dark');
  await expect.poll(bg).not.toBe(light);
  await page.reload();
  expect(await page.evaluate(() => document.documentElement.getAttribute('data-theme'))).toBe('dark');
  await page.goto('learn/login.php');
  expect(await page.evaluate(() => document.documentElement.getAttribute('data-theme'))).toBe('dark');
  await ctx.close();
});

test('house style: no em dashes, dashed lines or grid textures on public pages', async ({ page }) => {
  const errors = watchConsole(page);
  for (const p of PUBLIC) {
    await page.goto(p);
    const text = await page.evaluate(() => document.body.innerText);
    expect(text.includes('—'), `em dash on ${p || 'home'}`).toBe(false);
    const dashed = await page.evaluate(() => [...document.querySelectorAll('*')].filter((el) => {
      const cs = getComputedStyle(el);
      return ['dashed', 'dotted'].includes(cs.borderTopStyle) || (el instanceof SVGElement && cs.strokeDasharray !== 'none' && !el.closest('.cine-map') && !el.classList.contains('v-draw'));
    }).length);
    expect(dashed, `dashed elements on ${p || 'home'}`).toBe(0);
  }
  expect(errors).toEqual([]);
});

test('accessibility: public pages pass axe in light and dark', async ({ browser }) => {
  const report = [];
  for (const scheme of ['light', 'dark']) {
    const ctx = await browser.newContext({ colorScheme: scheme, reducedMotion: 'reduce' });
    const page = await ctx.newPage();
    for (const p of PUBLIC) {
      await page.goto(p, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in')));
      const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
      for (const v of r.violations.filter((v) => ['serious', 'critical'].includes(v.impact))) {
        report.push(`${scheme} ${p || 'home'}: ${v.id} (${v.impact}) ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
      }
    }
    await ctx.close();
  }
  console.log(report.length ? 'AXE:\n' + report.join('\n') : 'AXE: clean');
  expect(report).toEqual([]);
});

test('explore: learners browse and enrol without leaving the portal', async ({ page }) => {
  const errors = watchConsole(page);
  await register(page, 'E2E Explorer ' + STAMP, `e2e-explore-${STAMP}@example.com`);
  await page.click('.side a[href$="explore"]');
  await expect(page).toHaveURL(/learn\/explore(?:\.php)?/);
  await expect(page.locator('.side a[href$="explore"]')).toHaveAttribute('aria-current', /.+/);
  const cards = page.locator('.xcard');
  expect(await cards.count()).toBeGreaterThan(3);
  // Subject filter and search narrow the list.
  await page.click('.xtabs a:has-text("Robotics")');
  for (const k of await page.locator('.xcard__kicker').allInnerTexts()) expect(k).toContain('Robotics');
  await page.fill('#xq', 'zzzz-no-such-course');
  await page.click('.xsearch button');
  await expect(page.locator('.xempty')).toBeVisible();
  // Course detail stays inside learn/ and enrols through the portal checkout.
  await page.goto('learn/explore.php?q=business');
  await page.locator('.xcard__link:has-text("AI for Business")').click();
  await expect(page).toHaveURL(/learn\/explore_course(?:\.php)?\?slug=ai-for-business-teams/);
  await expect(page.locator('.xhero__title')).toContainText('AI for Business');
  await Promise.all([page.waitForURL(/learn\/(checkout|course)(?:\.php)?/), page.click('.xenrol button[type=submit]')]);
  expect(page.url()).toContain('/learn/');
  expect(errors).toEqual([]);
});

test('explore: a course you are not enrolled in redirects inside the portal', async ({ page }) => {
  await register(page, 'E2E Redirect ' + STAMP, `e2e-redirect-${STAMP}@example.com`);
  await page.goto('learn/explore.php');
  const href = await page.locator('.xcard__link').first().getAttribute('href');
  const slug = new URL(href, page.url()).searchParams.get('slug');
  await page.goto('learn/explore_course.php?slug=' + slug);
  await page.goto('learn/explore_course.php?slug=does-not-exist');
  await expect(page).toHaveURL(/learn\/explore(?:\.php)?/);
  await expect(page.locator('.flash--error')).toBeVisible();
});

test('accessibility: explore pages pass axe in light and dark', async ({ browser }) => {
  const report = [];
  for (const scheme of ['light', 'dark']) {
    const ctx = await browser.newContext({ colorScheme: scheme, reducedMotion: 'reduce' });
    const page = await ctx.newPage();
    await page.goto('learn/login.php');
    await page.fill('#email', 'student@gravensoft.tech');
    await page.fill('#password', 'Learn@Gravensoft26');
    await Promise.all([page.waitForURL(/learn\/($|\?|index)/), page.click('button[type=submit]')]);
    for (const p of ['learn/explore.php', 'learn/explore_course.php?slug=iot-systems-esp32', 'learn/profile.php']) {
      await page.goto(p, { waitUntil: 'networkidle' });
      const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
      for (const v of r.violations.filter((v) => ['serious', 'critical'].includes(v.impact))) {
        report.push(`${scheme} ${p}: ${v.id} ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
      }
    }
    await ctx.close();
  }
  console.log(report.length ? 'AXE:\n' + report.join('\n') : 'AXE: clean');
  expect(report).toEqual([]);
});

test('documents: receipts and certificates carry a seal the public page verifies', async ({ page, request }) => {
  await page.goto('learn/login.php');
  await page.fill('#email', 'student@gravensoft.tech');
  await page.fill('#password', 'Learn@Gravensoft26');
  await Promise.all([page.waitForURL(/learn\/($|\?|index)/), page.click('button[type=submit]')]);

  // Billing: summary, plans and a receipt button.
  await page.goto('learn/billing.php');
  await expect(page.locator('.bsum__tile')).toHaveCount(4);
  const receiptLink = page.locator('.bpay__doc a').first();
  await receiptLink.click();
  await expect(page.locator('.drec')).toBeVisible();
  const sealText = (await page.locator('.drec .dcert__verify em').innerText()).replace('Seal ', '').trim();
  const number = (await page.locator('.drec__no').innerText()).trim();
  expect(sealText).toMatch(/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/);
  await expect(page.locator('.drec__words')).toContainText('shillings only');

  // Public check: right seal passes, a changed seal or no seal does not.
  const ok = await request.get(`verify.php?receipt=${encodeURIComponent(number)}&seal=${encodeURIComponent(sealText)}`);
  expect(await ok.text()).toContain('Genuine receipt, seal matches');
  const bad = await request.get(`verify.php?receipt=${encodeURIComponent(number)}&seal=AAAA-BBBB-CCCC-DDDD`);
  expect(await bad.text()).toContain('No receipt matches');
  const none = await request.get(`verify.php?receipt=${encodeURIComponent(number)}`);
  expect(await none.text()).not.toContain('Genuine receipt');
});

test('documents: a certificate verifies with its seal and renders on the public page', async ({ page, request }) => {
  await page.goto('learn/login.php');
  await page.fill('#email', 'sarah.nambi@gravensoft.tech');
  await page.fill('#password', 'Sarah@Academy26');
  await Promise.all([page.waitForURL(/learn\/($|\?|index)/), page.click('button[type=submit]')]);
  await page.goto('learn/certificates.php');
  const link = page.locator('a[href*="certificate?code="]').first();
  test.skip(await link.count() === 0, 'sample student has no certificate');
  await link.click();
  await expect(page.locator('.dcert__name')).toBeVisible();
  const code = new URL(page.url()).searchParams.get('code');
  const seal = (await page.locator('.dcert .dcert__verify em').innerText()).replace('Seal ', '').trim();
  const good = await request.get(`verify.php?code=${code}&seal=${seal}`);
  const html = await good.text();
  expect(html).toContain('Genuine certificate, seal matches');
  expect(html).toContain('class="dcert"');
  const forged = await request.get(`verify.php?code=${code}&seal=ZZZZ-ZZZZ-ZZZZ-ZZZZ`);
  expect(await forged.text()).toContain('The seal does not match');
});

test('live sessions: the page explains how studios work', async ({ page }) => {
  await page.goto('learn/login.php');
  await page.fill('#email', 'student@gravensoft.tech');
  await page.fill('#password', 'Learn@Gravensoft26');
  await Promise.all([page.waitForURL(/learn\/($|\?|index)/), page.click('button[type=submit]')]);
  await page.goto('learn/sessions.php');
  await expect(page.locator('.lhow li')).toHaveCount(4);
  if (await page.locator('.lnext').count()) {
    await expect(page.locator('.lnext h2')).not.toBeEmpty();
  }
});
