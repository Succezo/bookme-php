# Shop Module — Complete E-Commerce

## Overview
A production-ready e-commerce module added to BookMe with:
- Admin product/catalog/inventory/coupon/shipping manager
- Public storefront (catalog, single product, cart, checkout)
- Reusable landing-page blocks (Shop / Product Grid / Featured / Categories / Cart / Checkout)
- Reviews with ratings
- Coupons & shipping zones
- Multi-tab admin UI

## Files Added/Modified

| File | Purpose |
|---|---|
| `views/shop.php` | Admin shop UI (7 tabs: Products, Categories, Orders, Coupons, Shipping, Reviews, Settings) |
| `views/storefront.php` | Customer-facing storefront (catalog, product, cart, checkout) |
| `api/shop.php` | Backend API (products, categories, coupons, orders, carts, reviews, shipping) |
| `install/schema.php` | 9 new tables: product_categories, products, product_variants, coupons, shipping_zones, orders, order_items, carts, product_reviews |
| `includes/render.php` | Shop block types for landing pages |
| `views/landing_builder.php` | Landing-page builder UI — adds Shop / Product Grid / Featured / Categories / Cart / Checkout blocks |
| `templates/layout.php` | Sidebar "Shop" entry |
| `admin.php` | Allowed views list |
| `shop.php` | Public entry point: /shop.php?admin_id=... |

## Usage

### 1. Admin
Visit `/admin.php?view=shop` and start adding products, categories, coupons, shipping zones.

### 2. Public storefront
Visit `/shop.php?admin_id=YOUR_ADMIN_ID` (or share this URL with customers).

### 3. Embed on a landing page
Open the Landing Pages admin, add a new block, choose:
- **shop** — full storefront catalog
- **product_grid** — grid of products with optional filter
- **featured_products** — featured products strip
- **product_categories** — category tiles
- **cart_summary** / **checkout** — embed cart or checkout

## Schema Highlights

```sql
products         — id, admin_id, category_id, sku, name, slug, price, compare_price,
                   images (JSON), features (JSON), stock, status, is_featured, is_digital, ...
product_categories — id, admin_id, parent_id, name, slug, image_url, sort_order, is_active
product_variants — id, product_id, name, sku, price, stock, ...
coupons          — id, admin_id, code, type ('percentage','fixed_amount','free_shipping'),
                   value, min_amount, usage_limit, expires_at, is_active
shipping_zones   — id, admin_id, name, method ('flat_rate','free','local','calculated'),
                   cost, free_shipping_threshold, countries
orders           — id, admin_id, order_number, customer_*, subtotal, tax, shipping_cost,
                   discount_amount, total, status, payment_status, ...
order_items      — id, order_id, product_id, variant_id, name, sku, price, quantity, line_total
carts            — id, session_id, customer_id, product_id, variant_id, quantity
product_reviews  — id, product_id, customer_*, rating, title, review, is_approved
```

## API Endpoints (POST /api/shop.php)

Public:
- `list_products` (admin_id, category, limit, search)
- `list_categories` (admin_id)
- `get_product` (slug / id, admin_id)
- `search` (q, admin_id)
- `add_to_cart` (product_id, variant_id, quantity)
- `update_cart` (id, quantity)
- `remove_from_cart` (id)
- `list_cart` — returns items + subtotal
- `apply_coupon` (code, admin_id)
- `create_order` (customer_*, shipping_address, payment_method)
- `validate_coupon` (code, admin_id)

Admin (require login):
- `list_products_admin` / `create_product` / `update_product` / `delete_product`
- `list_categories_admin` / `create_category` / `update_category` / `delete_category`
- `list_orders` / `get_order` / `update_order`
- `list_coupons_admin` / `create_coupon` / `delete_coupon`
- `list_shipping_zones` / `create_shipping_zone` / `delete_shipping_zone`
- `list_reviews_admin` / `approve_review` / `delete_review`

## Settings

Go to **Shop → Settings** to configure:
- Currency (USD/EUR/GBP/INR/AUD/CAD)
- Tax rate (%)
- Low stock threshold (alerts)
- Track inventory (on/off)
- Allow backorders (on/off)

## Notes

- Tables are auto-created on re-running `install/schema.php`
- The public storefront route is `/shop.php?admin_id=...`
- Public storefront uses **session-based cart** — no login required to add to cart
- Coupons are auto-validated per unique `(admin_id, code)` key
- Orders auto-generate human-readable order numbers (`ORD-YYYYMMDD-XXXX`)
- Reviews require admin approval before they show publicly
