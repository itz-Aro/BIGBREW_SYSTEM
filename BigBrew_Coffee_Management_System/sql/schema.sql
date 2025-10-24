-- Create the database
CREATE DATABASE IF NOT EXISTS bigbrew_db;
USE bigbrew_db;

-- Users table
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','clerk','kitchen') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default users
INSERT INTO users (username, password_hash, role) VALUES
('admin',  '$2y$10$ApuQ3v71Wja9o.f71n4j6ehQxDydpiG11gfDkU1qzpjKrEwDGQxBu', 'admin'),   -- Admin@123
('clerk',  '$2y$10$JrCUMYhVh5T9C8bWQug9LuiYxPrMEhTcykxBuTh0uR6M2Fv5oQvOm', 'clerk'),   -- Clerk@123
('kitchen','$2y$10$4PzAkL6C6Yg2LzZ41mY2NOkD4XHTrgqEyz9yXf/rKR8i0gbzO/bLa', 'kitchen'); -- Kitchen@123

-- Products table
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50),
  price DECIMAL(10,2) NOT NULL,
  stock INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (name, category, price, stock) VALUES
('Caramel Macchiato', 'Coffee', 120.00, 20),
('Iced Latte', 'Coffee', 100.00, 25),
('Cappuccino', 'Coffee', 110.00, 15),
('Mocha', 'Coffee', 115.00, 18);

-- Orders table
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  total DECIMAL(10,2),
  status ENUM('pending','completed','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  product_id INT,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);
