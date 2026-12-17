// Full journeys: student (free course → certificate), paid checkout with
// admin approval, and the instructor studio.
import { test, expect } from '@playwright/test';
import { STAMP, PASSWORD, ACCOUNTS, watchConsole, learnerLogin, adminLogin, register, logoutLearner } from './helpers.mjs';

test.describe.configure({ mode: 'serial' });

const learner = { name: 'Esther Nabirye', email: `e2e-esther-${STAMP}@test.local` };
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('public catalogue, course page and search', async ({ page }) => {
  const errors = watchConsole(page);
  await page.goto('academy.php');
  await expect(page.locator('h1')).toContainText('build it');
  await expect(page.locator('.ccard')).toHaveCount(8);
  await expect(page.locator('.board__row').first()).toBeVisible();
  await page.fill('input[name=q]', 'ESP32');
  await page.click('.afilter button[type=submit]');
  await expect(page.locator('.ccard')).toHaveCount(2);   // IoT course + robotics (lists ESP32 in its tools)
  await expect(page.locator('.ccard__title', { hasText: 'IoT Systems with the ESP32' })).toBeVisible();
  await page.goto('academy.php?category=robotics-iot');
  await expect(page.locator('.ccard')).toHaveCount(2);
  await page.goto('course.php?slug=full-stack-web-development-php-mysql');
  await expect(page.locator('.path__station')).toHaveCount(6);
  await expect(page.locator('.pricecard__price')).toContainText('UGX');
  const ld = await page.locator('script[type="application/ld+json"]').allTextContents();
  expect(ld.some((t) => t.includes('"@type":"Course"'))).toBeTruthy();
  // free preview lesson is readable without an account
  await page.locator('.path a.stop__body').first().click();
  await expect(page.locator('#preview')).toBeVisible();
  for (const p of ['showcase.php', 'verify.php', 'sitemap.xml']) {
    expect((await page.request.get(p)).status()).toBe(200);
  }
  expect(errors).toEqual([]);
});

test('student: register, enrol free, learn, ask, submit', async ({ page }) => {
  const errors = watchConsole(page);
  await register(page, learner.name, learner.email);
  await expect(page.locator('.hello h1')).toContainText('Esther');
  await page.goto('course.php?slug=ai-for-business-teams');
  await page.click('.pricecard button[type=submit]');
  await expect(page).toHaveURL(/checkout(?:\.php)?/);
  await page.click('main form button[type=submit]');
  await expect(page).toHaveURL(/learn\/course(?:\.php)?\?id=\d+/);
  await expect(page.locator('.stop.is-here')).toHaveCount(1);

  // lesson player
  await page.click('.cspace__head a.btn');
  await expect(page.locator('.lesson__title')).toBeVisible();
  await page.fill('#notes-area', 'Remember: check every figure against the source.');
  await expect(page.locator('[data-save-state]')).toContainText('Saved', { timeout: 8000 });
  await page.reload();
  await expect(page.locator('#notes-area')).toHaveValue('Remember: check every figure against the source.');
  // keyboard: F toggles focus mode
  await page.locator('body').press('f');
  await expect(page.locator('body')).toHaveClass(/is-focus/);
  await page.locator('body').press('Escape');
  await expect(page.locator('body')).not.toHaveClass(/is-focus/);
  // Q&A — XSS payload must render as text
  await page.locator('#qa > details.panel').evaluate((d) => { d.open = true; });
  await page.fill('#qt', 'Is <img src=x onerror=alert(1)> allowed?');
  await page.fill('#qb', 'Testing <script>alert("x")</script> escaping in questions.');
  let dialog = false;
  page.on('dialog', async (d) => { dialog = true; await d.dismiss(); });
  await page.click('#qa form button[type=submit]');
  await expect(page.locator('.thread').first()).toContainText('<img src=x onerror=alert(1)>');
  expect(dialog).toBeFalsy();

  // complete every lesson via "Mark complete and continue"
  for (let i = 0; i < 10; i++) {
    const btn = page.locator('.lesson__bar form button.btn:not(.btn--quiet)');
    if (!(await btn.count())) break;
    await Promise.all([page.waitForNavigation(), btn.click()]);
    if (/assignment(?:\.php)?/.test(page.url())) break;
  }
  await expect(page).toHaveURL(/assignment(?:\.php)?/);
  await page.fill('#body', 'Approved uses: drafting replies, summarising reports, cleaning district names. Forbidden: pasting patient or member data, final figures without checking, legal advice. Every output is checked against the source.');
  await page.click('#submit button[type=submit]');
  await expect(page.locator('.flash--ok')).toContainText('Submitted');
  // command palette finds the lesson
  await page.keyboard.press('Control+K');
  await page.fill('[data-palette-input]', 'Instructions');
  await expect(page.locator('#paletteResults a').first()).toContainText('Instructions', { timeout: 8000 });
  await page.keyboard.press('Escape');
  expect(errors).toEqual([]);
});

test('instructor grades the capstone; learner gets a verifiable certificate', async ({ page }) => {
  const errors = watchConsole(page);
  await learnerLogin(page, ...ACCOUNTS.benard);
  await page.goto('learn/teach/grading.php');
  const row = page.locator('.qcard', { hasText: learner.name });
  await expect(row).toBeVisible();
  await row.locator('a.btn').click();
  const scores = page.locator('input[name="score[]"]');
  for (let i = 0; i < await scores.count(); i++) await scores.nth(i).fill('30');
  await page.fill('#feedback', 'Specific, practical and easy for a team to follow. Well done.');
  await page.click('button[name=decision][value=grade]');
  await expect(page.locator('.flash--ok')).toContainText('Feedback sent');
  await logoutLearner(page);

  await learnerLogin(page, learner.email, PASSWORD);
  await page.goto('learn/certificates.php');
  await page.click('.list a.btn');
  await expect(page.locator('.dcert__name')).toHaveText(learner.name);
  await expect(page.locator('.dcert__qr svg')).toBeVisible();
  const code = (await page.locator('.dcert__no b').textContent()).trim();
  await page.goto('verify.php?code=' + code);
  await expect(page.locator('.vresult--ok')).toContainText(learner.name);
  await page.goto('verify.php?code=GSA-AAAA-BBBB-CC');
  await expect(page.locator('.vresult--bad')).toBeVisible();
  expect(errors).toEqual([]);
});

test('paid checkout → admin approval → access and receipt', async ({ browser }) => {
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  const errors = watchConsole(page);
  await learnerLogin(page, learner.email, PASSWORD);
  await page.goto('course.php?slug=iot-systems-esp32');
  await page.locator('.pricecard input[name=plan][value=instalment]').check({ force: true });
  await page.click('.pricecard button[type=submit]');
  await page.fill('#coupon', 'NOT-A-CODE');
  await page.click('main form button[type=submit]');
  await expect(page.locator('.flash--error')).toContainText('not valid');
  await page.fill('#coupon', '');
  await page.click('main form button[type=submit]');
  await expect(page).toHaveURL(/checkout(?:\.php)?\?enrolment=\d+/);
  await expect(page.locator('h2').first()).toContainText('Send UGX');

  // a PHP file disguised as an image is refused
  await page.fill('#txn_ref', 'MP' + STAMP.toUpperCase() + 'X1');
  await page.setInputFiles('#proof', { name: 'receipt.jpg', mimeType: 'image/jpeg', buffer: Buffer.concat([PNG, Buffer.from('<?php system($_GET[1]); ?>')]) });
  await page.click('form[enctype] button[type=submit]');
  await expect(page.locator('.flash--error')).toContainText('not allowed');
  // genuine proof accepted
  await page.fill('#txn_ref', 'MP' + STAMP.toUpperCase() + 'X1');
  await page.setInputFiles('#proof', { name: 'momo.png', mimeType: 'image/png', buffer: PNG });
  await page.click('form[enctype] button[type=submit]');
  await expect(page.locator('.flash--ok')).toContainText('received');
  await expect(page.locator('.panel__head h2').first()).toContainText('awaiting confirmation');
  const enrolUrl = page.url();

  // admin approves in a separate browser context
  const admin = await (await browser.newContext()).newPage();
  await adminLogin(admin);
  await admin.goto('admin/academy/payments.php');
  const prow = admin.locator('tr', { hasText: learner.email });
  await expect(prow).toBeVisible();
  const [proof] = await Promise.all([admin.waitForEvent('popup'), prow.locator('a', { hasText: 'Proof' }).click()]);
  expect((await proof.waitForLoadState(), proof.url())).toMatch(/proof(\.php)?\?/);
  await proof.close();
  await prow.locator('button', { hasText: 'Approve' }).click();
  await expect(admin.locator('.alert-success')).toContainText('approved');
  await admin.goto('admin/academy/audit.php');
  await expect(admin.locator('code', { hasText: 'payment.approved' }).first()).toBeVisible();

  await page.goto(enrolUrl);
  await page.goto('learn/billing.php');
  await expect(page.locator('.bpay__doc a', { hasText: 'Receipt' }).first()).toBeVisible();
  await page.locator('.bpay__doc a', { hasText: 'Receipt' }).first().click();
  await expect(page.locator('.drec__no')).toHaveText(/GSA-\d{4}-\d{5}/);
  await page.goto('learn/courses.php');
  await expect(page.locator('tr', { hasText: 'IoT Systems' }).locator('a', { hasText: 'Open' })).toBeVisible();
  expect(errors).toEqual([]);
  await ctx.close();
});

test('instructor studio: build a course and submit for review; admin publishes', async ({ page, browser }) => {
  const errors = watchConsole(page);
  await learnerLogin(page, ...ACCOUNTS.benard);
  await page.goto('learn/teach/builder.php');
  await page.fill('#title', `E2E Course ${STAMP}`);
  await page.fill('#subtitle', 'A short course created by the automated test suite.');
  await page.selectOption('#category_id', { label: 'Web Development' });
  await page.fill('#summary', 'This summary exists to satisfy the checklist and is longer than sixty characters in total.');
  await page.fill('#outcomes', 'Outcome one\nOutcome two\nOutcome three');
  await page.fill('#description', '<p>Safe <strong>content</strong></p><script>alert(1)</script>');
  await page.click('main form button[type=submit]');
  await expect(page).toHaveURL(/step=path/);
  for (const m of ['Module A', 'Module B']) {
    await page.fill('#nm', m);
    await page.click('form:has(#nm) button[type=submit]');
  }
  for (const [i, title] of [[0, 'Lesson one'], [0, 'Lesson two'], [1, 'Lesson three'], [1, 'Lesson four']]) {
    await page.locator('section.panel').nth(i).locator('a', { hasText: 'Add lesson' }).click();
    await page.fill('#title', title);
    await page.fill('#body', '<h3>Heading</h3><p>Body</p>');
    await page.click('main form button[type=submit]');
    await expect(page.locator('.flash--ok')).toContainText('Lesson saved');
    await page.goBack(); await page.goBack();
    await page.reload();
  }
  await page.locator('section.panel').nth(1).locator('a', { hasText: 'Add assignment' }).click();
  await page.fill('#title', 'Final project');
  await page.check('input[name=is_capstone]');
  await page.fill('#c0', 'Works'); await page.fill('#p0', '60');
  await page.fill('#c1', 'Explained'); await page.fill('#p1', '40');
  await page.click('main form button[type=submit]');
  await expect(page.locator('.flash--ok')).toContainText('Assignment saved');
  const id = new URL(page.url()).searchParams.get('id');
  expect(id).toBeTruthy();
  await page.goto('learn/teach/courses.php');
  await page.locator('.scard', { hasText: `E2E Course ${STAMP}` }).locator('a.btn', { hasText: 'Edit' }).click();
  await page.locator('.tabs a', { hasText: 'Pricing' }).click();
  await page.fill('#pu', '300000');
  await page.click('main form button[type=submit]');
  await page.locator('.tabs a', { hasText: 'Review' }).click();
  await expect(page.locator('.chip--alert')).toHaveCount(0);
  await page.click('button:has-text("Submit for review")');
  await expect(page.locator('.flash--ok')).toContainText('Submitted for review');

  const admin = await (await browser.newContext()).newPage();
  await adminLogin(admin);
  await admin.goto('admin/academy/courses.php?status=review');
  await admin.locator('tr', { hasText: `E2E Course ${STAMP}` }).locator('a', { hasText: 'Review' }).click();
  await admin.click('button:has-text("Publish course")');
  await expect(admin.locator('.alert-success')).toContainText('Published');
  await admin.goto('academy.php?q=' + encodeURIComponent(`E2E Course ${STAMP}`));
  await expect(admin.locator('.ccard')).toHaveCount(1);
  await admin.locator('.ccard a').click();
  await expect(admin.locator('.prose')).not.toContainText('alert(1)');
  expect(await admin.locator('.prose script').count()).toBe(0);
  expect(errors).toEqual([]);
});
