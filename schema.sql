-- Run once in phpMyAdmin (InfinityFree > MySQL Databases > phpMyAdmin > SQL tab).
-- Safe to run on your existing database: it only adds what is missing.
CREATE TABLE IF NOT EXISTS products (
  ID INT AUTO_INCREMENT PRIMARY KEY,
  Name VARCHAR(255) NOT NULL,
  Price DECIMAL(10,2) NOT NULL,
  Description TEXT,
  Image_URL VARCHAR(500),
  Category VARCHAR(100)
);
ALTER TABLE products ADD COLUMN IF NOT EXISTS Market_Price DECIMAL(10,2) NULL;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  ship_name VARCHAR(120) NOT NULL,
  ship_address VARCHAR(255) NOT NULL,
  ship_city VARCHAR(100) NOT NULL,
  ship_state VARCHAR(50) NOT NULL,
  ship_zip VARCHAR(20) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  shipping DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL
);
