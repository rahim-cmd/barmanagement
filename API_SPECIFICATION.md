# Bar Management System - API & Routes Specification

## 📋 Overview

This document describes all available routes and API endpoints for the Bar Management System. The system uses RESTful conventions with role-based access control.

## 🔐 Authentication

All protected routes require authentication via Laravel session (web) or tokens (API).

**Login Flow:**
1. Access `/login` (Jetstream)
2. Authenticate with email/password
3. Session stored in cookie
4. Validated on each request

## 📍 Base URL

- Development: `http://localhost:8000`
- Production: `https://yourdomain.com`

---

## 🔓 Public Routes

### Homepage
```
GET /
```
Response: Welcome page with registration links

### Bar Registration
```
GET  /register/bar
POST /register/bar
```

**POST Parameters:**
```json
{
  "bar_name": "My Bar",
  "bar_email": "info@mybar.com",
  "owner_name": "John Doe",
  "owner_email": "john@mybar.com",
  "password": "securepassword",
  "password_confirmation": "securepassword",
  "phone": "9876543210",
  "address": "123 Main Street",
  "city": "Bangalore",
  "state": "Karnataka",
  "country": "India"
}
```

**Response (Success):**
```json
{
  "message": "Bar registered successfully! You have 7 days free trial.",
  "bar": {
    "id": 1,
    "name": "My Bar",
    "slug": "my-bar",
    "subscription_status": "trial",
    "trial_ends_at": "2026-03-05T10:30:00Z"
  }
}
```

**Response (Error - 422):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "bar_name": ["The bar name has already been taken."]
  }
}
```

---

## 👤 Protected Routes (Authenticated Users)

All protected routes require authentication header or valid session.

### Dashboard
```
GET /dashboard
```
- Role: Any authenticated user
- Returns different dashboard based on role (Super Admin vs Bar Admin)

### Subscription Routes

#### View Subscription Status
```
GET /bars/{bar_id}/subscription
```
- Role: Bar Admin, Super Admin
- Response: Current subscription details, payment history

#### Renew Subscription
```
GET  /bars/{bar_id}/subscription/renew
POST /bars/{bar_id}/subscription/renew
```
- Role: Bar Admin
- Parameters (POST):
  ```json
  {
    "payment_method": "razorpay"
  }
  ```

#### Subscription Locked Page
```
GET /bars/{bar_id}/subscription/locked
```
- Role: Any user with locked bar
- Response: HTML page explaining lock reason

#### Subscription Expired Page
```
GET /bars/{bar_id}/subscription/expired
```
- Role: Any user with expired bar
- Response: HTML page with renewal options

---

## 📦 Order Management

### List Orders
```
GET /orders?status=pending&page=1&per_page=20
```
- Role: Bar Admin, Waiter
- Query Parameters:
  - `status`: Filter by status (pending, preparing, served, completed)
  - `table_id`: Filter by table
  - `waiter_id`: Filter by waiter
  - `page`: Pagination
  - `per_page`: Results per page

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "order_reference": "ORD-20260226102030-1234",
      "table": {
        "id": 5,
        "table_number": "T05",
        "capacity": 4
      },
      "waiter": {
        "id": 2,
        "name": "John"
      },
      "status": "pending",
      "total_amount": 1250.00,
      "created_at": "2026-02-26T10:20:30Z"
    }
  ],
  "links": {
    "first": "...",
    "next": "..."
  }
}
```

### Create Order
```
POST /orders
```
- Role: Waiter
- Parameters:
  ```json
  {
    "table_id": 5,
    "special_instructions": "No onions",
    "items": [
      {
        "menu_item_id": 10,
        "quantity": 2,
        "special_instructions": "Extra sauce"
      },
      {
        "menu_item_id": 15,
        "quantity": 1
      }
    ]
  }
  ```

**Response (Success - 302):**
Redirects to order show page

**Response (Error - 422):**
```json
{
  "message": "Validation failed",
  "errors": {
    "items": ["At least one item is required"]
  }
}
```

### Get Order Details
```
GET /orders/{order_id}
```
- Role: Bar Admin, Waiter (own bar only)
- Response: Complete order with items and updates

### Update Order Status

#### Mark as Preparing
```
POST /orders/{order_id}/mark-preparing
```
- Role: Bar Admin
- Updates order and notifies waiter

#### Mark as Prepared  
```
POST /orders/{order_id}/mark-prepared
```
- Role: Bar Admin
- Sends notification to waiter

#### Mark as Served
```
POST /orders/{order_id}/mark-served
```
- Role: Bar Admin
- Ready for bill generation

### Generate Bill from Order
```
POST /orders/{order_id}/generate-bill
```
- Role: Waiter, Bar Admin
- Creates bill and prevents further order modifications
- Response: Redirect to bill show page

### Delete Order
```
DELETE /orders/{order_id}
```
- Role: Bar Admin
- Conditions: Order must be in pending or preparing status
- Response: 204 No Content (success) or 403 (unauthorized)

---

## 💵 Bill Management

### List Bills
```
GET /bills?status=generated&page=1
```
- Role: Bar Admin, Waiter
- Query Parameters:
  - `status`: generated, paid, cancelled, refunded
  - `from_date`, `to_date`: Date range filter

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "bill_number": "BILL-20260226102030-5678",
      "order_id": 1,
      "subtotal": 1250.00,
      "tax": 62.50,
      "discount": 0,
      "total": 1312.50,
      "status": "generated",
      "printed_at": null,
      "paid_at": null
    }
  ]
}
```

### View Bill Details
```
GET /bills/{bill_id}
```
- Role: Bar Admin, Waiter (own bar)
- Response: Bill with order items details

### Edit Bill
```
GET  /bills/{bill_id}/edit
PATCH /bills/{bill_id}
```
- Role: Bar Admin only
- Conditions: Bill status must be "generated" and not paid
- Parameters:
  ```json
  {
    "discount": 100,
    "tax": 62.50,
    "notes": "Customer discount approved"
  }
  ```

### Mark Bill as Paid
```
POST /bills/{bill_id}/mark-paid
```
- Role: Bar Admin
- Parameters:
  ```json
  {
    "payment_method": "cash|card|upi|cheque"
  }
  ```
- Updates bill status to "paid"

### Export Bill as PDF
```
GET /bills/{bill_id}/pdf
```
- Role: Bar Admin, Waiter (own bar)
- Response: PDF file for download

### Print Bill
```
GET /bills/{bill_id}/print
```
- Role: Bar Admin, Waiter (own bar)
- Response: Printable HTML format
- Updates `printed_at` timestamp

---

## 🍽️ Menu Management

### List Menu
```
GET /menu
```
- Role: Bar Admin
- Response: All categories with menu items

**Response:**
```json
{
  "categories": [
    {
      "id": 1,
      "name": "Appetizers",
      "description": "Starters",
      "status": "active",
      "items": [
        {
          "id": 10,
          "name": "Paneer Tikka",
          "price": 250,
          "is_veg": true,
          "status": "available"
        }
      ]
    }
  ]
}
```

### Create Category
```
POST /categories
```
- Role: Bar Admin
- Parameters:
  ```json
  {
    "name": "Seafood",
    "description": "Fresh seafood",
    "color": "#FF6B6B",
    "icon": "fish"
  }
  ```

### Update Category
```
PATCH /categories/{category_id}
```
- Role: Bar Admin (own bar)
- Parameters: Same as create + `status`

### Delete Category
```
DELETE /categories/{category_id}
```
- Role: Bar Admin
- Response: 204 No Content

### Create Menu Item
```
POST /menu-items
```
- Role: Bar Admin
- Parameters:
  ```json
  {
    "category_id": 1,
    "name": "Butter Chicken",
    "description": "Creamy butter chicken",
    "price": 450,
    "cost": 180,
    "is_veg": false,
    "preparation_time": 30,
    "status": "available",
    "image": <file>
  }
  ```

### Update Menu Item
```
PATCH /menu-items/{item_id}
```
- Role: Bar Admin
- Parameters: Same as create

### Delete Menu Item
```
DELETE /menu-items/{item_id}
```
- Role: Bar Admin
- Response: 204 No Content

---

## 🏢 Super Admin Panel

### List All Bars
```
GET /admin/bars?status=active&page=1
```
- Role: Super Admin only
- Query Parameters:
  - `status`: active, inactive, suspended
  - `subscription_status`: trial, active, expired, cancelled
  - `search`: Search by bar name or email
  - `page`: Pagination

**Response:**
```json
{
  "stats": {
    "total_bars": 150,
    "active_subscriptions": 120,
    "trial_bars": 20,
    "expired_bars": 10,
    "locked_bars": 5
  },
  "data": [
    {
      "id": 1,
      "name": "Demo Bar 1",
      "email": "bar1@example.com",
      "owner": {
        "id": 2,
        "name": "Owner Name"
      },
      "subscription_status": "active",
      "subscription_expires_at": "2026-03-26T10:20:30Z",
      "is_locked": false,
      "users_count": 5
    }
  ]
}
```

### View Bar Details
```
GET /admin/bars/{bar_id}
```
- Role: Super Admin
- Response: Complete bar info, users, orders, revenue

### Activate Bar
```
POST /admin/bars/{bar_id}/activate
```
- Role: Super Admin
- Updates subscription status to "active"
- Unlocks access

### Suspend Bar
```
POST /admin/bars/{bar_id}/suspend
```
- Role: Super Admin
- Parameters:
  ```json
  {
    "reason": "Payment failed - trying later"
  }
  ```

### Unlock Bar
```
POST /admin/bars/{bar_id}/unlock
```
- Role: Super Admin
- Removes lock and restores access

### Extend Trial
```
POST /admin/bars/{bar_id}/extend-trial
```
- Role: Super Admin
- Parameters:
  ```json
  {
    "days": 7
  }
  ```

### View Reports
```
GET /admin/reports
```
- Role: Super Admin
- Response: Monthly revenue, top bars, payment analytics

---

## 📊 HTTP Status Codes

| Code | Meaning | Use Case |
|------|---------|----------|
| 200 | OK | Successful GET/HEAD request |
| 201 | Created | Successfully created resource |
| 204 | No Content | Successful DELETE or empty response |
| 302 | Found | Redirect (form submission) |
| 400 | Bad Request | Malformed request |
| 401 | Unauthorized | Missing authentication |
| 403 | Forbidden | Insufficient permissions |
| 404 | Not Found | Resource doesn't exist |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limited |
| 500 | Server Error | Internal server error |

---

## 🛡️ Error Response Format

All errors return consistent JSON format:

```json
{
  "message": "Error description",
  "errors": {
    "field_name": ["Specific error message"]
  }
}
```

---

## 📨 Notification Events

The system broadcasts notifications for these events:

1. **OrderPlaced** → Bar Admin
2. **OrderStatusChanged** → Waiter
3. **SubscriptionExpiring** → Bar Admin (3 days before)
4. **PaymentSuccess** → Bar Admin
5. **PaymentFailed** → Bar Admin

---

## 🔄 Webhook Events (Future)

Ready for implementation:
- `payment.success`
- `payment.failed`
- `subscription.renewing`
- `bar.locked`

---

## 📝 Request/Response Examples

### Example 1: Create and Serve Order

**Step 1: Create Order**
```bash
curl -X POST http://localhost:8000/orders \
  -H "Content-Type: application/json" \
  -d '{
    "table_id": 5,
    "items": [
      {"menu_item_id": 10, "quantity": 2},
      {"menu_item_id": 15, "quantity": 1}
    ]
  }'
```

Response: Redirects to `/orders/{id}`

**Step 2: Mark as Preparing (by Bar Admin)**
```bash
curl -X POST http://localhost:8000/orders/1/mark-preparing
```

**Step 3: Mark as Prepared**
```bash
curl -X POST http://localhost:8000/orders/1/mark-prepared
```

Waiter receives notification: "Your order is ready!"

**Step 4: Generate Bill**
```bash
curl -X POST http://localhost:8000/orders/1/generate-bill
```

Redirects to `/bills/{id}`

**Step 5: Mark as Paid**
```bash
curl -X POST http://localhost:8000/bills/1/mark-paid \
  -H "Content-Type: application/json" \
  -d '{"payment_method": "cash"}'
```

---

## 🚀 Rate Limiting

Rate limits are applied per authenticated user:

- **Orders**: 60 requests/minute
- **Bills**: 60 requests/minute
- **Admin**: 120 requests/minute
- **Auth**: 5 failed attempts/15 minutes

Headers returned:
```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 45
X-RateLimit-Reset: 1645864890
```

---

## 📚 Additional Notes

- All timestamps are in UTC (ISO 8601 format)
- Dates support filtering with ISO 8601 format
- Pagination defaults: page=1, per_page=15, max per_page=100
- All amounts are in decimal format with 2 decimal places
- Phone numbers must be numeric (10-15 digits)

---

**API Version**: 1.0.0  
**Last Updated**: Feb 26, 2026
