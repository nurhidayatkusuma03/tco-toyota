<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 32)->index();
            $table->string('title')->nullable();
            $table->string('tagline')->nullable();
            $table->text('source')->nullable();
            $table->text('visual_note')->nullable();
            $table->json('grades')->nullable();
            foreach (['poster', 'front', 'rear', 'hero'] as $type) {
                $table->foreignId($type.'_media_id')->nullable()->constrained('media')->restrictOnDelete();
            }
            $table->boolean('hero_composite')->default(false);
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('vehicle_colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('color_key', 64);
            $table->string('name');
            $table->string('hex', 7);
            $table->boolean('two_tone')->default(false);
            $table->boolean('is_default')->default(false);
            $table->foreignId('front_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->foreignId('rear_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['vehicle_id', 'color_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_colors');
        Schema::dropIfExists('vehicles');
    }
};
