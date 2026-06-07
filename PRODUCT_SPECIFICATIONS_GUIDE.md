# Product Specifications Feature - Implementation Guide

## Database Changes

### 1. Run the SQL Migration

Execute the following SQL query to add the specifications table to your database:

```sql
-- Add product specifications table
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
```

**Location**: `c:\xampp\htdocs\admin\sql_files\add_specifications.sql`

### 2. Execute the Query

You can run this query in one of the following ways:

**Option A: Using phpMyAdmin**

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Select your database (`admin_app`)
3. Click the "SQL" tab
4. Paste the SQL query above
5. Click "Go" to execute

**Option B: Using Command Line**

```bash
mysql -u root -p admin_app < c:\xampp\htdocs\admin\sql_files\add_specifications.sql
```

**Option C: Using MySQL Workbench**

1. Open MySQL Workbench
2. Connect to your database
3. Create a new SQL tab
4. Paste and execute the query

## Features Added

### 1. Add Product Modal

- **Specifications Section**: New section with dynamic add/remove functionality
- **Add Spec Button**: Click to add a new specification row
- **Spec Fields**: Each specification has:
  - Key field (e.g., "Screen Size", "RAM", "Storage")
  - Value field (e.g., "6.1 inches", "8GB", "256GB")
  - Remove button (red X icon)

### 2. Edit Product Modal

- Automatically loads existing specifications when editing a product
- Add/remove specifications just like in the add modal
- Specifications are saved when you update the product

### 3. View Product Modal (Product Details)

- **Technical Specifications Section**: Displays all product specifications
- Clean, organized layout with key-value pairs
- Only shows if product has specifications

## How to Use

### Adding Specifications to a New Product:

1. Click "Add Product" button
2. Fill in product details (name, price, etc.)
3. Scroll to "Product Specifications" section
4. Click "Add Spec" button
5. Enter specification name (e.g., "Screen Size")
6. Enter specification value (e.g., "6.1 inches")
7. Repeat for multiple specifications
8. Click "Save Product"

### Editing Specifications:

1. Click the edit icon on any product
2. Existing specifications will load automatically
3. Modify existing specs by changing the values
4. Add new specs with "Add Spec" button
5. Remove unwanted specs with the red X button
6. Click "Update Product"

### Viewing Specifications:

1. Click the eye icon on any product to view details
2. Specifications appear in "Technical Specifications" section
3. Each specification shows the key and value clearly

## Example Specifications

Here are some common examples for different product types:

**Electronics (Phone/Laptop):**

- Screen Size: 6.1 inches
- RAM: 8GB
- Storage: 256GB
- Processor: A16 Bionic
- Camera: 48MP Main + 12MP Ultra Wide
- Battery: 3279 mAh
- OS: iOS 17

**Clothing:**

- Material: 100% Cotton
- Size: Medium
- Color: Navy Blue
- Fit: Regular
- Care: Machine Wash Cold

**Furniture:**

- Dimensions: 72" W x 36" D x 30" H
- Material: Solid Oak Wood
- Weight Capacity: 300 lbs
- Assembly: Required
- Finish: Natural Stain

## Files Modified/Created

1. **c:\xampp\htdocs\admin\sql_files\add_specifications.sql** (NEW)

   - Database migration file

2. **c:\xampp\htdocs\admin\admin\pages\get_specifications.php** (NEW)

   - API endpoint to fetch specifications for a product

3. **c:\xampp\htdocs\admin\admin\pages\products.php** (MODIFIED)
   - Added specifications UI in add/edit modal
   - Added specifications display in view modal
   - Updated PHP handlers to save/update specifications
   - Added JavaScript functions for specification management

## Technical Details

### Database Schema

**Table**: `product_specifications`

| Column        | Type         | Description                    |
| ------------- | ------------ | ------------------------------ |
| id            | INT          | Primary key, auto-increment    |
| product_id    | INT          | Foreign key to products table  |
| spec_key      | VARCHAR(100) | Specification name             |
| spec_value    | VARCHAR(255) | Specification value            |
| display_order | INT          | Order for display (0, 1, 2...) |
| created_at    | TIMESTAMP    | Record creation time           |
| updated_at    | TIMESTAMP    | Last update time               |

### API Endpoint

**File**: `get_specifications.php`

**URL**: `admin/pages/get_specifications.php?product_id={id}`

**Method**: GET

**Response**: JSON array of specifications

```json
[
  {
    "spec_key": "Screen Size",
    "spec_value": "6.1 inches",
    "display_order": 0
  },
  {
    "spec_key": "RAM",
    "spec_value": "8GB",
    "display_order": 1
  }
]
```

### JavaScript Functions

- `addSpecification(key, value)` - Adds a new specification input row
- `removeSpecification(button)` - Removes a specification row
- `clearSpecifications()` - Clears all specifications
- `loadSpecifications(productId)` - Loads specifications for editing
- `displaySpecifications(specs)` - Displays specifications in view modal

## Notes

- Specifications are automatically deleted when a product is deleted (CASCADE)
- Empty specification fields are not saved
- Specifications maintain display order based on the order they were added
- Multiple lines of specifications are supported and display beautifully
- The feature is fully integrated with existing product management

## Troubleshooting

**Issue**: Specifications not showing up

- **Solution**: Make sure you ran the SQL migration to create the table

**Issue**: "Table doesn't exist" error

- **Solution**: Execute the SQL query in add_specifications.sql

**Issue**: Can't add specifications

- **Solution**: Check browser console for JavaScript errors, verify get_specifications.php exists

**Issue**: Specifications not saving

- **Solution**: Check that the product_specifications table has proper foreign key constraints
