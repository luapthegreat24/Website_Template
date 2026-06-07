-- Migration: Add dynamic product images table
-- This allows storing unlimited images per product instead of just 4 fixed columns

CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_main BOOLEAN DEFAULT FALSE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_is_main (is_main),
    UNIQUE KEY unique_product_image (product_id, image_path)
);

-- Optional: Migrate existing images from products table to product_images table
-- Uncomment and run this after creating the new table
/*
INSERT INTO product_images (product_id, image_path, is_main, display_order)
SELECT id, main_image, TRUE, 0 FROM products WHERE main_image IS NOT NULL;

INSERT INTO product_images (product_id, image_path, is_main, display_order)
SELECT id, image_1, FALSE, 1 FROM products WHERE image_1 IS NOT NULL;

INSERT INTO product_images (product_id, image_path, is_main, display_order)
SELECT id, image_2, FALSE, 2 FROM products WHERE image_2 IS NOT NULL;

INSERT INTO product_images (product_id, image_path, is_main, display_order)
SELECT id, image_3, FALSE, 3 FROM products WHERE image_3 IS NOT NULL;

INSERT INTO product_images (product_id, image_path, is_main, display_order)
SELECT id, image_4, FALSE, 4 FROM products WHERE image_4 IS NOT NULL;
*/
