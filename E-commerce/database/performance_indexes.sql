-- Performance indexes for ShopEase query patterns.
-- Run once in phpMyAdmin or with:
-- C:\xampp\mysql\bin\mysql.exe -uroot shopease < database\performance_indexes.sql

ALTER TABLE admin_notifications
  ADD INDEX idx_admin_notifications_unread_created (is_read, created_at);

ALTER TABLE orders
  ADD INDEX idx_orders_status_created (status, created_at),
  ADD INDEX idx_orders_created (created_at),
  ADD INDEX idx_orders_payment_method (payment_method),
  ADD INDEX idx_orders_user_created (user_id, created_at);

ALTER TABLE products
  ADD INDEX idx_products_active_created (is_active, created_at),
  ADD INDEX idx_products_active_featured_rating (is_active, is_featured, rating_avg),
  ADD INDEX idx_products_active_rating (is_active, rating_avg, rating_count),
  ADD INDEX idx_products_active_category_created (is_active, category_id, created_at),
  ADD INDEX idx_products_brand (brand),
  ADD FULLTEXT INDEX ft_products_search (name, brand, tags);

ALTER TABLE order_items
  ADD INDEX idx_order_items_product_quantity (product_id, quantity),
  ADD INDEX idx_order_items_product_total (product_id, total);

ALTER TABLE reviews
  ADD INDEX idx_reviews_product_approved_created (product_id, is_approved, created_at),
  ADD INDEX idx_reviews_created (created_at);

ALTER TABLE behavior_log
  ADD INDEX idx_behavior_user_event_created (user_id, event_type, created_at),
  ADD INDEX idx_behavior_session_created (session_id, created_at);

ALTER TABLE loyalty_transactions
  ADD INDEX idx_loyalty_user_created (user_id, created_at);

ALTER TABLE order_tracking
  ADD INDEX idx_order_tracking_order_created (order_id, created_at);

ALTER TABLE tracking
  ADD INDEX idx_tracking_order_created (order_id, created_at);
