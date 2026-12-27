<?php
declare(strict_types=1);

return static function (\PDO $pdo): void {
    $tables = [
        "CREATE TABLE IF NOT EXISTS coupons (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(32) NOT NULL UNIQUE,
            kind ENUM('fixed','percent') NOT NULL, amount_minor BIGINT UNSIGNED NOT NULL,
            minimum_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
            maximum_discount_minor BIGINT UNSIGNED NULL, active BOOLEAN NOT NULL DEFAULT TRUE,
            starts_at TIMESTAMP NULL, ends_at TIMESTAMP NULL,
            CHECK (amount_minor > 0), CHECK (kind <> 'percent' OR amount_minor <= 10000),
            CHECK (ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at)
        )",
        "CREATE TABLE IF NOT EXISTS carts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE,
            coupon_id BIGINT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
        )",
        "CREATE TABLE IF NOT EXISTS cart_items (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cart_id BIGINT UNSIGNED NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL, variant_id BIGINT UNSIGNED NOT NULL,
            quantity SMALLINT UNSIGNED NOT NULL, unit_price_snapshot DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CHECK (quantity BETWEEN 1 AND 99), CHECK (unit_price_snapshot >= 0),
            UNIQUE KEY uq_cart_variant(cart_id,variant_id),
            FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id,variant_id) REFERENCES product_variants(product_id,id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS wishlists (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS wishlist_items (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, wishlist_id BIGINT UNSIGNED NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_wish_product(wishlist_id,product_id),
            FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )",
    ];
    foreach ($tables as $sql) $pdo->exec($sql . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
