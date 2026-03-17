# Bar Management System - Multi-Tenant SaaS

A comprehensive Laravel-based multi-tenant SaaS platform for managing bar operations with subscription model, real-time order management, and role-based access control.

## 🎯 Project Overview

This system is designed for bar owners to manage their operations efficiently through a modern POS-style interface with:

- **Multi-Tenant Architecture**: Each bar operates independently with complete data isolation
- **Subscription Model**: ₹2000/month with 7-day free trial
- **Real-Time Notifications**: Waiter-Admin communication system
- **Role-Based Access Control**: Super Admin, Bar Admin, and Waiter roles
- **Comprehensive Order Management**: From order placement to bill generation
- **Audit Logging**: Track all changes for compliance
- **Automated Subscription Management**: Daily cron jobs to lock expired bars

## 💻 Tech Stack

- **Frontend**: Bootstrap 5 for responsive layouts; views are organized into `admin` and `client` folders for backend and waiter interfaces respectively.


- **Backend**: Laravel 12 (latest stable)
- **Database**: MySQL/PostgreSQL
- **Authentication**: Laravel Breeze/Jetstream with custom roles
- **Authorization**: Spatie Laravel Permission
- **Extra Features**:
  - Role-based Middleware
  - Global Scopes for Data Isolation
  - Activity Logging
  - PDF Export (DomPDF)
  - Excel Export (PHPSpreadsheet)
  - Redis for Caching
  - JWT Tokens (Firebase)

## 🏗️ Architecture

### Multi-Tenancy Implementation

All data tables include a `bar_id` foreign key for tenant isolation. The `BelongsToBar` trait automatically:
- Adds bar_id to created records
- Filters queries by user's bar_id (except super admins)
- Provides methods to query across all bars when needed

### Database Schema

**Core Tables:**
- `bars` - Bar/Tenant management
- `users` - Users with roles (super_admin, bar_admin, waiter)
- `subscriptions` - Subscription tracking
- `categories` - Menu categories
- `menu_items` - Menu items with pricing
- `tables` - Dining tables
- `orders` - Customer orders
- `order_items` - Line items in orders
- `bills` - Generated bills from orders
- `notifications` - Real-time notifications
- `activity_logs` - Audit trail
- `payment_transactions` - Payment records
- `waiter_table_assignments` - Track which waiter serves which table

## 🔐 Security Features

### 🖥️ Frontend / View Structure
All Blade templates are organized into two top‑level folders:

- `resources/views/admin/` – backend interface used by Super Admin and Bar Admin roles. Contains dashboards, order/bill management, menu configuration, and administration screens. These pages extend the `layouts.admin` layout which includes a sidebar and responsive Bootstrap 5 UI.
- `resources/views/client/` – lightweight frontend for waiters or customer‑facing screens. Includes simplified dashboards and order forms. These extend `layouts.client`.

Authentication views (`resources/views/auth`) such as login and bar registration use the client layout and are shared across roles.

This separation keeps backend and frontend concerns clear and makes it easy to apply different styling or scripts to each area.

## 🔐 Security Features

- **CSRF Protection**: Built-in Laravel protection
- **XSS Prevention**: Blade template escaping
- **SQL Injection Prevention**: Parameterized queries
- **Rate Limiting**: Prevent API abuse
- **Role-Based Middleware**: Enforce access control
- **Data Isolation**: Middleware ensures users only access their bar's data
- **Audit Logging**: Track all important actions

## 📋 User Roles & Permissions

### Super Admin (Platform Owner)
- View all bars dashboard
- Manage all subscriptions
- Activate/Suspend bars
- Extend trial periods
- Force unlock bars
- View all revenue analytics
- Access admin panel

### Bar Admin (Bar Owner/Manager)
- Manage menu categories and items
- View all orders
- Approve and serve orders
- Modify bills (before payment)
- Create new bills (dispute cases)
- View bar reports
- Manage waiters
- Access bar dashboard

### Waiter
- View assigned tables
- Take orders
- Modify orders before bill generation
- Cannot modify after bill generated
- Cannot edit pricing
- Receive notifications for order updates

## 🚀 Quick Start

### Installation

```bash
# Clone and navigate to project
cd barmanagement

# Install dependencies
composer install

# Setup environment
cp .env.example .env
php artisan key:generate

# Configure database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barmanagement
DB_USERNAME=root
DB_PASSWORD=

# Run migrations
php artisan migrate

# Create super admin user
php artisan tinker
User::create([
    'name' => 'Admin',
    'email' => 'admin@example.com',
    'password' => bcrypt('password'),
    'role' => 'super_admin',
    'is_active' => true
])

# Start development server
php artisan serve
```

### Running Scheduler

For automatic subscription expiry checks:

```bash
# Add to crontab
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1

# Or in development
php artisan schedule:work
```

## 📊 Order Flow

### 1. Registration & Bar Setup
- User registers as bar owner
- Bar created with 7-day trial
- Bar admin user generated
- Dashboard accessible immediately

### 2. Waiters Take Orders
- Select table
- Select menu items (prices pre-set)
- Add special instructions
- Place order → Notifies bar admin

### 3. Bar Admin Processes Order
- View pending orders
- Mark as "Preparing"
- Notify waiters when ready
- Waiter serves

### 4. Bill Generation
- After serving, waiter clicks "Generate Bill"
- System calculates total (items + tax - discount)
- Bill locked from waiter modifications
- Only admin can edit bill before payment

### 5. Payment
- Generate PDF/Print bill
- Mark as Paid
- Orders auto-complete

## 🔔 Notification System

**Types:**
- Order Placed → Bar Admin
- Order Ready → Waiter
- Subscription Expiring → Bar Admin (3 days before)
- Payment Success/Failed → Bar Admin

**Channels:**
- Database notifications
- Real-time broadcasting (Pusher)
- Email (optional)

## 💰 Subscription Management

### Trial Period (7 days)
- Full access to all features
- Starts on registration
- Auto-lock if not paid after expiry

### Paid Subscription (₹2000/month)
- Renewable payment cycle
- Can extend and pause
- Auto-renewal support (when integrated with payment gateway)

### Expired Bars
- Automatic lock via daily scheduler
- Access redirect to subscription page
- Super admin can manually unlock

## 📈 Reports & Analytics

### Bar Admin Reports
- Daily sales
- Monthly revenue
- Top selling items
- Table performance
- Waiter performance
- Export to PDF/Excel

### Super Admin Reports
- Total revenue
- Active bars trend
- Renewal rate
- Failed payments
- Trial to paid conversion rate

## 🛠️ Additional Features Implemented

### 1. Activity Logging
Automatic tracking of:
- Created records (user, timestamp, IP, user agent)
- Updated records (old values, new values)
- Deleted records
- Disputes logged

### 2. Menu Management
- Categories with images
- Veg/Non-veg classification
- Preparation time estimation
- Cost tracking for profit analysis
- Availability status

### 3. Table Management
- Capacity per table
- Waiter assignments
- Color coding
- Location descriptions

### 4. Bill Modifications
- Admin can adjust discount/tax
- Can regenerate bills for disputes
- Maintains audit trail
- Cannot modify once paid

### 5. Data Export
- PDF generation for bills and reports
- Excel export for analytics
- Scheduled email reports

### 6. Real-Time Updates
- WebSocket support ready (Pusher)
- Notification broadcasting
- Bell icon with unread count

## 🧪 Testing

```bash
# Run tests
php artisan test

# With coverage
php artisan test --coverage
```

## 📚 API Documentation

The system uses RESTful routes:

```
POST   /register/bar                    # Register new bar
GET    /dashboard                       # Bar/Admin dashboard
GET    /orders                          # List orders
POST   /orders                          # Create order
GET    /bills                           # List bills
GET    /bills/{bill}                    # View bill
PATCH  /bills/{bill}                    # Modify bill
POST   /bills/{bill}/mark-paid          # Mark as paid
GET    /admin/bars                      # Super admin: list bars
POST   /admin/bars/{bar}/suspend        # Suspend bar
```

## 🚀 Deployment

### Environment Setup
```env
APP_NAME="Bar Management"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=your-host
DB_DATABASE=barmanagement
DB_USERNAME=your-user
DB_PASSWORD=your-password

REDIS_HOST=your-redis-host
REDIS_PASSWORD=your-redis-password

MAIL_DRIVER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
```

### Cron Job
```bash
* * * * * cd /var/www/barmanagement && php artisan schedule:run >> /dev/null 2>&1
```

### Permissions
```bash
chmod -R 755 storage bootstrap/cache
chmod -R 777 storage bootstrap/cache
```

## 🔄 Payment Gateway Integration

Ready for:
- **Razorpay**: Indian payments (primary)
- **Stripe**: International card processing

Integration points:
- `PaymentTransaction` model tracks all payments
- `SubscriptionService` handles payment processing
- Webhooks validate transactions
- Auto-renewal on success

## 📱 Frontend Technologies

Ready for Vue 3 + Inertia implementation:
- Modern SPA architecture
- Real-time reactive components
- Mobile-responsive design
- Dark/Light theme support

## 🆘 Support & Troubleshooting

### Common Issues

**Q: Migrations fail with foreign key error**
A: Ensure tables are created in correct order. Drop all tables and re-migrate.

**Q: Users can see other bar's data**
A: Check that `BelongsToBar` trait is applied to all relevant models.

**Q: Scheduler not running**
A: Add cron job to system or use `php artisan schedule:work` in development.

**Q: Notifications not sending**
A: Verify mail/broadcast configuration in `.env` and check queue status.

## 📞 Contact & License

- **MIT License** - Feel free to modify for your needs
- For issues and feature requests, refer to documentation

---

**Developed with ❤️ for Bar Management Excellence**
