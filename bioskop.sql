-- 1. Bikin Database
CREATE DATABASE IF NOT EXISTS bioskop;
USE bioskop;

-- 2. Tabel Users (Buat Login)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    theme VARCHAR(10) DEFAULT 'dark',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabel Movies (Film)
CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    genre VARCHAR(50),
    poster VARCHAR(255),
    duration VARCHAR(20)
);

-- 4. Tabel Cinemas (Bioskop)
CREATE TABLE cinemas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    city VARCHAR(50),
    studio VARCHAR(10),
    price INT
);

-- 5. Tabel Foods (Makanan)
CREATE TABLE foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50),
    price INT,
    image VARCHAR(255)
);

-- 6. Tabel Orders (Pesanan)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    movie_id INT,
    cinema_id INT,
    seats VARCHAR(100),
    qty INT,
    food VARCHAR(50),
    status VARCHAR(20) DEFAULT 'Unpaid',
    payment_method VARCHAR(50) DEFAULT 'Belum Dipilih',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. Tabel Booked Seats (Kursi yang Udah Dipesan)
CREATE TABLE booked_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cinema_id INT,
    movie_id INT,
    seat_code VARCHAR(10)
);

-- 8. Tabel Vouchers (Promo)
CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50),
    title VARCHAR(100),
    description TEXT,
    valid_until DATE
);

-- 9. Tabel User Vouchers (Voucher Punya User)
CREATE TABLE user_vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    voucher_id INT
);

-- ==========================================
-- DATA DUMMY (BIAR LANGSUNG ADA ISINYA)
-- ==========================================

-- User Dummy (Password aslinya: rahasia123)
INSERT INTO users (name, email, password) VALUES 
('Benn', 'benn@email.com', '$2y$10$e0MYzXyjpJS8uXjW9pWn5.5YqG5pXjW9pWn5.5YqG5pXjW9pWn5.5');

-- Film Dummy
INSERT INTO movies (title, genre, poster, duration) VALUES 
('Pulang Kampung', 'Drama, Musical', 'https://image.tmdb.org/t/p/w500/8cdWjvZQUExUUTzyp4t6EDMubfO.jpg', '1h 54m'),
('Inside Out 2', 'Animation, Family', 'https://image.tmdb.org/t/p/w500/vpnVM9B6NMmQpWeZvzLvDESb2QY.jpg', '1h 36m'),
('Deadpool & Wolverine', 'Action, Comedy', 'https://image.tmdb.org/t/p/w500/8cdWjvZQUExUUTzyp4t6EDMubfO.jpg', '2h 7m');

-- Bioskop Dummy
INSERT INTO cinemas (name, city, studio, price) VALUES 
('AEON MALL TANJUNG BARAT XXI', 'Jakarta', '3', 45000),
('GRAND INDONESIA XXI', 'Jakarta', '5', 50000),
('DEPOK TOWN SQUARE XXI', 'Depok', '1', 40000),
('PARIS VAN JAVA XXI', 'Bandung', '2', 40000),
('TUNJUNGAN PLAZA 6 XXI', 'Surabaya', '3', 50000);

-- Makanan Dummy
INSERT INTO foods (name, price, image) VALUES 
('Popcorn Caramel', 25000, 'https://cdn-icons-png.flaticon.com/512/3014/3014520.png'),
('Ricebowl Ayam', 30000, 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png'),
('Katsu Bento', 35000, 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png');

-- Voucher Dummy
INSERT INTO vouchers (code, title, description, valid_until) VALUES 
('NEWUSER50', 'Diskon 50%', 'Berlaku untuk semua film', '2026-12-31'),
('POPCORNFREE', 'Gratis Popcorn', 'Minimal beli 2 tiket', '2026-12-31');