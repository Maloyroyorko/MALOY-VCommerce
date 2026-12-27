<?php
declare(strict_types=1);

return static function (\PDO $pdo): void {
    $tables = [
        "CREATE TABLE IF NOT EXISTS sellers (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        )",
        "CREATE TABLE IF NOT EXISTS categories (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE, active BOOLEAN NOT NULL DEFAULT TRUE
        )",
        "CREATE TABLE IF NOT EXISTS brands (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE, active BOOLEAN NOT NULL DEFAULT TRUE
        )",
        "CREATE TABLE IF NOT EXISTS products (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, seller_id BIGINT UNSIGNED NOT NULL,
            category_id BIGINT UNSIGNED NOT NULL, brand_id BIGINT UNSIGNED NULL,
            sku VARCHAR(64) NOT NULL UNIQUE, slug VARCHAR(120) NOT NULL UNIQUE,
            title VARCHAR(160) NOT NULL, description TEXT NOT NULL,
            price DECIMAL(12,2) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'BDT',
            status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CHECK (price >= 0), INDEX idx_catalogue (status,category_id,price,id),
            FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE RESTRICT,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
            FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT
        )",
        "CREATE TABLE IF NOT EXISTS product_variants (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
            sku VARCHAR(64) NOT NULL UNIQUE, label VARCHAR(120) NOT NULL,
            attributes_json JSON NOT NULL, price_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
            active BOOLEAN NOT NULL DEFAULT TRUE, CHECK (price_delta >= 0),
            UNIQUE KEY uq_variant_product (product_id,id),
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS inventory (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
            variant_id BIGINT UNSIGNED NOT NULL UNIQUE, quantity INT UNSIGNED NOT NULL DEFAULT 0,
            reserved_quantity INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CHECK (reserved_quantity <= quantity),
            FOREIGN KEY (product_id,variant_id) REFERENCES product_variants(product_id,id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS inventory_movements (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, inventory_id BIGINT UNSIGNED NOT NULL,
            actor_user_id BIGINT UNSIGNED NULL, quantity_before INT UNSIGNED NOT NULL,
            quantity_after INT UNSIGNED NOT NULL, reason VARCHAR(40) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (inventory_id) REFERENCES inventory(id) ON DELETE CASCADE,
            FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
        )",
        "CREATE TABLE IF NOT EXISTS product_images (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
            content_type VARCHAR(32) NOT NULL, image_bytes MEDIUMBLOB NOT NULL,
            width SMALLINT UNSIGNED NOT NULL, height SMALLINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )",
    ];
    foreach ($tables as $sql) $pdo->exec($sql . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
