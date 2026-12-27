<?php
declare(strict_types=1);

return static function(PDO $pdo):void {
 $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limit_windows (
  scope ENUM('auth','read','write','oidc') NOT NULL,
  bucket TINYINT UNSIGNED NOT NULL,
  window_start BIGINT UNSIGNED NOT NULL,
  hits SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY(scope,bucket)
 ) ENGINE=InnoDB");
};
