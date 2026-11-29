<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Read-only analytics views for the AI chat.
 *
 * Why views?  The AI never touches `orders` / `customers` directly. It only
 * sees these clean, already-correct views, so:
 *   - "one invoice = one pos_ref" is calculated in ONE place (invoice_key),
 *   - sugar / discount hidden inside `orders.note` are parsed out here,
 *   - customer phone / e-mail / passwords are simply not exposed.
 *
 * Requires MySQL 8.0+ (REGEXP_SUBSTR).
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per cart line (= one `orders` row), completed + cancelled.
        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_sales_lines AS
SELECT
    o.id                                            AS order_id,
    COALESCE(o.pos_ref, CONCAT('ORD-', o.id))       AS invoice_key,   -- COUNT(DISTINCT invoice_key) = number of invoices
    o.order_number                                  AS order_number,
    o.status                                        AS status,
    o.order_date                                    AS sold_at,
    DATE(o.order_date)                              AS sale_date,
    HOUR(o.order_date)                              AS sale_hour,
    DAYNAME(o.order_date)                           AS weekday_name,
    DAYOFWEEK(o.order_date)                         AS weekday_no,    -- 1=Sunday ... 7=Saturday
    o.product_id                                    AS product_id,
    p.name                                          AS product_name,
    c.name                                          AS category_name,
    o.quantity                                      AS quantity,
    o.total_amount                                  AS line_total,    -- after discount, USD
    o.payment_method                                AS payment_method,
    u.name                                          AS cashier,
    o.customer_id                                   AS customer_id,   -- id only: no name/phone
    NULLIF(REPLACE(REGEXP_SUBSTR(o.note, 'sugar: [0-9]+%'), 'sugar: ', ''), '')        AS sugar_level,
    NULLIF(REPLACE(REGEXP_SUBSTR(o.note, 'discount: [^ ]+'), 'discount: ', ''), '')    AS discount_applied
FROM orders o
LEFT JOIN products   p ON p.id = o.product_id
LEFT JOIN categories c ON c.id = p.category_id
LEFT JOIN users      u ON u.id = o.created_by
SQL);

        // One row per day (completed only).
        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_daily_sales AS
SELECT
    sale_date,
    MIN(weekday_name)               AS weekday_name,
    COUNT(DISTINCT invoice_key)     AS invoices,
    SUM(quantity)                   AS items_sold,
    ROUND(SUM(line_total), 2)       AS revenue
FROM v_sales_lines
WHERE status = 'completed'
GROUP BY sale_date
SQL);

        // Current stock of sellable products.
        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_product_stock AS
SELECT
    p.id            AS product_id,
    p.name          AS product_name,
    c.name          AS category_name,
    p.stock         AS stock,
    p.price         AS price,
    p.status        AS status
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
SQL);

        // Current stock of raw materials / supplies.
        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_inventory_status AS
SELECT
    id          AS item_id,
    name        AS item_name,
    qty         AS qty,
    unit        AS unit,
    type        AS item_type,
    price       AS unit_price
FROM inventory_items
SQL);
    }

    public function down(): void
    {
        foreach (['v_inventory_status', 'v_product_stock', 'v_daily_sales', 'v_sales_lines'] as $view) {
            DB::statement("DROP VIEW IF EXISTS {$view}");
        }
    }
};
