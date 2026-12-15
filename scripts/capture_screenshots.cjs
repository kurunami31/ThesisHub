const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'http://localhost:8000';
const OUTPUT_DIR = 'D:/School/Sir Rich/Final Project/03_System_Screenshots';
const VIEWPORT = { width: 1920, height: 1080 };

// Demo accounts
const ACCOUNTS = {
  admin: { email: 'admin@thesishub.test', password: 'password', role: 'admin' },
  chair: { email: 'chair@thesishub.test', password: 'password', role: 'chair' },
  adviser: { email: 'ramon.villaflor@thesishub.test', password: 'password', role: 'adviser' },
  student: { email: 'student151@thesishub.test', password: 'password', role: 'student' },
};

async function sleep(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

async function login(page, account) {
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
  await page.fill('#email', account.email);
  await page.fill('#password', account.password);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard**', { timeout: 10000 });
  await page.waitForLoadState('networkidle');
  await sleep(1000);
}

async function logout(page) {
  // Try to find and click logout
  const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');
  if (csrfToken) {
    await page.evaluate(async (token) => {
      await fetch('/logout', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'text/html' },
        credentials: 'same-origin'
      });
    }, csrfToken);
  }
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
}

async function screenshot(page, filename) {
  const filepath = path.join(OUTPUT_DIR, filename);
  await page.screenshot({ path: filepath, fullPage: true });
  console.log(`✓ ${filename}`);
}

async function captureAll() {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ 
    viewport: VIEWPORT,
    acceptDownloads: true  // Allow downloads globally
  });
  
  // Handle downloads at context level
  context.on('download', download => {
    console.log(`  [Download] ${download.suggestedFilename()}`);
  });
  
  const page = await context.newPage();

  console.log('Starting screenshot capture...\n');

  // 1. Landing page (public)
  await page.goto(`${BASE_URL}/`);
  await page.waitForLoadState('networkidle');
  await sleep(1000);
  await screenshot(page, '01_Landing_Page.png');

  // 2. Login page
  await page.goto(`${BASE_URL}/login`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '02_Login_Page.png');

  // 3. Register page
  await page.goto(`${BASE_URL}/register`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '03_Register_Page.png');

  // --- ADMIN ---
  console.log('\n--- Capturing as Admin ---');
  await login(page, ACCOUNTS.admin);

  await screenshot(page, '04_Dashboard_Admin.png');

  await page.goto(`${BASE_URL}/admin/users`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '17_Admin_Users.png');

  await page.goto(`${BASE_URL}/admin/faculty`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '18_Admin_Faculty.png');

  await page.goto(`${BASE_URL}/admin/terms`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '19_Admin_Terms.png');

  await page.goto(`${BASE_URL}/admin/reference`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '20_Admin_Reference_Data.png');

  await page.goto(`${BASE_URL}/admin/audit`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '21_Admin_Audit_Log.png');

  await page.goto(`${BASE_URL}/admin/system`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '22_Admin_System_Settings.png');

  await logout(page);

  // --- CHAIR ---
  console.log('\n--- Capturing as Chair ---');
  await login(page, ACCOUNTS.chair);

  await screenshot(page, '06_Dashboard_Chair.png');

  await page.goto(`${BASE_URL}/chair/proposals`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '10_Chair_Proposals_List.png');

  // Try to click first proposal for detail
  const firstProposalLink = page.locator('a[href*="/chair/proposals/"]').first();
  if (await firstProposalLink.count() > 0) {
    await firstProposalLink.click();
    await page.waitForLoadState('networkidle');
    await sleep(500);
    await screenshot(page, '11_Chair_Proposal_Detail.png');
    await page.goBack();
    await page.waitForLoadState('networkidle');
  }

  // Simple navigation with download handling at context level
  async function gotoAndScreenshot(page, url, filename) {
    try {
      await page.goto(url, { waitUntil: 'domcontentloaded' });
    } catch (e) {
      if (e.message.includes('Download is starting')) {
        console.log(`  Download triggered during navigation`);
      } else {
        throw e;
      }
    }
    await sleep(1500);
    await screenshot(page, filename);
  }

  await gotoAndScreenshot(page, `${BASE_URL}/chair/reports/similarity`, '12_Chair_Reports_Similarity.png');
  await gotoAndScreenshot(page, `${BASE_URL}/chair/reports/proposal-summary`, '13_Chair_Reports_Proposal_Summary.png');
  await gotoAndScreenshot(page, `${BASE_URL}/chair/reports/adviser-load`, '14_Chair_Reports_Adviser_Load.png');

  await logout(page);

  // --- ADVISER ---
  console.log('\n--- Capturing as Adviser ---');
  await login(page, ACCOUNTS.adviser);

  await screenshot(page, '05_Dashboard_Adviser.png');

  await page.goto(`${BASE_URL}/adviser/proposals`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '15_Adviser_Proposals.png');

  // Try first proposal detail
  const adviserProposalLink = page.locator('a[href*="/adviser/proposals/"]').first();
  if (await adviserProposalLink.count() > 0) {
    await adviserProposalLink.click();
    await page.waitForLoadState('networkidle');
    await sleep(500);
    await screenshot(page, '15b_Adviser_Proposal_Detail.png');
    await page.goBack();
    await page.waitForLoadState('networkidle');
  }

  await page.goto(`${BASE_URL}/adviser/advisees`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '16_Adviser_Advisees.png');

  await logout(page);

  // --- STUDENT ---
  console.log('\n--- Capturing as Student ---');
  await login(page, ACCOUNTS.student);

  await screenshot(page, '04_Dashboard_Student.png');

  await page.goto(`${BASE_URL}/student/proposals`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '08_Student_Proposals_List.png');

  // Try first proposal detail
  const studentProposalLink = page.locator('a[href*="/student/proposals/"]').first();
  if (await studentProposalLink.count() > 0) {
    await studentProposalLink.click();
    await page.waitForLoadState('networkidle');
    await sleep(500);
    await screenshot(page, '09_Student_Proposal_Detail.png');
    await page.goBack();
    await page.waitForLoadState('networkidle');
  }

  // Notifications
  await page.goto(`${BASE_URL}/notifications`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '23_Notifications.png');

  // Profile (if exists)
  await page.goto(`${BASE_URL}/profile`);
  await page.waitForLoadState('networkidle');
  await sleep(500);
  await screenshot(page, '24_Profile_Pages.png');

  await browser.close();
  console.log('\n✅ All screenshots captured!');
}

captureAll().catch(err => {
  console.error('Error:', err);
  process.exit(1);
});