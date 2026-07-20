CREATE DATABASE IF NOT EXISTS mt_villa;
USE mt_villa;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS housekeeping;
DROP TABLE IF EXISTS service_requests;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS villas;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20),
    DOB DATE,
    role ENUM('admin','customer','housekeeper') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE villas (
    villa_id INT AUTO_INCREMENT PRIMARY KEY,
    villa_name VARCHAR(100) NOT NULL,
    location VARCHAR(150),
    description TEXT,
    facilities TEXT,
    price_per_night DECIMAL(10,2) NOT NULL,
    capacity INT,
    image VARCHAR(255),
    status ENUM('available','maintenance','unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    villa_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    total_price DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('pending','confirmed','rejected','cancelled') DEFAULT 'pending',
    admin_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (villa_id) REFERENCES villas(villa_id) ON DELETE CASCADE
);

CREATE TABLE service_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    villa_id INT NOT NULL,
    request_type VARCHAR(100) DEFAULT 'Housekeeping',
    description TEXT,
    status ENUM('pending','approved','completed','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (villa_id) REFERENCES villas(villa_id) ON DELETE CASCADE
);

CREATE TABLE housekeeping (
    task_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NULL,
    request_id INT NULL,
    villa_id INT NOT NULL,
    housekeeper_id INT NOT NULL,
    task_title VARCHAR(150) NOT NULL,
    task_description TEXT,
    scheduled_date DATE NOT NULL,
    status ENUM('pending','in_progress','completed','incomplete') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
    FOREIGN KEY (request_id) REFERENCES service_requests(request_id) ON DELETE SET NULL,
    FOREIGN KEY (villa_id) REFERENCES villas(villa_id) ON DELETE CASCADE,
    FOREIGN KEY (housekeeper_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE notifications (
    notif_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('booking','housekeeping','system','service') NOT NULL,
    channel ENUM('system','whatsapp','email','sms') DEFAULT 'system',
    status ENUM('unread','read') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

INSERT INTO users (full_name,email,password,phone_number,DOB,role) VALUES
('MT-Villa Owner','owner@admin.com','$2y$12$Tdh3Gdx55F8.DkMUL8IX3.8kEtlsYS7rl0DdtXJHCdBM87q1Jp5YG','60123456789','1991-01-01','admin');

INSERT INTO villas (villa_name,location,description,facilities,price_per_night,capacity,image,status) VALUES
('Mutiara Tijarah Villa 997','Alor Gajah, Melaka','A comfortable family villa with spacious indoor area and peaceful environment.','WiFi, Air Conditioner, Smart TV, Kitchen, Parking, Living Hall',350.00,8,'villa1.jpg','available'),
('Mutiara Tijarah Villa 879','Alor Gajah, Melaka','A modern villa suitable for family members and company trips with complete indoor facilities.','WiFi, Air Conditioner, Smart TV, Karaoke, Kitchen, BBQ Area',420.00,10,'villa2.jpg','available');
