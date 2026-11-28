<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('slug')->index();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('image')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['parent_id', 'slug']);
        });

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->boolean('is_filterable')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->json('value');
            $table->timestamps();
            $table->unique(['attribute_id', 'slug']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->string('slug')->unique();
            $table->string('sku')->nullable()->index();
            $table->json('name');
            $table->text('search_text')->nullable(); // lowercase plain names (ro+ru) + sku, for LIKE search
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->decimal('regular_price', 12, 2)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            // Effective price (sale if active, otherwise regular): kept in sync for fast sorting/filtering.
            $table->decimal('price', 12, 2)->nullable()->index();
            $table->boolean('manage_stock')->default(false);
            $table->integer('stock_qty')->nullable();
            $table->integer('low_stock_threshold')->nullable();
            $table->string('stock_status', 20)->default('instock')->index();
            $table->string('status', 20)->default('published')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->foreignId('primary_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('image')->nullable();
            $table->json('image_alt')->nullable();
            $table->decimal('weight', 10, 3)->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->string('seo_keyword')->nullable();
            $table->boolean('seo_noindex')->default(false);
            $table->unsignedInteger('total_sales')->default(0);
            $table->unsignedInteger('views')->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('attribute_value_product', function (Blueprint $table) {
            $table->foreignId('attribute_value_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['attribute_value_id', 'product_id']);
        });

        Schema::create('product_specs', function (Blueprint $table) {
            // Free-form (non-taxonomy) attributes, e.g. "Garantie: 2 ani".
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('value');
            $table->integer('sort')->default(0);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->json('alt')->nullable();
            $table->integer('sort')->default(0);
        });

        Schema::create('product_links', function (Blueprint $table) {
            // Manually chosen related products: related | upsell | cross_sell.
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('linked_id')->constrained('products')->cascadeOnDelete();
            $table->string('type', 20)->default('related');
            $table->integer('sort')->default(0);
            $table->primary(['product_id', 'linked_id', 'type']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');
            $table->integer('qty_after')->nullable();
            $table->string('reason', 40);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('content')->nullable();
            $table->string('image')->nullable();
            $table->string('status', 20)->default('published');
            $table->boolean('is_home')->default(false);
            $table->boolean('show_in_menu')->default(false);
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->boolean('seo_noindex')->default(false);
            $table->integer('sort')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('location', 30)->index();
            $table->json('label');
            $table->string('url');
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from')->unique();
            $table->string('to');
            $table->unsignedSmallInteger('code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('status', 20)->default('new')->index();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->string('delivery', 20)->default('pickup');
            $table->string('payment', 20)->default('cash');
            $table->decimal('total', 12, 2)->default(0);
            $table->string('locale', 5)->default('ro');
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('qty');
            $table->decimal('total', 12, 2);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('type', 30)->default('consultation')->index(); // consultation | service | installation | repair | quote
            $table->text('message')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20)->default('form'); // form | chat
            $table->string('status', 20)->default('new')->index(); // new | contacted | won | lost
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_note')->nullable();
            $table->string('page_url')->nullable();
            $table->string('locale', 5)->default('ro');
            $table->uuid('chat_session_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('locale', 5)->default('ro');
            $table->string('ip', 45)->nullable();
            $table->string('page_url')->nullable();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('chat_session_id')->index();
            $table->string('role', 12); // user | assistant
            $table->text('content');
            $table->json('products')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['chat_messages', 'chat_sessions', 'leads', 'order_items', 'orders', 'redirects', 'settings', 'menu_items', 'pages',
            'stock_movements', 'product_links', 'product_images', 'product_specs', 'attribute_value_product', 'category_product',
            'products', 'attribute_values', 'attributes', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'is_active']));
    }
};
