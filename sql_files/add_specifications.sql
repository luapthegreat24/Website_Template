-- Add product specifications table
-- Run this query to add specifications support to your database

CREATE TABLE IF NOT EXISTS product_specifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    spec_key VARCHAR(100) NOT NULL COMMENT 'Specification name (e.g., Screen Size, RAM, Storage)',
    spec_value VARCHAR(255) NOT NULL COMMENT 'Specification value (e.g., 6.1 inches, 8GB, 256GB)',
    display_order INT DEFAULT 0 COMMENT 'Order for displaying specifications',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Example data for testing
-- INSERT INTO product_specifications (product_id, spec_key, spec_value, display_order) VALUES
-- (1, 'Screen Size', '6.1 inches', 1),
-- (1, 'RAM', '8GB', 2),
-- (1, 'Storage', '256GB', 3),
-- (1, 'Camera', '48MP Main + 12MP Ultra Wide', 4),
-- (1, 'Battery', '3279 mAh', 5);
