-- =====================================================================
-- GigMitra: one-click viva preparation (import this one file)
--   1. moves the original demo dates up to today
--   2. adds Ishita Nair's listings, working hours and recent order history
-- Safe to import more than once.
-- Import in phpMyAdmin: select database "gigmitra" > Import > choose this file > Import.
-- =====================================================================
USE gigmitra;

SET @anchor := (SELECT MAX(created_at) FROM orders WHERE id <= 811);
SET @d := GREATEST(COALESCE(DATEDIFF(CURDATE(), @anchor) - 1, 0), 0);

UPDATE audit_log SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE deliveries SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), responded_at = IF(responded_at IS NULL, NULL, LEAST(responded_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND order_id <= 811;
UPDATE disputes SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), resolved_at = IF(resolved_at IS NULL, NULL, LEAST(resolved_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND order_id <= 811;
UPDATE email_log SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE favourites SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE gigs SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND id <= 300;
UPDATE local_services SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND id <= 150;
UPDATE messages SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND order_id <= 811;
UPDATE notifications SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE orders SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), scheduled_date_time = IF(scheduled_date_time IS NULL, NULL, scheduled_date_time + INTERVAL @d DAY) WHERE @d > 0 AND id <= 811;
UPDATE payments SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), paid_at = IF(paid_at IS NULL, NULL, LEAST(paid_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND order_id <= 811;
UPDATE payouts SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), processed_at = IF(processed_at IS NULL, NULL, LEAST(processed_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE provider_portfolio SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE provider_profiles SET updated_at = IF(updated_at IS NULL, NULL, LEAST(updated_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND user_id <= 263;
UPDATE provider_verifications SET submitted_at = IF(submitted_at IS NULL, NULL, LEAST(submitted_at + INTERVAL @d DAY, NOW())), reviewed_at = IF(reviewed_at IS NULL, NULL, LEAST(reviewed_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND submitted_at <= @anchor + INTERVAL 1 DAY;
UPDATE reports SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), resolved_at = IF(resolved_at IS NULL, NULL, LEAST(resolved_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND created_at <= @anchor + INTERVAL 1 DAY;
UPDATE reviews SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())), reply_at = IF(reply_at IS NULL, NULL, LEAST(reply_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND order_id <= 811;
UPDATE users SET created_at = IF(created_at IS NULL, NULL, LEAST(created_at + INTERVAL @d DAY, NOW())) WHERE @d > 0 AND id <= 263;



-- ---------------------------------------------------------------------
-- The six demo accounts (3 customers, 3 providers). Created only if missing;
-- existing accounts and passwords are left as they are.
-- ---------------------------------------------------------------------
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Aarav Mehta','aarav.mehta@gigmitra.demo','$2y$10$7jN0x.O3w3xUfIusQdrHUOfwClsw1XDzGv8xJM6Fre2ECd9wKfHvO','customer','9810000001','Ahmedabad',1,1,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'aarav.mehta@gigmitra.demo');
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Diya Kapoor','diya.kapoor@gigmitra.demo','$2y$10$7jN0x.O3w3xUfIusQdrHUOfwClsw1XDzGv8xJM6Fre2ECd9wKfHvO','customer','9810000002','Surat',1,1,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'diya.kapoor@gigmitra.demo');
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Rohan Joshi','rohan.joshi@gigmitra.demo','$2y$10$7jN0x.O3w3xUfIusQdrHUOfwClsw1XDzGv8xJM6Fre2ECd9wKfHvO','customer','9810000003','Mumbai',1,1,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'rohan.joshi@gigmitra.demo');
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Ishita Nair','ishita.nair@gigmitra.demo','$2y$10$UtK7Qc9s6XwHyW2g1.8bYeu9trTQ.U7R3Pi.fxNeAygdYetPBctRu','provider','9820000001','Ahmedabad',1,1,1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'ishita.nair@gigmitra.demo');
INSERT INTO provider_profiles (user_id,headline,bio,skills,years_experience,languages) SELECT id,'Freelancer in Ahmedabad','New on GigMitra and ready to take orders.','Customer service,Quality work',2,'English, Hindi' FROM users WHERE email='ishita.nair@gigmitra.demo' AND NOT EXISTS (SELECT 1 FROM provider_profiles p WHERE p.user_id = users.id);
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Karan Malhotra','karan.malhotra@gigmitra.demo','$2y$10$UtK7Qc9s6XwHyW2g1.8bYeu9trTQ.U7R3Pi.fxNeAygdYetPBctRu','provider','9820000002','Pune',1,1,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'karan.malhotra@gigmitra.demo');
INSERT INTO provider_profiles (user_id,headline,bio,skills,years_experience,languages) SELECT id,'Freelancer in Pune','New on GigMitra and ready to take orders.','Customer service,Quality work',2,'English, Hindi' FROM users WHERE email='karan.malhotra@gigmitra.demo' AND NOT EXISTS (SELECT 1 FROM provider_profiles p WHERE p.user_id = users.id);
INSERT INTO users (name,email,password_hash,role,phone,city,is_approved,is_active,is_verified) SELECT 'Sana Qureshi','sana.qureshi@gigmitra.demo','$2y$10$UtK7Qc9s6XwHyW2g1.8bYeu9trTQ.U7R3Pi.fxNeAygdYetPBctRu','provider','9820000003','Vadodara',1,1,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'sana.qureshi@gigmitra.demo');
INSERT INTO provider_profiles (user_id,headline,bio,skills,years_experience,languages) SELECT id,'Freelancer in Vadodara','New on GigMitra and ready to take orders.','Customer service,Quality work',2,'English, Hindi' FROM users WHERE email='sana.qureshi@gigmitra.demo' AND NOT EXISTS (SELECT 1 FROM provider_profiles p WHERE p.user_id = users.id);

SET @u := (SELECT id FROM users WHERE email = 'ishita.nair@gigmitra.demo');
SET @web := (SELECT id FROM categories WHERE name = 'Web Development');
SET @design := (SELECT id FROM categories WHERE name = 'Design');
SET @event := (SELECT id FROM categories WHERE name = 'Event Help');

UPDATE provider_profiles
   SET headline = 'Web designer and event decorator in Ahmedabad',
       bio = 'I build clean, mobile-friendly websites and logos for small businesses, and decorate birthday parties on weekends.',
       skills = 'HTML,CSS,JavaScript,PHP,Logo design,Party decoration',
       years_experience = 3
 WHERE user_id = @u;

-- Technical: website gig with three packages and two add-ons
INSERT INTO gigs (user_id, category_id, title, description, base_price, delivery_time_days, status)
SELECT @u, @web, 'Responsive business website using HTML, CSS and JavaScript',
       'A fast, mobile-friendly website for your shop or business: home, about, services and contact pages, with a working contact form and basic SEO.',
       2999, 5, 'active'
 WHERE @u IS NOT NULL AND NOT EXISTS (SELECT 1 FROM gigs WHERE user_id = @u AND title = 'Responsive business website using HTML, CSS and JavaScript');
SET @g1 := (SELECT id FROM gigs WHERE user_id = @u AND title = 'Responsive business website using HTML, CSS and JavaScript');
INSERT IGNORE INTO gig_packages (gig_id, tier, price, delivery_days, description) VALUES
 (@g1, 'basic', 2999, 5, 'One-page website with contact form, one revision.'),
 (@g1, 'standard', 5499, 7, 'Up to 4 pages, contact form and Google Maps, two revisions.'),
 (@g1, 'premium', 8999, 10, 'Up to 8 pages, blog section, basic SEO and three revisions.');
INSERT INTO gig_addons (gig_id, title, price)
SELECT @g1, 'Fast delivery (half the time)', 1500 FROM DUAL WHERE @g1 IS NOT NULL AND NOT EXISTS (SELECT 1 FROM gig_addons WHERE gig_id = @g1 AND title = 'Fast delivery (half the time)');
INSERT INTO gig_addons (gig_id, title, price)
SELECT @g1, 'Domain and hosting setup', 999 FROM DUAL WHERE @g1 IS NOT NULL AND NOT EXISTS (SELECT 1 FROM gig_addons WHERE gig_id = @g1 AND title = 'Domain and hosting setup');

-- Technical: logo design gig
INSERT INTO gigs (user_id, category_id, title, description, base_price, delivery_time_days, status)
SELECT @u, @design, 'I will design a professional business logo',
       'Three original logo ideas for your brand, delivered as PNG and SVG files with a simple colour guide.',
       999, 3, 'active'
 WHERE @u IS NOT NULL AND NOT EXISTS (SELECT 1 FROM gigs WHERE user_id = @u AND title = 'I will design a professional business logo');
SET @g2 := (SELECT id FROM gigs WHERE user_id = @u AND title = 'I will design a professional business logo');
INSERT IGNORE INTO gig_packages (gig_id, tier, price, delivery_days, description) VALUES
 (@g2, 'basic', 999, 3, 'Two logo ideas, PNG files, one revision.'),
 (@g2, 'standard', 1999, 4, 'Three logo ideas, PNG and SVG files, two revisions.'),
 (@g2, 'premium', 3499, 5, 'Logo, business card design and social media kit, unlimited revisions.');

-- Non-technical: home service with time slots
INSERT INTO local_services (user_id, category_id, title, description, base_price, duration_minutes, city, service_radius_km, status)
SELECT @u, @event, 'Birthday party decoration',
       'Balloon arch, banner, table setup and lights for a home birthday party. I bring all the material and clear up afterwards.',
       2499, 180, 'Ahmedabad', 15, 'active'
 WHERE @u IS NOT NULL AND NOT EXISTS (SELECT 1 FROM local_services WHERE user_id = @u AND title = 'Birthday party decoration');

-- Working hours (Monday to Saturday, 10:00 to 18:00) so customers can pick a time slot
INSERT IGNORE INTO provider_availability (provider_id, weekday, start_time, end_time)
SELECT @u, d.n, '10:00:00', '18:00:00'
  FROM (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) d
 WHERE @u IS NOT NULL;

-- ---------------------------------------------------------------------
-- A believable recent history for Ishita (orders, payments, deliveries, reviews),
-- dated relative to today so her dashboard looks current. Each order is added only once
-- (one per customer and listing), so importing this file again changes nothing.
-- ---------------------------------------------------------------------
SET @g1 := (SELECT id FROM gigs WHERE user_id = @u AND title = 'Responsive business website using HTML, CSS and JavaScript');
SET @g2 := (SELECT id FROM gigs WHERE user_id = @u AND title = 'I will design a professional business logo');
SET @s1 := (SELECT id FROM local_services WHERE user_id = @u AND title = 'Birthday party decoration');
-- order 1
SET @b := (SELECT id FROM users WHERE email = 'sneha@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g2, 'I will design a professional business logo', 1999, ROUND(1999 * 18 / 100), NULL, 'Logo for my home bakery "Sweet Crumbs". Warm colours, simple and friendly.', 'completed', 'paid', 'standard', 0, NOW() - INTERVAL 3600 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g2 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 1999, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 3600 HOUR, NOW() - INTERVAL 3600 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO deliveries (order_id, message, link, status, created_at, responded_at)
SELECT @o, 'Here are your final files. Thank you for the order!', 'https://example.com/delivery', 'accepted', NOW() - INTERVAL 3600 HOUR + INTERVAL 3 DAY, NOW() - INTERVAL 3600 HOUR + INTERVAL 4 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM deliveries WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 5, 'Loved the three logo options, and the final files came with a neat colour guide. Very professional.', 'Thank you Sneha! Wishing your bakery lots of success.', NOW() - INTERVAL 3600 HOUR + INTERVAL 6 DAY, 0, NOW() - INTERVAL 3600 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 2
SET @b := (SELECT id FROM users WHERE email = 'bhavna.pandya@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g1, 'Responsive business website using HTML, CSS and JavaScript', 5499, ROUND(5499 * 18 / 100), NULL, 'Website for our dental clinic: home, services, doctors and contact with Google Maps.', 'completed', 'paid', 'standard', 0, NOW() - INTERVAL 2640 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 5499, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 2640 HOUR, NOW() - INTERVAL 2640 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO deliveries (order_id, message, link, status, created_at, responded_at)
SELECT @o, 'Here are your final files. Thank you for the order!', 'https://example.com/delivery', 'accepted', NOW() - INTERVAL 2640 HOUR + INTERVAL 3 DAY, NOW() - INTERVAL 2640 HOUR + INTERVAL 4 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM deliveries WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 5, 'Our clinic website looks great on phones and loads fast. Ishita explained everything patiently.', 'It was a pleasure working with you, thank you!', NOW() - INTERVAL 2640 HOUR + INTERVAL 6 DAY, 0, NOW() - INTERVAL 2640 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 3
SET @b := (SELECT id FROM users WHERE email = 'harsh.pillai@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'service', @s1, 'Birthday party decoration', 2499, ROUND(2499 * 18 / 100), TIMESTAMP(DATE(NOW() + INTERVAL -73 DAY), '11:00:00'), 'Birthday party for my son (7 years), space and rocket theme, living room setup.', 'completed', 'paid', NULL, 0, NOW() - INTERVAL 1800 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @s1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 2499, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 1800 HOUR, NOW() - INTERVAL 1800 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 4, 'Lovely rocket-themed decoration and lights, arrived on time. Took a little longer to set up than expected.', 'Thanks Harsh, glad the kids enjoyed it!', NOW() - INTERVAL 1800 HOUR + INTERVAL 6 DAY, 0, NOW() - INTERVAL 1800 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 4
SET @b := (SELECT id FROM users WHERE email = 'deepak.patil@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g2, 'I will design a professional business logo', 999, ROUND(999 * 18 / 100), NULL, 'Minimal logo for my cycle repair shop, black and orange.', 'completed', 'paid', 'basic', 0, NOW() - INTERVAL 1152 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g2 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 999, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 1152 HOUR, NOW() - INTERVAL 1152 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO deliveries (order_id, message, link, status, created_at, responded_at)
SELECT @o, 'Here are your final files. Thank you for the order!', 'https://example.com/delivery', 'accepted', NOW() - INTERVAL 1152 HOUR + INTERVAL 3 DAY, NOW() - INTERVAL 1152 HOUR + INTERVAL 4 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM deliveries WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 5, 'Quick turnaround and exactly the clean, minimal style I asked for.', NULL, NULL, 0, NOW() - INTERVAL 1152 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 5
SET @b := (SELECT id FROM users WHERE email = 'kavya.ansari@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g1, 'Responsive business website using HTML, CSS and JavaScript', 2999, ROUND(2999 * 18 / 100), NULL, 'One-page website for my tuition classes with timings and a contact form.', 'completed', 'paid', 'basic', 0, NOW() - INTERVAL 600 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 2999, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 600 HOUR, NOW() - INTERVAL 600 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO deliveries (order_id, message, link, status, created_at, responded_at)
SELECT @o, 'Here are your final files. Thank you for the order!', 'https://example.com/delivery', 'accepted', NOW() - INTERVAL 600 HOUR + INTERVAL 3 DAY, NOW() - INTERVAL 600 HOUR + INTERVAL 4 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM deliveries WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 5, 'Simple one-page site for my tuition classes, done in four days. Highly recommended.', NULL, NULL, 0, NOW() - INTERVAL 600 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 6
SET @b := (SELECT id FROM users WHERE email = 'aarav@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'service', @s1, 'Birthday party decoration', 2499, ROUND(2499 * 18 / 100), TIMESTAMP(DATE(NOW() + INTERVAL -11 DAY), '11:00:00'), 'Pink and gold theme for my daughter''s 5th birthday, about 20 kids.', 'completed', 'paid', NULL, 0, NOW() - INTERVAL 288 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @s1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 2499, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 288 HOUR, NOW() - INTERVAL 288 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
INSERT INTO reviews (order_id, reviewer_id, rating, comment, provider_reply, reply_at, is_hidden, created_at)
SELECT @o, @b, 4, 'Beautiful decoration and she cleaned up afterwards too. Would book again.', NULL, NULL, 0, NOW() - INTERVAL 288 HOUR + INTERVAL 5 DAY
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM reviews WHERE order_id = @o);
-- order 7
SET @b := (SELECT id FROM users WHERE email = 'rohan@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g1, 'Responsive business website using HTML, CSS and JavaScript', 8999, ROUND(8999 * 18 / 100), NULL, 'Full website for my travel agency with a blog and enquiry form. Logo and photos attached.', 'in_progress', 'paid', 'premium', 0, NOW() - INTERVAL 96 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 8999, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 96 HOUR, NOW() - INTERVAL 96 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
-- order 8
SET @b := (SELECT id FROM users WHERE email = 'diya@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'gig', @g2, 'I will design a professional business logo', 1999, ROUND(1999 * 18 / 100), NULL, 'Logo for a new chai cafe called "Kulhad Corner".', 'pending', 'unpaid', 'standard', 0, NOW() - INTERVAL 3 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @g2 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'gig' AND item_id = @g2);
-- order 9
SET @b := (SELECT id FROM users WHERE email = 'sneha@example.com');
INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, status, payment_status, package_name, discount_amount, created_at)
SELECT @b, @u, 'service', @s1, 'Birthday party decoration', 2499, ROUND(2499 * 18 / 100), TIMESTAMP(DATE(NOW() + INTERVAL 3 DAY), '11:00:00'), 'First birthday decoration, jungle theme, terrace setup.', 'accepted', 'paid', NULL, 0, NOW() - INTERVAL 48 HOUR
  FROM DUAL WHERE @u IS NOT NULL AND @b IS NOT NULL AND @s1 IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
SET @o := (SELECT MIN(id) FROM orders WHERE seller_id = @u AND buyer_id = @b AND item_type = 'service' AND item_id = @s1);
INSERT INTO payments (order_id, buyer_id, amount, currency, razorpay_order_id, razorpay_payment_id, mode, status, created_at, paid_at)
SELECT @o, @b, 2499, 'INR', CONCAT('order_demo', @o), CONCAT('pay_demo', @o), 'demo', 'paid', NOW() - INTERVAL 48 HOUR, NOW() - INTERVAL 48 HOUR + INTERVAL 5 MINUTE
  FROM DUAL WHERE @o IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE order_id = @o);
