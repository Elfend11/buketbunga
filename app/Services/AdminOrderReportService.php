<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminOrderReportService
{
    /**
     * Membangun ringkasan pesanan untuk dashboard admin.
     *
     * Aturan perhitungan penjualan aktual:
     * - Hanya status pada Order::SALE_STATUSES yang dihitung sebagai penjualan.
     * - Pesanan ditolak (rejected) dan dibatalkan (cancelled) selalu dikeluarkan.
     * - Unit terjual menggunakan SUM(order_items.quantity) dengan join langsung
     *   ke orders tanpa join produk, sehingga relasi produk/personalisasi tidak
     *   menggandakan jumlah unit.
     */
    public function build(array $filters = []): array
    {
        $base = $this->baseQuery($filters);
        $salesStatuses = Order::SALE_STATUSES;

        $totalOrders = (clone $base)->count();
        $statusCounts = $this->statusCounts($base);
        $saleOrders = (clone $base)->whereIn('status', $salesStatuses)->count();

        $salesItemsQuery = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', $salesStatuses);
        $this->applyFilters($salesItemsQuery, $filters, 'orders');

        $unitsSold = (int) (clone $salesItemsQuery)->sum('order_items.quantity');
        $salesRevenue = (float) (clone $salesItemsQuery)->sum('order_items.subtotal');

        $acceptedOrders = (clone $base)->whereNotNull('owner_accepted_at')->count();
        $rejectedOrders = (clone $base)->whereNotNull('owner_rejected_at')->count();

        return [
            'filters' => $filters,
            'total_orders' => $totalOrders,
            'sale_orders' => $saleOrders,
            'units_sold' => $unitsSold,
            'sales_revenue' => $salesRevenue,
            'accepted_orders' => $acceptedOrders,
            'rejected_orders' => $rejectedOrders,
            'crafting_orders' => (int) ($statusCounts[Order::STATUS_CRAFTING] ?? 0),
            'completed_orders' => (int) ($statusCounts[Order::STATUS_COMPLETED] ?? 0),
            'cancelled_orders' => (int) ($statusCounts[Order::STATUS_CANCELLED] ?? 0),
            'active_orders' => max(0, $totalOrders - $rejectedOrders - (int) ($statusCounts[Order::STATUS_CANCELLED] ?? 0) - (int) ($statusCounts[Order::STATUS_COMPLETED] ?? 0)),
            'status_counts' => $statusCounts,
            'status_breakdown' => $this->statusBreakdown($statusCounts),
            'best_sellers' => $this->bestSellers($filters, 8),
            'locations' => $this->locationBreakdown($filters, $salesStatuses),
            'location_options' => $this->locationOptions(),
        ];
    }

    public function locationOptions(): Collection
    {
        $options = Order::query()
            ->whereNotNull('delivery_city')
            ->where('delivery_city', '<>', '')
            ->distinct()
            ->orderBy('delivery_city')
            ->pluck('delivery_city')
            ->map(fn ($city) => trim((string) $city))
            ->filter()
            ->values();

        $hasUnassigned = Order::query()
            ->where(function (Builder $query) {
                $query->whereNull('delivery_city')->orWhere('delivery_city', '');
            })
            ->exists();

        if ($hasUnassigned) {
            $options->push(Order::UNASSIGNED_LOCATION_LABEL);
        }

        return $options;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function bestSellers(array $filters = [], int $limit = 8): Collection
    {
        $query = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::SALE_STATUSES)
            ->whereNotNull('order_items.product_id')
            ->select([
                'order_items.product_id',
                'order_items.product_name',
            ])
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('COUNT(DISTINCT orders.id) as orders_count')
            ->selectRaw('SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('units_sold')
            ->orderBy('order_items.product_name')
            ->limit(max(1, $limit));

        $this->applyFilters($query, $filters, 'orders');

        return $query->get()->map(fn ($row) => [
            'product_id' => (int) $row->product_id,
            'product_name' => $row->product_name,
            'units_sold' => (int) $row->units_sold,
            'orders_count' => (int) $row->orders_count,
            'revenue' => (float) $row->revenue,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function locationBreakdown(array $filters, array $salesStatuses): Collection
    {
        $placeholders = implode(',', array_fill(0, count($salesStatuses), '?'));

        $rows = $this->baseQuery($filters)
            ->selectRaw("COALESCE(NULLIF(orders.delivery_city, ''), '__unassigned') as location_key")
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw("SUM(CASE WHEN orders.status IN ({$placeholders}) THEN 1 ELSE 0 END) as sales_count", $salesStatuses)
            ->groupBy('location_key')
            ->orderBy('location_key')
            ->get();

        return $rows->map(function ($row) use ($filters) {
            $locationKey = (string) $row->location_key;
            $locationFilters = $filters;
            $locationFilters['__location_key'] = $locationKey;

            $ordersQuery = $this->baseQuery($locationFilters)
                ->with('user')
                ->latest()
                ->take(5);

            $bestSeller = $this->bestSellers($locationFilters, 1)->first();

            return [
                'key' => $locationKey,
                'label' => $locationKey === '__unassigned'
                    ? Order::UNASSIGNED_LOCATION_LABEL
                    : $locationKey,
                'orders_count' => (int) $row->orders_count,
                'sales_count' => (int) $row->sales_count,
                'best_seller' => $bestSeller,
                'orders' => $ordersQuery->get(),
            ];
        });
    }

    private function statusCounts(Builder $base): array
    {
        $raw = (clone $base)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [];
        foreach (Order::STATUS_LABELS as $status => $label) {
            $counts[$status] = (int) ($raw[$status] ?? 0);
        }

        foreach ($raw as $status => $count) {
            if (!array_key_exists($status, $counts)) {
                $counts[$status] = (int) $count;
            }
        }

        return $counts;
    }

    private function statusBreakdown(array $statusCounts): array
    {
        $rows = [];
        foreach ($counts = $statusCounts as $status => $count) {
            $rows[] = [
                'status' => $status,
                'label' => Order::STATUS_LABELS[$status] ?? $status,
                'count' => (int) $count,
            ];
        }

        return $rows;
    }

    private function baseQuery(array $filters): Builder
    {
        $query = Order::query();
        $this->applyFilters($query, $filters, 'orders');

        return $query;
    }

    private function applyFilters(Builder $query, array $filters, string $prefix): void
    {
        if (!empty($filters['date_from'])) {
            $query->whereDate($prefix . '.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate($prefix . '.created_at', '<=', $filters['date_to']);
        }

        $location = $filters['__location_key'] ?? $filters['location'] ?? null;
        if (!is_string($location) || $location === '') {
            return;
        }

        if ($location === '__unassigned' || $location === Order::UNASSIGNED_LOCATION_LABEL) {
            $query->where(function (Builder $builder) use ($prefix) {
                $builder->whereNull($prefix . '.delivery_city')
                    ->orWhere($prefix . '.delivery_city', '');
            });

            return;
        }

        $query->where($prefix . '.delivery_city', $location);
    }
}
