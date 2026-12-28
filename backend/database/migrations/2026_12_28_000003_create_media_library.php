<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('original_name');
            $table->string('category', 32)->index();
            $table->string('alt_text')->nullable();
            $table->string('path')->unique();
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('media_id');
        });
        Schema::dropIfExists('media');
    }
};
