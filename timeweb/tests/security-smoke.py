#!/usr/bin/env python3
"""Static security checks for the Timeweb Shared PHP backend."""
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
api = (ROOT / "api" / "index.php").read_text(encoding="utf-8")
rate_limit = (ROOT / "lib" / "rate-limit.php").read_text(encoding="utf-8")
installer = (ROOT / "install.php").read_text(encoding="utf-8")
migration = (ROOT / "security-migration.sql").read_text(encoding="utf-8")
htaccess = (ROOT / ".htaccess").read_text(encoding="utf-8")
private_htaccess = (ROOT / "private" / ".htaccess").read_text(encoding="utf-8")
readme = (ROOT / "README.md").read_text(encoding="utf-8")
gitignore = (ROOT.parent / ".gitignore").read_text(encoding="utf-8")

checks = {
    "lead endpoint invokes a rate limit": "enforceRateLimit('lead_submit'," in api,
    "API bounds JSON request payloads": "CONTENT_LENGTH" in api and "65536" in api and "payload_too_large" in api,
    "API validates and caps add-on options": "count($s['addOns'])>3" in api and "'mosquito_net','sill','child_lock'" in api,
    "admin login invokes a rate limit": "enforceRateLimit('admin_login'," in api,
    "API loads the shared, integration-tested rate limiter": "require_once dirname(__DIR__) . '/lib/rate-limit.php';" in api and (ROOT / "lib" / "rate-limit.php").is_file() and "rateLimitAllowed(" in api,
    "rate limiter serializes same-client checks with a bounded advisory lock": "GET_LOCK(?, ?)" in rate_limit and "rateLimitLockName(" in rate_limit,
    "rate limiter checks and inserts while holding the lock": rate_limit.index("SELECT COUNT(*)") < rate_limit.index("INSERT INTO api_rate_limits") < rate_limit.index("SELECT RELEASE_LOCK(?)"),
    "rate limiter always attempts lock release": "finally {" in rate_limit and "RELEASE_LOCK(?)" in rate_limit,
    "rate limiter fails closed on lock timeout": "throw new RateLimitLockUnavailable" in rate_limit,
    "rate limiter validates fingerprint and bucket inputs": "preg_match('/^[a-f0-9]{64}$/'" in rate_limit and "strlen($bucket) > 24" in rate_limit,
    "admin login, logout and writes enforce same-origin": api.count("requireSameOrigin();") >= 3 and "function requireSameOrigin(): void" in api,
    "API does not require mbstring": "mb_strlen(" not in api and "function textLength(" in api,
    "lead API checks consent storage before insert": "tableHasColumns($pdo, 'leads', ['consent_version', 'consent_at'])" in api,
    "lead INSERT persists consent version and timestamp": "consent_version,consent_at" in api and "NOW()" in api,
    "admin API returns consent evidence": "'consentVersion'=>" in api and "'consentAt'=>" in api,
    "fresh installs create consent columns": "consent_version VARCHAR(40) NULL" in installer and "consent_at TIMESTAMP NULL" in installer,
    "installer uses exclusive config creation": "fopen($configPath,'x')" in installer,
    "installer stores a consent text version": "'consent_version'=>'timeweb-shared-v1'" in installer,
    "migration creates rate-limit storage": "CREATE TABLE IF NOT EXISTS api_rate_limits" in migration,
    "migration adds consent columns independently": migration.count("COLUMN_NAME = 'consent_version'") == 1 and migration.count("COLUMN_NAME = 'consent_at'") == 1,
    "HTTP access to private path is denied": "RewriteRule ^private(?:/|$) - [F,L,NC]" in htaccess,
    "SQL migrations and deployment docs are not public": r'FilesMatch "(?i)\.(sql|md)$"' in htaccess,
    "private directory denies access": "Require all denied" in private_htaccess,
    "existing deployments are told to import migration": "security-migration.sql" in readme,
    "runtime config paths are ignored by git": "**/config.php" in gitignore and "**/config.php.*" in gitignore and "**/config.local.php" in gitignore,
    "permissions policy header is syntactically complete": "header('Permissions-Policy: camera=(), microphone=(), geolocation=()');" in api,
}
failed = [name for name, passed in checks.items() if not passed]
for name, passed in checks.items():
    print(("PASS " if passed else "FAIL ") + name)
if failed:
    raise SystemExit(1)
print(f"PASS {len(checks)} Timeweb security checks")
