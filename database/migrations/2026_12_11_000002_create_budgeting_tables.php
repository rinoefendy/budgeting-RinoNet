<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('daily_reports')) {
            Schema::create('daily_reports', function (Blueprint $table) {
                $table->id();
                $table->date('report_date')->unique();
                $table->bigInteger('saldo_tripay')->default(0);
                $table->bigInteger('saldo_bsi')->default(0);
                $table->bigInteger('saldo_bca')->default(0);
                $table->bigInteger('saldo_mandiri')->default(0);
                $table->bigInteger('saldo_bri')->default(0);
                $table->bigInteger('saldo_emoney')->default(0);
                $table->bigInteger('billing_income')->default(0);
                $table->bigInteger('manual_income')->default(0);
                $table->bigInteger('total_balance')->default(0);
                $table->bigInteger('balance_difference')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('budget_categories')) {
            Schema::create('budget_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('type', 20)->default('Rutin'); // Rutin | Insidental
                $table->boolean('is_profit_withdrawal')->default(false)->index();
                $table->smallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('budget_allocations')) {
            Schema::create('budget_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('budget_categories')->cascadeOnDelete();
                $table->string('period_key', 10); // 1-10 | 11-20 | 21-end
                $table->bigInteger('amount')->default(0);
                $table->timestamps();

                $table->unique(['category_id', 'period_key']);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('legacy_id')->nullable()->unique();
                $table->date('expense_date')->index();
                $table->string('name', 255);
                $table->foreignId('category_id')->constrained('budget_categories')->restrictOnDelete();
                $table->bigInteger('amount');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->index(['expense_date', 'category_id']);
            });
        }

        if (! Schema::hasTable('budget_notifications')) {
            Schema::create('budget_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('notification_key', 180)->unique();
                $table->smallInteger('year');
                $table->smallInteger('month'); // 1..12
                $table->string('period_key', 10);
                $table->foreignId('category_id')->constrained('budget_categories')->cascadeOnDelete();
                $table->string('level', 20); // warning | critical
                $table->text('message');
                $table->decimal('usage_percent', 8, 2)->default(0);
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('notified_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('legacy_id', 100)->nullable()->unique();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action', 120);
                $table->text('details')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('logged_at')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('budget_notifications');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('budget_allocations');
        Schema::dropIfExists('budget_categories');
        Schema::dropIfExists('daily_reports');
    }
};
