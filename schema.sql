CREATE DATABASE IF NOT EXISTS sales_purchase_dashboard;
USE sales_purchase_dashboard;

CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('sale', 'purchase') NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    quantity INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type_date (type, transaction_date),
    INDEX idx_item (item_name)
);
