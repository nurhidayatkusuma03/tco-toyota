<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('builtin_card_media',function(Blueprint $table){
            $table->string('layout_key',40);
            $table->foreign('layout_key')->references('key')->on('builtin_page_layouts')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->primary(['layout_key','media_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('builtin_card_media'); }
};
