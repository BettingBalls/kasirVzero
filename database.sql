-- Buat Database
CREATE DATABASE IF NOT EXISTS kasir2;
USE kasir2;

-- Tabel Admin
CREATE TABLE IF NOT EXISTS admin (
    id_admin INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL
);

-- Tabel Kategori
CREATE TABLE IF NOT EXISTS kategori (
    id_kategori INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL
);

-- Tabel Produk
CREATE TABLE IF NOT EXISTS produk (
    id_produk INT PRIMARY KEY AUTO_INCREMENT,
    nama_produk VARCHAR(100) NOT NULL,
    id_kategori INT NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
);

-- Tabel Pelanggan
CREATE TABLE IF NOT EXISTS pelanggan (
    id_pelanggan INT PRIMARY KEY AUTO_INCREMENT,
    nama_pelanggan VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20) NOT NULL
);

-- Tabel Transaksi
CREATE TABLE IF NOT EXISTS transaksi (
    id_transaksi INT PRIMARY KEY AUTO_INCREMENT,
    tanggal DATETIME NOT NULL,
    id_pelanggan INT NOT NULL,
    detail_produk JSON NOT NULL,
    total INT NOT NULL,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
);

-- Insert Data Admin Default
INSERT INTO admin (nama, username, password) VALUES ('Admin', 'admin', 'admin');

-- Insert Data Kategori Sample
INSERT INTO kategori (nama_kategori) VALUES 
('Elektronik'),
('Pakaian'),
('Makanan'),
('Minuman');

-- Insert Data Pelanggan Sample
INSERT INTO pelanggan (nama_pelanggan, alamat, phone_number) VALUES 
('Budi Santoso', 'Jl. Merdeka No. 123, Jakarta', '08123456789'),
('Siti Nurhaliza', 'Jl. Ahmad Yani No. 456, Bandung', '08129876543');

-- Insert Data Produk Sample
INSERT INTO produk (nama_produk, id_kategori, harga, stok) VALUES 
('Laptop Dell', 1, 5000000, 5),
('Mouse Wireless', 1, 150000, 20),
('Kemeja Putih', 2, 75000, 15),
('Celana Jeans', 2, 120000, 10),
('Roti Tawar', 3, 15000, 30),
('Susu Segar', 4, 25000, 25);
