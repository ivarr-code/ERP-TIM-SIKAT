<?php

namespace App\Providers;

use App\Models\BillingInvoice;
use App\Models\OutboundDelivery;
use App\Models\PhysicalInventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\StockTransportOrder;
use App\Models\User;
use App\Services\PricingService;
use App\Services\TCodeRegistry;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL') || app()->environment('production')) {
            URL::forceScheme('https');
        }
        View::composer('layouts.erp', function ($view) {
            if (! Schema::hasTable('locations')) {
                return;
            }

            $pricing = app(PricingService::class);
            $metalPrices = $pricing->getCurrentMetalPrices();

            $badges = [
                'pr_pending' => PurchaseRequisition::where('status', 'PENDING_APPROVAL')->count(),
                'po_overdue' => PurchaseOrder::whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])
                    ->whereDate('due_date', '<', now()->toDateString())
                    ->count(),
                'sto_transit' => StockTransportOrder::where('status', 'DELIVERED_IN_TRANSIT')->count(),
                'do_pending' => OutboundDelivery::where('pgi_status', 'PENDING')->count(),
                'ar_unpaid' => BillingInvoice::whereIn('ar_status', ['UNPAID', 'PARTIAL'])->count(),
                'opname_pending' => PhysicalInventory::where('status', 'PENDING_APPROVAL')->count(),
            ];

            $demoUsers = User::with('location')->orderBy('id')->get();

            $view->with([
                'tcodeFrontend' => TCodeRegistry::forFrontend(),
                'shellMetalPrices' => $metalPrices,
                'navBadges' => $badges,
                'demoUsers' => $demoUsers,
            ]);
        });
    }
}
