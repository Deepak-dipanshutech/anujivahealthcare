<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->boolean('is_combo')->default(false);
            $t->text('short_description')->nullable();
            $t->longText('description')->nullable();
            $t->text('key_ingredients')->nullable();
            $t->text('dosage')->nullable();
            $t->text('health_benefits')->nullable();
            $t->string('volume', 60)->nullable();
            $t->decimal('price', 10, 2);
            $t->decimal('sale_price', 10, 2)->nullable();
            $t->integer('stock')->default(0);
            $t->string('image')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->text('meta_keywords')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->integer('sort_order')->default(0);
        });

        Schema::create('product_faqs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->text('question');
            $t->text('answer');
            $t->integer('sort_order')->default(0);
        });

        Schema::create('product_packs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('label', 80);
            $t->unsignedTinyInteger('units')->default(1);
            $t->decimal('regular_price', 10, 2);
            $t->decimal('price', 10, 2);
            $t->string('badge', 40)->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->unique(['product_id', 'units']);
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->string('title')->nullable();
            $t->text('comment');
            $t->string('status', 20)->default('pending')->index();
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('subtitle')->nullable();
            $t->string('image');
            $t->string('mobile_image')->nullable();
            $t->string('link')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('videos', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('url');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->longText('body')->nullable();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('home_sections', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('eyebrow')->nullable();
            $t->string('heading')->nullable();
            $t->text('subheading')->nullable();
            $t->json('items')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 10)->default('flat');
            $t->decimal('value', 10, 2);
            $t->decimal('min_order', 10, 2)->default(0);
            $t->decimal('max_discount', 10, 2)->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_number', 40)->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_name');
            $t->string('customer_email')->nullable();
            $t->string('customer_phone', 20)->index();
            $t->text('shipping_address');
            $t->string('city', 100);
            $t->string('state', 100);
            $t->string('postal_code', 20);
            $t->decimal('subtotal', 10, 2);
            $t->decimal('shipping_cost', 10, 2)->default(0);
            $t->decimal('cod_fee', 10, 2)->default(0);
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->decimal('total_amount', 10, 2);
            $t->string('coupon_code', 40)->nullable();
            $t->string('payment_method', 20);
            $t->string('payment_status', 20)->default('pending')->index();
            $t->string('order_status', 20)->default('pending')->index();
            $t->string('razorpay_order_id', 60)->nullable()->index();
            $t->string('razorpay_payment_id', 60)->nullable();
            $t->boolean('stock_deducted')->default(false);
            $t->string('tracking_note')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->string('product_volume', 60)->nullable();
            $t->string('pack_label', 80)->nullable();
            $t->unsignedTinyInteger('units_per_pack')->default(1);
            $t->decimal('unit_price', 10, 2);
            $t->unsignedInteger('quantity');
            $t->decimal('total_price', 10, 2);
        });

        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('contact');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('subject')->nullable();
            $t->text('message')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'order_items', 'orders', 'coupons', 'settings', 'home_sections', 'pages', 'videos', 'banners',
            'reviews', 'product_packs', 'product_faqs', 'product_images', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
