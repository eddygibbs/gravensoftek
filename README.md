# Gravensoft Tech: website, admin and Academy

Private repository. This is the company website, its admin console and
**Gravensoft Academy**, a cohort-based learning platform with a learner
portal and an instructor studio. Plain PHP 8.4 and MySQL: no framework, no
Composer, no build step.

**Contents**

1. [Set up locally](#1-set-up-locally)
2. [Who uses what](#2-who-uses-what)
3. [Admin guide](#3-admin-guide)
4. [Instructor guide](#4-instructor-guide)
5. [Learner guide](#5-learner-guide)
6. [The public website](#6-the-public-website)
7. [Going live](#7-going-live)
8. [Code map](#8-code-map)
9. [Security](#9-security)
10. [Tests](#10-tests)

---

## 1. Set up locally

**You need:** PHP 8.4.28 or newer (`pdo_mysql`, `gd`, `mbstring`,
`fileinfo`, `intl`, `openssl`), MySQL 8 or MariaDB 10.5+, and Apache with
`mod_rewrite` and `mod_headers` (WAMP works as is).

```bash
# 1. Put the folder in the web root, e.g. C:\wamp64\www\gravensoft
# 2. Create the database and the site content
mysql -u root -p --default-character-set=utf8mb4 < database.sql
# 3. Apply every migration (Academy schema, courses, intakes, later changes)
php migrations/migrate.php
```

Open `http://localhost/gravensoft/`. Run `php migrations/migrate.php`
again after every `git pull`; applied migrations are recorded and never
run twice. No shell? Sign in to the admin and open **Academy > Overview**,
which offers to run pending migrations.

Database credentials for a server go in `includes/config.local.php`
(git-ignored):

```php
<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gravensoft');
define('DB_USER', 'gravensoft_app');
define('DB_PASS', 'a-long-random-password');
define('APP_DEBUG', false);
```

On Windows/WAMP, PHP is not on the PATH: use
`C:\wamp64\bin\php\php8.4.28\php.exe migrations/migrate.php`.

---

## 2. Who uses what

There are three kinds of account. Each sees only its own area.

| Role | Signs in at | Can do | Test login |
|---|---|---|---|
| **Admin** | `/admin/` | Everything: website content, payments, course approvals, instructors, learners, settings | `admin@gravensoft.tech` / `Gravensoft@2026` |
| **Instructor** | `/learn/` (lands in the studio) | Build and run their own courses: content, intakes, live sessions, grading, learners, questions, announcements | `benard@gravensoft.tech`, `gibson@gravensoft.tech`, `imran@gravensoft.tech` / `Teach@Gravensoft26` |
| **Learner** | `/learn/` | Browse, enrol and pay, learn, submit work, join studios, get certificates | `student@gravensoft.tech` / `Learn@Gravensoft26` (Amina, mid-course) and `sarah.nambi@gravensoft.tech` / `Sarah@Academy26` (has certificates) |

Rules worth knowing:

- **Instructor accounts are created by an admin only** (Admin > Academy >
  Instructors). They are teaching-only: an instructor cannot enrol in
  courses and never sees the learner dashboard, catalogue or billing.
- **Learners register themselves** at `/learn/register`. A learner account
  can never become an instructor account; someone who wants to teach uses
  the public **Teach** page, which sends an enquiry to the admin.
- Admin and learner sign-ins are separate: signing out of one does not sign
  you out of the other. Learners are signed out after two idle hours.

### Test accounts (local and staging only)

These exist only in a local or staging database built from `database.sql`
and the migrations. They are **not** used on the live server.

| Area | Name | Email | Password | Notes |
|---|---|---|---|---|
| Admin console `/admin/` | Gravensoft Administrator | `admin@gravensoft.tech` | `Gravensoft@2026` | Full admin |
| Admin console `/admin/` | Operations Admin | `ops@gravensoft.tech` | `Ops@Gravensoft26` | Full admin (created with `tools/create_admin.php`) |
| Instructor studio `/learn/` | Benard | `benard@gravensoft.tech` | `Teach@Gravensoft26` | AI and web courses; has work to grade |
| Instructor studio `/learn/` | Gibson | `gibson@gravensoft.tech` | `Teach@Gravensoft26` | Robotics and IoT courses |
| Instructor studio `/learn/` | Imran | `imran@gravensoft.tech` | `Teach@Gravensoft26` | React and mobile courses |
| Learner portal `/learn/` | Amina Nakato | `student@gravensoft.tech` | `Learn@Gravensoft26` | Part-way through Full-Stack, with a receipt and an answered question |
| Learner portal `/learn/` | Sarah Nambi | `sarah.nambi@gravensoft.tech` | `Sarah@Academy26` | Completed courses with certificates; a payment awaiting approval |

Create or reset any admin account from the command line (the `tools/`
folder is blocked over the web):

```bash
php tools/create_admin.php "Full Name" name@example.com 'A-long-password' admin
```

`php tests/sample_student.php --remove` deletes the Sarah sample account;
`php tests/sample_student.php` recreates it.

---

## 3. Admin guide

Sign in at `/admin/`. The **Dashboard** opens with a *Needs attention*
strip: payments to confirm, courses waiting for review, unread enquiries,
showcase requests and drafts. Click any item to go straight to it.

### Everyday Academy work

**Confirm payments** (Academy > Payments). There is no card gateway.
Learners pay by MTN MoMo, Airtel Money or bank and enter the transaction
reference (with an optional screenshot). Their seat is held while you
check.

1. Open **Awaiting**. Check each reference against the MoMo, Airtel or
   bank statement.
2. **Approve**: the course unlocks immediately, a numbered receipt
   (`GSA-YYYY-NNNNN`) is issued and the learner is notified.
3. **Reject** with a reason if it does not match: the learner can resubmit.
4. Cash or bank payments received in person: use *Record a cash or bank
   payment* at the bottom of the page.

**Review courses** (Academy > Courses). Instructors submit courses for
review. Open one, read it, then **Publish** (it goes live and its intakes
are scheduled) or send it back with a note the instructor will see.

**Create an instructor** (Academy > Instructors).

1. Fill in name, email (must not be used by any learner account), phone,
   headline and the areas they teach.
2. Click **Create instructor account**. A one-time *set your password* link
   appears (valid 24 hours, shown once; also emailed when mail is on).
3. Send the link to the instructor on a channel you trust (WhatsApp, in
   person). They choose a password and sign in at `/learn/`.

To stop an instructor, open their account and **Disable** it. Their courses
stay as they are.

**Learners** (Academy > Learners). Search by name, email or phone. On a
learner's page you can grant access to a course (scholarship, free,
complimentary), cancel an enrolment, issue a password reset link or
disable the account.

**Other Academy pages**

| Page | Use it to |
|---|---|
| Enrolments | See every enrolment and its status |
| Coupons | Create percentage or fixed UGX discount codes, optionally per course, with limits and dates |
| Showcase | Approve learner capstones for the public Showcase (instructors can also approve their own learners') |
| Announcements | Post Academy-wide notices to learners |
| Categories | Course subjects used for filters and colours |
| Audit log | Who approved, rejected, granted, reset or changed what, and when |

### Website content

| Section | Controls |
|---|---|
| Insights | Articles on `/blog`. Drafts stay hidden; a future date holds one back. |
| Projects | `/projects` and each project page. |
| Services | `/services`, the Solutions menu and the footer. |
| Team | `/team` and the About page team cards. Monogram tiles show until a photo is uploaded. |
| Messages | Contact form enquiries **and teaching enquiries** from the Teach page (type *Teaching enquiry*). |
| Site settings | Company details, contact, social links, homepage, footer, SEO, email, **WhatsApp** (number, greeting, reply time) and **Academy payments** (MoMo/Airtel numbers, bank details, checkout note, seat hold hours, support contacts). |

Every change publishes the moment you save.

---

## 4. Instructor guide

Sign in at `/learn/`. You land in the **Studio**: a greeting, your next live
studio (with a button to start it or add its meeting link), four figures
(work to grade, open questions, learners, average progress), your courses
and previews of the grading queue and questions. On a phone, use the tab bar
at the bottom (Studio, Courses, Grading, Learners, More).

### Build a course

**My courses > New course** opens the builder. Work through the steps in
order:

1. **Details**: title, one-line promise, category, level, length, weekly
   hours, tools, summary, outcomes and cover.
2. **The Path**: modules, then lessons (reading, video from YouTube, Vimeo
   or an upload, downloads) and assignments with rubrics. Mark one
   assignment as the **capstone**. Tick *free preview* on a lesson to let
   visitors read it without an account.
3. **Intakes and studios**: set the weekly live studio slot and whether
   intakes are scheduled automatically (two are always kept ahead), or add
   an intake by date.
4. **Pricing**: free, one-off (with optional early-bird price and
   instalments) or monthly subscription.
5. **Review and submit**: fix anything flagged, then submit. An admin
   reviews and publishes it; notes come back to you on the course card.

Published courses can be edited at any time; learners see changes when you
save.

### Run live studios

Studios happen on **your own** Google Meet, Zoom or Teams link.

1. Open **Live sessions**. The *Intake links* panel lists each intake with
   learners or starting within six weeks.
2. Paste a **recurring meeting link** for each intake. Every studio of that
   intake uses it. A different link for one session goes under that
   session's *Links for this session*.
3. Optionally paste the intake's **WhatsApp group invite**
   (`https://chat.whatsapp.com/...`). Enrolled learners get a *Join the
   group* card on their course page and a notification.
4. Learners see *Join on Google Meet* (or Zoom, Teams) 10 minutes before
   the start; joining records their attendance. Open the meeting a few
   minutes early to let them in. You get a reminder the day before if a
   studio still has no link.
5. Afterwards, attach the **recording** and **slides** links to the
   session. Learners are notified.

Use *Schedule an extra session* for office hours or catch-ups.

### Grade, follow up, communicate

- **Grading**: oldest first, with a colour showing how long each has waited
  (green under a day, amber under three, red after). Open a submission,
  score it against the rubric, write feedback, and pass it or ask for a
  revision. The **Showcase** tab holds capstones learners want to publish.
- **Learners**: pick a course and intake to see progress bars, last
  activity and an *At risk* flag for anyone falling behind.
- **Questions**: questions learners asked on lessons. Answer on the lesson
  page and pin the best answer.
- **Announcements**: message a whole course or one intake; learners are
  notified.
- **Profile**: your name, photo, headline and bio as learners and the public
  pages show them.

---

## 5. Learner guide

1. **Find a course**: browse `/academy` or *Explore courses* in the portal.
   Each course page shows The Path (modules as a line of stops), the weekly
   studio time, intakes with seats left, the price and free preview lessons.
2. **Register** at `/learn/register`, then choose an intake and a payment
   plan. Free courses unlock straight away.
3. **Pay**: checkout shows the MoMo, Airtel and bank details. Send the money,
   enter the transaction ID (and a screenshot if you like). Your seat is held
   while the Academy team confirms; you are notified when the course
   unlocks.
4. **Learn**: the **Dashboard** shows what to do next, your weekly goal,
   streak, upcoming studios and work due. Open a course to follow The Path:
   lessons, then assignments, ending with the capstone. Ask questions on any
   lesson.
5. **Live studios**: on *Live sessions*, add each studio to your calendar.
   The Join button appears 10 minutes before the start and opens the meeting.
   Recordings and slides appear on the session page afterwards.
6. **WhatsApp group**: when your instructor adds one, a *Join the group*
   card appears on your course page.
7. **Assignments**: submit files or links before the due date. You get
   written feedback, and a revision request means you can resubmit.
8. **Certificate**: finish every lesson and pass every assignment, including
   the capstone. Your certificate has a code and QR that anyone can check at
   `/verify`. *Print or save as PDF* gives a one-page landscape A4. You can
   also ask to publish your capstone to the Showcase and turn on a public
   portfolio (Profile).
9. **Billing**: plans, instalments, renewals and a receipt for every
   payment (also verifiable).

On a phone the portal works like an app: a tab bar at the bottom and *Add
to Home Screen* to install it.

---

## 6. The public website

Pages: Home, About, Services, Projects, Team, Insights, Contact, Academy
(catalogue, course pages, Showcase, certificate verification), Teach,
and the Privacy, Terms and Refund policies (linked in the footer).

- **WhatsApp chat**: a floating button on every public page opens a chat
  panel with a greeting and quick replies (on a course page it offers to ask
  about that course). Sending opens WhatsApp with the message filled in;
  nothing is stored on the site. Number, greeting and reply time are in
  Site settings.
- **Teach** page: explains how instructors are chosen and takes an enquiry
  (no account is created).
- **Dark mode**: follows the device, with a sun/moon switch in the menu.
- **For search engines and AI assistants**: canonical URLs, Open Graph,
  structured data (Organization with the Academy, WebSite, BreadcrumbList,
  FAQ, Course with each intake), a generated `sitemap.xml` and `llms.txt`
  (a plain summary of services, courses with prices and next intakes,
  projects and articles). `robots.txt` welcomes AI crawlers to public pages
  and keeps everyone out of `admin/` and `learn/`.

---

## 7. Going live

- [ ] Set **Site settings > Public site URL** to the real domain. Canonical
      links, certificate and receipt QR codes, reset links and `llms.txt`
      use it (on a test tunnel such as ngrok, QR codes still point at the
      configured URL).
- [ ] Replace the example contact phone `+256 700 000 000` and the Academy
      payment details with real ones. The WhatsApp number is already set to
      `+256 772 375 905` (migration 012); change it in Site settings if needed.
- [ ] Change the admin password; disable or delete the test learner and
      instructor accounts, or set real passwords.
- [ ] Serve over **HTTPS** (secure cookies, HSTS and the installable app
      depend on it).
- [ ] Turn on email (`mail_enabled`) if the server can send mail, so
      learners can reset their own passwords.
- [ ] Review the Privacy, Terms and Refund pages with whoever handles your
      legal matters; they are sensible defaults, not legal advice.
- [ ] Upload team photos (Admin > Team, and each instructor's profile).
- [ ] Keep `storage/private/` (payment proofs, submissions, the document
      signing key) backed up and never public.

### Running in Docker (the VPS)

Coolify on the server pulls this repository (read-only deploy key), builds
the image from the `Dockerfile` and starts `docker-compose.yml`: the site
plus its own MySQL 8.4. GitHub Actions (`.github/workflows/build.yml`)
checks every push (PHP lint and a test build) and, once the Coolify
secrets are set, tells Coolify to redeploy.

- **Settings** come from environment variables, listed in `.env.example`:
  `SITE_URL`, `ADMIN_PASSWORD` and SMTP for email. The two database
  passwords (`SERVICE_PASSWORD_64_*`) are generated by Coolify.
  `SITE_URL` overrides the Public site URL setting.
- **On every start** the container waits for MySQL, creates the schema
  if the database is empty, applies migrations and, with
  `APP_ENV=production`, removes the published test passwords
  (`tools/lockdown_seeded_accounts.php`). The admin gets `ADMIN_PASSWORD`,
  or a random password printed once in the log.
- **Data** lives in three volumes: uploads, private files (including the
  certificate signing key) and the database. Back them up.
- **Email** goes out over SMTP when `SMTP_HOST` is set; PHP's `mail()`
  does nothing inside a container.
- **Moving content** from WAMP:
  `php tools/export_bundle.php <folder>`, copy the folder to the server,
  then `php tools/import_bundle.php <folder> --yes` inside the app
  container. The import checks every table and file against the export.
- **Local test** with Docker Desktop:
  `docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local up -d --build`,
  then open http://localhost:8088.

---

## 8. Code map

```
index.php about.php services.php projects.php team.php blog.php contact.php
privacy.php terms.php refunds.php   legal pages (shared layout: includes/legal.php)
academy.php course.php showcase.php portfolio.php verify.php teach.php
llms.php sitemap.php                served as /llms.txt and /sitemap.xml

learn/                 learner portal (dashboard, explore, courses, lessons,
                       assignments, sessions, checkout, billing, receipts,
                       certificates, profile, notifications, search, PWA)
learn/teach/           instructor studio
admin/                 admin console; admin/academy/ for the Academy

includes/              config, database, helpers, content repository,
                       icons, illustrations, header/navbar/footer,
                       whatsapp.php (floating chat), legal.php
includes/academy/      Academy business logic
    core.php auth.php catalogue.php commerce.php learning.php teach.php
    documents.php      certificates and receipts (signed seal, QR)
    covers.php ui.php qr.php
assets/css/            style.css (public), academy.css, portal.css, admin.css
assets/js/             main.js (public + WhatsApp chat), portal.js, admin.js
assets/images/photos/  photography (credits in CREDITS.md)
migrations/            versioned migrations and the CLI runner
storage/private/       private files (denied over HTTP, git-ignored)
tests/                 backend and end-to-end tests
```

Clean URLs: `.htaccess` serves `/about` from `about.php` and redirects
`.php` addresses to the clean form.

Scheduled work (intake roll-forward, seat-hold expiry, subscription
renewals and expiry, studio reminders) runs during normal requests at most
every five minutes. No cron job is needed.

---

## 9. Security

- Prepared statements everywhere; every output escaped; rich text passes an
  allow-list sanitiser.
- CSRF tokens on every form; sign-out is POST-only.
- Hardened sessions (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS, new
  ID at sign-in), separate admin and learner sign-ins, idle timeout.
- Rate limits on sign-in, sign-up, password resets, payment submissions,
  questions, enquiries and certificate lookups.
- Every object is authorised on access (enrolment, intake, ownership,
  role), tested against IDOR attempts.
- Uploads checked by content; private files streamed only after an
  authorisation check.
- Portal pages send a strict Content-Security-Policy, `no-store` and
  `noindex`; camera and microphone are never granted.
- Certificates and receipts carry an HMAC seal checked on `/verify`.
- An audit log records payment decisions, approvals, grants, resets,
  instructor creation and account changes.

---

## 10. Tests

```bash
# Backend: rebuilds a separate gravensoft_test database (126 checks)
php tests/backend/run.php

# End-to-end, Playwright (WAMP running; first time: npm install && npx playwright install chromium)
npx playwright test
```

The backend suite covers registration and passwords, sign-in throttling,
resets, enrolment and payments (coupons, early bird, instalments,
subscriptions with simulated time), intakes, meeting and WhatsApp links,
instructor accounts, grading and certificates, and input hardening.

The end-to-end suite (46 tests) runs the full learner, instructor and admin
journeys, the teaching enquiry and admin-created instructor flow, meeting
link hand-off, security checks (CSRF, brute force, open redirects, IDOR,
injection, headers), layouts at 390, 768 and 1366 px with no horizontal
overflow or console errors, dark mode and accessibility (axe, WCAG AA).

Test data uses `e2e-...` addresses and is removed afterwards
(`php tests/cleanup.php`).
