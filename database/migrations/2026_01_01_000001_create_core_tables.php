<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 30)->default('viewer');
            $t->string('phone', 30)->nullable();
            $t->string('avatar')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->text('two_factor_secret')->nullable();
            $t->boolean('two_factor_enabled')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 30);
            $t->string('subject_type', 60)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description', 255);
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
            $t->index(['created_at']);
        });

        Schema::create('login_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email')->nullable();
            $t->boolean('success')->default(true);
            $t->string('reason', 120)->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('notifications_app', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30)->default('info');
            $t->string('title', 150);
            $t->string('body', 300)->nullable();
            $t->string('url', 255)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('token_hash', 64)->unique();
            $t->string('token_hint', 12)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sequences', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->unsignedBigInteger('value')->default(0);
        });

        // ---------------- master data
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('color', 20)->default('indigo');
            $t->string('icon', 40)->default('package');
            $t->string('description', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->string('short', 15);
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 100);
            $t->string('address', 300)->nullable();
            $t->string('pic', 100)->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 150);
            $t->string('type', 20)->default('company');
            $t->string('contact_person', 100)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address', 300)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('npwp', 30)->nullable();
            $t->decimal('credit_limit', 16, 2)->default(0);
            $t->unsignedSmallInteger('term_days')->default(30);
            $t->foreignId('sales_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('notes', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 150);
            $t->string('contact_person', 100)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address', 300)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('npwp', 30)->nullable();
            $t->unsignedSmallInteger('term_days')->default(30);
            $t->unsignedTinyInteger('rating')->default(3);
            $t->string('notes', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 40)->unique();
            $t->string('barcode', 60)->nullable()->unique();
            $t->string('name', 150);
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 10)->default('goods'); // goods | service
            $t->decimal('buy_price', 16, 2)->default(0);
            $t->decimal('avg_cost', 16, 4)->default(0);
            $t->decimal('sell_price', 16, 2)->default(0);
            $t->decimal('min_stock', 14, 2)->default(0);
            $t->boolean('is_taxable')->default(true);
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index('name');
        });

        // ---------------- inventori
        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->decimal('quantity', 16, 2)->default(0);
            $t->timestamps();
            $t->unique(['product_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // in | out | adjust
            $t->decimal('quantity', 16, 2); // bertanda: + masuk, - keluar
            $t->decimal('balance', 16, 2)->default(0); // saldo gudang setelah mutasi
            $t->decimal('unit_cost', 16, 4)->default(0);
            $t->string('ref_type', 40)->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->string('ref_number', 50)->nullable();
            $t->string('notes', 255)->nullable();
            $t->date('moved_on');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['product_id', 'warehouse_id', 'moved_on']);
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'stocks', 'products', 'suppliers', 'customers', 'warehouses', 'units', 'categories', 'sequences', 'api_tokens', 'notifications_app', 'login_logs', 'activity_logs', 'settings', 'sessions', 'password_reset_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
