-- =====================================================================
--  DATA MASTER: SELF SERVICE ES KRIM & YOGURT
--  Jalankan SETELAH eskrim_yogurt_schema_v3.sql, cukup SEKALI
--  (menjalankan dua kali akan ditolak oleh kolom UNIQUE).
--
--  Harga:
--    Produk  : Ice Cream 20.000 | Yoghurt 30.000
--    Ukuran  : Small +0 | Medium +5.000 | Large +7.000
--    Topping : 3.000 - 7.000
--  Harga 1 cup = harga produk + tambahan ukuran + harga topping.
-- =====================================================================

USE eskrim_self_service;

-- Jika database sudah terlanjur dibuat dari skema lama (kolom topping.jenis
-- belum punya nilai 'Lainnya'), jalankan baris ini SEKALI (hapus tanda -- ):
-- ALTER TABLE topping MODIFY jenis
--   ENUM('Buah','Cokelat','Kacang','Biskuit','Permen','Saus','Lainnya') NOT NULL;

-- ---------------------------------------------------------------------
-- 1. PRODUK
-- ---------------------------------------------------------------------
INSERT INTO produk (nama_produk, harga_dasar) VALUES
('Ice Cream', 20000),
('Yoghurt',   30000);

-- ---------------------------------------------------------------------
-- 2. UKURAN  (Small = harga dasar, Medium +5.000, Large +7.000)
--    volume_ml adalah perkiraan: sesuaikan dengan ukuran cup aslinya.
-- ---------------------------------------------------------------------
INSERT INTO ukuran (nama_ukuran, volume_ml, tambahan_harga) VALUES
('Small',  150, 0),
('Medium', 250, 5000),
('Large',  350, 7000);

-- ---------------------------------------------------------------------
-- 3. TOPPING  (16 topping, harga 3.000 - 7.000)
-- ---------------------------------------------------------------------
INSERT INTO topping (nama_topping, harga) VALUES
('Oreo',             5000),
('Sprinkle',         3000),
('Choco Chips',      4000),
('Cheese',           5000),
('Hazelnut',         7000),
('Nata de Coco',     4000),
('Apple',            4000),
('Blueberry',        7000),
('Grapes',           5000),
('Banana',           4000),
('Mango',            5000),
('Almond',           7000),
('Chocolate Sauce',  3000),
('Strawberry Sauce', 3000),
('Maple Syrup',      6000),
('Honey',            5000);
-- ---------------------------------------------------------------------
-- 4. RASA  (10 rasa)
--    Tabel rasa milik satu produk, jadi setiap rasa dimasukkan untuk
--    Ice Cream DAN Yoghurt (CROSS JOIN) = 20 baris.
--    Rasa yang tidak dijual untuk salah satu produk cukup dihapus, mis.:
--    DELETE r FROM rasa r JOIN produk p ON p.id_produk = r.id_produk
--     WHERE p.nama_produk = 'Yoghurt' AND r.nama_rasa = 'Durian';
-- ---------------------------------------------------------------------
INSERT INTO rasa (id_produk, nama_rasa)
SELECT p.id_produk, f.nama_rasa
FROM produk p
CROSS JOIN (SELECT 'Chocolate'  AS nama_rasa
            UNION ALL SELECT 'Vanilla'
            UNION ALL SELECT 'Chocomint'
            UNION ALL SELECT 'Matcha'
            UNION ALL SELECT 'Strawberry'
            UNION ALL SELECT 'Pistachio'
            UNION ALL SELECT 'Tiramisu'
            UNION ALL SELECT 'Red Velvet'
            UNION ALL SELECT 'Durian'
            UNION ALL SELECT 'Blueberry') f
ORDER BY p.id_produk, f.nama_rasa;
