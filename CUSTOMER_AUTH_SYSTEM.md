# Customer Authentication System

## Overview

This authentication system provides login and signup functionality for customers on the Bragie's e-commerce platform.

## Files Created

### 1. **login.php**

- Customer login page
- Validates credentials against the `users` table
- Checks for `role = 'customer'` and `status = 'active'`
- Stores customer session data
- Redirects to home page after successful login
- Logs authentication events in audit_logs

### 2. **signup.php**

- Customer registration page
- Creates new customer accounts with role='customer'
- Validates:
  - Username uniqueness
  - Email format and uniqueness
  - Password strength (minimum 6 characters)
  - Password confirmation match
- Auto-login after successful registration
- Logs registration in audit_logs

### 3. **logout.php**

- Destroys customer session
- Logs logout event
- Redirects to home page

### 4. **profile.php**

- Customer profile management page
- Requires authentication (redirects to login if not logged in)
- Allows customers to update:
  - Full name
  - Email
  - Phone number
  - Password (with current password verification)
- Displays account information and join date

## Updates to Existing Files

### **config.php**

Added customer authentication functions:

- `isCustomerLoggedIn()` - Check if customer is authenticated
- `requireCustomerLogin()` - Redirect to login if not authenticated
- `getCustomerInfo()` - Get current customer session data

### **customer_components/navigation.php**

Updated to show dynamic navigation:

- **Not logged in**: Shows "Login" and "Sign Up" buttons
- **Logged in**: Shows "Profile" and "Logout" options

## Database Structure

Uses the existing `users` table from `database.sql`:

- **role**: Set to 'customer' for customer accounts
- **status**: Must be 'active' for login
- **password**: Hashed using PHP's `password_hash()`

## Session Variables

Customer sessions use:

- `$_SESSION['customer_id']` - User ID
- `$_SESSION['customer_username']` - Username
- `$_SESSION['customer_name']` - Full name
- `$_SESSION['customer_email']` - Email address

## Security Features

1. ✅ Password hashing with bcrypt
2. ✅ SQL injection protection (prepared statements)
3. ✅ XSS protection (htmlspecialchars)
4. ✅ CSRF protection through session validation
5. ✅ Account status checking
6. ✅ Email validation
7. ✅ Password strength requirements
8. ✅ Audit logging of all authentication events

## Usage

### Protect Customer Pages

To require authentication on any customer page:

```php
<?php
require_once 'config.php';
requireCustomerLogin(); // Redirects to login if not authenticated
?>
```

### Get Customer Info

```php
<?php
$customer = getCustomerInfo();
if ($customer) {
    echo "Welcome, " . $customer['name'];
    echo "Email: " . $customer['email'];
}
?>
```

### Check Login Status

```php
<?php
if (isCustomerLoggedIn()) {
    // Customer is logged in
} else {
    // Customer is not logged in
}
?>
```

## User Flow

### New Customer

1. Visit site → Click "Sign Up"
2. Fill registration form
3. Submit → Account created
4. Auto-login → Redirect to home page

### Returning Customer

1. Visit site → Click "Login"
2. Enter credentials
3. Submit → Session created
4. Redirect to home page (or previous page)

### Access Profile

1. Must be logged in
2. Click "Profile" in navigation
3. View/edit account details
4. Optionally change password

### Logout

1. Click "Logout" in navigation
2. Session destroyed
3. Redirect to home page

## Navigation Display Logic

```
Not Logged In:
- Products
- Cart
- Favorites
- Login
- Sign Up (highlighted button)

Logged In:
- Products
- Cart
- Favorites
- Profile
- Logout
```

## Testing

Default customer account (if you want to create one manually in database):

- Username: customer
- Password: customer123 (needs to be hashed)
- Role: customer
- Status: active

To create the hashed password in PHP:

```php
echo password_hash('customer123', PASSWORD_DEFAULT);
```

## Notes

- All authentication events are logged in `audit_logs` table
- Separate from admin authentication (`admin_login.php`)
- Uses customer-specific session variables to avoid conflicts
- Profile page requires authentication
- Password changes require current password verification
- Accounts must have `status = 'active'` to login
