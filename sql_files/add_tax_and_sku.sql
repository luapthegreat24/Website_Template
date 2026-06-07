-- Add tax_percentage and sku columns to products table
ALTER TABLE products ADD COLUMN tax_percentage DECIMAL(5, 2) DEFAULT 0 AFTER status;
ALTER TABLE products ADD COLUMN sku VARCHAR(50) UNIQUE DEFAULT NULL AFTER tax_percentage;
