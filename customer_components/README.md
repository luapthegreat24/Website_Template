# Customer Components

This folder contains all reusable components for the **Customer-Facing Website**.

## Purpose

Separate customer-side components from admin components to maintain clear organization and prevent mixing of admin and customer UI elements.

## Available Components

### Navigation Component (`navigation.php`)

A responsive navigation bar with a hamburger menu for mobile devices.

**Features:**

- Fixed top navigation with glassmorphism effect
- Animated logo with sparkle effect
- Responsive hamburger menu for mobile
- Smooth hover animations
- Call-to-action button

**Usage:**

```php
<?php include 'customer_components/navigation.php'; ?>
```

**Requirements:**

- CSS variables (--rose, --lavender, --mint, --pearl) must be defined in the main stylesheet
- "Syne" font family should be loaded in the page head
- Navigation links can be customized by editing the component file directly

**Example:**
See `index.php` for a complete implementation.

---

### Footer Component (`footer.php`)

A modern footer with glassmorphism design, social links, and navigation.

**Features:**

- Gradient top border with brand colors
- Glassmorphism social media icons
- Responsive grid layout (2-column desktop, 1-column mobile)
- Animated sparkle on brand name
- Smooth hover effects on links
- Fade-in animations on page load

**Usage:**

```php
<?php include 'customer_components/footer.php'; ?>
```

**Requirements:**

- CSS variables (--rose, --lavender, --mint, --pearl, --noir) must be defined
- "Syne" and "Inter" font families should be loaded
- Component includes its own CSS styling

**Customization:**

- Update social links in the footer.php file
- Modify shop links to match your site structure
- Customize brand description and copyright text

**Example:**
See `index.php` for a complete implementation.

---

## Structure

Add your customer components here:

- ✅ Navigation bars (`navigation.php`)
- ✅ Footer (`footer.php`)
- Product displays
- Shopping cart components
- Customer forms
- Etc.

## Usage

Include components in your customer pages:

```php
<?php include 'customer_components/your_component.php'; ?>
```

## Note

Admin components are stored in the `admin/components/` folder and should not be used on customer-facing pages.
