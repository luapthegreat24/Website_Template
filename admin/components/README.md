# Admin Components

This folder contains all reusable components for the **Admin Dashboard**.

## Components

- **sidebar.php** - Simple sidebar navigation (from components/)
- **sidebar_enhanced.php** - Enhanced sidebar with sections (from includes/)
- **toast.php** - Toast notification component

## Usage

Include components in your admin pages:

```php
// For enhanced sidebar (recommended)
<?php include 'admin_components/sidebar_enhanced.php'; ?>

// For simple sidebar
<?php include 'admin_components/sidebar.php'; ?>

// For toast notifications
<?php include 'admin_components/toast.php'; ?>
```

## Note

These components are exclusively for the admin dashboard. Customer-facing components should be placed in the `customer_components/` folder.
