import { expect } from '@playwright/test';

export const STAMP = Date.now().toString(36);
export const PASSWORD = 'E2e-Kampala-Pass-77';
export const ACCOUNTS = {
  student: ['student@gravensoft.tech', 'Learn@Gravensoft26'],
  benard: ['benard@gravensoft.tech', 'Teach@Gravensoft26'],
  admin: ['admin@gravensoft.tech', 'Gravensoft@2026'],
};

/** Fail the test on any console error or uncaught exception (CSP violations included). */
export function watchConsole(page) {
  const errors = [];
  page.on('console', (m) => {
    if (m.type() === 'error' && !/favicon|ERR_INTERNET_DISCONNECTED|meet\.jit\.si|youtube/i.test(m.text())) errors.push(m.text());
  });
  page.on('pageerror', (e) => errors.push(e.message));
  return errors;
}

export async function learnerLogin(page, email, password) {
  await page.goto('learn/login.php');
  await page.fill('#email', email);
  await page.fill('#password', password);
  await Promise.all([page.waitForURL(/learn\/($|\?|index|teach|checkout|course)/), page.click('button[type=submit]')]);
}

export async function adminLogin(page) {
  const [email, pass] = ACCOUNTS.admin;
  await page.goto('admin/login.php');
  await page.fill('input[name=email]', email);
  await page.fill('input[name=password]', pass);
  await Promise.all([page.waitForURL(/admin\/($|\?|dashboard|index)/), page.click('button[type=submit]')]);
}

export async function register(page, name, email, extra = {}) {
  await page.goto('learn/register.php' + (extra.next ? '?next=' + encodeURIComponent(extra.next) : ''));
  await page.fill('#name', name);
  await page.fill('#email', email);
  await page.fill('#password', PASSWORD);
  await page.check('input[name=terms]');
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
}

export async function logoutLearner(page) {
  await page.locator('summary.top__me').click();
  await Promise.all([page.waitForURL(/login(?:\.php)?/), page.locator('.menu__panel form[action*="logout"] button').click()]);
}

export async function noOverflow(page) {
  const o = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  expect(o, 'horizontal overflow').toBeLessThanOrEqual(0);
}
