<?php

namespace App\Providers;

use App\Services\PricingService;
use App\Services\TCodeRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PricingService::class, fn () => new PricingService());
    }

    public function boot(): void
    {
        if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL') || app()->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.erp', function ($view) {
            if ($user = auth()->user()) {
                $user->loadMissing('location');
            }

            $today = now()->toDateString();

            try {
                // Single lightweight SQL query replacing 11+ separate layout queries on every page load
                $row = DB::selectOne("
                    SELECT
                        (SELECT COUNT(*) FROM purchase_requisitions WHERE status = 'PENDING_APPROVAL') AS pr_pending,
                        (SELECT COUNT(*) FROM purchase_orders WHERE status IN ('OPEN', 'PARTIAL_RECEIVED') AND due_date < ?) AS po_overdue,
                        (SELECT COUNT(*) FROM stock_transport_orders WHERE status = 'DELIVERED_IN_TRANSIT') AS sto_transit,
                        (SELECT COUNT(*) FROM outbound_deliveries WHERE pgi_status = 'PENDING') AS do_pending,
                        (SELECT COUNT(*) FROM billing_invoices WHERE ar_status IN ('UNPAID', 'PARTIAL')) AS ar_unpaid,
                        (SELECT COUNT(*) FROM physical_inventories WHERE status = 'PENDING_APPROVAL') AS opname_pending,
                        (SELECT price_per_gram FROM metal_prices WHERE metal_type = 'gold' ORDER BY effective_date DESC, id DESC LIMIT 1) AS gold_price,
                        (SELECT price_per_gram FROM metal_prices WHERE metal_type = 'silver' ORDER BY effective_date DESC, id DESC LIMIT 1) AS silver_price
                ", [$today]);
            } catch (\Throwable) {
                return;
            }

            $pricing = app(PricingService::class);
            $goldPrice = $row && $row->gold_price !== null ? (float) $row->gold_price : null;
            $silverPrice = $row && $row->silver_price !== null ? (float) $row->silver_price : null;
            $pricing->seedCurrentPrices($goldPrice, $silverPrice);

            $badges = [
                'pr_pending' => (int) ($row->pr_pending ?? 0),
                'po_overdue' => (int) ($row->po_overdue ?? 0),
                'sto_transit' => (int) ($row->sto_transit ?? 0),
                'do_pending' => (int) ($row->do_pending ?? 0),
                'ar_unpaid' => (int) ($row->ar_unpaid ?? 0),
                'opname_pending' => (int) ($row->opname_pending ?? 0),
            ];

            $view->with([
                'tcodeFrontend' => TCodeRegistry::forFrontend(),
                'shellMetalPrices' => $pricing->getCurrentMetalPrices(),
                'navBadges' => $badges,
            ]);
        });
    }
}
