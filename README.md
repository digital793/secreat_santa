# 🎅 Secret Santa

A plain **PHP 8 + MySQL** web app. No build step and no Node. The only Composer package (PHPMailer, for email from Phase 2) is committed in `vendor/`, so a deploy is still just "pull on Hostinger".

## Features
- Login / self-registration → straight to an animated dashboard
- Live gift-day countdown, snowfall, aurora background, confetti, 3D gift reveal
- **Wish Store**: catalogue of **19 categories and 185 products** (145 with photos, the rest show a category icon) with search, category chips, price sort, ♡ wishlist, ⭐ top wish and a slide-out wishlist drawer
- Your giftee's wishlist is visible right away; their **name stays hidden until the admin's reveal time** (enforced on the server, not just hidden in the browser)
- Admin: set gift day & reveal time, reveal now, open/close registration, draw/re-draw names, user management (add, disable, promote, reset password, delete)
- **Site owner area** (`superadmin.php` → *Site*): change the brand name and related settings at any time, with a change history
- **No duplicate assignments**: the draw makes one shuffled loop (A→B→C→…→A), so everyone gives exactly once and receives exactly once, never to themselves. The database enforces this too with UNIQUE keys on giver and receiver.

## Deploy on Hostinger (Git)
1. **Push this folder to GitHub.**
2. **hPanel → Databases → MySQL Databases**: create a database + user. Note the name, user and password.
3. **hPanel → Advanced → Git**: add the repository, branch `main`, install path empty (= `public_html`). Click **Deploy**. (For a private repo, add the SSH key Hostinger shows you to GitHub → Deploy keys.)
4. **hPanel → File Manager → public_html**: copy `config.sample.php` to **`config.php`** and fill in the DB details, your timezone and a random `install_key`. (`config.php` is git-ignored, so pulls never overwrite it.)
5. Open `https://your-domain/install.php?key=YOUR_INSTALL_KEY` → create the admin account. This account is also the **site owner** (superadmin). Then delete `install.php` (optional; it can't create a second admin).
6. Log in → **Admin** → set gift day and reveal time → once everyone has registered, **Draw names**.

### Updating the live site
1. Push to GitHub → click **Deploy** in hPanel (or use auto-deploy).
2. **Apply database updates**: log in as the site owner — a yellow banner appears when updates are waiting — and click *Apply them now*. Or open `migrate.php?key=YOUR_INSTALL_KEY`, or run `php migrate.php` over SSH.
   A full database backup is saved automatically before anything changes.

> **First update after this version:** the site has no update history yet, so open `migrate.php?key=YOUR_INSTALL_KEY` once (no one is the site owner until it has run). It marks the first admin account as the site owner.

## Logging in: site owner, admins and members

Everyone uses the **same login form** (`index.php`, *Login* tab): email and password, or **“Email me a login link”** (no password needed; the link works once, for 30 minutes). Ticking *Keep me logged in* keeps that device logged in for 60 days. Only emails on the allowed domain (`allowed_email_domain` in `config.php`, e.g. `@cloutgency.com`) can register or log in. What you see after login depends on your role:

| Role | How the account is created | What it can do |
|---|---|---|
| **Member** (regular user) | Signs up on the *Register* tab (name, work email, optional password of 8+ characters; a confirmation link is emailed), or is added by an admin on the Admin page | Dashboard, Wish Store, own wishlist |
| **Admin** | Signs up as a member first; an existing admin then clicks **Make admin** next to them on the Admin page | Everything a member can, plus the **Admin** page (dates, draw, users) |
| **Site owner** (super admin) | Created **once** by the installer, or by the first database update on an existing site (see below). Cannot be created through the Register form | Everything an admin can, plus the **Site** page (site settings, brand name, database updates). Its account can't be changed, reset or deleted by other admins |

### How the site owner account is created
- **New site:** open `install.php?key=YOUR_INSTALL_KEY` (the `install_key` from `config.php`) and fill in name, email and password. That account becomes both admin and site owner.
- **Existing site (installed before this version):** open `migrate.php?key=YOUR_INSTALL_KEY` once and click *Back up and apply updates*. The **first admin account ever created** (the lowest user id with admin rights, normally the one made by the installer) becomes the site owner. Nobody else is changed.

### How to log in as the site owner
1. Open the site's login page (`https://your-domain/`).
2. Enter the site owner's **email and password** — the ones chosen in the installer (or that first admin's existing login).
3. A **Site** link (✨) appears in the top navigation next to *Admin*. That is how you know you are logged in as the site owner. On a phone the links show as icons only.

There is no separate super-admin login page and no default password: the password is whatever was chosen when the account was created.

### Forgotten passwords
- **Members and admins:** an admin (or the site owner) clicks **Reset PW** next to them on the Admin page and tells them the new password.
- **Anyone, including the site owner:** use *Email me a login link* on the login page, then set a new password on the **account page** (click your initials, top right). This needs email set up (see *Email* below).
- **If email isn't working yet:** reset it in phpMyAdmin:
  1. Create a hash on any computer with PHP: `php -r 'echo password_hash("YOUR-NEW-PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'`
  2. phpMyAdmin → your database → SQL: `UPDATE users SET password_hash = 'PASTE-THE-HASH' WHERE email = 'owner@example.com';`

### Adding another site owner
There is deliberately no button for this. If ever needed: phpMyAdmin → SQL → `UPDATE users SET is_superadmin = 1, is_admin = 1 WHERE email = 'person@example.com';`

## Email (Phase 2)

Every email (login links, confirmations and, from Phase 3, invites and draw results) is put in a queue (`email_outbox`) and sent by a cron job. Login links are also sent straight away.

1. **Mailbox:** hPanel → Emails → create a mailbox on your domain, e.g. `hello@your-domain.com`. Set up SPF and DKIM for the domain (hPanel shows the DNS records) so emails don't land in spam.
2. **config.php:** fill in `base_url`, `mail_driver` (`smtp`), `mail_from`, `smtp_host`, `smtp_port`, `smtp_secure`, `smtp_user`, `smtp_pass` (see `config.sample.php`). The password stays in `config.php` on the server only.
3. **Cron job:** hPanel → Advanced → Cron Jobs → every minute: `/usr/bin/php /home/<user>/public_html/tools/cron.php` (the exact path is shown on *Site → Email*).
4. **Check:** *Site → Email* → *Send test email*. The page warns when emails wait longer than 10 minutes or the cron job has stopped.

- **Unsubscribe:** every email has an unsubscribe link and the one-click header Gmail and Yahoo require. People who unsubscribe still get login links and confirmations (they ask for those), but no group emails. Members can change this on their account page.
- **Bounces and spam reports:** set `webhook_secret` in `config.php` and point your email provider's webhook at `https://your-domain/webhook_email.php?key=<secret>` (JSON `{"email": "...", "type": "bounce"|"complaint"}`). Those addresses are blocked; *Site → Email* lists them and can unblock them.
- **Testing locally:** `'mail_driver' => 'log'` writes each email to `storage/mail/` (HTML) and `storage/mail.log` instead of sending.
- **Accounts:** passwords are now optional. Each person can add, change or remove their password, confirm their email and log out on every device on the account page (`account.php`).

## Database updates (migrations)
- Numbered files in `migrations/` (`001_baseline.sql`, `002_….php`, …). Each runs once, in order, and is recorded in the `schema_migrations` table.
- Use `.sql` for plain statements, `.php` (returning `function (PDO $pdo)`) when a step must check first, e.g. "add this column only if it is missing" — MySQL can't roll back table changes.
- Never edit a migration that has already run on the live site; add a new one.
- `php migrate.php --status` lists waiting updates without applying them.

## Backups
- Taken automatically before every database update, and on demand with `php tools/backup.php` (SSH).
- Saved as `backups/<db>-<date>-<reason>.sql.gz`; the newest 20 are kept (`backup_keep`). Set `backup_dir` in `config.php` to a folder **outside** `public_html` (e.g. `/home/u123456789/backups`) on the live site.
- Restore: phpMyAdmin → Import, or `gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME`.
- Hostinger's own daily backups (hPanel → Backups) are a second safety net.

## Staging copy
Test every change on a copy before the live site:
1. hPanel: create a subdomain (e.g. `staging.your-domain`) and a **separate** database.
2. Deploy the same repository (a test branch if you like) into the subdomain's folder.
3. In its `config.php`, set the staging database and `'env' => 'staging'` — every page shows a yellow *STAGING* strip and asks search engines not to index it.
4. To test with real data, restore a recent backup into the staging database.

## Site settings and brand
- **Site → Site settings** (site owner only): brand name, highlighted part of the name, email sender name, support email, legal entity name, default theme. Every change is logged with who made it.
- The brand name is used everywhere the site's name appears: page titles, header logo, login page, error pages; emails and legal pages will use it too. Use `brand()` (plain text) or `brand_html()` (with the highlighted part) in code — never type the name.
- "Secret Santa" as the *name of the activity* ("Your Secret Santa sees your list") is ordinary wording, not the brand.

## Wording and languages
- All wording lives in `lang/en.php`; pages use `t('key', ['name' => …])`. `{brand}` is filled in automatically.
- To add a language: copy `lang/en.php` to e.g. `lang/de.php`, translate, set `'locale' => 'de'` in `config.php`. Set `'_dir' => 'rtl'` for right-to-left languages; the CSS already uses logical properties.
- `dashboard.php` and `admin.php` still contain English text; they will be rebuilt for groups in Phase 3 and moved to the language file then.

## Design system ("Aurora" theme)
- `assets/css/tokens.css` — all colours, radii, spacing, shadows and motion timings, plus the self-hosted **Outfit** font (`assets/fonts/`, SIL Open Font License). No Google Fonts requests.
- Components are split by area: `base`, `components`, `effects`, `layout`, `auth`, `dashboard`, `store`, `admin`, `responsive`. No build step; each file is linked with a cache-busting version.
- White text on buttons meets WCAG AA contrast; glass cards have a dark tint so text stays readable over the aurora.
- With the device's *reduce motion* setting on, snowfall, the moving aurora and looping animations stop. Snowfall also uses fewer flakes on small or low-memory phones and pauses in background tabs.

## Shop links and affiliate programs (Phase 1)
- **Products live in the database** (migration 003 copied the old catalogue). Manage them under **Site → Products & links**: edit, hide, choose where a product is offered, add products, and save shop links per country (plus an optional *worldwide* link).
- **No prices are shown**, only price ranges (*Under ₹500*, *₹500–2,000*, *₹2,000+*, or the same ranges in the viewer's currency). Shops such as Amazon forbid showing prices that aren't kept up to date.
- **Which link a Buy button uses** for a product: the saved link for the gift country → the saved worldwide link → a **placeholder** (a search for the product on that country's Amazon store) → no button. Until groups arrive (Phase 3) the gift country is the site's *Default country* (Site settings).
- **Placeholders for programs you haven't joined:** under **Site → Affiliate programs** there is a tracking-ID box for every Amazon store and a box for a link-conversion service (Skimlinks / Sovrn). Leave them empty until you join; fill one in and every matching link (saved or placeholder) starts earning. Links from other programs (Flipkart, Cuelinks/EarnKaro, Awin, CJ, Impact, Rakuten) are pasted on the product page with that program chosen.
- **Disclosure is automatic:** "Affiliate link" appears next to Buy buttons that can earn, the footer sentence appears once any link can earn, and `disclosure.php` adds Amazon's required sentence once an Amazon ID is set. Add any wording other programs require on the Affiliate programs page.
- **Clicks** go through `go.php`, which only redirects to saved links or placeholders (never to an address from the request) and logs the click with a daily-changing visitor code, no user id; clicks older than 90 days are deleted. Counts appear per product and per link.
- Buy buttons show on other people's wishlists (your giftee's), not in your own store. Affiliate links are never put in emails.

## Customising
- Products: **Site → Products & links**. Categories (names, colours, icons): `inc/catalog.php`. Product photos: `assets/products/<id>.jpg`.
- Colours and animations: `assets/css/tokens.css`.
- If someone joins or is removed after the draw, the admin panel warns you. Click **Re-draw**.

## Local testing
```
php -S localhost:8000
```
Needs a local MySQL and a `config.php` (use `'env' => 'local'`). To point a test run at another config file without touching `config.php`, set `SS_CONFIG=/path/to/test-config.php`.

Updating dependencies (rarely): `composer update --no-dev`, then commit `composer.lock` and `vendor/`.
