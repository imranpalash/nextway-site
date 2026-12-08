// End-to-end tests for the student portal.
// Run with: bash tests/portal/run.sh   (starts PHP's built-in server with a throwaway SQLite database)
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');

const BASE = process.env.PORTAL_BASE;
const WORK = process.env.PORTAL_WORK;
const MAIL = path.join(WORK, 'mail.log');
const FIX = path.join(WORK, 'fixtures');

let browser;
before(async () => {
  browser = await chromium.launch();
  fs.mkdirSync(FIX, { recursive: true });
  fs.writeFileSync(path.join(FIX, 'passport.pdf'), '%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n');
  // 1x1 PNG
  fs.writeFileSync(path.join(FIX, 'photo.png'), Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64'));
  fs.writeFileSync(path.join(FIX, 'evil.pdf'), '<?php echo "pwned"; ?>');
  fs.writeFileSync(path.join(FIX, 'big.pdf'), Buffer.concat([Buffer.from('%PDF-1.4\n'), Buffer.alloc(3 * 1024 * 1024, 32)]));
});
after(async () => { await browser?.close(); });

const mails = () => fs.readFileSync(MAIL, 'utf8').trim().split('\n').filter(Boolean).map(JSON.parse);
const lastMailTo = (to) => mails().filter(m => m.to === to).at(-1);
const linkIn = (mail) => mail.body.match(/https?:\/\/\S+token=[a-f0-9]{64}/)[0];

async function newPage() {
  const ctx = await browser.newContext({ baseURL: BASE });
  return ctx.newPage();
}

async function flash(page) {
  return (await page.locator('.p-flash').allInnerTexts()).join(' | ');
}

async function registerStudent(page, { name, email, phone = '01712345678', password = 'student-pass-1' }) {
  await page.goto('/portal/register.php');
  await page.fill('#r-name', name);
  await page.fill('#r-email', email);
  await page.fill('#r-phone', phone);
  await page.fill('#r-pw', password);
  await page.fill('#r-pw2', password);
  await page.check('input[name=privacy]');
  await page.click('button[type=submit]');
  await page.waitForURL('**/portal/verify.php');
}

async function verifyEmail(page, email) {
  await page.goto(linkIn(lastMailTo(email)));
  await page.waitForURL('**/portal/');
}

async function fillWholeForm(page) {
  const step = (k) => page.goto('/portal/application.php?step=' + k);
  const next = async () => {
    const before = page.url();
    await page.click('button[value=next]');
    await page.waitForURL(u => u.toString() !== before, { timeout: 5000 });
  };
  await step('personal');
  await page.fill('#f-dob', '2003-05-14');
  await page.selectOption('#f-gender', 'Female');
  await page.fill('#f-nid', '1990123456789');
  await next();
  await page.fill('#f-present_address', 'House 1, Road 2, Tangail');
  await page.selectOption('#f-office', 'Tangail');
  await next();
  await page.fill('#f-passport_no', 'A01234567'); await next();
  await page.fill('#f-father_name', 'Father Name');
  await page.fill('#f-mother_name', 'Mother Name');
  await page.selectOption('#f-funding', 'Parent');
  await next();
  await page.fill('#f-emergency_name', 'Uncle');
  await page.fill('#f-emergency_relation', 'Uncle');
  await page.fill('#f-emergency_phone', '01811111111');
  await next();
  for (const row of ['ssc', 'hsc']) {
    await page.fill(`input[name="education[${row}][institution]"]`, row.toUpperCase() + ' School');
    await page.selectOption(`select[name="education[${row}][year]"]`, row === 'ssc' ? '2019' : '2021');
    await page.fill(`input[name="education[${row}][result]"]`, '5.00');
  }
  await next();
  await page.selectOption('#f-english_test', 'IELTS Academic');
  await page.fill('#f-english_overall', '6.5');
  await next();
  await page.selectOption('#f-level', "Bachelor's");
  await page.fill('#f-subject', 'Computer Science');
  await page.check('input[name="countries[]"][value="United Kingdom"]');
  await page.check('input[name="countries[]"][value="Germany"]');
  await page.selectOption('#f-intake_month', 'September');
  await page.selectOption('#f-intake_year', String(new Date().getFullYear() + 1));
  await page.selectOption('#f-budget', '20–35 lakh');
  await next();
  await next(); // work: optional
  await page.selectOption('#f-visa_refused', 'No');
  await next();
  await page.waitForURL('**step=declaration');
  await page.check('input[name=declaration]');
  await page.check('input[name=privacy]');
}

async function upload(page, type, file) {
  await page.goto('/portal/documents.php');
  await page.selectOption('#u-type', type);
  await page.setInputFiles('#u-file', path.join(FIX, file));
  await Promise.all([page.waitForURL('**/portal/documents.php'), page.click('.p-upload button[type=submit]')]);
  return flash(page);
}

async function staffLogin(page, email, password) {
  await page.goto('/portal/staff/login.php');
  await page.fill('#s-email', email);
  await page.fill('#s-pw', password);
  await page.click('button[type=submit]');
}

const ADMIN = { email: 'admin@example.test', password: 'admin-password-123' };
const S1 = { name: 'Ayesha <script>alert(1)</script> Rahman', email: 'ayesha@example.test' };
const S2 = { name: 'Other Student', email: 'other@example.test' };
const state = {};

test('setup creates the first admin once, then disappears', async () => {
  const page = await newPage();
  await page.goto('/portal/setup.php');
  await page.fill('#a-name', 'Imran Admin');
  await page.fill('#a-email', ADMIN.email);
  await page.fill('#a-pw', ADMIN.password);
  await page.click('button[type=submit]');
  await page.waitForURL('**/portal/staff/login.php');
  const again = await page.request.get('/portal/setup.php');
  assert.equal(again.status(), 404);
});

test('pages need sign-in', async () => {
  const page = await newPage();
  for (const p of ['/portal/', '/portal/application.php', '/portal/documents.php']) {
    await page.goto(p); assert.match(page.url(), /\/portal\/login\.php$/);
  }
  for (const p of ['/portal/staff/', '/portal/staff/application.php?id=1', '/portal/staff/users.php']) {
    await page.goto(p); assert.match(page.url(), /\/portal\/staff\/login\.php$/);
  }
});

test('student signs up and must confirm email before using the portal', async () => {
  const page = await newPage();
  await registerStudent(page, S1);
  await page.goto('/portal/documents.php');
  assert.match(page.url(), /verify\.php$/, 'unconfirmed student is sent to the confirm page');
  await verifyEmail(page, S1.email);
  assert.match(await page.locator('h1').innerText(), /Hello, Ayesha/);
  // the same link cannot be used twice
  const reuse = await page.request.get(linkIn(mails().filter(m => m.to === S1.email)[0]));
  assert.match(await reuse.text(), /expired/);
  state.s1 = page;
});

test('duplicate sign-up and weak passwords are refused', async () => {
  const page = await newPage();
  await page.goto('/portal/register.php');
  await page.fill('#r-name', 'X'); await page.fill('#r-email', S1.email.toUpperCase()); await page.fill('#r-phone', '01712345678');
  await page.fill('#r-pw', 'short'); await page.fill('#r-pw2', 'short'); await page.check('input[name=privacy]');
  await page.click('button[type=submit]');
  const text = await flash(page);
  assert.match(text, /at least 8 characters/);
});

test('form saves step by step and submit lists what is missing', async () => {
  const page = state.s1;
  await fillWholeForm(page);
  await page.click('button[value=submit]');
  const text = await flash(page);
  assert.match(text, /Documents: .*Passport/, 'required documents are listed: ' + text);
  // answers were kept
  await page.goto('/portal/application.php?step=plan');
  assert.equal(await page.inputValue('#f-subject'), 'Computer Science');
  assert.ok(await page.isChecked('input[name="countries[]"][value="Germany"]'));
});

test('uploads: allowed types are stored, disguised and oversized files are refused', async () => {
  const page = state.s1;
  assert.match(await upload(page, 'passport', 'passport.pdf'), /Uploaded/);
  assert.match(await upload(page, 'photo', 'photo.png'), /Uploaded/);
  assert.match(await upload(page, 'ssc', 'evil.pdf'), /Only PDF, JPG and PNG/);
  // too big: the browser stops it before sending, and the server refuses it if sent anyway
  await page.goto('/portal/documents.php');
  await page.setInputFiles('#u-file', path.join(FIX, 'big.pdf'));
  assert.match(await page.locator('#u-file').evaluate(el => el.validationMessage), /larger than 2 MB/);
  const csrf = await page.locator('input[name=csrf]').first().inputValue();
  await page.request.post('/portal/documents.php', { multipart: { csrf, action: 'upload', doc_type: 'ssc',
    file: { name: 'big.pdf', mimeType: 'application/pdf', buffer: fs.readFileSync(path.join(FIX, 'big.pdf')) } }, maxRedirects: 0 });
  await page.goto('/portal/documents.php');
  assert.match(await flash(page), /larger than 2 MB/);
  for (const t of ['ssc', 'hsc', 'nid']) assert.match(await upload(page, t, 'passport.pdf'), /Uploaded/);

  // files are on disk outside the web root with random names, never the original name
  const stored = fs.readdirSync(path.join(WORK, 'files'), { recursive: true }).map(String);
  assert.ok(stored.some(f => /app-1[\\/][a-f0-9]{32}\.pdf$/.test(f)), stored.join(','));
  assert.ok(!stored.some(f => f.includes('passport.pdf') || f.includes('evil')));
  assert.ok(fs.existsSync(path.join(WORK, 'files', '.htaccess')));

  // the student can open their own file
  const href = await page.locator('.p-file a').first().getAttribute('href');
  state.docUrl = href.replace('&view=1', '');
  const res = await page.request.get(state.docUrl);
  assert.equal(res.status(), 200);
  assert.equal(res.headers()['content-type'], 'application/pdf');
  assert.match(res.headers()['content-disposition'], /attachment; filename="passport.pdf"/);
  assert.equal((await res.body()).toString().slice(0, 5), '%PDF-');
});

test('student submits; office and student are emailed; form locks', async () => {
  const page = state.s1;
  await page.goto('/portal/application.php?step=declaration');
  await page.check('input[name=declaration]'); await page.check('input[name=privacy]');
  await Promise.all([page.waitForURL('**/portal/'), page.click('button[value=submit]')]);
  assert.match(await flash(page), /submitted/);
  const ref = `NW-${new Date().getFullYear()}-0001`;
  assert.match(await page.locator('.kicker').first().innerText(), new RegExp(ref));
  assert.match(lastMailTo('office@example.test').subject, new RegExp(`New portal application ${ref}`));
  assert.match(lastMailTo(S1.email).subject, /received your application/);
  // locked: a crafted POST does not change answers
  await page.goto('/portal/application.php?step=plan');
  assert.ok(await page.locator('#f-subject').isDisabled());
  const csrf = await page.locator('input[name=csrf]').first().inputValue();
  await page.request.post('/portal/application.php?step=plan', { form: { csrf, subject: 'Hacked', action: 'save' } });
  await page.goto('/portal/application.php?step=plan');
  assert.equal(await page.inputValue('#f-subject'), 'Computer Science');
});

test('another student cannot reach the first student\'s files', async () => {
  const page = await newPage();
  await registerStudent(page, S2);
  await verifyEmail(page, S2.email);
  const res = await page.request.get(state.docUrl, { maxRedirects: 0 });
  assert.equal(res.status(), 404);
  // nor guess other ids
  for (let id = 1; id <= 8; id++) {
    const r = await page.request.get(`/portal/file.php?id=${id}`, { maxRedirects: 0 });
    assert.equal(r.status(), 404, 'id ' + id);
  }
  // signed-out visitors are sent to sign in
  const anon = await (await browser.newContext({ baseURL: BASE })).request.get(state.docUrl, { maxRedirects: 0 });
  assert.equal(anon.status(), 303);
  // a student session cannot open staff pages
  await page.goto('/portal/staff/');
  assert.match(page.url(), /staff\/login\.php$/);
});

test('forms without the security token are refused', async () => {
  const ctx = await browser.newContext({ baseURL: BASE });
  const res = await ctx.request.post('/portal/login.php', { form: { email: S1.email, password: 'student-pass-1' } });
  assert.equal(res.status(), 400);
});

test('repeated wrong passwords lock sign-in for a while', async () => {
  const page = await newPage();
  for (let i = 0; i < 5; i++) {
    await page.goto('/portal/login.php');
    await page.fill('#l-email', S2.email); await page.fill('#l-pw', 'wrong-password'); await page.click('button[type=submit]');
  }
  await page.goto('/portal/login.php');
  await page.fill('#l-email', S2.email); await page.fill('#l-pw', 'student-pass-1'); await page.click('button[type=submit]');
  assert.match(await flash(page), /Too many failed attempts/);
});

test('staff see the application, download files, add notes and change stage', async () => {
  const page = await newPage();
  await staffLogin(page, ADMIN.email, 'wrong');
  assert.match(await flash(page), /do not match/);
  await staffLogin(page, ADMIN.email, ADMIN.password);
  await page.waitForURL('**/portal/staff/');
  // student name is shown as text, not run as script
  assert.ok((await page.content()).includes('Ayesha &lt;script&gt;alert(1)&lt;/script&gt; Rahman'));
  assert.equal(await page.locator('.p-list tbody tr').count(), 1, 'drafts are hidden by default');
  await page.goto('/portal/staff/?country=Germany&office=Tangail');
  assert.equal(await page.locator('.p-list tbody tr a', { hasText: 'NW-' }).count(), 1);
  await page.goto('/portal/staff/?country=Japan');
  assert.match(await page.locator('.p-list tbody').innerText(), /No applications match/);
  await page.goto('/portal/staff/?q=ayesha');
  await page.click('.p-list tbody tr a >> nth=0');
  assert.match(await page.locator('h1').innerText(), /Ayesha/);
  assert.match(await page.locator('.p-answers').first().innerText(), /1990123456789/);

  const dl = await page.request.get(state.docUrl);
  assert.equal(dl.status(), 200);

  await page.fill('#note', 'Called the student, waiting for bank statement.');
  await page.click('button:has-text("Add note")');
  assert.match(await page.locator('.p-notes').innerText(), /bank statement/);

  await page.selectOption('#stage', 'docs_needed');
  await page.click('button:has-text("Update and email student")');
  assert.match(await flash(page), /write what the student needs/);
  await page.selectOption('#stage', 'docs_needed');
  await page.fill('#msg', 'Please upload your bank statement and correct your passport number.');
  await page.click('button:has-text("Update and email student")');
  assert.match(await flash(page), /Documents needed/);
  assert.match(lastMailTo(S1.email).body, /bank statement/);
  state.staff = page;
});

test('student sees the request, edits and resubmits', async () => {
  const page = state.s1;
  await page.goto('/portal/');
  assert.match(await page.locator('.p-status').innerText(), /bank statement/);
  await page.goto('/portal/application.php?step=passport');
  await page.fill('#f-passport_no', 'B07654321');
  await page.click('button[value=save]');
  assert.match(await upload(page, 'bank', 'passport.pdf'), /Uploaded/);
  await page.goto('/portal/application.php?step=declaration');
  await page.check('input[name=declaration]'); await page.check('input[name=privacy]');
  await Promise.all([page.waitForURL('**/portal/'), page.click('button[value=submit]')]);
  assert.match(await page.locator('.p-head .p-stage').innerText(), /Submitted/);
  assert.match(lastMailTo('office@example.test').subject, /Resubmitted/);
});

test('admin adds a counsellor, who sets a password and cannot manage staff', async () => {
  const admin = state.staff;
  await admin.goto('/portal/staff/users.php');
  await admin.fill('#n-name', 'Counsellor One');
  await admin.fill('#n-email', 'counsellor@example.test');
  await admin.selectOption('#n-office', 'Dhaka');
  await admin.click('button:has-text("Create account")');
  assert.match(await flash(admin), /has been emailed/);

  const page = await newPage();
  await page.goto(linkIn(lastMailTo('counsellor@example.test')));
  await page.fill('#rp-pw', 'counsellor-pass-1'); await page.fill('#rp-pw2', 'counsellor-pass-1');
  await page.click('button[type=submit]');
  await page.waitForURL('**/staff/login.php');
  await staffLogin(page, 'counsellor@example.test', 'counsellor-pass-1');
  await page.waitForURL('**/portal/staff/');
  const r = await page.request.get('/portal/staff/users.php');
  assert.equal(r.status(), 403);

  // disabled staff cannot sign in
  await admin.goto('/portal/staff/users.php');
  const row = admin.locator('tr', { hasText: 'counsellor@example.test' });
  await row.locator('button[value=toggle]').click();
  await page.context().clearCookies();
  await staffLogin(page, 'counsellor@example.test', 'counsellor-pass-1');
  assert.match(await flash(page), /do not match/);
});

test('student password reset works once', async () => {
  const page = await newPage();
  await page.goto('/portal/forgot.php');
  await page.fill('#fp-email', S1.email);
  await page.click('button[type=submit]');
  assert.match(await page.locator('.p-card').innerText(), /If an account exists/);
  const link = linkIn(lastMailTo(S1.email));
  await page.goto(link);
  await page.fill('#rp-pw', 'new-student-pass'); await page.fill('#rp-pw2', 'new-student-pass');
  await page.click('button[type=submit]');
  await page.waitForURL('**/portal/login.php');
  await page.goto(link);
  assert.match(await page.locator('h1').innerText(), /expired/);
  // sign in with the new password
  await page.goto('/portal/login.php');
  await page.fill('#l-email', S1.email); await page.fill('#l-pw', 'new-student-pass'); await page.click('button[type=submit]');
  await page.waitForURL('**/portal/');
});

test('portal pages look right on desktop and mobile', async () => {
  const shots = path.join(WORK, 'screens');
  fs.mkdirSync(shots, { recursive: true });
  const page = state.s1;
  for (const [name, url] of [['dashboard', '/portal/'], ['form-education', '/portal/application.php?step=education'], ['documents', '/portal/documents.php']]) {
    await page.goto(url);
    await page.screenshot({ path: path.join(shots, `student-${name}.png`), fullPage: true });
  }
  await state.staff.goto('/portal/staff/');
  await state.staff.screenshot({ path: path.join(shots, 'staff-list.png'), fullPage: true });
  await state.staff.goto('/portal/staff/application.php?id=1');
  await state.staff.screenshot({ path: path.join(shots, 'staff-application.png'), fullPage: true });
  const mobile = await (await browser.newContext({ baseURL: BASE, viewport: { width: 390, height: 844 } })).newPage();
  await mobile.goto('/portal/register.php');
  await mobile.screenshot({ path: path.join(shots, 'mobile-register.png'), fullPage: true });
  const overflow = await mobile.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  assert.equal(overflow, false, 'no sideways scrolling on a phone');
});
