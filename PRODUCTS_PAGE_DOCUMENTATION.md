# Products Page Documentation

## Overview

Fully functional, responsive products page with filtering, sorting, and multiple view layouts. Built with the same premium design system as `index.php`.

## Features

### ✅ Product Display

- **Dynamic Loading**: Products loaded via AJAX from database
- **Product Cards**: Premium card design with hover effects and animations
- **Product Information**:
  - Product image with fallback placeholder
  - Category badge
  - Product name and description
  - Price display (with sale price support)
  - Stock status badges
  - Add to Cart button
- **Responsive Images**: Aspect ratio maintained, smooth zoom on hover
- **Stock Management**: Visual indicators for out-of-stock items

### ✅ Filtering System

- **Category Filter**: Filter by product category
- **Dynamic Updates**: Products update instantly without page reload
- **Smooth Animations**: Fade transitions when filtering

### ✅ Sorting Options

- **Newest First**: Default sorting (by product ID descending)
- **Price: Low to High**: Ascending price sort
- **Price: High to Low**: Descending price sort
- **Name: A to Z**: Alphabetical ascending
- **Name: Z to A**: Alphabetical descending

### ✅ View Layouts

Three responsive view modes:

1. **Grid View** (Default): Auto-fit grid with minimum 280px cards
2. **2-Column Grid**: Two-column layout for mobile/tablet
3. **List View**: Full-width horizontal cards with image on left

### ✅ Responsive Design

- **Desktop**: Multi-column grid, all controls visible
- **Tablet (≤968px)**: Stacked controls, responsive grid
- **Mobile (≤640px)**: Single column, optimized spacing
- **Small Mobile (≤480px)**: Always single column regardless of view mode

## Files

### Main Files

- `products_page.php` - Main products page
- `api/get_products.php` - API endpoint for fetching products
- `uploads/products/placeholder.jpg` - Fallback image for products

### Shared Components

- `customer_components/navigation.php` - Navigation bar
- `customer_components/footer.php` - Footer section

## Database Requirements

### Required Tables

1. **products** - Product information

   - `id`, `name`, `description`, `price`, `selling_price`
   - `category_id`, `main_image`, `status`

2. **categories** - Product categories

   - `id`, `name`

3. **stocks** - Inventory tracking
   - `product_id`, `quantity`

## Usage

### Basic Implementation

```php
// Simply access the page
http://localhost/admin/products_page.php
```

### Filtering Products

```javascript
// Filters applied automatically via select dropdowns
// Category filter: #categoryFilter
// Sort filter: #sortBy
```

### Changing View Layout

```javascript
// Click view toggle buttons or programmatically:
changeView("grid"); // Default grid
changeView("grid-2"); // 2-column grid
changeView("list"); // List view
```

### Adding to Cart (Customize)

```javascript
function addToCart(event, productId) {
  event.stopPropagation();
  // Add your cart logic here
  // Example: Send to cart API, update session, etc.
}
```

## Customization

### Colors & Styling

All colors use CSS variables from the design system:

```css
--rose: #e63e7b;
--lavender: #8b5cf6;
--mint: #14b8a6;
--pearl: #0f172a;
```

### Product Card Layout

Modify `.product-item` class for card appearance:

- Padding: `clamp(1.5rem, 3vw, 2rem)`
- Border radius: `clamp(16px, 3vw, 20px)`
- Hover transform: `translateY(-8px)`

### Grid Columns

Adjust grid template:

```css
/* Default */
grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr));

/* Custom */
grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr));
```

### API Endpoint

Modify `api/get_products.php` to:

- Add more filters
- Include related products
- Add search functionality
- Implement pagination

## Performance Optimizations

### Implemented

1. **Lazy Loading**: Images load on demand
2. **Efficient Rendering**: Single DOM update per filter/sort
3. **CSS Animations**: Hardware-accelerated transforms
4. **Debounced Events**: Prevents excessive re-renders
5. **Optimized Queries**: JOIN operations minimize database calls

### Recommended Additions

1. **Image Optimization**: Compress product images to WebP format
2. **Pagination**: Implement virtual scrolling for 100+ products
3. **Caching**: Add browser/server-side caching for product data
4. **CDN**: Serve images from CDN for faster loading

## Browser Support

- ✅ Chrome (latest)
- ✅ Firefox (latest)
- ✅ Safari (latest)
- ✅ Edge (latest)
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

## Accessibility Features

- Semantic HTML structure
- ARIA labels on interactive elements
- Keyboard navigation support
- Focus states on all controls
- Alt text on images
- Proper color contrast ratios

## Future Enhancements

### Planned Features

1. **Search Bar**: Full-text product search
2. **Price Range Filter**: Min/max price sliders
3. **Brand Filter**: Filter by product brand
4. **Quick View Modal**: Product preview without page navigation
5. **Wishlist Integration**: Save favorite products
6. **Product Comparison**: Compare multiple products
7. **Stock Notifications**: Alert when out-of-stock items return
8. **Reviews & Ratings**: Customer feedback display

### Advanced Features

1. **Infinite Scroll**: Load more products on scroll
2. **Filter Combinations**: Multiple active filters
3. **URL State Management**: Shareable filter URLs
4. **Recently Viewed**: Track browsing history
5. **Personalized Recommendations**: AI-based suggestions

## Troubleshooting

### Products Not Loading

1. Check database connection in `config.php`
2. Verify `api/get_products.php` is accessible
3. Check browser console for JavaScript errors
4. Ensure products table has active products

### Images Not Displaying

1. Verify `uploads/products/` directory exists
2. Check file permissions (should be readable)
3. Confirm image paths in database are correct
4. Placeholder image fallback should work automatically

### Filters Not Working

1. Ensure JavaScript is enabled
2. Check for console errors
3. Verify category IDs match database
4. Clear browser cache

### Layout Issues

1. Check CSS variable definitions
2. Verify viewport meta tag is present
3. Test in different browsers
4. Check for CSS conflicts with other stylesheets

## Support & Maintenance

### Regular Tasks

- **Database Backup**: Weekly backups of products/categories tables
- **Image Cleanup**: Remove unused product images monthly
- **Performance Monitoring**: Track page load times
- **SEO Optimization**: Update meta tags and descriptions

### Security Considerations

- ✅ SQL injection prevention (prepared statements)
- ✅ XSS protection (HTML escaping)
- ✅ CSRF protection (implement tokens for cart actions)
- ✅ Input validation on filters
- ⚠️ Implement rate limiting on API endpoints
- ⚠️ Add authentication for cart/checkout features

## Contact

For questions or feature requests, refer to the main project documentation.
