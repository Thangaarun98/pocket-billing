<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->string('name',120); $table->string('sku',60)->unique();
            $table->unsignedBigInteger('price_paise'); $table->unsignedInteger('stock');
            $table->unsignedInteger('low_stock_threshold')->default(5); $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id(); $table->string('number',40)->unique(); $table->string('customer',120)->nullable();
            $table->unsignedBigInteger('total_paise'); $table->unsignedInteger('item_count'); $table->timestamps();
            $table->index('created_at');
        });
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('name',120); $table->string('sku',60); $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('price_paise'); $table->unsignedBigInteger('line_total_paise'); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('invoice_items'); Schema::dropIfExists('invoices'); Schema::dropIfExists('products'); }
};
