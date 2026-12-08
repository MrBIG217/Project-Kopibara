<div align="center">

# KOPIBARA

### A cozy café ordering and management system

**Sip. Relax. Repeat.**

A web-based café platform designed to bring customer ordering and day-to-day café operations together in one place.

</div>

<p align="center">
  <img src="assets/images/Cozy%20Caf%C3%A9%20Widescreen.webp" alt="Kopibara cozy café banner" width="100%">
</p>

---

## About the System

**Kopibara** is a web-based café management and online ordering system built around a warm, welcoming café experience. It provides customers with a digital space to explore the menu, customize selected drinks, manage their cart, place orders, and follow order progress.

On the operations side, the system provides a staff and administrator workspace for handling incoming orders, coordinating preparation, maintaining product and inventory records, and viewing sales reports. Customer-facing pages and internal management tools share a central MySQL database.

The project uses a cozy, hand-drawn visual direction with soft café-inspired colors, responsive layouts, and light and dark display themes.

## What the System Offers

### Customer Experience

Customers can browse the café's menu and view individual product details, including descriptions, prices, availability, and product imagery. The menu is organized into categories such as Coffee, Non-Coffee, Food, and Desserts.

For supported customizable drinks, customers can select options such as size, sugar level, ice level, and available add-ons. Selected products are collected in a shopping cart where customers can adjust quantities, remove items, review their subtotal, and apply an active promotional code.

The checkout process guides signed-in customers through their dining preference, contact information, and payment-method selection. Customers can choose counter pickup or dine-in, add order notes, and select from the payment methods listed by the system: cash, QR / e-wallet, or card.

After an order is submitted, customers are directed to an order-tracking page. Registered customers can also access their account page to review previous orders and update profile information.

### Staff and Administrator Workspace

Kopibara separates staff and administrator access through account roles.

**Staff members** can access the order-management and kitchen workflows. Incoming orders can be reviewed by source and status, and their progress can be updated as the café handles them. The kitchen display provides a focused view of orders being prepared, with quick actions for moving an order through its preparation stages.

**Administrators** have access to additional management areas:

- **Dashboard** — an overview of café activity.
- **Order Management** — review and filter incoming orders, inspect order details, and update order statuses.
- **Kitchen Display** — monitor active preparation work and move orders through the kitchen workflow.
- **Product Management** — maintain menu products and their details.
- **Inventory Management** — maintain stock records and review inventory activity.
- **Reports** — review order and sales summaries, including order sources and payment breakdowns.
- **User Management** — manage customer, staff, and administrator accounts.

### Order and Inventory Records

The database stores customer accounts, product categories, products, add-ons, promotions, orders, order items, inventory items, and inventory logs.

Orders include information such as the order number, customer details, order source, dining type, selected payment method, payment status, order status, totals, discounts, notes, and estimated preparation time. Individual order items preserve their product details and selected customizations.

The database also includes an order-source field for **online** and **kiosk** orders. This allows orders from those sources to be distinguished in the records and reports. The supplied project structure documents the customer and admin pages; it does not include a separate kiosk page directory.

## Typical Ordering Flow

1. **Browse** — The customer explores the menu and opens a product.
2. **Customize** — Available drink options and add-ons are selected.
3. **Add to Bag** — The item is added to the cart, where quantities and selections can be reviewed.
4. **Checkout** — The signed-in customer chooses pickup or dine-in, provides contact details, and selects a payment method.
5. **Submit** — The system creates an order record and its corresponding order items.
6. **Prepare** — Staff review the order and update its progress through the kitchen workflow.
7. **Track** — The customer checks the order's current status using the order reference.

## Order Statuses

The database defines the following order statuses:

| Status | Description |
|---|---|
| Pending | The order has been received and is awaiting the next action. |
| Accepted | The order has been accepted by the café. |
| Preparing | The order is being prepared. |
| Ready | The order is ready for pickup or service. |
| Completed | The order has been completed. |
| Cancelled | The order has been cancelled. |
| Rejected | The order has been declined. |

Payment status is stored separately as **pending**, **paid**, or **refunded**.

## Technology

| Technology | Purpose |
|---|---|
| PHP | Server-side application logic, page rendering, sessions, and form processing |
| MySQL | Persistent storage for users, products, orders, promotions, and inventory |
| PDO | PHP database access using prepared statements |
| HTML | Page structure and content |
| CSS | Responsive layouts, visual styling, and theme presentation |
| JavaScript | Client-side interactions, including cart-related behavior and interface controls |
| XAMPP | Local development environment for Apache and MySQL |

## Project Structure

```text
Project-Kopibara/
├── api/
│   ├── cart_handler.php
│   └── order_status.php
├── assets/
│   ├── css/
│   │   └── app.css
│   └── js/
│       ├── cart.js
│       └── main.js
├── components/
│   └── product_card.php
├── config/
│   ├── config.php
│   └── db.php
├── includes/
│   ├── admin_auth.php
│   ├── admin_header.php
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── pages/
│   ├── admin/
│   │   ├── index.php
│   │   ├── inventory.php
│   │   ├── kitchen.php
│   │   ├── login.php
│   │   ├── orders.php
│   │   ├── products.php
│   │   ├── reports.php
│   │   └── users.php
│   └── customer/
│       ├── account.php
│       ├── cart.php
│       ├── certifications.php
│       ├── checkout.php
│       ├── index.php
│       ├── login.php
│       ├── logout.php
│       ├── menu.php
│       ├── product.php
│       ├── terms-of-service.php
│       ├── terms-of-use.php
│       └── track.php
├── database.sql
└── index.php
```

## Local Setup

Kopibara is structured for local development with **XAMPP**.

1. Install and open XAMPP.
2. Start **Apache** and **MySQL**.
3. Place the `Project-Kopibara` folder inside XAMPP's `htdocs` directory.
4. Open phpMyAdmin and import the provided `database.sql` file. The script creates the `kopibara_db` database and its tables.
5. Open `config/config.php` and check the database settings. The supplied defaults are:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'kopibara_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

   Change these values if your local MySQL configuration is different.
6. Visit the project through your local server:

   ```text
   http://localhost/Project-Kopibara/
   ```

The root `index.php` redirects visitors to the customer homepage.

## Database Overview

The supplied SQL script creates the following main tables:

| Table | Purpose |
|---|---|
| `users` | Customer, staff, and administrator accounts |
| `categories` | Menu categories and their display order |
| `products` | Menu items, prices, availability, and preparation estimates |
| `product_addons` | Additional product options and prices |
| `promotions` | Promotional codes and discount settings |
| `orders` | Main order, customer, payment, and status records |
| `order_items` | Products, quantities, prices, and customizations within an order |
| `inventory_items` | Current stock and reorder levels |
| `inventory_logs` | Stock-in, stock-out, and adjustment history |

## Project Notes

- The application uses PHP sessions for customer and staff sign-in state and for cart-related information.
- Customer accounts, staff accounts, and administrator accounts are represented by roles in the `users` table.
- Staff access is restricted to staff-facing workflows, while administrator-only pages are protected by role checks.
- Product availability and active categories affect what customers can browse and order.
- Promotions are stored in the database and can be applied from the cart when active.
- The database supports both online and kiosk order sources. A separate kiosk interface is not present in the supplied project directory listing.
- The checkout page records a selected payment method and payment status. The supplied code should not be assumed to include an external payment-gateway integration.

---

<div align="center">

**KOPIBARA**

*Thoughtfully designed for a smoother café experience — from the first menu visit to the final order handoff.*

</div>
