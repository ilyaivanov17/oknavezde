-- ОкнаВезде / Stage B / ROLLBACK DIAGNOSTICS
-- Только чтение. Этот файл НЕ удаляет таблицы и НЕ изменяет данные.
-- Использовать после остановки редактирования и создания свежей резервной копии.
-- Стандартный откат выполняется возвратом предыдущих PHP-файлов; новые таблицы остаются.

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

-- Если в таблицах есть записи, не удалять их автоматически.
-- Физическое удаление структуры не входит в стандартный откат и требует
-- отдельного решения владельца после экспорта данных и проверки резервной копии.
