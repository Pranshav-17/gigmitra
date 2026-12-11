# GigMitra: Complete Project Guide and Viva Q&A

GigMitra is a web marketplace that puts two kinds of work on one platform:

- **Online gigs** (Fiverr style): logo design, website building, video editing, writing, tutoring.
- **Home services** (Urban Company style): cleaning, AC repair, plumbing, salon at home, event help.

It is built in plain PHP 8 and MySQL, runs on XAMPP, and uses Razorpay for payments.

---

## Part 1: How to run it

1. Install XAMPP and copy the project folder to `C:\xampp\htdocs\gigmitra` (yours is on drive F: at `F:\xampp\htdocs\gigmitra`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, click **Import**, choose `schema.sql` and press **Go**. This creates the `gigmitra` database with demo data. Importing again resets everything.
4. Optional: in phpMyAdmin open the SQL tab and run `indexes.sql` once. It speeds up searches and dashboards.
5. Open **http://localhost/gigmitra/**.

### Demo logins

| Role | Login page | Email | Password |
|---|---|---|---|
| Admin | `login_admin.php` | admin@gigmitra.local | admin123 |
| Customer | `login_customer.php` | aarav@example.com | pass123 |
| Provider (approved) | `login_provider.php` | riya@example.com | pass123 |
| Provider (waiting for approval) | `login_provider.php` | neha@example.com | pass123 |

The login pages also show one-click demo buttons while the site is in development mode.

### Settings (config.php)

Every setting can be overridden with an environment variable, so passwords never need to sit in the code.

| Setting | Environment variable | Default |
|---|---|---|
| Database host, user, password, name | `GM_DB_HOST`, `GM_DB_USER`, `GM_DB_PASS`, `GM_DB_NAME` | localhost, root, empty, gigmitra |
| Environment | `GM_ENV` | `development` (set `production` for a live site) |
| Razorpay key and secret | `GM_RZP_KEY_ID`, `GM_RZP_KEY_SECRET` | placeholders, so the site runs in demo payment mode |
| Razorpay webhook secret | `GM_RZP_WEBHOOK_SECRET` | empty |

In `production` mode, PHP errors are hidden from visitors (they go to `logs/error.log`) and the one-click demo accounts are switched off.

---

## Part 2: The three kinds of user

| Role | What they can do |
|---|---|
| **Customer** | Browse and search, save favourites, book a gig (with a package and extras) or a home service (with a time slot), use coupons, pay, chat, accept or reject delivered work, review, report, open a dispute, download an invoice |
| **Provider** | Create a profile with portfolio and experience, post, edit and pause gigs and services, set weekly working hours, accept orders, deliver work, upload an ID for the Verified badge, reply to reviews, request payouts to a UPI ID |
| **Admin** | Approve or disable users, verify provider IDs, handle reports and disputes, hide or delete reviews, manage coupons, categories, cities and settings (including commission), process payouts, view analytics, the audit log and the e-mail log, export CSV files |

A provider must be **approved by the admin** before they can sell. Customers are approved automatically.

---

## Part 3: Features in detail

### 3.1 Accounts and security
- **Registration:** separate pages for customers and providers. Email must be unique, the phone number must be exactly 10 digits, the password must be at least 8 characters with a letter and a number.
- **Passwords** are stored as one-way hashes (`password_hash`, bcrypt), never as plain text.
- **Login rate limit:** 5 wrong passwords for one email (or 15 from one IP) in 15 minutes locks logins for a while.
- **Role check on login:** a provider cannot log in through the customer page.
- **Password reset:** a random one-time link valid for 30 minutes. Only a hash of the token is stored. Without a mail server the link is shown on screen in demo mode.
- **Sessions:** cookies are HttpOnly and SameSite, `Secure` on HTTPS, and a session idle for 2 hours is ended. The session id is renewed at login.
- **CSRF protection:** every form carries a secret token that is checked on every POST request.
- **SQL injection protection:** prepared statements (`mysqli`) for every query that uses user input.
- **XSS protection:** every value printed to a page goes through `h()` (`htmlspecialchars`).
- **Security headers:** X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy and HSTS on HTTPS.
- **Anti-spam:** a throttle on chat, contact, newsletter and reset forms, plus a hidden honeypot field on the contact form.
- **Uploads:** only real JPG, PNG or WEBP images (checked by content, not file name), maximum 1 MB. ID documents are kept in a private folder that only the admin can open through a PHP script.
- **Role checks** (`require_role`) at the top of every protected page.

### 3.2 Catalogue and search
- Gigs and services are listed with filters: keyword, category, minimum and maximum price, minimum rating, city (services), delivery days (gigs) and sorting (newest, top rated, most reviewed, price low or high), 12 per page.
- Typed `%` and `_` characters are searched literally, not as wildcards.
- **Gig packages:** Basic, Standard and Premium tiers with their own price, delivery time and description, plus optional paid add-ons.
- **Services** have a duration and are booked into free time slots inside the provider's weekly working hours. Slots that clash with another booking, or that start less than an hour from now, are hidden.
- **Seller levels** are worked out automatically: New seller, Level 1 (3 or more completed orders), Level 2 (6 or more with rating 4.3 or higher), Top Rated (10 or more with rating 4.7 or higher).
- Extras: favourites, "book again", recently viewed strip, breadcrumbs, share button, collections on the home page.

### 3.3 Cover images
Every card shows a cover. The site picks the first of these that exists:
1. A cover the provider uploaded.
2. A real photo placed in `static/img/photos/` (named after the job or category).
3. A **job-specific illustration**: 108 vector images, one per job title, each with a friendly person and the props of the job.
4. A category cover (40 generated images) as a final fallback.

The illustrations are generated by `tools/make_job_covers.py`, so they need no downloads and have no copyright problems.

### 3.4 Orders and the order lifecycle
An order moves through: **pending, accepted, in progress, completed**, or **cancelled** at the early stages. The payment status is separate: **unpaid, paid, refunded**.

- Only the provider moves an order forward.
- Work cannot start until the customer has paid.
- **Online gigs:** the provider submits a delivery (a note and an optional link). The customer **accepts** (order completes) or **asks for changes** (revision). Only the customer's acceptance completes a gig.
- **Home services:** the provider marks the visit completed.
- Either side can cancel while the order is still pending or accepted. A paid order is refunded automatically on cancellation.
- Each order has its own **chat**, and the other person gets a notification for every message.

### 3.5 Payment (Razorpay)
1. The customer books, and an order is created with the price **calculated on the server** from the database (package, extras, coupon). The browser can never set the price.
2. `pay_order.php` creates a Razorpay order on the server and stores the attempt in the `payments` table. Opening the page again reuses the open attempt instead of creating a new one.
3. Razorpay Checkout collects the money (UPI, card, netbanking) in the browser.
4. `payment_verify.php` receives the payment id and signature, recomputes the **HMAC-SHA256** signature with the secret key and compares it in constant time. Only then is the order marked paid.
5. The order flips from unpaid to paid with one atomic `UPDATE ... WHERE payment_status = 'unpaid'`, so a double click or refresh can never record a payment twice.
6. **Webhook** (`razorpay_webhook.php`): Razorpay's servers also call this when a payment is captured, even if the customer closed the tab. It verifies Razorpay's own signature and checks the amount before marking the order paid.
7. **Demo mode:** while the keys are placeholders, the pay button simulates success so the whole flow can be shown offline. Add real `rzp_test_` keys to use the real checkout.
8. **Refunds** go through Razorpay's refund API when real keys are set, and are recorded in the database in demo mode.

### 3.6 Money and commission
- The platform keeps a **commission** on every order: 18% by default, changeable by the admin in Settings.
- A provider's **earnings** are the order price minus the commission, counted only for orders that are completed and paid. Refunded orders do not count.
- Providers see earned, pending and withdrawable amounts and request a **payout** to a UPI ID (minimum amount set by the admin). The payout request re-checks the balance inside a database transaction with a row lock, so two quick clicks cannot withdraw the same money twice.
- The admin marks payouts as paid (money is sent outside the system).
- **Coupons:** percentage or fixed, with validity dates, minimum order, maximum discount and a usage limit. The customer always pays at least Rs. 1.

### 3.7 Trust and safety
- **Admin approval** of providers before they can sell.
- **ID verification:** a provider uploads an ID document, the admin reviews it and a Verified tick appears.
- **Reviews:** 1 to 5 stars, only after a completed order, one per order. Providers can reply. The admin can hide or delete a review.
- **Reports:** customers and providers can report each other (no-show, poor quality, rude behaviour, fraud, other). The admin handles them.
- **Disputes and refunds:** a customer can open a dispute on an order and the admin decides, including a refund.
- **Audit log:** every admin action is recorded with who did what.

### 3.8 Admin Console
A separate layout with a sidebar: Overview, Analytics (charts), Users and Providers, ID checks, Reports, Disputes, Reviews, Payouts, Coupons, Categories, Settings, Audit log, E-mails. It can export users, orders, payments and reviews to CSV (with a guard against spreadsheet formula injection).

### 3.9 Notifications and e-mail
- In-app **bell icon** with an unread count.
- Every notification is also written to an `email_log` table, because no mail server is configured. In production this table would be replaced by real sending (SMTP or an e-mail service).

### 3.10 Design and pages
- Warm cream, terracotta and amber theme with **light and dark mode**, Fraunces and Inter fonts, responsive layout for phones.
- Information pages: About, How it works, Trust and Safety, Help and FAQ, Terms, Privacy, Contact, newsletter sign-up.
- Custom 404 page and friendly 403 and 503 pages.

---

## Part 4: Database

The database `gigmitra` has **28 tables and 211 columns**. The main ones:

| Table | Purpose |
|---|---|
| `users` | Customers, providers and admins in one table, separated by the `role` column |
| `provider_profiles`, `provider_experience`, `provider_portfolio`, `provider_availability`, `provider_verifications` | Provider details, past work, weekly hours, ID documents |
| `categories`, `cities` | Filters. A category's `kind` is `digital` (gigs) or `local` (services) |
| `gigs`, `gig_packages`, `gig_addons` | Online gigs with tiers and extras |
| `local_services` | Home services with duration |
| `orders` | One row per booking: buyer, seller, price, commission, status, payment status, coupon |
| `payments` | Every payment attempt with the Razorpay ids, status and mode (demo or razorpay) |
| `deliveries` | Work submitted for a gig and the customer's response |
| `messages` | Order chat |
| `reviews` | One per completed order |
| `reports`, `disputes` | Complaints and refund decisions |
| `payouts` | Provider withdrawal requests |
| `coupons`, `favourites` | Discounts and saved items |
| `notifications`, `email_log` | Bell icon and the stored e-mails |
| `settings`, `audit_log` | Admin settings and the trail of admin actions |
| `login_attempts`, `password_resets` | Rate limiting and reset tokens |

Foreign keys link the tables. Phone must be exactly 10 digits and e-mail is unique, enforced by the database as well as by PHP. `indexes.sql` adds eight indexes to speed up the busiest queries.

**Demo data:** 3 admins, 60 providers, 200 customers, 300 gigs, 150 services, about 800 orders, about 500 reviews, about 900 chat messages, reports, payments, payouts, disputes.

---

## Part 5: Project structure

| Path | What it does |
|---|---|
| `config.php` | Database connection, environment switch, commission, Razorpay keys |
| `includes/functions.php` | Shared helpers: sessions, CSRF, validation, login, notifications, coupons, refunds, pagination, uploads, slots, balances, seller levels, cover images |
| `includes/header.php`, `footer.php` | Page layout (public site and admin shell) |
| `index.php` | Home page |
| `gig_list.php`, `service_list.php`, `includes/listing_query.php` | Search and filters (shared query code) |
| `gig_detail.php`, `service_detail.php` | Listing pages |
| `book_gig.php`, `book_service.php` | Create an order |
| `pay_order.php`, `payment_verify.php`, `razorpay_webhook.php` | Payment steps |
| `order_detail.php`, `update_status.php`, `deliver_work.php`, `delivery_respond.php`, `send_message.php` | Order page and actions |
| `dispute_open.php`, `submit_review.php`, `review_reply.php`, `report_user.php`, `invoice.php` | Disputes, reviews, reports, invoice |
| `register_*.php`, `login_*.php`, `forgot_password.php`, `reset_password.php`, `logout.php` | Accounts |
| `provider_*.php`, `create_gig.php`, `create_service.php`, `edit_listing.php` | Provider area |
| `admin_*.php` | Admin Console pages and actions |
| `static/css/style.css`, `admin.css`, `static/js/script.js` | Styling and small scripts |
| `static/img/covers/` | Generated cover illustrations |
| `static/img/photos/` | Optional real photos |
| `uploads/` | User uploads (the verification folder is private) |
| `schema.sql`, `indexes.sql` | Database structure, demo data and indexes |
| `tools/` | Scripts that regenerate demo data and covers |
| `.htaccess.example`, `robots.txt` | Server rules and search-engine rules |

---

## Part 6: Technology

| Part | Technology |
|---|---|
| Front end | HTML5, CSS3 (responsive, light and dark themes), JavaScript |
| Back end | PHP 8, procedural style, `mysqli` with prepared statements |
| Database | MySQL / MariaDB |
| Server | Apache on XAMPP |
| Payment | Razorpay Checkout with server-side signature verification and a webhook |
| Tools | VS Code, phpMyAdmin, Git, Python (to generate demo data and covers) |

---

## Part 7: Limitations and future work

- E-mails are stored in a table instead of being sent (no mail server).
- Payouts are recorded by the admin and not paid automatically. A real system would use Razorpay Route or RazorpayX.
- Provider earnings can be withdrawn as soon as an order completes. A real system would hold them for a few days for disputes.
- Chat is order-based and is not real-time.
- Search is keyword based, not ranked.
- One currency (Indian Rupees) and one language.
- No mobile app, no OTP login, no e-mail verification at sign-up.
- Not tuned for very high traffic. A live site would need HTTPS, backups, monitoring and automated tests.

---

# Questions and Answers for the Viva

## A. About the project

**1. What is GigMitra and what problem does it solve?**
It is one marketplace for online micro-gigs and local home services. Today people find such work through word of mouth, social media or phone calls, with no way to compare providers, no proof of identity, no receipt and no protection if the work goes wrong. GigMitra gives them search, prices, ratings, verified providers, secure payment, reviews and a refund route in one place.

**2. How is it different from Fiverr or Urban Company?**
Fiverr covers online work only, and Urban Company covers home services only. GigMitra combines both with one login, one booking flow and one payment system, and it is built for local Indian use (rupees, UPI, city filter).

**3. Who are the users?**
Customers, providers and the admin. Customers book and pay. Providers sell and get paid. The admin approves providers, verifies IDs, handles complaints and payouts, and sets the commission.

**4. How does the platform earn money?**
By a commission, 18% by default, charged on every order. The admin can change it in Settings, and every price calculation then follows the new value.

**5. Why did you choose plain PHP instead of a framework?**
To keep the project simple, easy to run on XAMPP and easy to explain line by line. The trade-off is that I write routing, validation and security helpers myself. For a larger product I would move to a framework such as Laravel.

**6. What are the main modules?**
Authentication and accounts, customer module, provider module, admin module, order and payment module, trust and safety module, presentation module, information pages and communication (chat and notifications).

## B. How it works

**7. Explain the flow of a customer buying a gig.**
The customer searches and opens a gig, picks a package and extras, and optionally a coupon. `book_gig.php` creates the order with the price calculated on the server. The customer pays through Razorpay. The provider is notified and starts work. The provider delivers, the customer accepts or asks for changes, the order completes, the customer reviews, and the provider's earnings go up.

**8. How is a home service booked differently?**
The customer chooses a date and a time slot. The available slots are calculated from the provider's weekly working hours, minus bookings that overlap, and minus slots starting less than an hour from now. After payment the provider visits and marks the order completed.

**9. What are the order statuses?**
Pending, accepted, in progress, completed and cancelled. The payment status is separate: unpaid, paid, refunded. Work cannot start until the order is paid.

**10. Who completes an online gig order?**
Only the customer, by accepting the delivery. The provider cannot mark a gig completed. This protects the customer.

**11. What happens if the customer is not happy with the delivery?**
They ask for changes with feedback and the provider delivers again. If they still disagree they can open a dispute and the admin decides, including a refund.

**12. How do seller levels work?**
They are calculated automatically from completed orders and average rating, with no extra table: New seller, Level 1 (3 or more completed orders), Level 2 (6 or more and rating 4.3 or higher), Top Rated (10 or more and rating 4.7 or higher).

**13. How do coupons work?**
The admin creates a code with a type (percentage or fixed), validity dates, minimum order, maximum discount and usage limit. At booking, the server checks all of these and calculates the discount. The customer always pays at least Rs. 1.

**14. How is the provider's balance calculated?**
Earned = price minus commission for orders that are completed and paid. Pending = the same for orders in progress and paid. Available = earned minus what was already paid out or requested.

## C. Payment

**15. How does the Razorpay payment work?**
The server creates a Razorpay order for the exact amount. The browser opens Razorpay Checkout and the customer pays. Razorpay returns a payment id and a signature. The server recomputes the signature and only if it matches does it mark the order paid.

**16. How do you verify the payment is genuine?**
With an HMAC-SHA256 signature. The server computes `hash_hmac('sha256', razorpay_order_id + "|" + razorpay_payment_id, secret_key)` and compares it with the received signature using `hash_equals`. The secret key never leaves the server, so a user cannot forge a valid signature.

**17. Can a user change the price in the browser?**
No. The price is read from the database on the server (package, extras, coupon). The amount sent to Razorpay is read from the stored payment attempt, never from the form.

**18. What is the webhook and why is it needed?**
If a customer pays and then closes the browser before returning to the site, the order would stay unpaid although the money was taken. Razorpay's servers call our `razorpay_webhook.php` when a payment is captured. It verifies Razorpay's signature and the amount and marks the order paid.

**19. What if the customer clicks Pay twice or refreshes?**
The order is updated with `UPDATE ... WHERE payment_status = 'unpaid'` and the code checks that exactly one row changed. Only the first request succeeds, so a payment is never recorded twice. The pay page also reuses one open payment attempt.

**20. What is demo mode?**
While the Razorpay keys are placeholders, the pay button simulates a successful payment so the whole flow can be shown without internet or a Razorpay account. With real test keys it uses the real checkout.

**21. How do refunds work?**
When a paid order is cancelled or the admin decides a dispute in the customer's favour, `refund_order()` calls Razorpay's refund API (when real keys are set), marks the payment as refunded and the order's payment status as refunded.

**22. How do providers get paid?**
They request a payout to their UPI ID from the Earnings page. The admin processes it. The balance is re-checked inside a transaction with a row lock so two simultaneous requests cannot overdraw. In a production system I would automate this with Razorpay Route or RazorpayX.

## D. Security

**23. How do you prevent SQL injection?**
Every query that uses user input uses prepared statements with bound parameters (`mysqli`). The input is sent separately from the SQL text, so it can never change the query.

**24. How do you prevent XSS?**
Every value shown on a page is passed through the helper `h()`, which is `htmlspecialchars`. A typed `<script>` tag is printed as text, not run.

**25. What is CSRF and how do you prevent it?**
CSRF is when another website tricks a logged-in user's browser into submitting a request to our site. Every form contains a secret random token stored in the user's session, and every POST request is rejected unless the token matches.

**26. How are passwords stored?**
As bcrypt hashes using `password_hash`, and checked with `password_verify`. The real password is never stored, so even the admin or a database leak does not reveal it. A new password needs at least 8 characters with a letter and a number.

**27. How do you stop password guessing?**
Failed logins are recorded. Five failures for one email (or fifteen from one IP) within 15 minutes lock logins for a while.

**28. How does password reset stay safe?**
A random token is created and only its SHA-256 hash is stored. The link works once and expires in 30 minutes. The message is the same whether or not the email exists, so nobody can find out who is registered.

**29. How do you protect uploads?**
The file's real content is checked with `getimagesize`, only JPG, PNG and WEBP are accepted, and the size is limited to 1 MB. The file is renamed with a random name. An `.htaccess` in the uploads folder stops PHP files from running there. ID documents are stored in a private folder and shown only to the admin through a PHP script.

**30. What are session cookies' protections?**
HttpOnly (JavaScript cannot read it), SameSite=Lax (not sent on cross-site requests), Secure on HTTPS, a new session id at login, and a 2-hour idle timeout.

**31. How do you make sure a user cannot open another role's pages?**
Each protected page calls `require_role()` at the top. It checks the logged-in user's role from the database and shows a 403 page if it is not allowed. Order pages also check that the user is the buyer or the seller of that order.

**32. What is the audit log?**
A table that records every admin action (who, what, on which record, when), so changes such as disabling a user or deciding a dispute can be traced.

## E. Database and design

**33. How many tables does the database have and why one table for all users?**
28 tables. Customers, providers and the admin share one `users` table with a `role` column because they share the same basic fields (name, email, password, phone, city). Provider-only details live in extra tables linked by `user_id`.

**34. What is a foreign key? Give examples.**
A column that refers to the primary key of another table and keeps data consistent. For example `orders.buyer_id` and `orders.seller_id` refer to `users.id`, and `gigs.category_id` refers to `categories.id`.

**35. How do you find a provider's rating?**
A review belongs to an order and the order knows the seller. So the rating is the average of `reviews.rating` joined with `orders` where `seller_id` is the provider, ignoring hidden reviews.

**36. Why did you add indexes?**
An index lets the database find rows without scanning the whole table. `indexes.sql` adds indexes for the most common lookups: orders by buyer or seller and status, gigs by status and category, chat by order, and payments by order.

**37. How is the data dictionary produced?**
It was generated from the real database (column names, types, sizes, keys and sample values), so the documentation matches the actual structure.

**38. How is pagination done?**
With `LIMIT` and `OFFSET`: 12 results per page, the page number comes from `?page=`, and a helper builds the Prev, Next and page-number links while keeping the other filters in the URL.

## F. Design and quality

**39. How is the site responsive?**
Flexible CSS grids and media queries collapse layouts to one column on phones, the menu becomes a toggle button, and no page scrolls sideways.

**40. How does dark mode work?**
CSS variables hold all colours. A button sets a `data-theme` attribute on the page and saves the choice in the browser's local storage. The dark theme only changes the variable values.

**41. Where do the cover images come from?**
Each job title has its own illustration drawn as an SVG by a Python script (`tools/make_job_covers.py`), so there are no copyright issues and the site works offline. A provider's own uploaded cover, or a real photo, takes priority.

**42. How did you test the project?**
By checking every PHP file for syntax errors, testing the pages for warnings, and running the main flows by hand and with a small curl script (`tools/t.sh`): login, booking, paying (including paying twice), and rejecting an unsigned webhook. For a live product I would add automated PHPUnit tests.

## G. Limitations and future work

**43. What are the limitations?**
E-mails are stored but not sent, payouts are manual, earnings are available immediately after completion, chat is not real-time, search is keyword based, and there is one currency and language.

**44. What would you do before launching it for real users?**
Move to a server with HTTPS and set `GM_ENV=production`, switch to live Razorpay keys and register the webhook, add real e-mail with e-mail verification, hold provider earnings for a few days, automate payouts, add daily backups and error monitoring, and write automated tests. India also needs GST invoices and legal pages reviewed.

**45. What new features would you add?**
Phone OTP login, WhatsApp or SMS notifications, real-time chat, a mobile app, multiple images per gig, a wallet, a referral programme and smarter search.

**46. Why is the demo mode switched off in production?**
Because it shows one-click admin logins and fake payments. With `GM_ENV=production` the demo accounts disappear, and the payment page expects real Razorpay keys.

**47. What did you learn from this project?**
How a real marketplace is structured: three roles, an order lifecycle, safe payment handling, trust features, and how to protect a web application from the common attacks. Also how to design a database for many related features and how to document a system with diagrams and a data dictionary.

---

## Quick facts to remember

- 28 tables, 211 columns
- Commission 18% (changeable)
- 3 roles: customer, provider, admin
- 108 illustrated job covers, 40 category covers (fallback)
- Payment checked with HMAC-SHA256, atomic update, webhook as a backup
- Passwords: bcrypt, 8 or more characters with a letter and a number
- Login lock: 5 failures per email or 15 per IP in 15 minutes
- Uploads: JPG, PNG or WEBP, 1 MB maximum
- Reset link: valid for 30 minutes and works once
