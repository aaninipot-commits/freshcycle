<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('vendor');          // admin | vendor
            $table->string('stall_name')->nullable();
            $table->string('contact_number', 30)->nullable();
            $table->string('status')->default('active');        // pending | active | suspended | rejected
            $table->string('status_reason')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->unsignedTinyInteger('warn_days')->default(2);
            $table->unsignedTinyInteger('critical_days')->default(1);
            $table->boolean('notify_spoilage')->default(true);
            $table->boolean('notify_sales')->default(true);
            $table->boolean('notify_waste')->default(false);
            $table->boolean('must_change_password')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'stall_name', 'contact_number', 'status', 'status_reason', 'last_login_at', 'warn_days', 'critical_days', 'notify_spoilage', 'notify_sales', 'notify_waste', 'must_change_password']);
        });
    }
};
