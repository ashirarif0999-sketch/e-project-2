# Jenny's Cosmetics & Imitation Jewelry E-Commerce Website

## Project Overview
This is a complete e-commerce website built for Jenny's home-based business selling cosmetics and imitation jewelry. The website allows customers to browse products, add to cart, and place orders while providing Jenny with a complete admin panel for managing the business.

## Technical Specifications
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend:** PHP 7.4+, MySQL 5.7+
- **Server:** Apache with mod_rewrite
- **Security:** PDO for database operations, Input sanitization, Session management

## Project Structure
```
e-project-2/
├── admin/                 # Admin panel
│   ├── categories.php     # Category management
│   ├── category_add.php   # Add category
│   ├── category_edit.php  # Edit category
│   ├── category_delete.php# Delete category
│   ├── products.php       # Product management
│   ├── product_add.php    # Add product
│   ├── product_edit.php   # Edit product
│   ├── product_delete.php # Delete product
│   ├── orders.php         # Order management
│   ├── order_view.php     # Order details
│   ├── customers.php      # Customer management
│   ├── customer_view.php  # Customer details
│   ├── reports.php        # Sales reports
│   ├── backup.php         # Database backup
│   ├── maintenance.php    # System maintenance
│   ├── dashboard.php      # Admin dashboard
│   ├── login.php          # Admin login
│   └── logout.php         # Admin logout
├── customer/              # Customer-facing pages
│   ├── products.php       # Product browsing
│   ├── product_detail.php # Product details
│   ├── cart.php           # Shopping cart
│   ├── checkout.php       # Order checkout
│   └── order_success.php  # Order confirmation
├── includes/              # Shared components
│   ├── db.php            # Database configuration
│   ├── functions.php     # Helper functions
│   ├── header.php        # Customer header
│   ├── footer.php        # Customer footer
│   ├── admin_header.php  # Admin header
│   └── admin_footer.php  # Admin footer
├── assets/               # Static assets
│   ├── css/
│   │   └── style.css     # Custom styles
│   └── js/
│       └── script.js     # JavaScript utilities
├── uploads/              # File uploads
│   ├── categories/       # Category images
│   └── products/         # Product images
├── database.sql          # Database schema
├── index.php             # Home page
└── .htaccess             # URL rewriting
```

## Database Schema
The application uses 7 tables:
1. **admin** - Administrator accounts
2. **categories** - Product categories
3. **products** - Product catalog
4. **customers** - Customer information
5. **orders** - Order records
6. **order_items** - Order line items
7. **site_settings** - Site configuration

## Key Features

### Customer Features
- Browse products by category
- Search products by name
- View detailed product information
- Add products to shopping cart
- Update cart quantities
- Secure checkout with customer information
- Order confirmation and tracking

### Admin Features
- Secure admin login
- Complete CRUD operations for categories and products
- Order management with status updates
- Customer management and analytics
- Database backup and restore
- System maintenance tools
- Sales reports (Top 10 products and customers)

## Installation Instructions

1. **Database Setup:**
   - Create a MySQL database named `jenny_store`
   - Import the `database.sql` file
   - Update database credentials in `includes/db.php`

2. **File Permissions:**
   - Set write permissions for `uploads/` directories
   - Ensure PHP can write to these folders

3. **Web Server Configuration:**
   - Enable mod_rewrite for Apache
   - Point document root to the project directory

4. **Access Points:**
   - Customer site: `http://localhost/e-project-2/`
   - Admin panel: `http://localhost/e-project-2/admin/login.php`
   - Default admin credentials: `admin` / `admin123`

## Security Features
- PDO prepared statements for all database queries
- Input sanitization and validation
- Session-based authentication
- File upload restrictions
- SQL injection prevention
- XSS protection

## Browser Compatibility
- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## Development Notes
- All code follows PHP PSR standards
- Responsive design with Bootstrap 5
- Mobile-first approach
- Clean separation of concerns
- Modular code structure

## Future Enhancements
- Payment gateway integration
- Email notifications
- Advanced reporting
- Inventory management
- Multi-language support
- API endpoints for mobile app

## Support
For technical support or questions, please contact the development team.
