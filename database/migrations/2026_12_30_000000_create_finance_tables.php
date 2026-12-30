<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
            $table->unique(['user_id', 'id']);
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('category_id');
            $table->string('type', 8);
            $table->string('description', 120);
            $table->unsignedBigInteger('amount_cents');
            $table->date('occurred_on');
            $table->timestamps();
            $table->foreign(['user_id', 'category_id'])
                ->references(['user_id', 'id'])
                ->on('categories')
                ->cascadeOnDelete();
            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'category_id', 'occurred_on']);
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_cents_positive CHECK (amount_cents > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('categories');
    }
};
