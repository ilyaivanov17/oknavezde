#!/usr/bin/env python3
"""Static smoke checks for the OKNA VEZDE R5 package.

Usage:
    python3 qa_smoke.py /path/to/extracted/package

Requires PHP CLI (uses tests/php/run_tests.php for logic regression tests).
Node.js is optional and used when available.
This does NOT replace staging tests against the real MySQL database / Timeweb host.
"""
from __future__ import annotations

import shutil
import subprocess
import sys
from pathlib import Path


def run(command: list[str]) -> tuple[int, str]:
    proc = subprocess.run(command, text=True, stdout=subprocess.PIPE, stderr=subprocess.STDOUT)
    return proc.returncode, proc.stdout.strip()


def fail(message: str) -> None:
    raise SystemExit(f"FAIL: {message}")


def main() -> int:
    if len(sys.argv) != 2:
        fail("укажите путь к распакованному каталогу пакета")
    root = Path(sys.argv[1]).resolve()
    if not root.is_dir():
        fail(f"каталог не найден: {root}")

    php = shutil.which("php")
    if not php:
        fail("PHP CLI не найден")

    # Исключаем служебные/локальные каталоги из линта.
    php_files = sorted(
        p for p in root.rglob("*.php")
        if "_audit" not in p.parts and "_build" not in p.parts
        and "node_modules" not in p.parts and ".git" not in p.parts and ".next" not in p.parts
    )
    if not php_files:
        fail("PHP-файлы не найдены")
    for file in php_files:
        code, output = run([php, "-l", str(file)])
        if code:
            fail(f"PHP syntax: {file.relative_to(root)}\n{output}")
    print(f"PASS PHP syntax: {len(php_files)} files")

    node = shutil.which("node")
    js_files = sorted(
        p for p in root.rglob("*.js")
        if "_audit" not in p.parts and "_build" not in p.parts
    )
    if node:
        for file in js_files:
            code, output = run([node, "--check", str(file)])
            if code:
                fail(f"JavaScript syntax: {file.relative_to(root)}\n{output}")
        print(f"PASS JavaScript syntax: {len(js_files)} files")
    else:
        print("SKIP JavaScript syntax: Node.js не найден")

    # Запуск регрессионных тестов чистой логики (без БД).
    unit = root / "tests" / "php" / "run_tests.php"
    if unit.is_file():
        code, output = run([php, str(unit)])
        if code:
            fail(f"unit tests\n{output}")
        print("PASS unit tests (run_tests.php)")
    else:
        fail("tests/php/run_tests.php не найден")

    store = (root / "modules/store/public.php").read_text(encoding="utf-8")
    admin = (root / "admin/router.php").read_text(encoding="utf-8")
    orders = (root / "admin/orders.php").read_text(encoding="utf-8")
    search = (root / "modules/search/public.php").read_text(encoding="utf-8")
    header = (root / "includes/header.php").read_text(encoding="utf-8")
    bootstrap = (root / "includes/bootstrap.php").read_text(encoding="utf-8")
    r5_sql = (root / "shop-schema-r5.sql").read_text(encoding="utf-8")
    r5_install = (root / "R5-INSTALL.md").read_text(encoding="utf-8")
    blog = (root / "includes/blog.php").read_text(encoding="utf-8")
    blog_public = (root / "modules/blog/public.php").read_text(encoding="utf-8")
    feed = (root / "modules/blog/feed.php").read_text(encoding="utf-8")
    importer = (root / "tools/import_blog_content.php").read_text(encoding="utf-8")
    index_src = (root / "index.php").read_text(encoding="utf-8")
    portfolio = (root / "modules/portfolio/public.php").read_text(encoding="utf-8")
    portfolio_admin = (root / "admin/router.php").read_text(encoding="utf-8")
    portfolio_sql = (root / "portfolio-reviews-r10.sql").read_text(encoding="utf-8")
    product_sql = (root / "product-content-r10.sql").read_text(encoding="utf-8")
    lead_sql = (root / "leads-workflow-r10.sql").read_text(encoding="utf-8")
    portfolio_public = (root / "modules/portfolio/public.php").read_text(encoding="utf-8")
    mobile_js = (root / "assets/site.js").read_text(encoding="utf-8")
    if "RewriteRule ^admin/leads(?:/\\d+)?/?$" not in (root / ".htaccess").read_text(encoding="utf-8"):
        fail("stage10 admin lead detail rewrite")
    if "R10-PRODUCTION-RUNBOOK.md" not in (root / "UPDATE-FILES-R10.txt").read_text(encoding="utf-8") or "OKNAVEZDE-STORE-R10-stage10.zip" not in (root / "R10-PRODUCTION-RUNBOOK.md").read_text(encoding="utf-8"):
        fail("stage10 production runbook")
    if (root / "config.php").exists():
        fail("stage10 archive must not contain live config.php")
    print("PASS stage10 production guardrails and deployment runbook")

    gitignore = (root / ".gitignore").read_text(encoding="utf-8")
    uploads_htaccess_path = root / "uploads" / "blog" / ".htaccess"
    deployment_config_files = [
        p for p in root.rglob("config.php")
        if not any(part in {"node_modules", ".git", ".next", "out"} for part in p.parts)
    ]
    if deployment_config_files or any((root / name).exists() for name in ("config.php.backup", "config.php.before_db_fix")):
        fail("repository snapshot must not contain deployment configuration or backups")
    if "**/config.php" not in gitignore or "**/config.php.*" not in gitignore or "**/config.local.php" not in gitignore:
        fail("root and nested deployment configuration must be ignored by git")
    if "function csv_safe_cell" not in bootstrap or "csv_safe_cell" not in (root / "tests/php/run_tests.php").read_text(encoding="utf-8"):
        fail("CSV formula injection guard and regression tests")
    if not uploads_htaccess_path.is_file():
        fail("blog uploads directory protection")
    uploads_htaccess = uploads_htaccess_path.read_text(encoding="utf-8")
    if "Require all denied" not in uploads_htaccess or "php" not in uploads_htaccess.lower():
        fail("blog uploads must deny executable PHP files")
    print("PASS security fixes: secrets excluded, CSV cells neutralized, uploads protected")

    mobile_header = (root / "includes/header.php").read_text(encoding="utf-8")
    if "event.key === 'Escape'" not in mobile_js or "aria-expanded" not in mobile_js or "skip-link" not in mobile_header:
        fail("stage9 accessible mobile menu")
    if "prefers-reduced-motion" not in (root / "assets/site.css").read_text(encoding="utf-8"):
        fail("stage9 reduced motion")
    print("PASS stage9 accessible mobile menu, skip link, and reduced motion")

    if "BreadcrumbList" not in bootstrap or "$breadcrumb = breadcrumb_jsonld" not in portfolio_public:
        fail("stage8 breadcrumb structured data")
    if "'@type'=>'ItemList'" not in store or "seo-copy" not in index_src:
        fail("stage8 catalog ItemList and landing SEO content")
    if "/portfolio" not in index_src or "/reviews" not in index_src:
        fail("stage8 internal routes")
    print("PASS stage8 SEO breadcrumbs, catalog ItemList, landing content, and internal links")

    if "CREATE TABLE IF NOT EXISTS lead_notes" not in lead_sql or "CREATE TABLE IF NOT EXISTS lead_status_history" not in lead_sql:
        fail("stage7 lead workflow migration")
    if "in_progress" not in lead_sql or "lost" not in lead_sql:
        fail("stage7 lead statuses")
    if "lead_status_history" not in admin or "lead_notes" not in admin or "admin/leads/" not in admin:
        fail("stage7 lead detail/history/notes")
    print("PASS stage7 lead statuses, notes, history, and detail workflow")

    if "CREATE TABLE IF NOT EXISTS product_content" not in product_sql:
        fail("stage6 product content migration")
    if "LEFT JOIN product_content" not in store or "store-product-photo" not in store or "store-config-details" not in store:
        fail("stage6 product details rendering")
    if "contentSt->execute" not in admin or "short_description" not in admin:
        fail("stage6 product content admin")
    print("PASS stage6 product content migration, admin editing, and public rendering")

    if "['/portfolio','/reviews']" not in index_src or "modules/portfolio/public.php" not in index_src:
        fail("portfolio/reviews public routes")
    if "r.status='approved'" not in portfolio or "review_submit" not in portfolio:
        fail("reviews moderation and rate limit")
    if "verify_csrf()" not in portfolio or "verify_csrf()" not in portfolio_admin:
        fail("portfolio/reviews CSRF")
    if "CREATE TABLE IF NOT EXISTS portfolio_items" not in portfolio_sql or "CREATE TABLE IF NOT EXISTS customer_reviews" not in portfolio_sql:
        fail("stage5 migration")
    if "admin/portfolio" not in portfolio_admin or "admin/reviews" not in portfolio_admin:
        fail("stage5 admin sections")
    print("PASS portfolio/reviews routes, moderation, CSRF, rate limit, and migration")

    sitejs = (root / "assets/site.js").read_text(encoding="utf-8")
    prices_api = (root / "api/prices.php").read_text(encoding="utf-8")
    r9sql = (root / "shop-schema-r9.sql").read_text(encoding="utf-8")
    htaccess = (root / ".htaccess").read_text(encoding="utf-8")
    robots = (root / "robots.txt").read_text(encoding="utf-8")
    sitemap = (root / "sitemap.php").read_text(encoding="utf-8")

    checks = {
        "checkout strict consent": "($_POST['consent']??'')!=='1'" in store,
        "checkout missing consent storage returns 503": "consent_storage_unavailable" in store and "http_response_code(503)" in store and "table_has_columns" in store,
        "R5 migration checks each consent column independently": r5_sql.count("COLUMN_NAME = 'consent_version'") == 2 and r5_sql.count("COLUMN_NAME = 'consent_at'") == 2,
        "R5 runbook requires migration before new PHP code": "до загрузки" in r5_install.lower() and "не сохраняет" in r5_install.lower(),
        "checkout shared phone validation": "validate_phone(" in store and "function validate_phone(" in bootstrap,
        "checkout nonce": "okna_checkout_nonce" in store,
        "consent evidence persisted": "consent_version" in store and "consent_at" in store and "consent_version" in bootstrap,
        "order rate limit": "rl_hit('order_submit'" in store,
        "lead consent evidence": "consent_version" in (root / "api/lead.php").read_text(encoding="utf-8") and "table_has_columns" in (root / "api/lead.php").read_text(encoding="utf-8"),
        "lead rate limit": "rl_hit('lead_submit'" in (root / "api/lead.php").read_text(encoding="utf-8"),
        "admin login IP rate limit": "rl_blocked('admin_login_fail'" in admin and "rl_hit('admin_login_fail'" in admin,
        "admin logout uses POST and CSRF": "if ($_SERVER['REQUEST_METHOD']==='POST')" in admin and "if (!verify_csrf())" in admin,
        "admin pages no-store": "no-store, private" in admin and "no-store, private" in orders and "OKNA_ADMIN_PRIVATE" in htaccess,
        "admin X-Robots-Tag": "X-Robots-Tag" in htaccess,
        "SQL LIKE wildcard escaping": "ESCAPE '!'" in search and "escape_like_pattern" in search and "function escape_like_pattern" in bootstrap,
        "asset cache busting": "filemtime" in header and "filesize" in header,
        "deployment docs protected": "BASE-DEPENDENCIES" in htaccess and "README-DOCS-LINK" in htaccess,
        "internal dirs protected": "^(?:includes|modules)(?:/|$)" in htaccess,
        "canonical host redirect": "RewriteCond %{HTTP_HOST}" in htaccess and "R=301" in htaccess,
        "no HTTPS redirect loop": "RewriteCond %{HTTPS}" not in htaccess,
        "no sitemap redirect loop": "sitemap\\.php$" not in htaccess,
        "sitemap served": "sitemap\\.xml" in htaccess,
        "robots host directive": "Host: https://edarabota.ru" in robots,
        "sitemap includes /blog": "'/blog'" in sitemap,
        "breadcrumb helper": "breadcrumb_jsonld" in bootstrap and "BreadcrumbList" in bootstrap,
        "404 suppresses canonical": "noCanonical" in store and "empty($noCanonical)" in header,
        "secret files protected": "config\\.php\\." in htaccess and "\\.ht(?:access|passwd)" in htaccess,
        "blog reading time": "blog_reading_time" in blog and "blog_reading_time" in blog_public,
        "blog share links": "blog_share_url" in blog and "blog_share_url" in blog_public,
        "blog related posts": "blog_related_posts" in blog and "blog_related_posts" in blog_public,
        "rss feed": "application/rss+xml" in feed and "feed.xml" in (root / "index.php").read_text(encoding="utf-8"),
        "rss autodiscovery": "application/rss+xml" in header,
        "admin dashboard": "admin-stats" in admin,
        "csv export": "csv_response" in bootstrap and "export=csv" in admin and "export=csv" in orders,
        "blog content importer cli-only": "PHP_SAPI !== 'cli'" in importer,
        "blog content importer inserts posts": "INSERT INTO blog_posts" in importer,
        "quiz multi-step": "quiz-step" in index_src and "quiz-next" in index_src and "quiz-step" in sitejs,
        "quiz preserves lead fields": all(n in index_src for n in ('name="construction"', 'name="productId"', 'name="phone"', 'name="consent"', 'name="width"', 'name="sashCount"')),
        "faq section": "faq-item" in index_src,
        "guide body": "guide-body" in index_src,
        "pricing options migration": "pricing_options" in r9sql and "glass_double_surcharge" in r9sql,
        "glass field in quiz": 'name="glass"' in index_src,
        "glass in store form": "spec[glass]" in store,
        "server pricing factors": "glass_double_surcharge" in bootstrap and "sash_factor_one" in bootstrap,
        "api returns options": "'options'=>$options" in prices_api,
        "3d rotate": "window-rotate" in index_src and "window-rotate-btn" in sitejs,
        "brand label": "window-brand" in index_src and "window-brand" in sitejs,
        "brand pages query live catalog": "FROM price_items WHERE name LIKE ?" in index_src and "profileSearchTerms" in index_src,
        "KOMMERLING catalog alias": "'kommerling'=>'KOMMERLING'" in index_src,
        "brand index contains only available catalog brands": "foreach($availableProfiles as $slug=>$name)" in index_src,
        "empty blog list noindex": "if ($total === 0) $robots = 'noindex, follow';" in blog_public,
        "empty portfolio and reviews noindex": "noindex, follow" in portfolio and "!$portfolioRows" in portfolio and "!$reviewRows" in portfolio,
        "portfolio database failure is 503": "http_response_code(503)" in portfolio and "$portfolioError" in portfolio,
        "blog importer creates drafts only": "'draft', NULL" in importer,
        "sitemap shop is data-gated": "if ($shopHasItems) { $urls[]='/shop'" in sitemap,
        "sitemap portfolio/reviews are data-gated": "if ($portfolioHasPublicItems) $urls[]='/portfolio';" in sitemap and "if ($reviewsHavePublicItems) $urls[]='/reviews';" in sitemap,
        "sitemap does not seed empty trust/blog/catalog paths": "'/shop'" not in sitemap.split("$urls=[",1)[1].split(";",1)[0] and "'/portfolio'" not in sitemap.split("$urls=[",1)[1].split(";",1)[0] and "'/reviews'" not in sitemap.split("$urls=[",1)[1].split(";",1)[0],
        "store database failures return 503": "http_response_code(503)" in store and "Корзина временно недоступна" in store and "Оформление временно недоступно" in store,
        "store distinguishes unavailable catalog from missing item": "if (!$pdo || $configureLookupFailed) { http_response_code(503)" in store and "if(!$selected){http_response_code(404);" in store,
        "empty shop catalog is noindex": "elseif (!$products) { $robots='noindex, follow'; }" in store,
    }
    for name, ok in checks.items():
        if not ok:
            fail(name)
        print(f"PASS {name}")

    # Валидация данных контента: уникальные slug и корректные рубрики.
    import re
    slugs = re.findall(r"'slug'\s*=>\s*'([a-z0-9-]+)'", importer)
    cats = re.findall(r"'category_slug'\s*=>\s*'([a-z0-9-]+)'", importer)
    known = {"novinki-okon", "sovety-pokupatelyam", "sravnenie-okon", "tehnologii-i-furnitura", "okna-dlya-raznyh-pomeshcheniy"}
    if len(slugs) < 5:
        fail("blog content: меньше 5 статей")
    if len(set(slugs)) != len(slugs):
        fail("blog content: дубликаты slug")
    if not set(cats).issubset(known):
        fail(f"blog content: неизвестная рубрика {set(cats) - known}")
    if len(cats) != len(slugs):
        fail("blog content: число рубрик не совпадает с числом статей")
    print(f"PASS blog content ({len(slugs)} статей, slug уникальны, рубрики корректны)")

    # Stage B: additive schema and explicit editorial/consent gates.
    migration = (root / "stage-b-migration.sql").read_text(encoding="utf-8").upper()
    precheck = (root / "STAGE-B-PRECHECK.sql").read_text(encoding="utf-8")
    verify = (root / "STAGE-B-VERIFY.sql").read_text(encoding="utf-8")
    rollback = (root / "STAGE-B-ROLLBACK-PLAN.md").read_text(encoding="utf-8")
    required_tables = ["CONTENT_EXPERTS", "BLOG_POST_EDITORIAL", "PRODUCT_CONTENT_DETAILS", "PORTFOLIO_ITEM_EDITORIAL", "CUSTOMER_REVIEW_PUBLICATION_CONSENTS", "CONTENT_WORKFLOW_HISTORY"]
    if any(f"CREATE TABLE IF NOT EXISTS {table}" not in migration for table in required_tables):
        fail("stage B additive table definitions")
    import re
    migration_sql = re.sub(r"--.*", "", migration)
    if re.search(r"(?im)^\s*(DROP|TRUNCATE|DELETE|REPLACE|ALTER|UPDATE|INSERT)\b", migration_sql):
        fail("stage B migration must contain CREATE TABLE only")
    if "SHOW FULL COLUMNS FROM customer_reviews" not in precheck or "SHOW CREATE TABLE" not in verify:
        fail("stage B precheck/verify diagnostics")
    if "Автоматический SQL" not in rollback:
        fail("stage B rollback plan must document non-destructive rollback")
    if "editorial_status='published'" not in blog_public or "INNER JOIN blog_post_editorial" not in blog_public:
        fail("stage B blog publication gate")
    if "customer_review_publication_consents" not in portfolio or "publish_consent" not in portfolio:
        fail("stage B review consent gate")
    if "portfolio_item_editorial" not in portfolio or "e.consent_status='granted'" not in portfolio:
        fail("stage B portfolio publication gate")
    product_page = (root / "modules/store/product.php").read_text(encoding="utf-8")
    index_src = (root / "index.php").read_text(encoding="utf-8")
    if "product_content_details" not in store or "editorial_status='published'" not in store:
        fail("stage B product details gate")
    if "modules/store/product.php" not in index_src or "editorial_status='published'" not in product_page or "@type'=>'Product'" not in product_page:
        fail("stage B indexable product page")
    if "stage_b_transition_allowed" not in admin or "admin/experts" not in admin or "save_product_details" not in admin:
        fail("stage B workflow/admin experts/separate product editor")
    print("PASS Stage B additive migration, diagnostics, workflow, consent and publication gates")

    print("NOTE: SQL migration execution, sessions, API integration, and real HTTP headers still require staging with MySQL 8.4 / Timeweb.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
