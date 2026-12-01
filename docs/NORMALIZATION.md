# Normalization: Lunar & Lumy

## Relationships
| Type | Tables | How |
|---|---|---|
| One-to-One | products and inventory, orders and payments | UNIQUE foreign key (inventory.product_id, payments.order_id) |
| One-to-Many | roles to users, categories to products, users to orders, orders to order_items | foreign key on the "many" side |
| Many-to-Many | orders and products | junction table order_items |

## 1NF
Every column holds a single value, every table has a primary key, and there are no repeating groups. An order's products are rows in order_items, not a list in one cell.

## 2NF
Every table has a single-column primary key except order_items, which is unique on (order_id, product_id). Its columns (quantity, unit_price, subtotal) depend on the whole key. Product name and description live only in products.

## 3NF
No non-key column depends on another non-key column. role_name is in roles, category_name is in categories, stock is in inventory, and payment details are in payments.

## Intentional redundancy
order_items.unit_price is a price snapshot, so old invoices stay correct if a price changes. subtotal and orders.total_amount are calculated values kept for fast reporting. Checkout writes all three from database prices.

## Integrity
Foreign keys, NOT NULL, UNIQUE and CHECK constraints protect the data. Two triggers keep stock consistent: trg_reduce_stock and trg_restore_stock_on_cancel.
