-- Optional, manual-only data migration for the existing HoodHaven catalog.
-- Back up hoodhaven_new first. This file only updates products.colors.
-- It preserves existing color choices and is safe to run again.

USE hoodhaven_new;

DELIMITER //
DROP PROCEDURE IF EXISTS hoodhaven_product_color_variety_migration//
CREATE PROCEDURE hoodhaven_product_color_variety_migration()
BEGIN
    IF (SELECT COUNT(*) FROM categories) <> 4
        OR (SELECT COUNT(*) FROM categories
            WHERE slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')) <> 4
        OR (SELECT COUNT(*) FROM products WHERE is_active = 1) <> 80
        OR (SELECT COUNT(*)
            FROM products p
            JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1
              AND c.slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')) <> 80
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Color migration stopped: expected four categories and 80 active products.';
    END IF;

    IF EXISTS (
        SELECT c.slug
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
        WHERE c.slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')
        GROUP BY c.id, c.slug
        HAVING COUNT(p.id) <> 20
            OR SUM(CASE
                WHEN (c.slug = 'mens-children-hoodies' AND p.sku REGEXP '^MCH-[0-9]{3}$')
                  OR (c.slug = 'girls-children-hoodies' AND p.sku REGEXP '^GCH-[0-9]{3}$')
                  OR (c.slug = 'mens-hoodies' AND p.sku REGEXP '^MH-[0-9]{3}$')
                  OR (c.slug = 'girls-hoodies' AND p.sku REGEXP '^GH-[0-9]{3}$')
                THEN 0 ELSE 1
            END) <> 0
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Color migration stopped: product categories or SKUs do not match the expected catalog.';
    END IF;

    START TRANSACTION;

    UPDATE products p
    JOIN categories c ON c.id = p.category_id
    SET p.colors = CONCAT(
        CASE MOD(
            CAST(SUBSTRING_INDEX(p.sku, '-', -1) AS UNSIGNED) - 1
            + CASE c.slug
                WHEN 'mens-children-hoodies' THEN 0
                WHEN 'girls-children-hoodies' THEN 5
                WHEN 'mens-hoodies' THEN 10
                WHEN 'girls-hoodies' THEN 15
            END,
            20
        )
            WHEN 0 THEN 'Black'
            WHEN 1 THEN 'White'
            WHEN 2 THEN 'Charcoal'
            WHEN 3 THEN 'Grey'
            WHEN 4 THEN 'Navy Blue'
            WHEN 5 THEN 'Sky Blue'
            WHEN 6 THEN 'Royal Blue'
            WHEN 7 THEN 'Red'
            WHEN 8 THEN 'Maroon'
            WHEN 9 THEN 'Burgundy'
            WHEN 10 THEN 'Forest Green'
            WHEN 11 THEN 'Olive Green'
            WHEN 12 THEN 'Beige'
            WHEN 13 THEN 'Cream'
            WHEN 14 THEN 'Brown'
            WHEN 15 THEN 'Chocolate'
            WHEN 16 THEN 'Lavender'
            WHEN 17 THEN 'Purple'
            WHEN 18 THEN 'Pink'
            WHEN 19 THEN 'Mustard'
        END,
        ',',
        TRIM(BOTH ',' FROM REPLACE(
            CONCAT(',', p.colors, ','),
            CONCAT(
                ',',
                CASE MOD(
                    CAST(SUBSTRING_INDEX(p.sku, '-', -1) AS UNSIGNED) - 1
                    + CASE c.slug
                        WHEN 'mens-children-hoodies' THEN 0
                        WHEN 'girls-children-hoodies' THEN 5
                        WHEN 'mens-hoodies' THEN 10
                        WHEN 'girls-hoodies' THEN 15
                    END,
                    20
                )
                    WHEN 0 THEN 'Black'
                    WHEN 1 THEN 'White'
                    WHEN 2 THEN 'Charcoal'
                    WHEN 3 THEN 'Grey'
                    WHEN 4 THEN 'Navy Blue'
                    WHEN 5 THEN 'Sky Blue'
                    WHEN 6 THEN 'Royal Blue'
                    WHEN 7 THEN 'Red'
                    WHEN 8 THEN 'Maroon'
                    WHEN 9 THEN 'Burgundy'
                    WHEN 10 THEN 'Forest Green'
                    WHEN 11 THEN 'Olive Green'
                    WHEN 12 THEN 'Beige'
                    WHEN 13 THEN 'Cream'
                    WHEN 14 THEN 'Brown'
                    WHEN 15 THEN 'Chocolate'
                    WHEN 16 THEN 'Lavender'
                    WHEN 17 THEN 'Purple'
                    WHEN 18 THEN 'Pink'
                    WHEN 19 THEN 'Mustard'
                END,
                ','
            ),
            ','
        ))
    )
    WHERE p.is_active = 1
      AND c.slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies');

    COMMIT;
END//

CALL hoodhaven_product_color_variety_migration()//
DROP PROCEDURE hoodhaven_product_color_variety_migration//
DELIMITER ;
