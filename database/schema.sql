-- Penni Pinched database
-- RUBRIC DATABASE: simple database (tables) related to the problem

CREATE DATABASE penni_pinched CHARACTER SET utf8mb4;
USE penni_pinched;

-- Users
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

-- Sheets
CREATE TABLE sheets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  owner_id INT NOT NULL,
  join_code CHAR(8) NOT NULL UNIQUE,
  FOREIGN KEY (owner_id) REFERENCES users(id)
);

-- Sheet members
CREATE TABLE sheet_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sheet_id INT NOT NULL,
  user_id INT NOT NULL,
  role ENUM('admin', 'member') NOT NULL,
  status ENUM('pending', 'approved', 'denied') NOT NULL,
  requested_at DATETIME NOT NULL,
  UNIQUE (sheet_id, user_id),
  FOREIGN KEY (sheet_id) REFERENCES sheets(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Categories
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sheet_id INT NOT NULL,
  name VARCHAR(30) NOT NULL,
  UNIQUE (sheet_id, name),
  FOREIGN KEY (sheet_id) REFERENCES sheets(id)
);

-- Transactions
CREATE TABLE transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sheet_id INT NOT NULL,
  user_id INT NOT NULL,
  category_id INT NOT NULL,
  type ENUM('income', 'expense') NOT NULL,
  amount DECIMAL(10, 2) NOT NULL,
  date DATE NOT NULL,
  note VARCHAR(100) NOT NULL,
  deleted_at DATETIME NULL,
  FOREIGN KEY (sheet_id) REFERENCES sheets(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Edit history
CREATE TABLE transaction_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT NOT NULL,
  changed_by INT NOT NULL,
  changed_at DATETIME NOT NULL,
  old_values TEXT NOT NULL,
  new_values TEXT NOT NULL,
  FOREIGN KEY (transaction_id) REFERENCES transactions(id),
  FOREIGN KEY (changed_by) REFERENCES users(id)
);
