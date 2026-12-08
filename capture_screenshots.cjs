/**
 * Capture the submission screenshot set.
 *
 * Routes are kept in sync with `php artisan route:list`:
 *  - students have one page, `/my/proposal` (there is no proposal list)
 *  - advisers have `/adviser/advisees`; a proposal is opened by id
 *  - `/chair/reports/*` are CSV/PDF downloads, not pages, so the reports
 *    landing page is captured instead
 *  - `/search` is the command-palette JSON endpoint, not a page
 *
 * Usage: node capture_screenshots.cjs
 */
const { chromium } = require('playwright');
const path = require('path');

const BASE_URL = 'http://localhost:8000';
const OUTPUT_DIR = 'D:/School/Sir Rich/Final Project/03_System_Screenshots';
const VIEWPORT = { width: 1920, height: 1080 };

const ACCOUNTS = {
  admin: { email: 'admin@thesishub.test', password: 'password' },
  chair: { email: 'chair@thesishub.test', password: 'password' },
  adviser: { email: 'ramon.villaflor@thesishub.test', password: 'password' },
  student: { email: 'student151@thesishub.test', password: 'password' },
};

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function login(page, account) {
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
  await page.fill('#email', account.email);
  await page.fill('#password', account.password);
  await Promise.all([
    page.waitForURL('**/dashboard**', { timeout: 15000 }),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('networkidle');
  await sleep(900);
}

async function logout(page) {
  const token = await page.locator('meta[name="csrf-token"]').getAttribute('content').catch(() => null);
  if (token) {
    await page.evaluate(async (t) => {
      await fetch('/logout', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': t, Accept: 'text/html' },
        credentials: 'same-origin',
      });
    }, token);
  }
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
}

async function screenshot(page, filename) {
  await page.screenshot({ path: path.join(OUTPUT_DIR, filename), fullPage: true });
  console.log(`  ok  ${filename}`);
}

async function go(page, url) {
  await page.goto(`${BASE_URL}${url}`, { waitUntil: 'networkidle' });
  await sleep(700);
}

/** Navigate to a page and confirm it is the page we meant to capture. */
async function capture(page, url, filename, expectedHeading) {
  await go(page, url);
  if (expectedHeading) {
    const heading = await page.locator('h1').first().innerText().catch(() => '');
    if (!heading.includes(expectedHeading)) {
      throw new Error(`${filename}: expected h1 "${expectedHeading}" at ${url}, got "${heading}"`);
    }
  }
  await screenshot(page, filename);
}

/** Open the first proposal link matching `selector` and capture it. */
async function captureFirstProposal(page, selector, filename, expectedHeading) {
  const link = page.locator(selector).first();
  if ((await link.count()) === 0) {
    throw new Error(`${filename}: no link matched ${selector}`);
  }
  const href = await link.getAttribute('href');
  await go(page, new URL(href, BASE_URL).pathname);
  if (expectedHeading) {
    const heading = await page.locator('h1').first().innerText().catch(() => '');
    if (!heading.includes(expectedHeading)) {
      throw new Error(`${filename}: expected h1 "${expectedHeading}", got "${heading}"`);
    }
  }
  await screenshot(page, filename);
  return href;
}

async function captureAll() {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ viewport: VIEWPORT });
  const page = await context.newPage();

  console.log('Public pages');
  await capture(page, '/', '01_Landing_Page.png');
  await capture(page, '/login', '02_Login_Page.png');
  await capture(page, '/register', '03_Register_Page.png');

  console.log('\nAdmin');
  await login(page, ACCOUNTS.admin);
  await capture(page, '/dashboard', '04_Dashboard_Admin.png', 'System overview');
  await capture(page, '/admin/users', '17_Admin_Users.png', 'User management');
  await capture(page, '/admin/faculty', '18_Admin_Faculty.png', 'Faculty profiles');
  await capture(page, '/admin/terms', '19_Admin_Terms.png', 'Academic terms');
  await capture(page, '/admin/reference', '20_Admin_Reference_Data.png', 'Reference data');
  await capture(page, '/admin/audit', '21_Admin_Audit_Log.png', 'Audit trail');
  await capture(page, '/admin/system', '22_Admin_System_Settings.png', 'System health');
  await capture(page, '/admin/users/create', '24_Admin_New_User_Form.png', 'Add user');
  await logout(page);

  console.log('\nChair');
  await login(page, ACCOUNTS.chair);
  await capture(page, '/dashboard', '06_Dashboard_Chair.png', 'Everything waiting on a decision');
  await capture(page, '/chair/proposals', '10_Chair_Proposals_List.png', 'Review queue');
  await captureFirstProposal(page, 'a[href*="/chair/proposals/"]', '11_Chair_Proposal_Detail.png');
  await capture(page, '/chair/reports', '12_Chair_Reports.png', 'Reports');
  await capture(page, '/chair/analytics', '13_Chair_Analytics.png', 'Department analytics');
  await capture(page, '/chair/advisers', '14_Chair_Adviser_Load.png', 'Adviser load');
  await logout(page);

  console.log('\nAdviser');
  await login(page, ACCOUNTS.adviser);
  await capture(page, '/dashboard', '05_Dashboard_Adviser.png');
  await capture(page, '/adviser/advisees', '16_Adviser_Advisees.png', 'My advisees');
  await captureFirstProposal(page, 'a[href*="/adviser/proposals/"]', '15_Adviser_Proposal_Review.png');
  await logout(page);

  console.log('\nStudent');
  await login(page, ACCOUNTS.student);
  await capture(page, '/dashboard', '04_Dashboard_Student.png');
  await capture(page, '/my/proposal', '08_Student_Proposal_Editor.png');
  await capture(page, '/notifications', '23_Notifications.png');

  await browser.close();
  console.log('\nAll screenshots captured.');
}

captureAll().catch((err) => {
  console.error(`\nFAILED: ${err.message}`);
  process.exit(1);
});
