<?php
declare(strict_types=1);
return static function(PDO $pdo):void{
 $column=$pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='audit_logs' AND COLUMN_NAME='request_id'")->fetchColumn();
 if((int)$column===0)$pdo->exec('ALTER TABLE audit_logs ADD COLUMN request_id CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NULL');
 $index=$pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='audit_logs' AND INDEX_NAME='idx_audit_request_id'")->fetchColumn();
 if((int)$index===0)$pdo->exec('CREATE INDEX idx_audit_request_id ON audit_logs(request_id)');
};
