<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('builtin_page_layouts', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->json('settings');
            $table->foreignId('hero_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('builtin_page_layouts'); }
};
