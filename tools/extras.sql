-- =====================================================================
-- EXTRA DEMO DATA for the v3.1 features (all derived deterministically from the data above)
-- =====================================================================
INSERT INTO settings (k, v) VALUES
 ('site_name','GigMitra'), ('commission_percent','18'), ('min_payout','200'),
 ('email_notifications','1'), ('show_reset_link','1');

INSERT INTO cities (name, state) VALUES
 ('Ahmedabad','Gujarat'),('Surat','Gujarat'),('Vadodara','Gujarat'),('Rajkot','Gujarat'),('Gandhinagar','Gujarat'),
 ('Mumbai','Maharashtra'),('Pune','Maharashtra'),('Nagpur','Maharashtra'),('Delhi','Delhi'),('Gurugram','Haryana'),
 ('Noida','Uttar Pradesh'),('Lucknow','Uttar Pradesh'),('Jaipur','Rajasthan'),('Udaipur','Rajasthan'),('Indore','Madhya Pradesh'),
 ('Bhopal','Madhya Pradesh'),('Bengaluru','Karnataka'),('Mysuru','Karnataka'),('Hyderabad','Telangana'),('Chennai','Tamil Nadu'),
 ('Coimbatore','Tamil Nadu'),('Kochi','Kerala'),('Thiruvananthapuram','Kerala'),('Kolkata','West Bengal'),('Bhubaneswar','Odisha'),
 ('Patna','Bihar'),('Chandigarh','Chandigarh'),('Amritsar','Punjab'),('Goa','Goa'),('Visakhapatnam','Andhra Pradesh');

INSERT INTO coupons (code, kind, value, min_order, max_discount, valid_from, valid_until, usage_limit, is_active) VALUES
 ('WELCOME10','percent',10,300,150,'2026-01-01','2027-03-31',NULL,1),
 ('FLAT100','flat',100,800,NULL,'2026-01-01','2027-03-31',NULL,1),
 ('DIWALI25','percent',25,500,500,'2026-10-01','2026-11-15',200,1),
 ('STUDENT15','percent',15,200,200,'2026-01-01','2027-06-30',NULL,1),
 ('HOME200','flat',200,1500,NULL,'2026-06-01','2027-03-31',500,1),
 ('EXPIRED20','percent',20,0,300,'2026-01-01','2026-06-30',NULL,0);

-- A few past orders used coupons (the platform pays for the discount, providers still earn their full share)
UPDATE orders SET coupon_code = 'FLAT100', discount_amount = 100 WHERE price >= 800 AND MOD(id, 11) = 0 AND status <> 'cancelled';
UPDATE orders SET coupon_code = 'WELCOME10', discount_amount = LEAST(150, ROUND(price * 0.10)) WHERE price >= 300 AND MOD(id, 13) = 1 AND coupon_code IS NULL AND status <> 'cancelled';
UPDATE payments p JOIN orders o ON o.id = p.order_id SET p.amount = o.price - o.discount_amount;
UPDATE coupons c SET used_count = (SELECT COUNT(*) FROM orders o WHERE o.coupon_code = c.code);

-- Packages (Basic / Standard / Premium) for about 70% of gigs, add-ons for a third of them
INSERT INTO gig_packages (gig_id, tier, price, delivery_days, description)
SELECT id, 'basic', base_price, delivery_time_days, 'Core deliverable as described, one revision.' FROM gigs WHERE MOD(id, 10) < 7;
INSERT INTO gig_packages (gig_id, tier, price, delivery_days, description)
SELECT id, 'standard', ROUND(base_price * 1.6 / 10) * 10, delivery_time_days + 1, 'More detail and extras, three revisions.' FROM gigs WHERE MOD(id, 10) < 7;
INSERT INTO gig_packages (gig_id, tier, price, delivery_days, description)
SELECT id, 'premium', ROUND(base_price * 2.4 / 10) * 10, delivery_time_days + 2, 'Everything included, unlimited revisions and priority support.' FROM gigs WHERE MOD(id, 10) < 7;
INSERT INTO gig_addons (gig_id, title, price) SELECT id, 'Fast delivery (half the time)', ROUND(base_price * 0.3 / 10) * 10 FROM gigs WHERE MOD(id, 3) = 0;
INSERT INTO gig_addons (gig_id, title, price) SELECT id, 'Source files included', ROUND(base_price * 0.2 / 10) * 10 FROM gigs WHERE MOD(id, 3) = 0 AND MOD(id, 2) = 0;

-- Working hours: every provider who offers a home service works Mon-Sat 9:00-19:00
INSERT INTO provider_availability (provider_id, weekday, start_time, end_time)
SELECT p.user_id, d.n, IF(d.n = 7, NULL, '09:00:00'), IF(d.n = 7, NULL, '19:00:00')
FROM (SELECT DISTINCT user_id FROM local_services) p
JOIN (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7) d;

-- Favourites
INSERT IGNORE INTO favourites (user_id, item_type, item_id, created_at)
SELECT u.id, 'gig', g.id, TIMESTAMP(DATE_ADD(u.created_at, INTERVAL 3 DAY)) FROM users u JOIN gigs g ON MOD(u.id * 31 + g.id * 17, 97) = 0 AND g.status = 'active' WHERE u.role = 'customer';
INSERT IGNORE INTO favourites (user_id, item_type, item_id, created_at)
SELECT u.id, 'service', s.id, TIMESTAMP(DATE_ADD(u.created_at, INTERVAL 3 DAY)) FROM users u JOIN local_services s ON MOD(u.id * 29 + s.id * 13, 89) = 0 AND s.status = 'active' WHERE u.role = 'customer';

-- Digital orders: delivered work. Completed ones were accepted; some in-progress ones await acceptance or a revision.
INSERT INTO deliveries (order_id, message, link, status, feedback, created_at, responded_at)
SELECT id, 'Final files are ready. Please review and let me know if anything needs a change.', NULL, 'accepted', NULL,
       DATE_ADD(created_at, INTERVAL 2 DAY), DATE_ADD(created_at, INTERVAL 3 DAY)
FROM orders WHERE item_type = 'gig' AND status = 'completed';
INSERT INTO deliveries (order_id, message, link, status, created_at)
SELECT id, 'First version is ready for your review.', 'https://files.example.com/preview', 'submitted', DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM orders WHERE item_type = 'gig' AND status = 'in_progress' AND MOD(id, 3) = 0;
INSERT INTO deliveries (order_id, message, link, status, feedback, created_at, responded_at)
SELECT id, 'First draft delivered.', NULL, 'revision_requested', 'Please make the colours brighter and fix the spelling on page 2.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM orders WHERE item_type = 'gig' AND status = 'in_progress' AND MOD(id, 3) = 1;

-- Review replies from providers
UPDATE reviews SET provider_reply = 'Thank you so much for the kind words. It was a pleasure working with you!', reply_at = DATE_ADD(created_at, INTERVAL 1 DAY) WHERE rating >= 4 AND MOD(id, 3) = 0;
UPDATE reviews SET provider_reply = 'Sorry the experience was not perfect. I have noted your feedback and will do better next time.', reply_at = DATE_ADD(created_at, INTERVAL 1 DAY) WHERE rating <= 3 AND MOD(id, 2) = 0;

-- Provider ID verification: a third of approved providers are verified, new ones are waiting, a few were rejected
INSERT INTO provider_verifications (provider_id, doc_type, file_path, status, admin_note, submitted_at, reviewed_at)
SELECT id, ELT(MOD(id, 4) + 1, 'aadhaar', 'pan', 'driving_license', 'voter_id'), 'demo', 'approved', NULL, DATE_ADD(created_at, INTERVAL 2 DAY), DATE_ADD(created_at, INTERVAL 3 DAY)
FROM users WHERE role = 'provider' AND is_approved = 1 AND is_active = 1 AND MOD(id, 3) = 0;
UPDATE users SET is_verified = 1 WHERE id IN (SELECT provider_id FROM provider_verifications WHERE status = 'approved');
INSERT INTO provider_verifications (provider_id, doc_type, file_path, status, submitted_at)
SELECT id, 'aadhaar', 'demo', 'pending', DATE_ADD(created_at, INTERVAL 1 DAY) FROM users WHERE role = 'provider' AND is_approved = 0;
INSERT INTO provider_verifications (provider_id, doc_type, file_path, status, admin_note, submitted_at, reviewed_at)
SELECT id, 'pan', 'demo', 'rejected', 'The photo was blurry. Please upload a clearer image.', DATE_ADD(created_at, INTERVAL 2 DAY), DATE_ADD(created_at, INTERVAL 4 DAY)
FROM users WHERE role = 'provider' AND is_approved = 1 AND is_active = 1 AND MOD(id, 3) = 1 AND MOD(id, 7) = 0;

-- Disputes: a handful of paid orders were disputed; some refunded, some rejected, some still open
INSERT INTO disputes (order_id, opened_by, reason, status, admin_note, handled_by, created_at, resolved_at)
SELECT id, buyer_id,
       ELT(MOD(id, 3) + 1, 'The work delivered is not what was described in the listing.', 'The provider did not complete the job and stopped replying.', 'I was charged but the service was not done properly.'),
       ELT(MOD(id, 3) + 1, 'open', 'refunded', 'rejected'),
       ELT(MOD(id, 3) + 1, NULL, 'Verified with both sides. Full refund issued.', 'Work was delivered as described. No refund.'),
       IF(MOD(id, 3) = 0, NULL, 1), DATE_ADD(created_at, INTERVAL 4 DAY),
       IF(MOD(id, 3) = 0, NULL, DATE_ADD(created_at, INTERVAL 6 DAY))
FROM orders WHERE payment_status = 'paid' AND status IN ('in_progress','completed') AND MOD(id, 61) = 0 AND created_at < DATE_SUB(NOW(), INTERVAL 8 DAY);
UPDATE orders o JOIN disputes d ON d.order_id = o.id AND d.status = 'refunded' SET o.payment_status = 'refunded', o.status = IF(o.status = 'completed', 'completed', 'cancelled');
UPDATE payments p JOIN orders o ON o.id = p.order_id SET p.status = 'refunded' WHERE o.payment_status = 'refunded';
DELETE r FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.payment_status = 'refunded';

-- Provider payouts: older earnings were partly paid out, a few providers have a pending request
INSERT INTO payouts (provider_id, amount, method, status, reference, created_at, processed_at)
SELECT seller_id, FLOOR(SUM(price - commission_amount) * 0.5 / 100) * 100, CONCAT('UPI: user', seller_id, '@upi'), 'paid', CONCAT('UTR', 400000000 + seller_id * 7919),
       '2026-09-20 11:00:00', '2026-09-21 15:30:00'
FROM orders WHERE status = 'completed' AND payment_status = 'paid' AND created_at < '2026-09-15'
GROUP BY seller_id HAVING SUM(price - commission_amount) >= 2000;
INSERT INTO payouts (provider_id, amount, method, status, created_at)
SELECT seller_id, 500, CONCAT('UPI: user', seller_id, '@upi'), 'requested', DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM orders WHERE status = 'completed' AND payment_status = 'paid' GROUP BY seller_id HAVING SUM(price - commission_amount) >= 6000 AND MOD(seller_id, 4) = 0;
INSERT INTO payouts (provider_id, amount, method, status, admin_note, created_at, processed_at)
SELECT seller_id, 300, 'Bank transfer (account ending 0000)', 'rejected', 'Bank details looked incorrect. Please request again.', '2026-09-10 10:00:00', '2026-09-11 10:00:00'
FROM orders WHERE status = 'completed' AND payment_status = 'paid' GROUP BY seller_id HAVING SUM(price - commission_amount) >= 6000 AND MOD(seller_id, 4) = 1;

-- Notifications for recent activity
INSERT INTO notifications (user_id, message, link, is_read, created_at)
SELECT seller_id, CONCAT('New order #', id, ': ', item_title), CONCAT('order_detail.php?id=', id), IF(MOD(id, 3) = 0, 0, 1), created_at
FROM orders WHERE created_at > DATE_SUB(NOW(), INTERVAL 10 DAY);
INSERT INTO notifications (user_id, message, link, is_read, created_at)
SELECT buyer_id, CONCAT('Your order #', id, ' is now ', REPLACE(status, '_', ' ')), CONCAT('order_detail.php?id=', id), IF(MOD(id, 2) = 0, 0, 1), DATE_ADD(created_at, INTERVAL 3 HOUR)
FROM orders WHERE created_at > DATE_SUB(NOW(), INTERVAL 10 DAY) AND status <> 'pending';
INSERT INTO notifications (user_id, message, link, is_read, created_at)
SELECT 1, CONCAT('New report against user #', reported_user_id), 'admin_reports.php', 0, created_at FROM reports WHERE status = 'open';
INSERT INTO notifications (user_id, message, link, is_read, created_at)
SELECT 1, CONCAT(name, ' signed up as a provider and is waiting for approval'), 'admin_users.php?status=pending', 0, created_at FROM users WHERE role = 'provider' AND is_approved = 0;

-- Audit log of earlier admin actions
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'report_resolved', 'report', id, CONCAT('Report #', id, ' marked ', status), COALESCE(resolved_at, created_at) FROM reports WHERE status <> 'open';
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'provider_approved', 'user', id, CONCAT('Approved provider ', name), DATE_ADD(created_at, INTERVAL 1 DAY) FROM users WHERE role = 'provider' AND is_approved = 1 AND MOD(id, 4) = 0;
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'user_disabled', 'user', id, CONCAT('Disabled account of ', name), '2026-10-01 12:00:00' FROM users WHERE is_active = 0;
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'payout_paid', 'payout', id, CONCAT('Paid payout #', id, ' of Rs. ', amount), processed_at FROM payouts WHERE status = 'paid';
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'dispute_resolved', 'dispute', id, CONCAT('Dispute #', id, ' ', status), resolved_at FROM disputes WHERE status <> 'open';
INSERT INTO audit_log (admin_id, action, target_type, target_id, details, created_at)
SELECT 1, 'coupon_created', 'coupon', id, CONCAT('Created coupon ', code), '2026-09-30 10:00:00' FROM coupons;
