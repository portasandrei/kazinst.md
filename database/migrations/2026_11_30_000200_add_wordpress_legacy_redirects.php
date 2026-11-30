<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 301s for old WordPress URLs that have no direct equivalent (found by checking every URL in the WordPress
 * sitemaps against the new shop). Theme demo pages (portfolio, pricing-tables, …) are left as 404 on purpose.
 */
return new class extends Migration
{
    private function map(): array
    {
        $map = [
            '/kazinst-service/punere-in-functiune' => '/punere-in-functiune',
            '/kazinst-service/deservire-tehnica' => '/deservire-tehnica',
            '/kazinst-service/reparatii' => '/reparatii',
            '/categorie/boilere-2' => '/categorie/boilere',
            '/categorie/conditionere-2' => '/categorie/conditionere',
            '/categorie/termostate-si-stabilizatoare-2' => '/categorie/termostate-si-stabilizatoare',
            '/centrale/cazane-pe-gaz' => '/categorie/centrale/cazane-pe-gaz',
            '/centrale' => '/categorie/centrale',
            '/cont' => '/',
            '/wishlist' => '/',
            '/produse-favorite' => '/',
            '/compare' => '/',
            '/shop' => '/',
        ];
        foreach ($map as $from => $to) {
            $map['/ru'.$from] = $to === '/' ? '/ru' : '/ru'.$to;
        }

        return $map;
    }

    public function up(): void
    {
        $now = now();
        foreach ($this->map() as $from => $to) {
            DB::table('redirects')->updateOrInsert(['from' => $from], ['to' => $to, 'code' => 301, 'updated_at' => $now, 'created_at' => $now]);
        }
        Cache::forget('redirects');
    }

    public function down(): void
    {
        DB::table('redirects')->whereIn('from', array_keys($this->map()))->delete();
        Cache::forget('redirects');
    }
};
