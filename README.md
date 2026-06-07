# Admin Web App

A mobile-responsive PHP web application for managing categories, products, stocks, and users.

## Features

- 📱 **Mobile-First Design** - Fully responsive interface optimized for mobile devices
- 🔐 **User Authentication** - Secure login system with password hashing
- 📁 **Category Management** - Create, edit, and delete product categories
- 📦 **Product Management** - Full CRUD operations for products with category linking
- 📊 **Stock Management** - Track inventory levels with low stock alerts
- 👥 **User Management** - Manage system users with role-based access
- 🎨 **Modern UI** - Clean, intuitive interface with gradient backgrounds and card layouts

## Installation

1. **Setup Database**

   - Import the `database.sql` file into your MySQL database
   - Or run it manually in phpMyAdmin or MySQL command line

2. **Configure Database Connection**

   - Edit `config.php` and update the database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('DB_NAME', 'admin_app');
     ```

3. **Place Files**

   - Copy all files to your web server directory (e.g., `c:\xampp\htdocs\admin`)

4. **Access the Application**
   - Open your browser and navigate to: `http://localhost/admin/`
   - Default credentials:
     - Username: `admin`
     - Password: `admin123`

## File Structure

```
admin/
├── config.php          # Database configuration and session management
├── login.php           # User authentication
├── logout.php          # Session termination
├── index.php           # Dashboard with statistics
├── categories.php      # Category management
├── products.php        # Product management
├── stocks.php          # Stock management
├── users.php           # User management
├── styles.css          # Mobile-responsive CSS
├── database.sql        # Database schema
└── README.md           # This file
```

## Usage

### Dashboard

- View overview statistics (categories, products, low stock, users)
- Quick access to all management sections

### Categories

- Add new product categories
- Edit existing categories
- Delete categories (be careful - related products will lose category)

### Products

- Add products with name, description, price, and category
- Set initial stock levels when creating products
- Edit product details
- Delete products (stock records are also removed)

### Stocks

- View all products with current stock levels
- Low stock items are highlighted with warning badges
- Quick adjust stock with +/- buttons or custom amounts
- Update minimum stock thresholds

### Users

- Add new users with roles (Admin/User)
- Edit user details and change passwords
- Delete users (cannot delete your own account)

## Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher
- Web server (Apache, Nginx, etc.)

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection protection with prepared statements
- Session-based authentication
- XSS protection with `htmlspecialchars()`

## Mobile Optimization

- Touch-friendly interface
- Responsive grid layouts
- Mobile navigation menu
- Card-based design for easy scrolling
- Optimized for screens 320px and up

## License

Free to use and modify for personal and commercial projects.
