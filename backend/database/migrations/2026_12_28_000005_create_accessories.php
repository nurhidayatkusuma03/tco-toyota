<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accessories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('part_key', 120);
            $table->string('title');
            $table->string('kind', 32)->index();
            $table->string('sku', 100)->nullable()->index();
            $table->unsignedBigInteger('price')->nullable();
            $table->string('price_label')->nullable();
            $table->unsignedInteger('source_page')->nullable();
            $table->string('source_status')->nullable();
            $table->text('description')->nullable();
            $table->text('note')->nullable();
            $table->text('photo_status')->nullable();
            $table->text('components_note')->nullable();
            $table->unsignedBigInteger('reference_price')->nullable();
            $table->string('reference_name')->nullable();
            $table->json('grades')->nullable();
            $table->json('positions')->nullable();
            $table->json('legacy_meta')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['vehicle_id', 'part_key']);
        });
        Schema::create('accessory_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accessory_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->index();
            $table->foreignId('vehicle_color_id')->nullable()->constrained('vehicle_colors')->restrictOnDelete();
            $table->string('name');
            $table->string('sku', 100)->nullable()->index();
            $table->unsignedBigInteger('price')->nullable();
            $table->string('price_label')->nullable();
            $table->unsignedInteger('source_page')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('accessory_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accessory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_color_id')->constrained('vehicle_colors')->restrictOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['accessory_id', 'vehicle_color_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessory_images');
        Schema::dropIfExists('accessory_entries');
        Schema::dropIfExists('accessories');
    }
};
