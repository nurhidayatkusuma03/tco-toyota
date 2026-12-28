<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('merchandise_groups', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_key')->nullable()->unique();
            $table->string('slug', 100)->unique();
            $table->string('title');
            $table->string('category', 32)->index();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->foreignId('model_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('merchandise_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchandise_group_id')->constrained()->restrictOnDelete();
            $table->string('legacy_key')->nullable()->unique();
            $table->string('name');
            $table->unsignedBigInteger('price')->nullable();
            $table->json('colors')->nullable();
            $table->text('material')->nullable();
            $table->text('note')->nullable();
            $table->string('source')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('merchandise_skus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchandise_product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('label', 100);
            $table->string('sku', 100)->index();
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['merchandise_product_id','type','label'], 'merch_sku_product_type_label_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchandise_skus');
        Schema::dropIfExists('merchandise_products');
        Schema::dropIfExists('merchandise_groups');
    }
};
