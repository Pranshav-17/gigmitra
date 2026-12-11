-- =====================================================================
-- GigMitra: refresh demo dates
-- The demo data was generated with dates up to October 2026. This moves the
-- ORIGINAL demo data forward so its newest order is from yesterday, which
-- makes dashboards ("last 30 days", upcoming visits, due dates) look current.
-- Nothing is deleted, and rows you created yourself are not touched.
-- Dates never move past "now", except scheduled home-service visits, which
-- may land in the coming days like real bookings.
-- Safe to import more than once: if the data is already recent, nothing moves.
-- =====================================================================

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
