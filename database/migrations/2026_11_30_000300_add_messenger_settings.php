<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** WhatsApp and Viber buttons start with the mobile number; editable (or cleared) in Admin → Settings. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['whatsapp_phone', 'viber_phone'] as $key) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => '+373 61 000 536']);
            }
        }
        Cache::forget('settings');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['whatsapp_phone', 'viber_phone'])->delete();
        Cache::forget('settings');
    }
};
