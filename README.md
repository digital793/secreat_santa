# 🎅 Secret Santa

A plain **PHP 8 + MySQL** web app. No build step, no Composer, no Node — push to GitHub, pull on Hostinger, done.

## Features
- Login / self-registration → straight to an animated dashboard
- Live gift-day countdown, snowfall, aurora background, confetti, 3D gift reveal
- **Wish Store**: e-commerce style catalog (14 categories, 100+ products) with search, category chips, price sort, ♡ wishlist, ⭐ top-wish, slide-out wishlist drawer
- Your giftee's wishlist is visible right away; their **name stays hidden until the admin's reveal time** (enforced on the server, not just hidden in the browser)
- Admin: set gift day & reveal time, reveal now, open/close registration, draw/re-draw names, user management (add, disable, promote, reset password, delete)
- **No duplicate assignments**: the draw makes one shuffled loop (A→B→C→…→A), so everyone gives exactly once and receives exactly once, never to themselves. The database enforces this too with UNIQUE keys on giver and receiver.

## Deploy on Hostinger (Git)
1. **Push this folder to GitHub**
   ```
   git init && git add . && git commit -m "Secret Santa" && git branch -M main
   git remote add origin https://github.com/YOU/secret-santa.git && git push -u origin main
   ```
2. **hPanel → Databases → MySQL Databases**: create a database + user. Note the name, user and password.
3. **hPanel → Advanced → Git**: add the repository, branch `main`, install path empty (= `public_html`). Click **Deploy**. (For a private repo, add the SSH key Hostinger shows you to GitHub → Deploy keys.) Optionally enable *Auto Deployment* and add the webhook URL to GitHub.
4. **hPanel → File Manager → public_html**: copy `config.sample.php` to **`config.php`** and fill in the DB details, your timezone, and a random `install_key`. (`config.php` is git-ignored, so pulls never overwrite it.)
5. Open `https://your-domain/install.php?key=YOUR_INSTALL_KEY` → create the admin account. Then delete `install.php` (optional; it can't create a second admin).
6. Log in → **Admin** → set gift day and reveal time → once everyone has registered, **Draw names**.

Updates later: push to GitHub → click **Deploy** in hPanel (or let auto-deploy do it).

## Customising
- Products and categories: `inc/catalog.php` (emoji + gradient cards, so no image hosting needed). Keep product ids stable once people have wishlisted them.
- Colours and animations: `assets/style.css` (`:root` variables at the top).
- If someone joins or is removed after the draw, the admin panel warns you. Click **Re-draw**.

## Local testing
```
php -S localhost:8000
```
(needs a local MySQL and a `config.php`).
