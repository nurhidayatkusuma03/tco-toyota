<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('pages', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('slug')->unique();
            $table->string('template')->default('content'); $table->json('sections')->nullable();
            $table->timestamp('published_at')->nullable(); $table->timestamps();
        });
        Schema::create('menus', function (Blueprint $table) {
            $table->id(); $table->string('label');
            $table->foreignId('page_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->string('url', 2048)->nullable(); $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('menus'); Schema::dropIfExists('pages'); }
};
