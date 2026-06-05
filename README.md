# AKS Digital - Digital Product Selling Website

A complete, responsive digital product marketplace built with PHP, MySQL, and MDBootstrap.

## Features

### User Side (Frontend)
- **Authentication**: Signup, Login, Forgot Password, Email Verification
- **Landing Page**: Hero section, featured products, testimonials, FAQ
- **Product Catalog**: Grid/list view, filters, search, categories
- **Product Details**: Screenshots, demo, pricing, add to cart
- **Shopping Cart**: Add/remove items, apply coupons, update quantities
- **Checkout**: Billing details, order summary, payment integration ready
- **Orders**: Order history, download purchased products, invoices
- **User Profile**: Update profile, change password, view purchase history
- **Support**: Contact form, FAQ page, ticket system

### Admin Side (Dashboard)
- **Dashboard**: Sales analytics, recent orders, statistics
- **Product Management**: CRUD operations, file uploads, categories
- **Order Management**: View orders, update status, manage payments
- **User Management**: View users, block/unblock, purchase history
- **Categories**: Manage product categories with icons
- **Coupons**: Create discount codes (percentage/flat)
- **Support**: Manage tickets, reply to customers
- **Reports**: Sales charts, top products, revenue by category
- **Settings**: General settings, payment gateway configuration

### Technical Features
- **Responsive Design**: Mobile-first, works on all devices
- **Dark/Light Mode**: Theme toggle with cookie persistence
- **Security**: CSRF protection, password hashing, prepared statements
- **Payment Ready**: Integration points for Razorpay, Stripe, PayPal

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/LAMP (for local development)

## Installation

1. **Clone/Extract** the project to your web server directory:
   ```
   c:\xampp\htdocs\AKS digital\
   ```

2. **Create Database**:
   - Open phpMyAdmin
   - Create database `aks_digital`
   - Import `database.sql` file

3. **Configure Database**:
   Edit `config.php` with your database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USERNAME', 'root');
   define('DB_PASSWORD', '');
   define('DB_NAME', 'aks_digital');
   ```

4. **Setup Uploads Directory**:
   Create `uploads` folder with subdirectories:
   ```
   uploads/
   ├── products/
   ├── avatars/
   └── ...
   ```

5. **Access the Website**:
   - User Site: `http://localhost/AKS%20digital/`
   - Admin Panel: `http://localhost/AKS%20digital/admin/`

## Default Credentials

**Admin Account**:
- Email: `admin@aksdigital.com`
- Password: `admin123`

## File Structure

```
AKS digital/
├── admin/                 # Admin dashboard
│   ├── includes/         # Admin header/footer
│   ├── index.php       # Admin dashboard
│   ├── products.php    # Product management
│   ├── orders.php      # Order management
│   ├── users.php       # User management
│   ├── categories.php  # Category management
│   ├── coupons.php     # Coupon management
│   ├── tickets.php     # Support tickets
│   ├── reports.php     # Analytics
│   ├── settings.php    # General settings
│   └── ...
├── includes/             # Core includes
│   ├── database.php    # Database connection
│   ├── functions.php   # Helper functions
│   ├── auth.php        # Authentication functions
│   ├── header.php      # Site header
│   └── footer.php      # Site footer
├── ajax/                 # AJAX handlers
│   └── add-to-cart.php
├── config.php            # Configuration
├── database.sql          # Database schema
├── index.php            # Home page
├── products.php         # Product listing
├── product.php          # Product detail
├── cart.php             # Shopping cart
├── checkout.php         # Checkout
├── orders.php           # User orders
├── profile.php          # User profile
├── login.php            # Login
├── register.php         # Register
├── forgot-password.php  # Password reset
├── contact.php          # Contact page
├── faq.php              # FAQ page
├── tickets.php          # Support tickets
└── ...
```

## Payment Gateway Integration

The system is ready for payment gateway integration. Configure your API keys in Admin > Payment Settings:

### Razorpay (India)
1. Get API keys from [Razorpay Dashboard](https://dashboard.razorpay.com)
2. Add keys to Payment Settings
3. Set as default gateway

### Stripe (Global)
1. Get API keys from [Stripe Dashboard](https://dashboard.stripe.com)
2. Add keys to Payment Settings
3. Set as default gateway

### PayPal (Global)
1. Get API keys from [PayPal Developer](https://developer.paypal.com)
2. Add keys to Payment Settings
3. Set as default gateway

## Customization

### Theme
- Modify CSS variables in `includes/header.php`
- Toggle dark/light mode with the theme button

### Currency
- Change currency in Admin > General Settings
- Supports any currency symbol

### Email Templates
- Edit email content in `includes/functions.php`
- `send_email()` function for customization

## Security Notes

1. Change default admin password immediately
2. Keep API keys secret
3. Use HTTPS in production
4. Regular database backups
5. Update PHP and MySQL regularly

## Support

For issues or questions:
- Contact: support@aksdigital.com
- Documentation: Built-in FAQ system

## Deployment Options

### Option 1: 000webhost (FREE)
1. Sign up at https://www.000webhost.com
2. Create new website
3. Upload files via File Manager or GitHub import
4. Import database.sql in phpMyAdmin
5. Update config.php with database credentials

### Option 2: InfinityFree (FREE)
1. Sign up at https://infinityfree.net
2. Create hosting account
3. Upload via FTP or File Manager
4. Import database and update config

### Option 3: Paid Hosting (Recommended)
- Hostinger, Bluehost, SiteGround, etc.
- Upload files via FTP or cPanel File Manager
- Create MySQL database and import database.sql
- Update config.php with your credentials

### Option 4: AlwaysData (FREE)
1. Sign up at https://alwaysdata.com
2. Create PHP site
3. Git clone your repository
4. Set up MySQL database

## Live Website URL

After deployment, your website will be available at:
- **User Site**: `https://your-domain.com/`
- **Admin Panel**: `https://your-domain.com/admin/`

## License

This project is for demonstration purposes. Customize as needed for your business.

---

Built with ❤️ using PHP, MySQL, and MDBootstrap
