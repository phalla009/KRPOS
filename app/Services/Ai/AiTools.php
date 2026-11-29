<?php

namespace App\Services\Ai;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The ONLY things the AI is allowed to do: a fixed list of parameterised,
 * read-only queries against the analytics views. No free-form SQL.
 */
class AiTools
{
    private const MAX_RANGE_DAYS = 366;

    /** group_by value => [select expression, group-by expression, order] */
    private const GROUPS = [
        'day'            => ['v.sale_date',                             'v.sale_date',                  'label ASC'],
        'hour'           => ['v.sale_hour',                             'v.sale_hour',                  'label ASC'],
        'weekday'        => ['v.weekday_name',                          'v.weekday_name, v.weekday_no', 'MIN(v.weekday_no) ASC'],
        'category'       => ["COALESCE(v.category_name,'(none)')",      "COALESCE(v.category_name,'(none)')", 'revenue DESC'],
        'product'        => ["COALESCE(v.product_name,'(deleted)')",    "COALESCE(v.product_name,'(deleted)')", 'revenue DESC'],
        'payment_method' => ["COALESCE(v.payment_method,'(none)')",     "COALESCE(v.payment_method,'(none)')", 'revenue DESC'],
        'cashier'        => ["COALESCE(v.cashier,'(unknown)')",         "COALESCE(v.cashier,'(unknown)')", 'revenue DESC'],
    ];

    public function __construct(private ?string $connection = null)
    {
        $this->connection ??= config('ai.db_connection');
    }

    /** Tool schemas sent to Claude. */
    public static function definitions(): array
    {
        $date = ['type' => 'string', 'description' => 'Date in YYYY-MM-DD (inclusive).'];

        return [
            [
                'name' => 'sales_summary',
                'description' => 'Sales totals (invoices, items sold, revenue in USD) for a date range, optionally broken down by day, hour, weekday, category, product, payment_method or cashier. Only completed sales. Always includes grand totals.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'from' => $date,
                        'to' => $date,
                        'group_by' => ['type' => 'string', 'enum' => array_keys(self::GROUPS), 'description' => 'Optional breakdown. Omit for totals only.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max breakdown rows (default 20, max 50).'],
                    ],
                    'required' => ['from', 'to'],
                ],
            ],
            [
                'name' => 'top_products',
                'description' => 'Best-selling products in a date range, ranked by quantity or revenue. Optional category filter. Use ascending=true to find the worst sellers.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'from' => $date,
                        'to' => $date,
                        'order_by' => ['type' => 'string', 'enum' => ['quantity', 'revenue']],
                        'ascending' => ['type' => 'boolean', 'description' => 'true = lowest first (slow movers). Only products with at least one sale in range are listed.'],
                        'category' => ['type' => 'string', 'description' => 'Exact category name (optional).'],
                        'limit' => ['type' => 'integer', 'description' => 'Default 10, max 50.'],
                    ],
                    'required' => ['from', 'to'],
                ],
            ],
            [
                'name' => 'compare_periods',
                'description' => 'Compare totals of two date ranges (A vs B) and return the change. Example: this week (A) vs last week (B).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'from_a' => $date, 'to_a' => $date,
                        'from_b' => $date, 'to_b' => $date,
                    ],
                    'required' => ['from_a', 'to_a', 'from_b', 'to_b'],
                ],
            ],
            [
                'name' => 'stock_status',
                'description' => 'Current stock: products and raw-material inventory items whose quantity is at or below a threshold. The threshold applies to the raw quantity, whatever the unit.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'low_threshold' => ['type' => 'integer', 'description' => 'Default 10.'],
                    ],
                ],
            ],
            [
                'name' => 'sugar_discount_breakdown',
                'description' => 'How many items were ordered at each sugar level and with each discount, in a date range (completed sales).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['from' => $date, 'to' => $date],
                    'required' => ['from', 'to'],
                ],
            ],
        ];
    }

    /** Execute a tool. Throws InvalidArgumentException for bad input. */
    public function run(string $name, array $in): array
    {
        return match ($name) {
            'sales_summary'            => $this->salesSummary($in),
            'top_products'             => $this->topProducts($in),
            'compare_periods'          => $this->comparePeriods($in),
            'stock_status'             => $this->stockStatus($in),
            'sugar_discount_breakdown' => $this->sugarDiscount($in),
            default => throw new InvalidArgumentException("Unknown tool: {$name}"),
        };
    }

    /* ───────────── tools ───────────── */

    private function salesSummary(array $in): array
    {
        [$from, $to] = $this->range($in['from'] ?? null, $in['to'] ?? null);
        $limit = $this->limit($in['limit'] ?? 20, 20);

        $out = [
            'range'  => [$from, $to],
            'totals' => $this->totals($from, $to),
        ];

        $groupBy = $in['group_by'] ?? null;
        if ($groupBy !== null) {
            if (! isset(self::GROUPS[$groupBy])) {
                throw new InvalidArgumentException('group_by must be one of: ' . implode(', ', array_keys(self::GROUPS)));
            }
            [$sel, $grp, $order] = self::GROUPS[$groupBy];

            $out['group_by'] = $groupBy;
            $out['rows'] = $this->select(
                "SELECT {$sel} AS label,
                        COUNT(DISTINCT v.invoice_key) AS invoices,
                        CAST(SUM(v.quantity) AS SIGNED) AS items_sold,
                        ROUND(SUM(v.line_total), 2) AS revenue
                 FROM v_sales_lines v
                 WHERE v.status = 'completed' AND v.sale_date BETWEEN ? AND ?
                 GROUP BY {$grp}
                 ORDER BY {$order}
                 LIMIT {$limit}",
                [$from, $to]
            );
        }

        return $out;
    }

    private function topProducts(array $in): array
    {
        [$from, $to] = $this->range($in['from'] ?? null, $in['to'] ?? null);
        $limit = $this->limit($in['limit'] ?? 10, 10);
        $metric = ($in['order_by'] ?? 'quantity') === 'revenue' ? 'revenue' : 'quantity';
        $dir = ! empty($in['ascending']) ? 'ASC' : 'DESC';

        $bind = [$from, $to];
        $catSql = '';
        if (! empty($in['category'])) {
            $catSql = 'AND v.category_name = ?';
            $bind[] = (string) $in['category'];
        }

        $rows = $this->select(
            "SELECT COALESCE(v.product_name,'(deleted)') AS product,
                    v.category_name AS category,
                    CAST(SUM(v.quantity) AS SIGNED) AS quantity,
                    ROUND(SUM(v.line_total), 2) AS revenue
             FROM v_sales_lines v
             WHERE v.status = 'completed' AND v.sale_date BETWEEN ? AND ? {$catSql}
             GROUP BY v.product_id, v.product_name, v.category_name
             ORDER BY {$metric} {$dir}, product ASC
             LIMIT {$limit}",
            $bind
        );

        return ['range' => [$from, $to], 'order_by' => $metric, 'direction' => $dir, 'rows' => $rows];
    }

    private function comparePeriods(array $in): array
    {
        [$fa, $ta] = $this->range($in['from_a'] ?? null, $in['to_a'] ?? null);
        [$fb, $tb] = $this->range($in['from_b'] ?? null, $in['to_b'] ?? null);

        $a = $this->totals($fa, $ta);
        $b = $this->totals($fb, $tb);

        $pct = fn ($new, $old) => $old > 0 ? round(($new - $old) / $old * 100, 1) : null;

        return [
            'period_a' => ['range' => [$fa, $ta]] + $a,
            'period_b' => ['range' => [$fb, $tb]] + $b,
            'change_a_vs_b' => [
                'revenue_diff'      => round($a['revenue'] - $b['revenue'], 2),
                'revenue_pct'       => $pct($a['revenue'], $b['revenue']),   // null when B is 0
                'invoices_diff'     => $a['invoices'] - $b['invoices'],
                'invoices_pct'      => $pct($a['invoices'], $b['invoices']),
                'items_sold_diff'   => $a['items_sold'] - $b['items_sold'],
            ],
        ];
    }

    private function stockStatus(array $in): array
    {
        $t = max(0, min(100000, (int) ($in['low_threshold'] ?? 10)));

        return [
            'threshold' => $t,
            'low_products' => $this->select(
                "SELECT product_name, category_name AS category, stock
                 FROM v_product_stock WHERE status = 'active' AND stock <= ?
                 ORDER BY stock ASC, product_name ASC LIMIT 30", [$t]),
            'low_inventory_items' => $this->select(
                "SELECT item_name, item_type AS type, qty, unit
                 FROM v_inventory_status WHERE qty <= ?
                 ORDER BY qty ASC, item_name ASC LIMIT 30", [$t]),
        ];
    }

    private function sugarDiscount(array $in): array
    {
        [$from, $to] = $this->range($in['from'] ?? null, $in['to'] ?? null);
        $base = "FROM v_sales_lines v WHERE v.status = 'completed' AND v.sale_date BETWEEN ? AND ?";

        return [
            'range' => [$from, $to],
            'sugar_levels' => $this->select(
                "SELECT COALESCE(v.sugar_level,'(not recorded)') AS sugar,
                        CAST(SUM(v.quantity) AS SIGNED) AS items
                 {$base} GROUP BY 1 ORDER BY items DESC", [$from, $to]),
            'discounts' => $this->select(
                "SELECT COALESCE(v.discount_applied,'(not recorded)') AS discount,
                        CAST(SUM(v.quantity) AS SIGNED) AS items, COUNT(*) AS lines
                 {$base} GROUP BY 1 ORDER BY items DESC", [$from, $to]),
        ];
    }

    /* ───────────── helpers ───────────── */

    private function totals(string $from, string $to): array
    {
        $r = $this->select(
            "SELECT COUNT(DISTINCT invoice_key) AS invoices,
                    COALESCE(CAST(SUM(quantity) AS SIGNED), 0) AS items_sold,
                    COALESCE(ROUND(SUM(line_total), 2), 0) AS revenue
             FROM v_sales_lines
             WHERE status = 'completed' AND sale_date BETWEEN ? AND ?",
            [$from, $to]
        )[0] ?? ['invoices' => 0, 'items_sold' => 0, 'revenue' => 0];

        $r['invoices']   = (int) $r['invoices'];
        $r['items_sold'] = (int) $r['items_sold'];
        $r['revenue']    = (float) $r['revenue'];
        $r['avg_invoice'] = $r['invoices'] > 0 ? round($r['revenue'] / $r['invoices'], 2) : 0.0;

        return $r;
    }

    private function select(string $sql, array $bindings = []): array
    {
        return array_map(
            fn ($row) => (array) $row,
            DB::connection($this->connection)->select($sql, $bindings)
        );
    }

    /** @return array{0:string,1:string} validated Y-m-d range */
    private function range(?string $from, ?string $to): array
    {
        $parse = function (?string $v, string $field): Carbon {
            $d = $v ? Carbon::createFromFormat('!Y-m-d', $v) : false;
            if (! $d || $d->format('Y-m-d') !== $v) {
                throw new InvalidArgumentException("{$field} must be a valid date in YYYY-MM-DD format.");
            }
            return $d;
        };

        $f = $parse($from, 'from');
        $t = $parse($to, 'to');

        if ($f->gt($t)) {
            throw new InvalidArgumentException('from must be on or before to.');
        }
        if ($f->diffInDays($t) > self::MAX_RANGE_DAYS) {
            throw new InvalidArgumentException('Date range too long (max ' . self::MAX_RANGE_DAYS . ' days).');
        }

        return [$f->format('Y-m-d'), $t->format('Y-m-d')];
    }

    private function limit(mixed $v, int $default): int
    {
        $n = is_numeric($v) ? (int) $v : $default;

        return max(1, min(50, $n));
    }
}
