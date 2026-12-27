<?php
declare(strict_types=1);
return static function (\PDO $pdo): void {
    $tables=[
        "CREATE TABLE IF NOT EXISTS orders (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
            public_id CHAR(32) NOT NULL UNIQUE, request_key CHAR(32) NOT NULL,
            status ENUM('pending','paid','cancelled','expired') NOT NULL DEFAULT 'pending',
            currency CHAR(3) NOT NULL DEFAULT 'BDT', subtotal_minor BIGINT UNSIGNED NOT NULL,
            discount_minor BIGINT UNSIGNED NOT NULL, total_minor BIGINT UNSIGNED NOT NULL,
            shipping_address JSON NOT NULL, coupon_code VARCHAR(32) NULL,
            expires_at TIMESTAMP NOT NULL, paid_at TIMESTAMP NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_order_request(user_id,request_key), INDEX idx_order_expiry(status,expires_at,id),
            CHECK (discount_minor <= subtotal_minor), CHECK (total_minor = subtotal_minor-discount_minor),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        )",
        "CREATE TABLE IF NOT EXISTS order_items (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
            variant_id BIGINT UNSIGNED NOT NULL, title VARCHAR(160) NOT NULL, variant_label VARCHAR(120) NOT NULL,
            quantity SMALLINT UNSIGNED NOT NULL, unit_minor BIGINT UNSIGNED NOT NULL,
            UNIQUE KEY uq_order_variant(order_id,variant_id), CHECK (quantity BETWEEN 1 AND 99),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT
        )",
        "CREATE TABLE IF NOT EXISTS order_payments (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL UNIQUE,
            reference CHAR(32) NOT NULL UNIQUE, provider ENUM('local_test') NOT NULL,
            amount_minor BIGINT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS coupon_redemptions (
            order_id BIGINT UNSIGNED PRIMARY KEY, coupon_code VARCHAR(32) NOT NULL,
            discount_minor BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )",
    ];
    foreach($tables as $sql)$pdo->exec($sql.' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
