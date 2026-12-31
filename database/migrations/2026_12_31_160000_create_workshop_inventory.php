<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_branches', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
        });
        Schema::create('stock_balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained('stock_branches');
            $t->string('item', 130);
            $t->unsignedInteger('qty');
            $t->unsignedInteger('minimum');
            $t->unsignedInteger('revision');
            $t->unique(['branch_id', 'item']);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('balance_id')->constrained('stock_balances');
            $t->unsignedBigInteger('user_id');
            $t->string('product', 600);
            $t->string('action', 16);
            $t->integer('delta');
            $t->unsignedInteger('remaining');
            $t->string('note')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_branches');
    }
};
