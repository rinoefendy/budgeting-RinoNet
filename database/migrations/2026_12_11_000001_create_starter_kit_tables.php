<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->smallInteger('access_type')->default(2); // 1: Super Admin, 2: Admin
                $table->smallInteger('is_active')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sidebar_menu_groups')) {
            Schema::create('sidebar_menu_groups', function (Blueprint $table) {
                $table->id();
                $table->string('key', 50)->unique();
                $table->string('label', 100);
                $table->string('color', 50)->default('blue');
                $table->smallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sidebar_menus')) {
            Schema::create('sidebar_menus', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('label');
                $table->string('route_name')->nullable();
                $table->string('icon')->nullable();
                $table->string('group', 50)->default('utama');
                $table->smallInteger('sort_order')->default(0);
                $table->smallInteger('is_active')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['group', 'sort_order']);
            });
        }

        if (! Schema::hasTable('sidebar_menu_accesses')) {
            Schema::create('sidebar_menu_accesses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sidebar_menu_id')->index();
                $table->smallInteger('access_type');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->unique(['sidebar_menu_id', 'access_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sidebar_menu_accesses');
        Schema::dropIfExists('sidebar_menus');
        Schema::dropIfExists('sidebar_menu_groups');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
