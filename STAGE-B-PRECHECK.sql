-- ОкнаВезде / Stage B / PRECHECK
-- Только чтение. Не изменяет данные и структуру.
-- Запускается в phpMyAdmin в выбранной БД cr154256_oknavez.

SELECT DATABASE() AS selected_database, VERSION() AS mysql_version;

-- Родительские таблицы и их движки. Все они должны существовать и быть InnoDB.
SHOW TABLE STATUS WHERE Name IN ('blog_posts','price_items','portfolio_items','customer_reviews');

-- Ключевые типы для внешних ключей Stage B.
SHOW FULL COLUMNS FROM blog_posts;
SHOW INDEX FROM blog_posts;
SHOW FULL COLUMNS FROM price_items;
SHOW INDEX FROM price_items;
SHOW FULL COLUMNS FROM portfolio_items;
SHOW INDEX FROM portfolio_items;
SHOW FULL COLUMNS FROM customer_reviews;
SHOW INDEX FROM customer_reviews;

-- Экспертная таблица должна отсутствовать до первой установки.
SHOW TABLES LIKE 'content_experts';
SHOW TABLES LIKE 'blog_post_editorial';
SHOW TABLES LIKE 'product_content_details';
SHOW TABLES LIKE 'portfolio_item_editorial';
SHOW TABLES LIKE 'customer_review_publication_consents';
SHOW TABLES LIKE 'content_workflow_history';

-- Контрольные количества без вывода персональных данных.
SELECT 'blog_posts' AS table_name, COUNT(*) AS rows_count FROM blog_posts
UNION ALL SELECT 'price_items', COUNT(*) FROM price_items
UNION ALL SELECT 'portfolio_items', COUNT(*) FROM portfolio_items
UNION ALL SELECT 'customer_reviews', COUNT(*) FROM customer_reviews;

-- Не продолжать, если родительская таблица отсутствует, не InnoDB,
-- типы ключей отличаются от подтверждённых или одна из Stage B таблиц уже есть
-- и её происхождение/структура не установлены.
