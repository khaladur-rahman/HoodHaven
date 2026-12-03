-- HoodHaven mobile-login and four-category migration.
-- One-time migration for the existing hoodhaven_new schema.
-- Back up hoodhaven_new first. This file must stop at preflight until the
-- duplicate/missing mobile numbers reported by the procedure are corrected.
-- It never rewrites users.phone or deletes users, orders, order_items, or old products.

USE hoodhaven_new;

DELIMITER //
DROP PROCEDURE IF EXISTS hoodhaven_mobile_catalog_migration//
CREATE PROCEDURE hoodhaven_mobile_catalog_migration()
BEGIN
    IF EXISTS (
        SELECT 1
        FROM users
        WHERE NOT (
            REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', '')
                REGEXP '^01[3-9][0-9]{8}$'
            OR REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', '')
                REGEXP '^(8801[3-9][0-9]{8}|[+]8801[3-9][0-9]{8})$'
        )
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migration stopped: correct missing or invalid customer mobile numbers first.';
    END IF;

    IF EXISTS (
        SELECT canonical_phone
        FROM (
            SELECT CASE
                WHEN cleaned_phone REGEXP '^01[3-9][0-9]{8}$' THEN CONCAT('+88', cleaned_phone)
                WHEN cleaned_phone REGEXP '^8801[3-9][0-9]{8}$' THEN CONCAT('+', cleaned_phone)
                ELSE cleaned_phone
            END AS canonical_phone
            FROM (
                SELECT REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', '') AS cleaned_phone
                FROM users
            ) AS cleaned_users
        ) AS normalized_users
        GROUP BY canonical_phone
        HAVING COUNT(*) > 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migration stopped: duplicate customer mobile numbers must be corrected before unique mobile login is enabled.';
    END IF;

    IF (SELECT COUNT(*) FROM categories) <> 3
        OR NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'hoodies')
        OR NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'sweatshirts')
        OR NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'winter-layers')
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migration stopped: expected the original Hoodies, Sweatshirts, and Winter layers categories.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'sku'
    ) OR EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'phone_canonical'
    ) OR EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'uq_users_phone_canonical'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migration stopped: schema already appears migrated; do not run this one-time file twice.';
    END IF;

-- Keep email data for existing accounts/orders, but make email optional going forward.
ALTER TABLE users MODIFY email VARCHAR(190) NULL;
ALTER TABLE orders MODIFY email VARCHAR(190) NULL;

-- The generated key normalizes equivalent local/international inputs for
-- uniqueness without changing the customer's stored phone value.
ALTER TABLE users
    ADD COLUMN phone_canonical VARCHAR(16)
    GENERATED ALWAYS AS (
        CASE
            WHEN LEFT(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', ''), 2) = '01'
                THEN CONCAT('+88', REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', ''))
            WHEN LEFT(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', ''), 4) = '+880'
                THEN REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', '')
            WHEN LEFT(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', ''), 3) = '880'
                THEN CONCAT('+', REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '-', ''), '(', ''), ')', ''))
            ELSE NULL
        END
    ) PERSISTENT;
ALTER TABLE users ADD UNIQUE KEY uq_users_phone_canonical (phone_canonical);

-- Add unique SKUs while retaining old product rows for existing order references.
ALTER TABLE products ADD sku VARCHAR(50) NULL AFTER category_id;
UPDATE products SET sku = CONCAT('LEGACY-', id);
ALTER TABLE products MODIFY sku VARCHAR(50) NOT NULL;
ALTER TABLE products ADD UNIQUE KEY uq_products_sku (sku);

START TRANSACTION;

UPDATE categories SET name = 'Men''s Children Hoodies', slug = 'mens-children-hoodies',
    description = 'Warm everyday hoodies for boys and young explorers.'
WHERE slug = 'hoodies';
UPDATE categories SET name = 'Girl''s Children Hoodies', slug = 'girls-children-hoodies',
    description = 'Soft, comfortable hoodie layers for girls.'
WHERE slug = 'sweatshirts';
UPDATE categories SET name = 'Men''s Hoodies', slug = 'mens-hoodies',
    description = 'Relaxed cold-weather hoodies for men.'
WHERE slug = 'winter-layers';
INSERT INTO categories (name, slug, description)
VALUES ('Girl''s Hoodies', 'girls-hoodies', 'Comfortable everyday hoodie layers for women.');

-- Existing product rows remain in place for order_items; only their catalog
-- visibility/category is changed. Historical order snapshots are untouched.
UPDATE products SET category_id = NULL, is_active = 0, is_featured = 0;

SET @cat_mch = (SELECT id FROM categories WHERE slug = 'mens-children-hoodies');
SET @cat_gch = (SELECT id FROM categories WHERE slug = 'girls-children-hoodies');
SET @cat_men = (SELECT id FROM categories WHERE slug = 'mens-hoodies');
SET @cat_girl = (SELECT id FROM categories WHERE slug = 'girls-hoodies');

INSERT INTO products
(category_id, sku, name, slug, description, price, stock, sizes, colors, image, is_featured, is_active)
VALUES
(@cat_mch,'MCH-001','Little Summit Pullover','little-summit-pullover','A soft fleece pullover for school days, family walks and chilly weekends.',1690,18,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Navy,Charcoal,Forest','',1,1),
(@cat_mch,'MCH-002','Junior Trail Zip Hoodie','junior-trail-zip-hoodie','An easy zip-front layer with a warm hood and comfortable ribbed cuffs.',1790,15,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Black,Olive,Heather Grey','',0,1),
(@cat_mch,'MCH-003','Mini Explorer Fleece','mini-explorer-fleece','A cozy brushed-fleece hoodie made for everyday play and cool mornings.',1590,22,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Stone,Navy,Burgundy','',0,1),
(@cat_mch,'MCH-004','Weekend Camp Hoodie','weekend-camp-hoodie','A relaxed pullover with a roomy hood and a soft hand-feel for weekends away.',1690,16,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Forest,Charcoal,Oat','',0,1),
(@cat_mch,'MCH-005','Junior Cloud Pullover','junior-cloud-pullover','Lightweight warmth and a relaxed fit make this a dependable daily layer.',1590,20,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Ash,Blue,Black','',0,1),
(@cat_mch,'MCH-006','Little North Star Hoodie','little-north-star-hoodie','A brushed interior and classic shape bring comfort to colder afternoons.',1690,14,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Navy,Oat,Forest','',0,1),
(@cat_mch,'MCH-007','Junior Track Zip Hoodie','junior-track-zip-hoodie','A versatile zip hoodie with a practical front pocket and soft fleece lining.',1790,19,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Black,Charcoal,Blue','',0,1),
(@cat_mch,'MCH-008','Mini Mountain Hoodie','mini-mountain-hoodie','A warm, easy-wearing pullover for outdoor adventures and everyday errands.',1690,17,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rust,Forest,Stone','',0,1),
(@cat_mch,'MCH-009','School Day Fleece','school-day-fleece','A comfortable midweight hoodie that layers neatly over a school-day tee.',1590,24,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Charcoal,Navy,Heather Grey','',0,1),
(@cat_mch,'MCH-010','Junior Ridge Hoodie','junior-ridge-hoodie','A durable-feeling fleece layer with a roomy hood and easy relaxed sleeves.',1690,13,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Olive,Black,Oat','',0,1),
(@cat_mch,'MCH-011','Little Comet Pullover','little-comet-pullover','Soft cotton-blend comfort and a classic pullover shape for daily wear.',1590,21,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Blue,Burgundy,Charcoal','',0,1),
(@cat_mch,'MCH-012','Junior Harbor Hoodie','junior-harbor-hoodie','A cozy hooded layer with ribbed hems to keep the fit comfortable all day.',1690,16,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Navy,Stone,Forest','',0,1),
(@cat_mch,'MCH-013','Mini Forest Zip Hoodie','mini-forest-zip-hoodie','An easy-to-layer zip style with a soft interior and practical pockets.',1790,18,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Forest,Black,Oat','',0,1),
(@cat_mch,'MCH-014','Little Pioneer Hoodie','little-pioneer-hoodie','Everyday fleece warmth in a straightforward shape built for repeat wear.',1590,23,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rust,Navy,Heather Grey','',0,1),
(@cat_mch,'MCH-015','Junior Alpine Pullover','junior-alpine-pullover','A warm pullover hoodie with a soft brushed feel for crisp-weather outings.',1790,12,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Stone,Blue,Black','',0,1),
(@cat_mch,'MCH-016','Mini Voyager Hoodie','mini-voyager-hoodie','A comfortable everyday hoodie with a roomy hood and relaxed fit.',1690,20,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Charcoal,Olive,Navy','',0,1),
(@cat_mch,'MCH-017','Schoolyard Zip Hoodie','schoolyard-zip-hoodie','A practical zip-through layer for busy mornings and after-school play.',1790,15,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Black,Blue,Heather Grey','',0,1),
(@cat_mch,'MCH-018','Junior Drift Hoodie','junior-drift-hoodie','Soft fleece and an easy silhouette make this a reliable cool-day favorite.',1590,19,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Oat,Burgundy,Forest','',0,1),
(@cat_mch,'MCH-019','Little Timber Pullover','little-timber-pullover','A relaxed pullover with warm brushed lining for everyday winter comfort.',1690,17,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Forest,Rust,Charcoal','',0,1),
(@cat_mch,'MCH-020','Junior Horizon Hoodie','junior-horizon-hoodie','A versatile fleece hoodie with a classic fit for school and weekend plans.',1790,14,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Navy,Black,Stone','',0,1),

(@cat_gch,'GCH-001','Little Daisy Pullover','little-daisy-pullover','A soft, warm pullover hoodie for everyday adventures and cool mornings.',1590,20,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rose,Oat,Lilac','',1,1),
(@cat_gch,'GCH-002','Junior Meadow Hoodie','junior-meadow-hoodie','A relaxed fleece layer with a cozy hood and comfortable ribbed edges.',1690,17,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Sage,Blush,Heather Grey','',0,1),
(@cat_gch,'GCH-003','Mini Moon Zip Hoodie','mini-moon-zip-hoodie','An easy zip-front hoodie with a soft interior for layering through winter.',1790,16,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Lilac,Navy,Oat','',0,1),
(@cat_gch,'GCH-004','Little Aurora Fleece','little-aurora-fleece','Brushed fleece comfort in a classic hooded shape for daily wear.',1590,22,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Blush,Stone,Rose','',0,1),
(@cat_gch,'GCH-005','Junior Petal Pullover','junior-petal-pullover','A cozy pullover with an easy fit and soft cotton-blend feel.',1690,14,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rose,Sage,Charcoal','',0,1),
(@cat_gch,'GCH-006','Mini Rose Hoodie','mini-rose-hoodie','A warm everyday layer with a roomy hood and comfortable sleeves.',1590,19,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Blush,Oat,Lilac','',0,1),
(@cat_gch,'GCH-007','School Day Blossom Hoodie','school-day-blossom-hoodie','Soft fleece warmth and a practical fit for school days and weekends.',1690,18,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Heather Grey,Rose,Navy','',0,1),
(@cat_gch,'GCH-008','Little Willow Zip Hoodie','little-willow-zip-hoodie','An easy-to-wear zip hoodie with a soft lining and front pockets.',1790,15,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Sage,Stone,Blush','',0,1),
(@cat_gch,'GCH-009','Junior Starling Hoodie','junior-starling-hoodie','A comfortable midweight hoodie for layering when the weather turns cool.',1590,21,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Navy,Lilac,Oat','',0,1),
(@cat_gch,'GCH-010','Mini Lavender Pullover','mini-lavender-pullover','Soft brushed fabric and a relaxed shape make this a cozy daily favorite.',1690,13,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Lilac,Blush,Heather Grey','',0,1),
(@cat_gch,'GCH-011','Little Sunny Day Hoodie','little-sunny-day-hoodie','A versatile fleece hoodie with an easy fit for play and family outings.',1590,24,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Oat,Rose,Sage','',0,1),
(@cat_gch,'GCH-012','Junior Butterfly Fleece','junior-butterfly-fleece','A warm everyday fleece layer with ribbed cuffs and a roomy hood.',1690,16,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Blush,Charcoal,Lilac','',0,1),
(@cat_gch,'GCH-013','Mini Berry Zip Hoodie','mini-berry-zip-hoodie','A soft zip-through layer for quick changes and comfortable winter days.',1790,18,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Berry,Navy,Heather Grey','',0,1),
(@cat_gch,'GCH-014','Little Cloud Hoodie','little-cloud-hoodie','A lightweight, cozy pullover designed for everyday layering.',1590,20,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Stone,Oat,Lilac','',0,1),
(@cat_gch,'GCH-015','Junior Garden Pullover','junior-garden-pullover','A comfortable fleece pullover with a classic shape and soft inner feel.',1690,12,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Sage,Rose,Charcoal','',0,1),
(@cat_gch,'GCH-016','Mini Poppy Hoodie','mini-poppy-hoodie','Warm brushed fleece and an easy fit for everyday cold-weather comfort.',1590,23,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rose,Blush,Navy','',0,1),
(@cat_gch,'GCH-017','Little Wildflower Fleece','little-wildflower-fleece','A soft hooded fleece layer made for school, play and weekend walks.',1690,15,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Sage,Lilac,Oat','',0,1),
(@cat_gch,'GCH-018','Junior Rainbow Zip Hoodie','junior-rainbow-zip-hoodie','A practical zip hoodie with a cozy lining and relaxed everyday fit.',1790,19,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Blush,Heather Grey,Blue','',0,1),
(@cat_gch,'GCH-019','Mini Tulip Pullover','mini-tulip-pullover','A soft, warm pullover with a comfortable hood for chilly afternoons.',1590,17,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Rose,Oat,Sage','',0,1),
(@cat_gch,'GCH-020','Little Starlight Hoodie','little-starlight-hoodie','A classic fleece hoodie with an easy fit that is simple to layer.',1690,14,'2-3Y,4-5Y,6-7Y,8-9Y,10-11Y,12-13Y','Lilac,Navy,Charcoal','',0,1),

(@cat_men,'MH-001','Core Heavyweight Pullover','core-heavyweight-pullover','A substantial brushed-fleece hoodie with a relaxed shape and everyday warmth.',3290,16,'S,M,L,XL,XXL','Black,Charcoal,Oat','',1,1),
(@cat_men,'MH-002','Northbound Zip Hoodie','northbound-zip-hoodie-mens','A full-zip fleece layer with a roomy hood and practical front pockets.',3590,14,'S,M,L,XL,XXL','Black,Olive,Heather Grey','',0,1),
(@cat_men,'MH-003','Everyday Boxy Hoodie','everyday-boxy-hoodie','A clean boxy fit and soft midweight fabric for comfortable daily layering.',2990,20,'S,M,L,XL,XXL','Ash,Black,Navy','',0,1),
(@cat_men,'MH-004','Cold Front Fleece','cold-front-fleece','A warm brushed interior and classic hood make this a dependable winter layer.',3190,18,'S,M,L,XL,XXL','Charcoal,Forest,Stone','',0,1),
(@cat_men,'MH-005','Urban Trail Pullover','urban-trail-pullover','A relaxed pullover hoodie built for city walks and off-duty weekends.',3090,22,'S,M,L,XL,XXL','Navy,Black,Rust','',0,1),
(@cat_men,'MH-006','Midnight Essential Hoodie','midnight-essential-hoodie','A versatile dark-tone staple with a soft fleece lining and easy fit.',3290,13,'S,M,L,XL,XXL','Black,Charcoal,Blue','',0,1),
(@cat_men,'MH-007','Ridgeway Zip Hoodie','ridgeway-zip-hoodie','A practical zip-through style with ribbed cuffs and a comfortable hood.',3490,19,'S,M,L,XL,XXL','Olive,Black,Oat','',0,1),
(@cat_men,'MH-008','Harbor Loopback Hoodie','harbor-loopback-hoodie','A breathable loopback cotton layer with a relaxed shape for everyday wear.',2990,17,'S,M,L,XL,XXL','Navy,Stone,Heather Grey','',0,1),
(@cat_men,'MH-009','Summit Thermal Pullover','summit-thermal-pullover','A cozy textured pullover designed to add warmth on crisp-weather days.',3590,12,'S,M,L,XL,XXL','Forest,Charcoal,Oat','',0,1),
(@cat_men,'MH-010','Fieldwork Utility Hoodie','fieldwork-utility-hoodie','A sturdy-feeling fleece hoodie with useful pockets and an easy fit.',3390,15,'S,M,L,XL,XXL','Olive,Rust,Black','',0,1),
(@cat_men,'MH-011','After Hours Hoodie','after-hours-hoodie','A soft, relaxed layer for late nights and slow starts to the day.',3090,21,'S,M,L,XL,XXL','Black,Navy,Charcoal','',0,1),
(@cat_men,'MH-012','Weekend Heavyweight Hoodie','weekend-heavyweight-hoodie','A substantial pullover with a brushed interior made for repeat wear.',3490,18,'S,M,L,XL,XXL','Oat,Forest,Black','',0,1),
(@cat_men,'MH-013','Coastline Zip Hoodie','coastline-zip-hoodie','A versatile zip hoodie with soft fleece comfort and an easy layered fit.',3590,16,'S,M,L,XL,XXL','Blue,Stone,Charcoal','',0,1),
(@cat_men,'MH-014','Stonewashed Classic Hoodie','stonewashed-classic-hoodie','A timeless relaxed hoodie with a soft washed look and warm inner feel.',3290,14,'S,M,L,XL,XXL','Stone,Black,Olive','',0,1),
(@cat_men,'MH-015','Crosswind Pullover','crosswind-pullover','A midweight pullover hoodie for comfortable everyday winter layering.',2990,24,'S,M,L,XL,XXL','Navy,Rust,Heather Grey','',0,1),
(@cat_men,'MH-016','Highland Fleece Hoodie','highland-fleece-hoodie','A cozy fleece layer with a classic hood and relaxed cold-weather fit.',3390,13,'S,M,L,XL,XXL','Forest,Oat,Charcoal','',0,1),
(@cat_men,'MH-017','Metro Relaxed Hoodie','metro-relaxed-hoodie','A straightforward relaxed fit that works comfortably from commute to weekend.',3090,20,'S,M,L,XL,XXL','Black,Ash,Navy','',0,1),
(@cat_men,'MH-018','Outpost Sherpa Hoodie','outpost-sherpa-hoodie','A warmer-feeling hoodie with a soft lining for especially chilly days.',3890,11,'S,M,L,XL,XXL','Charcoal,Olive,Stone','',0,1),
(@cat_men,'MH-019','Winterline Tech Hoodie','winterline-tech-hoodie','A smooth performance-knit layer with a comfortable hood and clean shape.',3690,17,'S,M,L,XL,XXL','Black,Blue,Charcoal','',0,1),
(@cat_men,'MH-020','Evergreen Essential Hoodie','evergreen-essential-hoodie','A reliable fleece staple with an easy fit and a soft brushed interior.',3290,19,'S,M,L,XL,XXL','Forest,Black,Oat','',0,1),

(@cat_girl,'GH-001','Studio Oversized Hoodie','studio-oversized-hoodie','A soft oversized shape with a cozy hood for relaxed everyday styling.',3290,18,'XS,S,M,L,XL','Oat,Charcoal,Rose','',1,1),
(@cat_girl,'GH-002','Softline Zip Hoodie','softline-zip-hoodie','A comfortable full-zip layer with smooth fleece and an easy relaxed fit.',3490,16,'XS,S,M,L,XL','Black,Oat,Lilac','',0,1),
(@cat_girl,'GH-003','Cloud Nine Pullover','cloud-nine-pullover','A plush-feeling pullover hoodie made for quiet weekends and cool evenings.',3190,20,'XS,S,M,L,XL','Oat,Blush,Heather Grey','',0,1),
(@cat_girl,'GH-004','City Weekend Hoodie','city-weekend-hoodie','A versatile fleece layer with a relaxed shape for city days and weekends.',3090,14,'XS,S,M,L,XL','Black,Stone,Blue','',0,1),
(@cat_girl,'GH-005','Alpine Cropped Hoodie','alpine-cropped-hoodie','A modern cropped fit with soft fleece comfort for easy winter layering.',3290,15,'XS,S,M,L,XL','Charcoal,Oat,Sage','',0,1),
(@cat_girl,'GH-006','Everyday Relaxed Fleece','everyday-relaxed-fleece','A dependable relaxed hoodie in soft midweight fleece for daily wear.',2990,23,'XS,S,M,L,XL','Heather Grey,Black,Rose','',0,1),
(@cat_girl,'GH-007','Warmth Ribbed Hoodie','warmth-ribbed-hoodie','A cozy hoodie with ribbed details and a comfortable easy-wearing shape.',3390,13,'XS,S,M,L,XL','Oat,Forest,Charcoal','',0,1),
(@cat_girl,'GH-008','North Star Pullover','north-star-pullover','A soft brushed pullover hoodie that layers easily on crisp mornings.',3190,19,'XS,S,M,L,XL','Navy,Oat,Lilac','',0,1),
(@cat_girl,'GH-009','Winter Bloom Hoodie','winter-bloom-hoodie','A relaxed fleece staple with a warm feel for everyday cold-weather comfort.',3090,17,'XS,S,M,L,XL','Rose,Charcoal,Sage','',0,1),
(@cat_girl,'GH-010','Cozy Days Zip Hoodie','cozy-days-zip-hoodie','An easy zip-front hoodie with a soft interior and practical pockets.',3490,16,'XS,S,M,L,XL','Blush,Black,Heather Grey','',0,1),
(@cat_girl,'GH-011','Weekend Oversized Hoodie','weekend-oversized-hoodie','An oversized pullover with relaxed shoulders and soft fleece warmth.',3290,22,'XS,S,M,L,XL','Oat,Charcoal,Blue','',0,1),
(@cat_girl,'GH-012','Studio Essential Pullover','studio-essential-pullover','A clean everyday pullover hoodie with a comfortable and relaxed fit.',2990,21,'XS,S,M,L,XL','Black,Stone,Rose','',0,1),
(@cat_girl,'GH-013','Frosted Rose Hoodie','frosted-rose-hoodie','A cozy brushed-fleece hoodie with an easy shape for cool-weather days.',3190,12,'XS,S,M,L,XL','Rose,Oat,Charcoal','',0,1),
(@cat_girl,'GH-014','Moonlight Fleece Hoodie','moonlight-fleece-hoodie','A warm fleece layer with a roomy hood and soft everyday comfort.',3390,18,'XS,S,M,L,XL','Lilac,Navy,Black','',0,1),
(@cat_girl,'GH-015','Classic Fit Zip Hoodie','classic-fit-zip-hoodie','A timeless zip-through silhouette in soft fleece for simple layering.',3290,14,'XS,S,M,L,XL','Black,Heather Grey,Oat','',0,1),
(@cat_girl,'GH-016','Snowfall Pullover','snowfall-pullover','A relaxed winter pullover with a brushed inside and comfortable cuffs.',3090,24,'XS,S,M,L,XL','Stone,Blue,Charcoal','',0,1),
(@cat_girl,'GH-017','Cedar Grove Hoodie','cedar-grove-hoodie','A versatile fleece hoodie in a relaxed shape for daily cold-weather wear.',3190,15,'XS,S,M,L,XL','Sage,Forest,Oat','',0,1),
(@cat_girl,'GH-018','Soft Touch Boxy Hoodie','soft-touch-boxy-hoodie','A boxy cut and soft hand-feel combine in this easy everyday layer.',3290,19,'XS,S,M,L,XL','Blush,Charcoal,Black','',0,1),
(@cat_girl,'GH-019','Urban Muse Hoodie','urban-muse-hoodie','A comfortable city-ready hoodie with a relaxed fit and warm fleece lining.',3490,17,'XS,S,M,L,XL','Black,Lilac,Stone','',0,1),
(@cat_girl,'GH-020','Evening Ease Pullover','evening-ease-pullover','A soft pullover hoodie for unwinding after a long day in the cold.',2990,20,'XS,S,M,L,XL','Navy,Oat,Rose','',0,1);

COMMIT;

-- Verify the catalog before considering the migration complete.
SELECT c.name, COUNT(p.id) AS active_products
FROM categories c
LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
WHERE c.slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')
GROUP BY c.id, c.name
ORDER BY FIELD(c.slug,'mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies');

SELECT COUNT(*) AS total_active_products FROM products WHERE is_active = 1;
SELECT COUNT(*) AS preserved_orders FROM orders;
SELECT COUNT(*) AS preserved_order_items FROM order_items;
END//
CALL hoodhaven_mobile_catalog_migration()//
DROP PROCEDURE hoodhaven_mobile_catalog_migration//
DELIMITER ;
