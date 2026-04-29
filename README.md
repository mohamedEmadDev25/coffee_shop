# Coffee Shop ☕

A complete multi-store coffee shop backend system built with **PHP** and **MySQL**. Provides RESTful APIs for managing products, orders, shopping cart, favorites, ratings, coupons, and multiple store branches.

---

## 📋 Table of Contents
- [About](#about)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Database Schema](#database-schema)
- [Installation](#installation)
- [API Endpoints](#api-endpoints)
- [License](#license)

---

## 📖 About

**Coffee Shop** is a full-featured backend for managing a coffee shop chain with multiple branches. It supports the complete customer journey — from browsing products and adding them to a cart, to applying coupons, placing orders, leaving ratings, and saving favorites. Designed with a clean modular structure and ready to power any web or mobile frontend.

---

## ✨ Features

- 🔐 **User Management** — Registration, login, and profile management
- 🏪 **Multi-Store Support** — Manage multiple coffee shop branches from one system
- 📋 **Categories & Products** — Organize menu items into categories
- 🛒 **Shopping Cart** — Add, update, and remove items before checkout
- ❤️ **Favorites / Wishlist** — Save favorite products for later
- 💳 **Order System** — Place orders with multiple items per order
- 🎟️ **Coupons & Discounts** — Apply promo codes for discounts
- ⭐ **Ratings & Reviews** — Customers can rate and review products
- 👨‍💼 **Admin APIs** — Full control over products, categories, orders, and stores
- 🛡️ **Secure Database Queries** — Prepared statements to prevent SQL injection

---

## 🛠️ Tech Stack

| Category | Technology |
|----------|-----------|
| **Language** | PHP 7.4+ |
| **Database** | MySQL (utf8mb4) |
| **Storage Engine** | InnoDB |
| **Server** | Apache (XAMPP / WAMP) |
| **Architecture** | RESTful API |
| **Format** | JSON |

---

## 🗄️ Database Schema

The database consists of **10 tables** that cover the complete coffee shop workflow:

| Table | Purpose |
|-------|---------|
| `users` | Customer and admin accounts |
| `stores` | Coffee shop branches (multi-store support) |
| `categories` | Product categories (Hot Drinks, Cold Drinks, Pastries, etc.) |
| `products` | Menu items with prices, descriptions, and images |
| `cart_items` | Items currently in each user's shopping cart |
| `favorites` | Products saved as favorites by users |
| `orders` | Customer orders with status and total price |
| `order_items` | Individual items inside each order |
| `coupons` | Discount codes and promotions |
| `ratings` | Customer reviews and ratings for products |

### Database Stats
- **Engine:** InnoDB
- **Charset:** utf8mb4 (full Unicode + emoji support)
- **Collation:** utf8mb4_general_ci

---

## 🚀 Installation

### Requirements
- PHP **7.4** or higher
- MySQL **5.7** or higher
- Apache server (XAMPP / WAMP / LAMP)


## 📡 API Endpoints

### 🔐 Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/register` | Create a new user account |
| `POST` | `/api/login` | Login and start session |
| `POST` | `/api/logout` | End user session |

### 🏪 Stores
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/stores` | Get all stores |
| `GET` | `/api/stores/{id}` | Get store details |

### 📋 Categories
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/categories` | Get all categories |
| `POST` | `/api/categories` | Add new category (Admin) |

### ☕ Products
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/products` | Get all products |
| `GET` | `/api/products/{id}` | Get a single product |
| `GET` | `/api/products/category/{id}` | Get products by category |
| `POST` | `/api/products` | Add new product (Admin) |
| `PUT` | `/api/products/{id}` | Update product (Admin) |
| `DELETE` | `/api/products/{id}` | Delete product (Admin) |

### 🛒 Cart
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/cart` | Get current user's cart |
| `POST` | `/api/cart` | Add item to cart |
| `PUT` | `/api/cart/{id}` | Update cart item quantity |
| `DELETE` | `/api/cart/{id}` | Remove item from cart |

### ❤️ Favorites
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/favorites` | Get user's favorite products |
| `POST` | `/api/favorites` | Add product to favorites |
| `DELETE` | `/api/favorites/{id}` | Remove from favorites |

### 💳 Orders
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/orders` | Get user's orders |
| `POST` | `/api/orders` | Place a new order |
| `GET` | `/api/orders/{id}` | Get order details |
| `PUT` | `/api/orders/{id}/status` | Update order status (Admin) |

### 🎟️ Coupons
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/coupons` | Get all available coupons |
| `POST` | `/api/coupons/apply` | Apply a coupon to an order |
| `POST` | `/api/coupons` | Create a new coupon (Admin) |

### ⭐ Ratings
| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/ratings/product/{id}` | Get ratings for a product |
| `POST` | `/api/ratings` | Submit a new rating |

---

## 🧪 Example Requests

```bash
curl -X POST http://localhost/coffee_shop/api/cart \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "product_id": 5,
    "quantity": 2
  }'
```


```bash
curl -X POST http://localhost/coffee_shop/api/coupons/apply \
  -H "Content-Type: application/json" \
  -d '{
    "code": "SAVE20",
    "order_id": 12
  }'
```

```bash
curl -X POST http://localhost/coffee_shop/api/ratings \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "product_id": 5,
    "rating": 5,
    "comment": "Best coffee ever!"
  }'
```

---

## 📝 License

This project is licensed under the **MIT License** — free to use for learning or commercial purposes.

---

## 👨‍💻 Author

- GitHub: [@mohamedEmadDev25](https://github.com/mohamedEmadDev25)
- Email: mohamed.emad.dev25@gmail.com

---

⭐ If you like this project, please give it a star on GitHub!
