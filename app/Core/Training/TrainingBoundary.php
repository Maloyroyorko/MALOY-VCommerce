<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Training;

use MaloyVCommerce\Core\Config;
use RuntimeException;

/** Local fixture commands only. This is not a general deployment security boundary. */
final class TrainingBoundary {
    public static function assertFixtureScope(Config $config): void {
        if (!in_array($config->get('app.env'), ['local', 'testing'], true)
            || $config->get('app.url') !== 'http://127.0.0.1:8080'
            || $config->get('db.connection') !== 'mysql'
            || !in_array($config->get('db.host'), ['mysql', '127.0.0.1', 'localhost'], true)
            || (string)$config->get('db.port') !== '3306'
            || !in_array($config->get('db.database'), ['maloy_vcommerce', 'maloy_vcommerce_test'], true)) {
            throw new RuntimeException('Training fixtures require the documented local or test database and loopback configuration.');
        }
    }
}
