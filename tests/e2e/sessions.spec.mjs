// Live studios run on meeting links: the instructor sets a recurring link
// per intake, the learner joins from the portal (attendance recorded) and
// is handed off to the meeting service.
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { PHP } from './global-setup.mjs';
import { STAMP, ACCOUNTS, watchConsole, learnerLogin, logoutLearner } from './helpers.mjs';

const ids = () => JSON.parse(execFileSync(PHP, ['tests/e2e/ids.php'], { encoding: 'utf8' }));
const MEET = `https://meet.google.com/e2e-${STAMP}`;

/** datetime-local value in East Africa Time, minutes from now. */
function eatIn(minutes) {
  return new Date(Date.now() + (180 + minutes) * 60_000).toISOString().slice(0, 16);
}

test('instructor sets an intake link; learner joins and is handed off', async ({ page }) => {
  const errors = watchConsole(page);
  const { aminaIntake, benardCourse } = ids();
  expect(aminaIntake).toBeGreaterThan(0);

  // ---- Instructor: recurring link for the intake
  await learnerLogin(page, ...ACCOUNTS.benard);
  await page.goto('learn/teach/sessions');
  await expect(page.locator('#links h2')).toHaveText('Intake links');
  await expect(page.locator('body')).not.toContainText(/Jitsi|browser room/i);
  const row = page.locator(`#links form:has(input[name=intake][value="${aminaIntake}"])`);
  await row.locator('input[name=meeting_url]').fill('http://meet.google.com/e2e-x');
  // The browser's own url check passes http, so the server must refuse it.
  await Promise.all([page.waitForNavigation(), row.locator('button[type=submit]').click()]);
  await expect(page.locator('.flash--error')).toContainText('https://');

  await row.locator('input[name=meeting_url]').fill(MEET);
  await Promise.all([page.waitForNavigation(), row.locator('button[type=submit]').click()]);
  await expect(page.locator('.flash--ok, .flash--success').first()).toContainText('Google Meet');

  // ---- Instructor: an extra session that starts in five minutes, no own link
  await page.selectOption('#nc', String(benardCourse));
  await page.selectOption('#ni', String(aminaIntake));
  await page.fill('#nt', `E2E Studio ${STAMP}`);
  await page.fill('#nw', eatIn(5));
  await Promise.all([page.waitForNavigation(), page.click('form:has(#nt) button[type=submit]')]);
  await expect(page.locator(`section.panel:has(h2:text-is("E2E Studio ${STAMP}"))`)).toContainText('Google Meet (intake link)');
  await logoutLearner(page);

  // ---- Learner: join records attendance and hands off to Google Meet
  await page.route('https://meet.google.com/**', (r) => r.fulfill({ status: 200, contentType: 'text/html', body: '<title>Meet stub</title>ok' }));
  await learnerLogin(page, ...ACCOUNTS.student);
  const { e2eSession } = ids();
  await page.goto(`learn/session?id=${e2eSession}`);
  await expect(page.locator('iframe')).toHaveCount(0);
  const join = page.getByRole('button', { name: /Join on Google Meet/ });
  await expect(join).toBeVisible();
  await join.click();
  await page.waitForURL(MEET, { timeout: 15_000 });
  expect(errors).toEqual([]);

  // Attendance was recorded once.
  const n = execFileSync(PHP, ['-r', `require 'includes/academy/bootstrap.php'; echo db_value("SELECT COUNT(*) FROM activity_log a JOIN learners l ON l.id = a.learner_id WHERE l.email = 'student@gravensoft.tech' AND a.kind = 'session' AND a.ref_id = ${e2eSession}");`], { encoding: 'utf8' });
  expect(Number(n)).toBe(1);
});

test('a learner cannot set meeting links', async ({ page }) => {
  await learnerLogin(page, ...ACCOUNTS.student);
  const r = await page.goto('learn/teach/sessions');
  expect(page.url()).not.toMatch(/teach\/sessions/);
  expect(r.status()).toBeLessThan(500);
});
