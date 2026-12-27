<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\{AuditWriter,Logger};
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationRegressionTest extends TestCase
{
    private function database():PDO
    {
        if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
        return (new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
    }

    public function testMigrationReplayPreservesLedgerAndHistoricalAuditRows():void
    {
        $pdo=$this->database();
        $runner=new MigrationRunner($pdo,BASE_PATH.'/database/migrations');$runner->migrate();
        $marker=bin2hex(random_bytes(16));
        AuditWriter::end();
        AuditWriter::record($pdo,null,'fixture.m15','fixture',$marker);
        try{
            $ledger=$pdo->query('SELECT migration,batch,applied_at FROM schema_migrations ORDER BY id')->fetchAll();
            $files=array_map('basename',glob(BASE_PATH.'/database/migrations/*.php')?:[]);sort($files);
            $applied=array_column($ledger,'migration');sort($applied);
            self::assertSame($files,$applied);
            self::assertSame([],$runner->migrate());
            self::assertSame($ledger,$pdo->query('SELECT migration,batch,applied_at FROM schema_migrations ORDER BY id')->fetchAll());
            // Independently replay the additive audit migration on the already-migrated test schema.
            $migration=require BASE_PATH.'/database/migrations/20261227_140000_audit_request_correlation.php';$migration($pdo);
            $row=$pdo->prepare('SELECT action,object_id,request_id FROM audit_logs WHERE object_type=? AND object_id=?');
            $row->execute(['fixture',$marker]);self::assertSame(['action'=>'fixture.m15','object_id'=>$marker,'request_id'=>null],$row->fetch());
            $column=$pdo->query("SELECT CHARACTER_MAXIMUM_LENGTH,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='audit_logs' AND COLUMN_NAME='request_id'")->fetch();
            self::assertSame(24,(int)$column['CHARACTER_MAXIMUM_LENGTH']);self::assertSame('YES',$column['IS_NULLABLE']);
            self::assertSame(1,(int)$pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='audit_logs' AND INDEX_NAME='idx_audit_request_id'")->fetchColumn());
        }finally{$pdo->prepare("DELETE FROM audit_logs WHERE object_type='fixture' AND object_id=?")->execute([$marker]);}
    }

    public function testAuditWriteIsTransactionalAndContextDoesNotLeak():void
    {
        $pdo=$this->database();(new MigrationRunner($pdo,BASE_PATH.'/database/migrations'))->migrate();
        $marker=bin2hex(random_bytes(16));$id=bin2hex(random_bytes(12));
        $query=$pdo->prepare("SELECT action,request_id FROM audit_logs WHERE object_type='fixture' AND object_id=? ORDER BY id");
        try{
            $pdo->beginTransaction();AuditWriter::begin($id);
            AuditWriter::record($pdo,null,'fixture.rollback','fixture',$marker);
            $query->execute([$marker]);self::assertSame([['action'=>'fixture.rollback','request_id'=>$id]],$query->fetchAll());
            self::assertTrue($pdo->inTransaction());$pdo->rollBack();AuditWriter::end();
            $query->execute([$marker]);self::assertSame([],$query->fetchAll());
            $pdo->beginTransaction();AuditWriter::begin($id);
            AuditWriter::record($pdo,null,'fixture.commit','fixture',$marker);$pdo->commit();AuditWriter::end();
            AuditWriter::record($pdo,null,'fixture.cli','fixture',$marker);
            $query->execute([$marker]);self::assertSame([['action'=>'fixture.commit','request_id'=>$id],['action'=>'fixture.cli','request_id'=>null]],$query->fetchAll());
        }finally{
            AuditWriter::end();if($pdo->inTransaction())$pdo->rollBack();
            $pdo->prepare("DELETE FROM audit_logs WHERE object_type='fixture' AND object_id=?")->execute([$marker]);
        }
    }
}
