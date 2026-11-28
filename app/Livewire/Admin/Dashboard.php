<?php

namespace App\Livewire\Admin;

use App\Models\ChatSession;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;

#[Title('Dashboard')]
class Dashboard extends AdminComponent
{
    protected string $ability = 'dashboard';

    public function render()
    {
        $u = $this->user();
        $since = now()->subDays(30);

        $stats = [
            'products' => Product::published()->count(),
            'drafts' => Product::where('status', 'draft')->count(),
            'out' => Product::published()->where('stock_status', 'outofstock')->count(),
            'low' => Product::where('manage_stock', true)->whereRaw('stock_qty <= coalesce(low_stock_threshold, 3)')->count(),
            'sale' => Product::published()->whereNotNull('sale_price')->whereColumn('price', '<', 'regular_price')->count(),
            'no_seo' => Product::published()->whereNull('seo_description')->count(),
            'leads_new' => Lead::where('status', 'new')->count(),
            'leads_30' => Lead::where('created_at', '>=', $since)->count(),
            'orders_new' => Order::where('status', 'new')->count(),
            'revenue_30' => (float) Order::where('created_at', '>=', $since)->whereNotIn('status', ['cancelled'])->sum('total'),
            'chats_30' => ChatSession::where('created_at', '>=', $since)->count(),
        ];

        // Leads per day, last 14 days (for the sparkline bars).
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->toDateString());
        $perDay = Lead::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('date(created_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        $leadSeries = $days->map(fn ($d) => ['d' => $d, 'c' => (int) ($perDay[$d] ?? 0)]);

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'leadSeries' => $leadSeries,
            'recentLeads' => $u->hasAbility('leads') ? Lead::with('product')->latest()->limit(6)->get() : collect(),
            'recentOrders' => $u->hasAbility('orders') ? Order::latest()->limit(6)->get() : collect(),
            'lowStock' => $u->hasAbility('stock') ? Product::where('manage_stock', true)
                ->whereRaw('stock_qty <= coalesce(low_stock_threshold, 3)')->orderBy('stock_qty')->limit(6)->get() : collect(),
            'topViewed' => Product::published()->orderByDesc('views')->where('views', '>', 0)->limit(5)->get(),
            'leadTypes' => Lead::where('created_at', '>=', $since)->select('type', DB::raw('count(*) c'))->groupBy('type')->pluck('c', 'type'),
        ]);
    }
}
