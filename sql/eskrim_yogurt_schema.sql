-- =====================================================================
--  DESAIN DATABASE: SELF SERVICE ES KRIM & YOGURT (WEB BASED)
--  Step 1: Struktur tabel (DDL) + view + trigger
--  DBMS  : MySQL 8.0.13+  |  Engine: InnoDB  |  Charset: utf8mb4
--
--  Alur: pelanggan memilih produk (kategori + ukuran), memilih rasa,
--        menambah topping, lalu membayar. Satu order bisa berisi
--        beberapa item (cup), tiap item punya rasa dan banyak topping.
--
--  Tabel master   : kategori, ukuran, produk, rasa, topping
--  Tabel pengguna : users (admin/kasir), pelanggan (akun member)
--  Tabel transaksi: orders, item_pesanan, item_topping, pembayaran
-- =====================================================================

DROP DATABASE IF EXISTS eskrim_self_service;
CREATE DATABASE eskrim_self_service
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE eskrim_self_service;

-- ---------------------------------------------------------------------
-- 1. USERS  (admin dan kasir; login dashboard)
--    password_hash: hasil password_hash() PHP
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id_user        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username       VARCHAR(30)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  nama_lengkap   VARCHAR(50)  NOT NULL,
  role           ENUM('admin','kasir') NOT NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. PELANGGAN  (akun member; pemesan tamu cukup isi nama di orders)
-- ---------------------------------------------------------------------
CREATE TABLE pelanggan (
  id_pelanggan    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_pelanggan  VARCHAR(50)  NOT NULL,
  email           VARCHAR(100) NOT NULL,
  nomor_hp        VARCHAR(15)  NULL,
  password_hash   VARCHAR(255) NOT NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pelanggan),
  UNIQUE KEY uq_pelanggan_email (email),
  UNIQUE KEY uq_pelanggan_hp (nomor_hp)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. KATEGORI  (Es Krim, Yogurt)
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori  VARCHAR(30)      NOT NULL,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. UKURAN  (Small, Medium, Large)
--    maks_topping = batas jumlah topping per cup untuk ukuran tsb
-- ---------------------------------------------------------------------
CREATE TABLE ukuran (
  id_ukuran     TINYINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nama_ukuran   VARCHAR(20)       NOT NULL,
  volume_ml     SMALLINT UNSIGNED NOT NULL,
  maks_topping  TINYINT UNSIGNED  NOT NULL,
  PRIMARY KEY (id_ukuran),
  UNIQUE KEY uq_ukuran_nama (nama_ukuran),
  CONSTRAINT ck_ukuran_volume CHECK (volume_ml > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. PRODUK  (kombinasi kategori + ukuran, memuat harga dasar)
--    contoh: "Es Krim Medium" 15000, "Yogurt Large" 22000
-- ---------------------------------------------------------------------
CREATE TABLE produk (
  id_produk    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  id_kategori  TINYINT UNSIGNED NOT NULL,
  id_ukuran    TINYINT UNSIGNED NOT NULL,
  nama_produk  VARCHAR(50)      NOT NULL,
  harga_dasar  INT UNSIGNED     NOT NULL,
  aktif        TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (id_produk),
  UNIQUE KEY uq_produk_kategori_ukuran (id_kategori, id_ukuran),
  KEY idx_produk_ukuran (id_ukuran),
  CONSTRAINT fk_produk_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_produk_ukuran FOREIGN KEY (id_ukuran)
    REFERENCES ukuran (id_ukuran)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_produk_harga CHECK (harga_dasar > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. RASA  (milik satu kategori: rasa es krim berbeda dari rasa yogurt)
--    tambahan_harga = biaya ekstra untuk rasa premium (boleh 0)
-- ---------------------------------------------------------------------
CREATE TABLE rasa (
  id_rasa         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  id_kategori     TINYINT UNSIGNED NOT NULL,
  nama_rasa       VARCHAR(40)      NOT NULL,
  tambahan_harga  INT UNSIGNED     NOT NULL DEFAULT 0,
  stok            INT              NOT NULL DEFAULT 0,
  aktif           TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (id_rasa),
  UNIQUE KEY uq_rasa_kategori_nama (id_kategori, nama_rasa),
  CONSTRAINT fk_rasa_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_rasa_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. TOPPING
-- ---------------------------------------------------------------------
CREATE TABLE topping (
  id_topping    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_topping  VARCHAR(40)  NOT NULL,
  jenis         ENUM('Buah','Cokelat','Kacang','Biskuit','Permen','Saus')
                NOT NULL,
  harga         INT UNSIGNED NOT NULL DEFAULT 0,
  stok          INT          NOT NULL DEFAULT 0,
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_topping),
  UNIQUE KEY uq_topping_nama (nama_topping),
  CONSTRAINT ck_topping_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. ORDERS
--    id_pelanggan boleh NULL (pemesan tamu). nomor_antrian di-reset
--    tiap hari, sehingga unik per tanggal.
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id_order       INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  id_pelanggan   INT UNSIGNED      NULL,
  nama_pemesan   VARCHAR(50)       NOT NULL,
  tanggal_order  DATE              NOT NULL DEFAULT (CURRENT_DATE),
  nomor_antrian  SMALLINT UNSIGNED NOT NULL,
  status         ENUM('Menunggu Pembayaran','Diproses','Siap Diambil',
                      'Selesai','Dibatalkan')
                 NOT NULL DEFAULT 'Menunggu Pembayaran',
  catatan        VARCHAR(200)      NULL,
  dibuat_pada    TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_order),
  UNIQUE KEY uq_orders_antrian (tanggal_order, nomor_antrian),
  KEY idx_orders_pelanggan (id_pelanggan),
  KEY idx_orders_status (status),
  CONSTRAINT fk_orders_pelanggan FOREIGN KEY (id_pelanggan)
    REFERENCES pelanggan (id_pelanggan)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. ITEM_PESANAN  (satu cup es krim / yogurt dalam sebuah order)
--    Harga disalin saat order (harga historis), jadi perubahan harga
--    di master tidak mengubah nota lama.
-- ---------------------------------------------------------------------
CREATE TABLE item_pesanan (
  id_item                 INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  id_order                INT UNSIGNED      NOT NULL,
  id_produk               INT UNSIGNED      NOT NULL,
  id_rasa                 INT UNSIGNED      NOT NULL,
  kuantitas               SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  harga_produk_saat_order INT UNSIGNED      NOT NULL,
  harga_rasa_saat_order   INT UNSIGNED      NOT NULL DEFAULT 0,
  catatan                 VARCHAR(100)      NULL,
  PRIMARY KEY (id_item),
  KEY idx_item_order (id_order),
  KEY idx_item_produk (id_produk),
  KEY idx_item_rasa (id_rasa),
  CONSTRAINT fk_item_order FOREIGN KEY (id_order)
    REFERENCES orders (id_order)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_item_produk FOREIGN KEY (id_produk)
    REFERENCES produk (id_produk)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_item_rasa FOREIGN KEY (id_rasa)
    REFERENCES rasa (id_rasa)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_item_kuantitas CHECK (kuantitas > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. ITEM_TOPPING  (relasi M:N antara item_pesanan dan topping)
--     PK gabungan: satu topping hanya satu baris per item; jika
--     pelanggan mau dobel, ubah kolom jumlah.
-- ---------------------------------------------------------------------
CREATE TABLE item_topping (
  id_item          INT UNSIGNED     NOT NULL,
  id_topping       INT UNSIGNED     NOT NULL,
  jumlah           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  harga_saat_order INT UNSIGNED     NOT NULL,
  PRIMARY KEY (id_item, id_topping),
  KEY idx_it_topping (id_topping),
  CONSTRAINT fk_it_item FOREIGN KEY (id_item)
    REFERENCES item_pesanan (id_item)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_it_topping FOREIGN KEY (id_topping)
    REFERENCES topping (id_topping)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_it_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. PEMBAYARAN  (UNIQUE id_order -> relasi 1:1 dengan orders)
--     id_user = kasir yang memproses; NULL jika bayar mandiri online
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_order       INT UNSIGNED NOT NULL,
  metode         ENUM('Tunai','QRIS','Debit','E-Wallet') NOT NULL,
  jumlah_bayar   INT UNSIGNED NOT NULL,
  status_bayar   ENUM('Pending','Lunas','Gagal') NOT NULL DEFAULT 'Pending',
  waktu_bayar    DATETIME     NULL,
  id_user        INT UNSIGNED NULL,
  PRIMARY KEY (id_pembayaran),
  UNIQUE KEY uq_pembayaran_order (id_order),
  KEY idx_pembayaran_user (id_user),
  CONSTRAINT fk_pembayaran_order FOREIGN KEY (id_order)
    REFERENCES orders (id_order)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pembayaran_user FOREIGN KEY (id_user)
    REFERENCES users (id_user)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pembayaran_jumlah CHECK (jumlah_bayar > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- VIEW: total harga per item dan per order (dihitung, bukan disimpan)
--   subtotal item = (harga produk + harga rasa + total topping) x kuantitas
-- ---------------------------------------------------------------------
CREATE VIEW v_subtotal_item AS
SELECT ip.id_item,
       ip.id_order,
       ip.kuantitas,
       ip.harga_produk_saat_order,
       ip.harga_rasa_saat_order,
       COALESCE(t.total_topping, 0) AS total_topping,
       (ip.harga_produk_saat_order + ip.harga_rasa_saat_order
          + COALESCE(t.total_topping, 0)) * ip.kuantitas AS subtotal
FROM item_pesanan ip
LEFT JOIN (SELECT id_item, SUM(jumlah * harga_saat_order) AS total_topping
           FROM item_topping
           GROUP BY id_item) t ON t.id_item = ip.id_item;

CREATE VIEW v_total_order AS
SELECT o.id_order,
       o.nomor_antrian,
       o.nama_pemesan,
       o.status,
       COALESCE(SUM(v.subtotal), 0) AS total_harga
FROM orders o
LEFT JOIN v_subtotal_item v ON v.id_order = o.id_order
GROUP BY o.id_order, o.nomor_antrian, o.nama_pemesan, o.status;

-- ---------------------------------------------------------------------
-- TRIGGER: aturan bisnis yang tidak bisa dibuat dengan constraint biasa
--   a) rasa harus sekategori dengan produk (rasa yogurt tidak dipakai
--      di produk es krim)
--   b) jumlah topping per item tidak boleh melebihi ukuran.maks_topping
-- (Jalankan file ini lewat Workbench / phpMyAdmin / mysql CLI karena
--  memakai DELIMITER.)
-- ---------------------------------------------------------------------
DELIMITER $$

CREATE TRIGGER trg_item_kategori_bi BEFORE INSERT ON item_pesanan
FOR EACH ROW
BEGIN
  IF (SELECT id_kategori FROM rasa   WHERE id_rasa   = NEW.id_rasa)
  <> (SELECT id_kategori FROM produk WHERE id_produk = NEW.id_produk) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Rasa tidak sesuai dengan kategori produk';
  END IF;
END$$

CREATE TRIGGER trg_item_kategori_bu BEFORE UPDATE ON item_pesanan
FOR EACH ROW
BEGIN
  IF (SELECT id_kategori FROM rasa   WHERE id_rasa   = NEW.id_rasa)
  <> (SELECT id_kategori FROM produk WHERE id_produk = NEW.id_produk) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Rasa tidak sesuai dengan kategori produk';
  END IF;
END$$

CREATE TRIGGER trg_topping_maks_bi BEFORE INSERT ON item_topping
FOR EACH ROW
BEGIN
  DECLARE v_maks TINYINT UNSIGNED;
  DECLARE v_now  INT;
  SELECT u.maks_topping INTO v_maks
    FROM item_pesanan ip
    JOIN produk p ON p.id_produk = ip.id_produk
    JOIN ukuran u ON u.id_ukuran = p.id_ukuran
   WHERE ip.id_item = NEW.id_item;
  SELECT COALESCE(SUM(jumlah), 0) INTO v_now
    FROM item_topping WHERE id_item = NEW.id_item;
  IF v_now + NEW.jumlah > v_maks THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jumlah topping melebihi batas untuk ukuran ini';
  END IF;
END$$

CREATE TRIGGER trg_topping_maks_bu BEFORE UPDATE ON item_topping
FOR EACH ROW
BEGIN
  DECLARE v_maks TINYINT UNSIGNED;
  DECLARE v_now  INT;
  SELECT u.maks_topping INTO v_maks
    FROM item_pesanan ip
    JOIN produk p ON p.id_produk = ip.id_produk
    JOIN ukuran u ON u.id_ukuran = p.id_ukuran
   WHERE ip.id_item = NEW.id_item;
  SELECT COALESCE(SUM(jumlah), 0) INTO v_now
    FROM item_topping
   WHERE id_item = NEW.id_item
     AND NOT (id_item = OLD.id_item AND id_topping = OLD.id_topping);
  IF v_now + NEW.jumlah > v_maks THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jumlah topping melebihi batas untuk ukuran ini';
  END IF;
END$$

DELIMITER ;
