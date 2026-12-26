select * from topping;

desc pelanggan;
desc orders;
desc item_pesanan;
desc item_topping;
desc rasa;
desc topping;
desc ukuran;

select * from ukuran;

select * from rasa;
select * from pelanggan;
select * from orders;
select * from produk;
select * from orders;
desc orders;
SELECT id_order, dibuat_pada, tanggal_order, nomor_antrian, total_harga FROM orders;
SHOW TRIGGERS;


alter table orders 

select * from item_pesanan;
SELECT @@default_storage_engine;