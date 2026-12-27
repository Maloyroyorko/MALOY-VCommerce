<?php
declare(strict_types=1);
return static function(\PDO $pdo):void {
 $pdo->exec("CREATE TABLE IF NOT EXISTS oidc_grants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, session_digest CHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 client_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 scope VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, revoked_at TIMESTAMP NULL DEFAULT NULL,
 INDEX oidc_grant_owner(user_id,client_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
 ) ENGINE=InnoDB");
 $pdo->exec("CREATE TABLE IF NOT EXISTS oidc_codes (
 digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 grant_id BIGINT UNSIGNED NOT NULL,
 redirect_uri VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 challenge CHAR(43) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 nonce VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at TIMESTAMP NOT NULL, consumed_at TIMESTAMP NULL DEFAULT NULL,
 INDEX(expires_at), FOREIGN KEY(grant_id) REFERENCES oidc_grants(id) ON DELETE CASCADE
 ) ENGINE=InnoDB");
 $pdo->exec("CREATE TABLE IF NOT EXISTS oidc_access_tokens (
 digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 grant_id BIGINT UNSIGNED NOT NULL, expires_at TIMESTAMP NOT NULL,
 INDEX(expires_at), FOREIGN KEY(grant_id) REFERENCES oidc_grants(id) ON DELETE CASCADE
 ) ENGINE=InnoDB");
};
