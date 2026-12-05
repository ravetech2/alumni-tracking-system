# PSU Asingan Alumni Tracking System (PHP + MySQLi)

A starter web-based alumni tracking system with an administrator dashboard, alumni CRUD, testimonial moderation, searchable/filterable alumni records, course-to-work relevance, and printable summary reports.

## Requirements
- PHP 8.1+ with `mysqli` enabled
- MySQL/MariaDB
- Apache (XAMPP/LAMPP)

## Installation (XAMPP / LAMPP)
1. Copy the `alumni-tracking-system` folder into your web root:
   - XAMPP Windows: `C:\xampp\htdocs\`
   - Linux LAMPP: `/opt/lampp/htdocs/`
2. Start Apache and MySQL.
3. Open phpMyAdmin, choose **Import**, and import `database.sql`.
4. Open `config/config.php`. Set `DB_USER`, `DB_PASS`, and `BASE_URL`.
   - If folder is `htdocs/alumni-tracking-system`, keep `BASE_URL` as `/alumni-tracking-system`.
5. Ensure the `uploads/` folder is writable by the web server.
6. Visit `http://localhost/alumni-tracking-system/create_admin.php`.
7. Create the first admin account (use a strong password), then **delete `create_admin.php`**.
8. Visit `http://localhost/alumni-tracking-system/auth/login.php`.

## Main pages
- Public site: `/public/index.php`
- Admin login: `/auth/login.php`
- Dashboard and chart: `/admin/dashboard.php`
- Alumni CRUD: `/admin/alumni.php`
- Testimonial moderation: `/admin/testimonials.php`
- Printable reports: `/admin/reports.php`

## Features
- Admin-only access to management pages
- Add, view, edit, and delete alumni records
- Search by name, alumni number, or program; filter by department and batch year
- JPEG-only profile photo uploads, maximum 5 MB
- Graduation year, program, department, current job, employer, and work location
- Course/work status: Match, Mismatch, or Not Reported
- Department and batch-year summary reports with browser print support
- Public alumni showcase and testimonial submission
- Testimonials are private/pending until approved; irrelevant entries can be flagged and excluded from public display
- Responsive layout

## Notes / customization
- The included sample alumni images from the request are stored in `sample-images/`; add actual alumni records through the admin page and upload each person's own JPEG photo.
- Public testimonials currently accept text only. Video uploads and Google/Facebook login are intentionally not included because the supplied feature list shows these as crossed-out/not-selected items.
- The course/work match value is an administrator assessment, not an automated AI classification.
- Add the university's approved Data Privacy Act notice, consent wording, retention policy, and contact details before deploying with real alumni data. Restrict access, use HTTPS, backups, and least-privilege database credentials.
- For production, add password reset, audit logs, pagination, rate limiting, and stricter deployment security.

## Database
The SQL creates `admins`, `alumni`, and `testimonials`. Foreign keys and indexes are included.


## Alumni self-registration with Google and Facebook
1. Re-import the updated `database.sql` (or run only the `CREATE TABLE alumni_social_accounts ...` section if your original tables already contain data).
2. In `config/config.php`, set the Google Client ID/Secret and Facebook App ID/Secret. Never publish these secrets or commit them to a public repository.
3. Google: create an OAuth client of type **Web application** in Google Cloud Console. Add this exact authorized redirect URI: `http://localhost/alumni-tracking-system/auth/social-callback.php`. Enable the OAuth consent screen and add test users while in testing. Official guide: https://developers.google.com/identity/protocols/oauth2/web-server
4. Facebook: create an app in Meta for Developers, add Facebook Login, enable the website platform, and add the same callback URL under Valid OAuth Redirect URIs. Request `public_profile` and `email`; email may not be returned for every Facebook account. Official guide: https://developers.facebook.com/docs/facebook-login/
5. Open `/auth/alumni-login.php`. Alumni choose Google or Facebook, then complete their PSU alumni details. Their Alumni ID can link them to an existing alumni record.
6. Configure the redirect URL for your actual hostname/HTTPS deployment before publishing. OAuth redirect URLs must exactly match the provider console settings.

### Important account verification note
Social login confirms the user's Google/Facebook identity; it does **not** independently prove that the person graduated from PSU. The registration form asks for an Alumni ID and links to an existing alumni record when that number exists. Have the administrator verify new or unmatched registrations against official alumni records before treating them as confirmed graduates.


## Alumni self-registration and login

The alumni portal supports: (1) manual registration with an email address/Gmail username and password, followed by an email verification link; (2) Sign in with Google; and (3) Facebook Login. New profiles are set to **Pending** until an administrator checks the alumni number and approves the account from Admin → Approvals. Email verification and university alumni verification are separate checks.

### Configure email verification (Gmail SMTP)
1. Install Composer if it is not already installed.
2. In the project folder run: `composer require phpmailer/phpmailer`.
3. In `config/config.php`, set `APP_URL`, `SMTP_USER`, `SMTP_PASS`, and `SMTP_FROM_EMAIL`.
4. For Gmail SMTP, enable 2-Step Verification on the sender Google account and create a Google App Password. Use that 16-character App Password as `SMTP_PASS`; never use your normal Gmail password.
5. The local callback link uses `http://localhost/alumni-tracking-system`. The app uses `APP_URL` to build the absolute callback URL. When hosting online, change `APP_URL` and the Google/Meta redirect URIs to your HTTPS domain. Users can request another verification link at `/auth/resend-verification.php`.

If PHPMailer is not installed, the code attempts PHP `mail()`; this usually will not deliver email on a fresh local XAMPP/LAMPP setup unless an SMTP mail transport is configured.

### Existing database upgrade
If you already imported the earlier version of `database.sql`, import `upgrade_email_registration.sql` in phpMyAdmin. For a new installation, import the updated `database.sql` instead.

### Google and Facebook
Set the OAuth credentials in `config/config.php` and configure this exact local callback URL in both provider consoles: `http://localhost/alumni-tracking-system/auth/social-callback.php`. Google email identity is accepted only when Google returns `email_verified=true`. Facebook may not return an email depending on the account and granted permissions; the registration form therefore asks for a contact email, then sends a verification link. If the user denies or cancels provider authorization, no social account is created.

### Registration security
- Passwords are stored using PHP `password_hash()`; verification tokens are stored as SHA-256 hashes and expire after 24 hours.
- Email verification does not prove that someone graduated from PSU. The administrator must independently verify the alumni number and approve the account.
- Configure HTTPS, privacy notice/consent, backups, rate limiting, and production email delivery before public deployment.


## Alumni story timeline and direct video uploads

The public homepage now presents approved alumni stories in a chronological timeline. Alumni can submit a written story or upload a video directly from their device; external YouTube and Vimeo embeds are not used. The PSU logo is displayed as a separate institutional mark, while “Alumni Community” remains separate text branding.

### Database update
- For a **new installation**, import the updated `database.sql`.
- For an **existing installation**, back up your database and run `upgrade_testimonial_timeline.sql` once in phpMyAdmin.

### Video upload settings
- Accepted formats: MP4, WebM, and MOV.
- Application limit: 100 MB per video. PHP must also allow uploads at this size. In `php.ini`, set for example `upload_max_filesize = 100M` and `post_max_size = 110M`, then restart Apache.
- Ensure `uploads/testimonials/` is writable by the web server. PHP execution is blocked in that folder by its `.htaccess` file.
- New stories remain pending until an administrator approves them under Admin → Testimonials.
- Public visitors can filter the timeline by story type and program/course.

### PSU logo
The supplied PSU logo is stored at `assets/images/psu_logo.png` and shown separately from the Alumni Community label.


## Public page redesign (alumni timeline)

The public homepage (`public/index.php`, styled by `assets/css/public.css`, scripted by `assets/js/public.js`) now has:
- The PSU seal shown on its own in the header and footer, separate from the Alumni Community name.
- A timeline of featured testimonial cards grouped by decade and batch year. Click a card to read it full size.
- A separate section for community stories submitted through the form (written or uploaded video).
- A homecoming/reunion photo gallery and a campus history section, each in its own area.

### Adding a featured testimonial card
1. Save the card as `assets/images/timeline/<name>.jpg` (about 1080 px wide) and a small copy as `<name>-thumb.jpg` (about 560 px wide).
2. Add one line to `includes/featured-stories.php`. The timeline sorts by batch year automatically.

### Video uploads
Videos are uploaded from the alumni's device only (MP4, WebM, MOV, up to 100 MB). YouTube and Vimeo links are not used. The included `.htaccess` (Apache mod_php) and `.user.ini` (PHP-FPM) raise PHP's upload limits to 100 MB; if uploads still fail, set `upload_max_filesize = 100M` and `post_max_size = 110M` in `php.ini` and restart Apache. Uploaded videos wait for approval under Admin > Testimonials.

### Printing reports
`assets/images/printheader.png` appears at the top of Admin > Reports when printed.
