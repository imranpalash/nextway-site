# Nextway Education Consultancy — website

Plain HTML, CSS and JavaScript. No framework, no build step, no dependencies.
The only server-side file is `contact.php` (sends the contact form to info@nextwayedu.com).

## Structure

```
index.html                  Home
study-abroad/               Service pages (one folder each, each with index.html)
university-admission/
visa-assistance/
ielts/
spoken-english/
ticket-and-travel/
team/  contact/  privacy/  legal-notice/
404.html  contact.php  .htaccess  robots.txt  sitemap.xml
portal/                     Student portal (PHP + MySQL), see "Student portal" below
tests/portal/               Automated tests for the portal (not deployed)
assets/css/style.css        All styling (design tokens at the top)
assets/js/main.js           Menu, open/closed badge, animations, form
assets/img/ team/ flags/ fonts/
.cpanel.yml                 Tells cPanel how to copy the site into public_html
```

## Things you will edit most often

| Change | Where |
|---|---|
| Phone, address, hours | Search all `*.html` for `1607 645595`, `Choto Kalibari`, `10 am` |
| Open/closed badge hours | `status()` in `assets/js/main.js` |
| Colours | `:root` variables at the top of `assets/css/style.css` |
| Testimonials | `index.html`, section "Student stories" |
| Countries | `index.html` (flag chips). Flag SVGs live in `assets/flags/` |
| Real testimonials / photos | Replace text, drop images in `assets/img/` |

## Deploying to Namecheap (cPanel Git Version Control)

1. **Back up first.** In cPanel File Manager, zip the current `public_html` and download it.
2. **Push this folder to GitHub** (a new repository; the files in this folder are the repository root).
3. In cPanel open **Git™ Version Control → Create**.
   - Clone URL: your GitHub repository URL (a public repo works with HTTPS; for a private repo add the cPanel SSH key as a GitHub *deploy key* and use the `git@github.com:...` URL).
   - Repository path: `/home/<cpanel-user>/repositories/nextway-site` (anything outside `public_html`).
   - Click **Create**.
4. Click **Manage → Deploy HEAD Commit**. cPanel runs `.cpanel.yml`, which copies the site into `public_html`.
5. Open https://nextwayedu.com and check every page, then send a test message through the contact form.
6. After you are happy, remove the old SiteJet leftovers from `public_html`: `api.php`, `webcard/`, `css/custom.*.css`, `js/custom.*.js`, `bundles/`, `g/`, `images/`, `blog-single-page-layout/`, `jobs-1-item/`, `team-item/`, `index.html.bak`. Keep `.well-known/`.

### Updating the site later
Edit files, commit, push to GitHub, then in cPanel: **Manage → Update from Remote**, then **Deploy HEAD Commit**.

### No Git on your plan?
Zip the contents of this folder (not the folder itself), upload the zip to `public_html` with File Manager and click **Extract**.

## Contact form notes
- `contact.php` uses PHP `mail()`. Messages are sent *from* `no-reply@nextwayedu.com` and *to* `info@nextwayedu.com` (change both at the top of the file).
- Spam protection: hidden honeypot field + one message per IP per minute. There is no CAPTCHA.
- If messages do not arrive, check the spam folder and that the domain's SPF record includes your host.

## Student portal

`/portal/` lets students create an account, fill in the study abroad application form, upload their
documents, message their counsellor and follow their application's progress. Counsellors sign in at
`/portal/staff/` to see every application, approve documents or ask for a new copy, download everything as one
ZIP, message the student, add internal notes, assign a counsellor and move applications through their stages
(each change emails the student). Admins also get **Staff** (accounts), **Activity** (who viewed or downloaded
what) and **Retention** (delete files of long-closed applications). The application list exports to Excel (CSV).

Files are stored on the hosting disk in a private folder **outside `public_html`**, so they have no web
address. They can only be opened through `portal/file.php`, which checks that the person is signed in and
allowed to see that file.

| What | Where |
|---|---|
| Form questions, countries, offices, stages, document checklist | `portal/lib/form_schema.php` |
| Upload limits, email addresses, sign-in lock-out, staff sign-in code, retention period | `/home/<cpanel-user>/nextway_portal_config.php` (copy of `portal/config.sample.php`) |
| Database tables | `portal/sql/schema.mysql.sql` |
| Look | `portal/portal.css` (on top of the site's `style.css`) |

### Setting up the portal (once, about 20 minutes)

1. **Database.** cPanel → **MySQL Databases**: create a database (e.g. `cpaneluser_portal`), create a user with a
   strong password, and add the user to the database with **All privileges**.
2. **Tables.** cPanel → **phpMyAdmin** → select the new database → **Import** → choose `portal/sql/schema.mysql.sql` → **Go**.
3. **Upload folder.** cPanel → **File Manager** → in your home folder (the one that *contains* `public_html`), create a
   folder called `nextway_portal_files`.
4. **Settings file.** In the same home folder, create `nextway_portal_config.php`. Copy the contents of
   `portal/config.sample.php` into it and fill in `db_dsn`, `db_user`, `db_pass` and `storage_dir`
   (replace `CPANELUSER` with your cPanel username). This file holds the database password: never put it in GitHub.
5. **PHP version.** cPanel → **MultiPHP Manager**: PHP 8.1 or newer for the domain. The upload size is set in
   `portal/.user.ini` (12 MB); if uploads over 2 MB fail, set `upload_max_filesize = 12M` and `post_max_size = 14M`
   in cPanel → **MultiPHP INI Editor**.
6. **Deploy** as usual (Update from Remote → Deploy HEAD Commit).
7. Open **https://nextwayedu.com/portal/setup.php** and create the admin account. This page works only once.
8. Sign in at `/portal/staff/`, open **Staff accounts** and add each counsellor. They get an email to choose a password.
9. Test it: create a student account at `/portal/register.php` with your own email, upload a file, submit, and check
   that the office email arrives at `info@nextwayedu.com`.

### Looking after it
- **Backups:** the database and `nextway_portal_files` are inside your cPanel account, so cPanel backups include them.
  Download a full backup regularly.
- **Disk space:** each student uses roughly 20–50 MB. Check usage in cPanel's sidebar.
- **Forgotten staff password:** an admin clicks **Send reset link** on Staff accounts.
- **Old applications:** the privacy policy promises to delete documents within 12 months after an application is
  **Closed**. Once a month, open **Retention** in the staff area and delete what is listed, or let it run by itself:
  cPanel → **Cron Jobs** → Once Per Month →
  `/usr/local/bin/php /home/<cpanel-user>/public_html/portal/cron/retention.php`
  (check the PHP path in cPanel's Cron Jobs page).
- **Extra sign-in step for staff:** set `'staff_login_code' => true` in the settings file to email staff a 6-digit
  code after their password. Turn it on only once you have seen portal emails arrive reliably, or staff could be
  locked out.
- **ZIP downloads** need PHP's `zip` extension (cPanel → **Select PHP Version** → Extensions), which is usually on.

### Emails not arriving
The portal sends email with PHP `mail()` from `from_email` (default `no-reply@nextwayedu.com`). If emails don't arrive:
1. Check the spam / promotions folder.
2. Admin → **Test email** sends a test and says whether the server accepted it.
3. cPanel → **Track Delivery**: search the recipient address to see whether the email was delivered, deferred or rejected, and why.
4. cPanel → **Email Accounts**: create the `no-reply@nextwayedu.com` mailbox, so the sender address really exists.
5. cPanel → **Email Deliverability**: `nextwayedu.com` should show SPF and DKIM as valid. If it shows problems and your DNS is managed in cPanel/Namecheap, click **Repair**. If your email is hosted elsewhere (Namecheap Private Email, Google Workspace…), add the record cPanel suggests to your existing SPF record instead of replacing it.

### Running the portal tests
Needs PHP 8 (with `pdo_sqlite`, `fileinfo`, `gd`), Node 18+ and Playwright with Chromium:
```
bash tests/portal/run.sh
```
It starts PHP's built-in server with a throwaway SQLite database and walks through sign-up, the form, uploads,
staff review and the security checks in a real browser. To run against MySQL/MariaDB instead, set
`PORTAL_TEST_MYSQL_DSN`, `PORTAL_TEST_MYSQL_USER` and `PORTAL_TEST_MYSQL_PASS` to an empty test database.
After changing `schema.mysql.sql`, run `python3 tests/portal/make-sqlite-schema.py`.

## Local preview
```
python -m http.server 8080
```
then open http://localhost:8080 (the form does not send locally because PHP is not running).
To try the portal locally, use the test setup instead: `bash tests/portal/run.sh` shows how it starts the server.
