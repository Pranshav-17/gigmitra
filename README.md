# GigMitra v6 — technical + non-technical work marketplace (PHP + MySQL, XAMPP)

A beginner-friendly project in plain PHP (no framework) that mixes **Fiverr-style online gigs** with **Urban-Company-style home services**, grouped for customers into **Technical** and **Non-technical** work.

## Run on XAMPP (3 steps)
1. Copy this folder to `C:\xampp\htdocs\gigmitra`.
2. Start **Apache** and **MySQL** in XAMPP, open http://localhost/phpmyadmin, click **Import**, choose `schema.sql`, press **Go**.
   (It creates the `gigmitra` database with a large demo dataset. Importing again resets everything.)
3. Open http://localhost/gigmitra/ . Database settings live in `config.php` (user `root`, empty password).
   Optional: rename `.htaccess.example` to `.htaccess` for the friendly 404 page.

## Demo logins
| Role | Email | Password |
|---|---|---|
| Admin | admin@gigmitra.local | admin123 |
| Provider | riya@example.com (also arjun, meera, kabir) | pass123 |
| Provider (waiting for approval) | neha@example.com | pass123 |
| Customer | aarav@example.com (also diya, rohan, sneha) | pass123 |
| Any generated account | e.g. jignesh.agarwal@example.com (busy provider), jay.rathod@example.com | pass123 |

## What it can do
**Customers** — search gigs/services (category, price, rating, delivery time, city, sorting, pages), save favourites, book gig packages and extras, book home services in free time slots, use coupon codes, pay (Razorpay), chat per order, accept deliveries or ask for changes, open refund disputes, print invoices, review providers (1 per completed order), report users, get notifications.

**Providers** — profile with photo, experience and previous work, post/edit/pause/delete gigs (cover image, Basic/Standard/Premium packages, extras) and services, weekly working hours, deliver work, reply to reviews, earnings and payout requests (UPI), ID verification (Verified badge), public profile page, report customers.

**Admin** — overview, analytics charts, CSV export (users, orders, payments, reviews), users and providers (filter, approve, disable), ID checks, reports, disputes and refunds, review moderation (hide/delete), payout processing, coupons, categories and cities, site settings (commission %, minimum payout), audit log of admin actions, email log.

## Payments (Razorpay)
- Out of the box the site runs in **demo mode** (placeholder keys in `config.php`): the pay button simulates a successful payment, so you can demo the whole flow offline.
- For real test payments: create a free Razorpay account, copy the **Test** keys (`rzp_test_...`) into `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` in `config.php`. The server creates the order, Razorpay Checkout collects the payment, and `payment_verify.php` checks the signature (HMAC-SHA256) before marking the order paid. Never put the secret key in JavaScript or a public repository.
- The signature check was tested here with simulated signatures (wrong signature rejected, correct one accepted). The live call to Razorpay could not be tested from the build sandbox (no internet to Razorpay), so try one test payment on your own machine.

## Security notes (easy to explain in a viva)
Prepared statements everywhere (SQL injection), `htmlspecialchars` on output (XSS), password hashing, CSRF token on every POST form, role checks on every page, login rate limiting (5 wrong passwords = 15 min lock), upload checks (real image type, 1 MB), private ID-document folder, CSV formula-injection guard.

## Demo data
`schema.sql` contains 60 providers, 200 customers, 300 gigs, 150 services, 811 orders, ~500 reviews, ~900 messages, 35 reports, payments, payouts, disputes, favourites, notifications and more.
Tools: `tools/generate_seed.py` rebuilds the bulk demo data inside `schema.sql`; `tools/build_schema.py` assembles the feature tables; `tools/t.sh` is a small curl test helper.

## Main files
`schema.sql` · `config.php` · `includes/functions.php` · `index.php` · `gig_list.php` / `service_list.php` · `order_detail.php` · `pay_order.php` / `payment_verify.php` · `provider_*.php` · `admin_*.php` · `static/css/style.css`

## v4 additions
- **Cover images:** every gig/service shows a cover (provider upload, or generated artwork from `static/img/covers/`; regenerate with `python3 tools/make_covers.py`).
- **Admin Console:** all `admin_*.php` pages use a separate sidebar layout (`static/css/admin.css`, shell in `includes/header.php`).
- **Accounts:** admins `admin@gigmitra.local`, `support@gigmitra.local`, `finance@gigmitra.local` (password `admin123`); all seeded customers/providers use `pass123`. Login pages show one-click demo accounts; set `DEMO_MODE` to `false` in `config.php` before deploying.
- Re-import `schema.sql` to get the two extra admin accounts.

## v5 additions
- Warm cream / terracotta / amber theme (light + dark), Fraunces + Inter fonts (need internet for Google Fonts; fall back to Georgia/system fonts offline).
- Category bar, announcement bar, collections, seller levels (New / Level 1 / Level 2 / Top Rated), "Book again", breadcrumbs, share button, recently viewed.
- New pages: about.php, how_it_works.php, safety.php, faq.php, terms.php, privacy.php, contact.php, subscribe.php.

## v6 additions
- **Technical / Non-technical:** every category has a `skill_group` (`technical` or `non_technical`). Customers browse each group on `browse.php?group=technical` / `browse.php?group=non_technical`, where gigs and services of that group are listed together with search, filters, sorting and pages. Admins can move a category between groups on the Categories page. The column is added automatically the first time the site loads on an older database (see `ensure_skill_groups()` in `includes/functions.php`), so no SQL needs to be run by hand. A category's `kind` (digital gig or local service) still decides how an order works.
  Default grouping: Technical = Web Development, Design, Video Editing, AC & Appliance Repair, Plumbing & Electrical; Non-technical = Writing, Tutoring, Home Cleaning, Salon at Home, Event Help.
- **New home page:** short hero (search, Technical / Non-technical switch, live stats, floating icons, cross-fading picture slideshow) and two large group tiles. The old category bar under the header was removed.
- **Animated How it works:** steps for customers and providers play by themselves with a moving progress line; hover pauses, click jumps to a step.
- **Wider layout** (up to 1320 px), scroll-in animations, hover effects; all motion is switched off for visitors who ask their system for reduced motion.
- CSS and JS links carry a version number (`?v=` file time), so browsers always load the newest styles after an update.
- **Realistic dashboards:** providers see earnings for the last 30 days with a trend, money available to withdraw, a 6-month earnings chart, a "Needs your attention" list (new orders, late deliveries, revision requests, unanswered reviews, missing ID or working hours), active orders with due dates, upcoming home visits, seller-level progress, profile strength, listing performance and latest reviews. Customers see their orders with a progress tracker, payments due, deliveries to check, reviews to write, upcoming visits, saved items and order history with tabs.
- **One-click viva preparation:** import `viva_prep.sql` in phpMyAdmin. It moves the original demo dates up to today (`refresh_demo_dates.sql`) and gives the demo provider Ishita Nair (`ishita.nair@gigmitra.demo`) two Technical gigs, a Non-technical home service, working hours and a recent order history with reviews (`demo_listings.sql`). Safe to import more than once.
- Fixed: the customer Saved page showed PHP warnings and every seller as "New seller".


## Turning on real Razorpay payments (test mode, no real money)
1. Sign up free at **dashboard.razorpay.com** and switch the dashboard to **Test Mode** (toggle at the top).
2. Go to **Account & Settings → API Keys → Generate Key**. Copy the **Key ID** (starts with `rzp_test_`) and the **Key Secret** (shown only once).
3. In the `gigmitra` folder, open `config.local.php` (make a copy of `config.local.example.php` with that name if it is missing) in Notepad and paste the two keys between the quotes. Save.
4. Book any order and click **Pay**: the real Razorpay checkout opens. Pay with UPI ID `success@razorpay`, or with any test card from Razorpay's documentation (Test Card Details page).

`config.local.php` is in `.gitignore`, so the secret key is never uploaded to GitHub. Remove or blank the keys and the site goes back to demo mode.
If the page says "Razorpay: Authentication failed", a key was copied wrongly; any other message is shown the same way while the site is in development mode.
