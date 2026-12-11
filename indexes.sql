-- GigMitra performance indexes. Run once in phpMyAdmin (SQL tab) after importing schema.sql.
-- They speed up the dashboards, listing pages, chat and notification bell as data grows.
USE gigmitra;
CREATE INDEX idx_orders_buyer   ON orders (buyer_id, status);
CREATE INDEX idx_orders_seller  ON orders (seller_id, status, payment_status);
CREATE INDEX idx_orders_item    ON orders (item_type, item_id);
CREATE INDEX idx_gigs_listing   ON gigs (status, category_id, created_at);
CREATE INDEX idx_services_list  ON local_services (status, category_id, created_at);
CREATE INDEX idx_messages_order ON messages (order_id, created_at);
CREATE INDEX idx_payments_order ON payments (order_id, status);
CREATE INDEX idx_payments_rzp   ON payments (razorpay_order_id);
