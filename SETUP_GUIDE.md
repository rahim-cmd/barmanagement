# Bar Management System - Complete Setup Guide

## 📚 Table of Contents
1. [System Requirements](#system-requirements)
2. [Installation Steps](#installation-steps)
3. [Project Structure](#project-structure)
4. [Configuration](#configuration)
5. [Testing](#testing)
6. [Deployment](#deployment)
7. [Troubleshooting](#troubleshooting)

---

## System Requirements

### Server Requirements
- PHP >= 8.2
- Composer
- MySQL 8.0+
- Redis (optional but recommended)
- Node.js & NPM (for frontend builds)

### Recommended Stack
- Ubuntu 20.04 LTS or CentOS 8
- Nginx with PHP-FPM
- MySQL with UTF-8MB4
- Redis for caching

---

## Installation Steps

### Step 1: Clone Repository
```bash
git clone <repository-url> barmanagement
cd barmanagement
```

### Step 2: Install PHP Dependencies
```bash
composer install
```

### Step 3: Setup Environment
```bash
cp .env.example .env
php artisan key:generate
```

### Step 4: Configure Database
Edit `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barmanagement
DB_USERNAME=root
DB_PASSWORD=yourpassword
```

### Step 5: Run Migrations
```bash
php artisan migrate
```

### Step 6: Seed Sample Data
```bash
php artisan db:seed
```

This creates:
- 1 Super Admin (admin@barmanagement.com / password)
- 3 Demo Bars
- Bar Admins for each bar
- 3 Waiters per bar
- Sample menu items and tables

### Step 7: Link Storage
```bash
php artisan storage:link
```

### Step 8: Start Development Server
```bash
php artisan serve
```

Visit: `http://localhost:8000`

---

## Project Structure

```
barmanagement/
├── app/
│   ├── Console/
│   │   ├── Commands/
│   │   │   └── CheckSubscriptionExpiry.php
│   │   └── Kernel.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   └── RegisterBarController.php
│   │   │   ├── AdminPanelController.php
│   │   │   ├── BillController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── MenuController.php
│   │   │   ├── OrderController.php
│   │   │   └── SubscriptionController.php
│   │   └── Middleware/
│   │       ├── CheckSubscription.php
│   │       ├── EnsureBarAccess.php
│   │       ├── EnsureBarAdmin.php
│   │       ├── EnsureBarAdminOrWaiter.php
│   │       └── EnsureSuperAdmin.php
│   ├── Models/
│   │   ├── ActivityLog.php
│   │   ├── Bar.php
│   │   ├── Bill.php
│   │   ├── Category.php
│   │   ├── MenuItem.php
│   │   ├── Notification.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   ├── PaymentTransaction.php
│   │   ├── Subscription.php
│   │   ├── Table.php
│   │   ├── User.php
│   │   └── WaiterTableAssignment.php
│   ├── Policies/
│   │   ├── BarPolicy.php
│   │   ├── BillPolicy.php
│   │   ├── CategoryPolicy.php
│   │   ├── MenuItemPolicy.php
│   │   └── OrderPolicy.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── AuthServiceProvider.php
│   ├── Services/
│   │   ├── BarService.php
│   │   ├── OrderService.php
│   │   └── SubscriptionService.php
│   └── Traits/
│       ├── BelongsToBar.php
│       └── LogsActivity.php
├── bootstrap/
│   ├── app.php
│   └── cache/
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── database.php
│   └── ... (other configurations)
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── admin/      # backend templates for super/bar admin (uses layouts.admin)
│       └── client/     # frontend/waiter templates (uses layouts.client)
├── routes/
│   ├── web.php
│   ├── api.php (for future API development)
│   └── console.php
├── storage/
│   ├── app/
│   ├── framework/
│   └── logs/
├── tests/
├── vendor/
└── public/
    ├── index.php
    ├── css/
    └── js/
```

---

## Configuration

### Environment Variables (.env)

```env
# Application
APP_NAME="Bar Management"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=barmanagement
DB_USERNAME=root
DB_PASSWORD=

# Cache & Session
CACHE_DRIVER=redis
SESSION_DRIVER=database

# Queue
QUEUE_CONNECTION=redis

# Mail (for notifications)
MAIL_DRIVER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=

# Redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=

# Payment Gateway (Razorpay)
RAZORPAY_KEY=
RAZORPAY_SECRET=
```

### Application Configuration

**config/auth.php**
```php
'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
    ],
],
```

**config/permission.php**
- Already configured for spatie/laravel-permission
- Roles: super_admin, bar_admin, waiter

---

## Testing

### Run Tests
```bash
php artisan test
```

### Test Coverage
```bash
php artisan test --coverage
```

### Create Test File
```bash
php artisan make:test OrderTest
```

### Sample Test Structure
```php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Bar;
use App\Models\Order;

class OrderTest extends TestCase
{
    public function test_can_create_order()
    {
        $user = User::factory()->create(['role' => 'waiter']);
        
        $response = $this->actingAs($user)
            ->post('/orders', [...]);
        
        $response->assertStatus(302);
        $this->assertDatabaseHas('orders', [...]);
    }
}
```

---

## Deployment

### 1. Server Preparation

```bash
# SSH into server
ssh user@your-server.com

# Install dependencies
sudo apt-get update
sudo apt-get install -y php8.2 php8.2-mysql php8.2-redis composer nginx mysql-server redis-server

# Create application directory
mkdir -p /var/www/barmanagement
cd /var/www/barmanagement
```

### 2. Clone and Setup Repository

```bash
# Clone repository
git clone <repository-url> .

# Install dependencies
composer install --no-dev --optimize-autoloader

# Setup environment
cp .env.example .env
php artisan key:generate

# Adjust permissions
chmod -R 755 storage bootstrap/cache
chmod -R 777 storage bootstrap/cache
```

### 3. Configure Nginx

Create `/etc/nginx/sites-available/barmanagement`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com;

    root /var/www/barmanagement/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/barmanagement /etc/nginx/sites-enabled/
sudo nginx -t
sudo service nginx restart
```

### 4. Database Setup

```bash
mysql -u root -p
CREATE DATABASE barmanagement CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'barman'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON barmanagement.* TO 'barman'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Run migrations:
```bash
php artisan migrate --force
php artisan db:seed --force
```

### 5. Setup Scheduler

Add to crontab:
```bash
crontab -e
```

Add line:
```
* * * * * cd /var/www/barmanagement && php artisan schedule:run >> /dev/null 2>&1
```

### 6. Setup Queue Worker (if using async)

```bash
sudo nano /etc/systemd/system/barmanagement-queue.service
```

```ini
[Unit]
Description=Bar Management Queue Worker
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/barmanagement
ExecStart=/usr/bin/php artisan queue:work
Restart=always

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl enable barmanagement-queue.service
sudo systemctl start barmanagement-queue.service
```

### 7. SSL Certificate (Optional but Recommended)

```bash
sudo apt-get install certbot python3-certbot-nginx
sudo certbot --nginx -d yourdomain.com
```

---

## Troubleshooting

### Common Issues

**Q: Migrations fail with "table already exists"**
```bash
# Reset database
php artisan migrate:reset --force
php artisan migrate --force
```

**Q: Users can see other bar's data**
- Check that `BelongsToBar` trait is applied to model
- Verify middleware is applied to routes
- Check global scope in trait

**Q: Scheduler not running**
```bash
# Test command manually
php artisan app:check-subscription-expiry

# Debug scheduler
php artisan schedule:run -vvv
```

**Q: Mail not sending**
- Test mail configuration: `php artisan tinker`
- Send test email: `Mail::raw('Test', fn($m) => $m->to('test@test.com'));`
- Check credentials in `.env`

**Q: Redis connection error**
```bash
# Check Redis status
redis-cli ping

# Ensure Redis is running
sudo service redis-server start

# Update .env with correct credentials
```

**Q: Permission denied errors**
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/barmanagement
chmod -R 755 /var/www/barmanagement
chmod -R 777 /var/www/barmanagement/storage
chmod -R 777 /var/www/barmanagement/bootstrap/cache
```

**Q: Database connection fails**
- Verify DB credentials in `.env`
- Check MySQL service: `sudo service mysql status`
- Test connection: `mysql -u username -p -h localhost database_name`

**Q: Blank page/500 error**
```bash
# Check error logs
tail -f storage/logs/laravel.log

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Regenerate cache
php artisan optimize
```

---

## Maintenance

### Regular Tasks

**Weekly**
- Review activity logs
- Check failed payments
- Verify all bars are accessible

**Monthly**
- Check and archive old logs
- Review system performance
- Update dependencies (composer update)

**Quarterly**
- Security audit
- Database optimization
- Backup verification

### Backup Strategy

```bash
# Backup database
mysqldump -u root -p barmanagement > backup.sql

# Backup files
tar -czf barmanagement_backup.tar.gz /var/www/barmanagement
```

### Monitoring

Key metrics to monitor:
- Database query performance
- API response times
- Memory usage
- Disk space
- Redis cache hit rate

---

## Support

For issues and questions:
1. Check DOCUMENTATION.md
2. Review error logs in storage/logs/
3. Consult Laravel documentation
4. Contact system administrator

---

**Last Updated**: Feb 26, 2026
**Version**: 1.0.0
