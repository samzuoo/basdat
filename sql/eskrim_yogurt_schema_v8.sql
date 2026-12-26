
DROP DATABASE IF EXISTS basdatuas;
CREATE DATABASE basdatuas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE basdatuas;


-- Pilihan produk: Ice Cream, Yoghurt
CREATE TABLE produk (
  id_produk       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_produk     VARCHAR(30)  NOT NULL UNIQUE,
  harga_dasar     INT          NOT NULL
) ENGINE=InnoDB;

-- Pilihan ukuran: Small, Medium, Large (harga = tambahan dari harga dasar)
CREATE TABLE ukuran (
  id_ukuran       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_ukuran     VARCHAR(20)  NOT NULL UNIQUE,
  volume_ml       INT          NOT NULL,
  tambahan_harga  INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Pilihan rasa (berlaku untuk kedua produk, tanpa harga tambahan)
CREATE TABLE rasa (
  id_rasa         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_rasa       VARCHAR(40)  NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Pilihan topping (dihitung per topping x jumlah)
CREATE TABLE topping (
  id_topping      INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_topping    VARCHAR(40)  NOT NULL UNIQUE,
  jenis           ENUM('Buah','Cokelat','Kacang','Biskuit','Permen','Saus','Lainnya') NOT NULL,
  harga           INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB;


CREATE TABLE pelanggan (
  id_pelanggan    INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_pelanggan  VARCHAR(50)  NOT NULL,
  nomor_hp        VARCHAR(15)  NOT NULL UNIQUE,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE orders (
  id_order        INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan    INT          NOT NULL,
  dibuat_pada     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tanggal_order DATE GENERATED ALWAYS AS (DATE(dibuat_pada)) STORED,
  nomor_antrian   INT          NOT NULL DEFAULT 0,
  total_harga     INT          NOT NULL DEFAULT 0,
  catatan         VARCHAR(200) NULL,
  UNIQUE KEY uq_antrian (tanggal_order, nomor_antrian),  -- antrian unik per hari
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
) ENGINE=InnoDB;

-- Satu baris = satu cup dalam order (produk + ukuran + rasa + kuantitas)
CREATE TABLE item_pesanan (
  id_item         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_order        INT          NOT NULL,
  id_produk       INT          NOT NULL,
  id_ukuran       INT          NOT NULL,
  id_rasa         INT          NOT NULL,
  kuantitas       INT          NOT NULL DEFAULT 1,
  CHECK (kuantitas > 0),
  FOREIGN KEY (id_order)  REFERENCES orders (id_order) ON DELETE CASCADE,
  FOREIGN KEY (id_produk) REFERENCES produk (id_produk),
  FOREIGN KEY (id_ukuran) REFERENCES ukuran (id_ukuran),
  FOREIGN KEY (id_rasa)   REFERENCES rasa (id_rasa)
) ENGINE=InnoDB;

-- Topping pada tiap cup (relasi banyak-ke-banyak item_pesanan <-> topping)
-- PK gabungan: satu topping satu baris per cup; kalau dobel, ubah "jumlah"
CREATE TABLE item_topping (
  id_item         INT          NOT NULL,
  id_topping      INT          NOT NULL,
  jumlah          INT          NOT NULL DEFAULT 1,
  PRIMARY KEY (id_item, id_topping),
  CHECK (jumlah > 0),
  FOREIGN KEY (id_item)    REFERENCES item_pesanan (id_item) ON DELETE CASCADE,
  FOREIGN KEY (id_topping) REFERENCES topping (id_topping)
) ENGINE=InnoDB;


CREATE TRIGGER trg_orders_bi BEFORE INSERT ON orders
FOR EACH ROW
  SET NEW.nomor_antrian = (SELECT COALESCE(MAX(nomor_antrian), 0) + 1
                             FROM orders
                            WHERE tanggal_order = DATE(NEW.dibuat_pada));

-- =============================== VIEW ================================

-- OPSIONAL - pembanding hitungan PHP: subtotal tiap cup dari harga master
--   (harga produk + harga ukuran + topping x jumlah) x kuantitas
CREATE VIEW v_subtotal_item AS
SELECT ip.id_item, ip.id_order,
       (p.harga_dasar + u.tambahan_harga
        + COALESCE((SELECT SUM(it.jumlah * t.harga)
                      FROM item_topping it
                      JOIN topping t ON t.id_topping = it.id_topping
                     WHERE it.id_item = ip.id_item), 0)
       ) * ip.kuantitas AS subtotal
FROM item_pesanan ip
JOIN produk p ON p.id_produk = ip.id_produk
JOIN ukuran u ON u.id_ukuran = ip.id_ukuran;

-- Satu baris per cup, siap ditampilkan di tabel web (template SB Admin):
--   - halaman petugas : SELECT * FROM v_detail_pesanan
--   - "Pesanan Saya"  : ... WHERE id_pelanggan = ?  (dari $_SESSION)
CREATE VIEW v_detail_pesanan AS
SELECT o.id_order, o.id_pelanggan, pl.nama_pelanggan, pl.nomor_hp,
       o.tanggal_order, o.nomor_antrian,
       ip.id_item, p.nama_produk, u.nama_ukuran, r.nama_rasa,
       COALESCE((SELECT GROUP_CONCAT(CONCAT(t.nama_topping, ' x', it.jumlah)
                        ORDER BY t.nama_topping SEPARATOR ', ')
                   FROM item_topping it
                   JOIN topping t ON t.id_topping = it.id_topping
                  WHERE it.id_item = ip.id_item), '-') AS topping,
       ip.kuantitas, v.subtotal, o.total_harga
FROM orders o
JOIN pelanggan pl      ON pl.id_pelanggan = o.id_pelanggan
JOIN item_pesanan ip   ON ip.id_order = o.id_order
JOIN produk p          ON p.id_produk = ip.id_produk
JOIN ukuran u          ON u.id_ukuran = ip.id_ukuran
JOIN rasa r            ON r.id_rasa = ip.id_rasa
JOIN v_subtotal_item v ON v.id_item = ip.id_item;

-- ============================ DATA AWAL ==============================
INSERT INTO produk (nama_produk, harga_dasar) VALUES
('Ice Cream', 20000),
('Yoghurt',   30000);

INSERT INTO ukuran (nama_ukuran, volume_ml, tambahan_harga) VALUES
('Small',  150, 0),
('Medium', 250, 5000),
('Large',  350, 7000);

INSERT INTO rasa (nama_rasa) VALUES
('Chocolate'), ('Vanilla'), ('Chocomint'), ('Matcha'), ('Strawberry'),
('Pistachio'), ('Tiramisu'), ('Red Velvet'), ('Durian'), ('Blueberry');

INSERT INTO topping (nama_topping, jenis, harga) VALUES
('Oreo',             'Biskuit', 5000),
('Sprinkle',         'Permen',  3000),
('Choco Chips',      'Cokelat', 4000),
('Cheese',           'Lainnya', 5000),
('Hazelnut',         'Kacang',  7000),
('Nata de Coco',     'Lainnya', 4000),
('Apple',            'Buah',    4000),
('Blueberry',        'Buah',    7000),
('Grapes',           'Buah',    5000),
('Banana',           'Buah',    4000),
('Mango',            'Buah',    5000),
('Almond',           'Kacang',  7000),
('Chocolate Sauce',  'Saus',    3000),
('Strawberry Sauce', 'Saus',    3000),
('Maple Syrup',      'Saus',    6000),
('Honey',            'Saus',    5000);

CREATE TRIGGER trg_orders_bi BEFORE INSERT ON orders
FOR EACH ROW
  SET NEW.nomor_antrian = (SELECT COALESCE(MAX(nomor_antrian), 0) + 1
                             FROM orders
                            WHERE tanggal_order = DATE(NEW.dibuat_pada));

UPDATE orders SET nomor_antrian = 1 WHERE id_order = 1;

CREATE OR REPLACE VIEW v_subtotal_item AS
SELECT ip.id_item, ip.id_order,
       (p.harga_dasar + u.tambahan_harga
        + COALESCE((SELECT SUM(it.jumlah * t.harga)
                      FROM item_topping it
                      JOIN topping t ON t.id_topping = it.id_topping
                     WHERE it.id_item = ip.id_item), 0)
       ) * ip.kuantitas AS subtotal
FROM item_pesanan ip
JOIN produk p ON p.id_produk = ip.id_produk
JOIN ukuran u ON u.id_ukuran = ip.id_ukuran;

CREATE OR REPLACE VIEW v_detail_pesanan AS
SELECT o.id_order, o.id_pelanggan, pl.nama_pelanggan, pl.nomor_hp,
       o.tanggal_order, o.nomor_antrian,
       ip.id_item, p.nama_produk, u.nama_ukuran, r.nama_rasa,
       COALESCE((SELECT GROUP_CONCAT(CONCAT(t.nama_topping, ' x', it.jumlah)
                        ORDER BY t.nama_topping SEPARATOR ', ')
                   FROM item_topping it
                   JOIN topping t ON t.id_topping = it.id_topping
                  WHERE it.id_item = ip.id_item), '-') AS topping,
       ip.kuantitas, v.subtotal, o.total_harga
FROM orders o
JOIN pelanggan pl      ON pl.id_pelanggan = o.id_pelanggan
JOIN item_pesanan ip   ON ip.id_order = o.id_order
JOIN produk p          ON p.id_produk = ip.id_produk
JOIN ukuran u          ON u.id_ukuran = ip.id_ukuran
JOIN rasa r            ON r.id_rasa = ip.id_rasa
JOIN v_subtotal_item v ON v.id_item = ip.id_item;

SHOW FULL TABLES WHERE Table_type = 'VIEW';