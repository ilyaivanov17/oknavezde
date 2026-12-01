-- ОкнаВезде / Stage B / VERIFY
-- Только чтение. Не изменяет данные и структуру.

SELECT DATABASE() AS selected_database, VERSION() AS mysql_version;
SHOW TABLE STATUS WHERE Name IN (
 'content_experts','blog_post_editorial','product_content_details',
 'portfolio_item_editorial','customer_review_publication_consents','content_workflow_history'
);

SHOW CREATE TABLE content_experts;
SHOW CREATE TABLE blog_post_editorial;
SHOW CREATE TABLE product_content_details;
SHOW CREATE TABLE portfolio_item_editorial;
SHOW CREATE TABLE customer_review_publication_consents;
SHOW CREATE TABLE content_workflow_history;

SELECT 'content_experts' AS table_name, COUNT(*) AS rows_count FROM content_experts
UNION ALL SELECT 'blog_post_editorial', COUNT(*) FROM blog_post_editorial
UNION ALL SELECT 'product_content_details', COUNT(*) FROM product_content_details
UNION ALL SELECT 'portfolio_item_editorial', COUNT(*) FROM portfolio_item_editorial
UNION ALL SELECT 'customer_review_publication_consents', COUNT(*) FROM customer_review_publication_consents
UNION ALL SELECT 'content_workflow_history', COUNT(*) FROM content_workflow_history;

-- Сколько уже опубликованных статей не имеют editorial approval.
SELECT COUNT(*) AS published_blog_posts_without_stage_b_approval
FROM blog_posts p
LEFT JOIN blog_post_editorial e ON e.post_id=p.id
WHERE p.status IN ('published','scheduled')
  AND p.publish_at IS NOT NULL AND p.publish_at<=NOW()
  AND (e.post_id IS NULL OR e.editorial_status<>'published');

-- Сколько опубликованных кейсов не имеют подтверждённого согласия/approval.
SELECT COUNT(*) AS portfolio_items_blocked_by_consent_or_review
FROM portfolio_items p
LEFT JOIN portfolio_item_editorial e ON e.item_id=p.id
WHERE p.is_published=1
  AND (e.item_id IS NULL OR e.consent_status<>'granted' OR e.editorial_status<>'published');

-- Сколько одобренных отзывов пока нельзя показывать из-за отсутствия согласия.
SELECT COUNT(*) AS approved_reviews_without_publication_consent
FROM customer_reviews r
LEFT JOIN customer_review_publication_consents c ON c.review_id=r.id
WHERE r.status='approved'
  AND (c.review_id IS NULL OR c.consent_status<>'granted');

-- Существующие защищённые таблицы: только контрольные количества.
SELECT 'price_items' AS table_name, COUNT(*) AS rows_count FROM price_items
UNION ALL SELECT 'pricing_options', COUNT(*) FROM pricing_options
UNION ALL SELECT 'pricing_settings', COUNT(*) FROM pricing_settings
UNION ALL SELECT 'leads', COUNT(*) FROM leads
UNION ALL SELECT 'lead_notes', COUNT(*) FROM lead_notes
UNION ALL SELECT 'lead_status_history', COUNT(*) FROM lead_status_history
UNION ALL SELECT 'shop_orders', COUNT(*) FROM shop_orders
UNION ALL SELECT 'shop_order_items', COUNT(*) FROM shop_order_items;
