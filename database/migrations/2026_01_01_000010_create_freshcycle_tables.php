<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('fruit_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('default_shelf_life_days')->default(5);
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = shared catalog
            $table->timestamps();
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fruit_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('batch_no');
            $table->decimal('quantity_received', 10, 2);   // kilograms
            $table->decimal('quantity_remaining', 10, 2);  // kilograms
            $table->date('date_received');
            $table->unsignedSmallInteger('shelf_life_days');
            $table->date('expected_spoilage_date');
            $table->string('condition')->default('Fresh');
            $table->timestamps();
            $table->index(['user_id', 'quantity_remaining']);
        });

        Schema::create('condition_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('condition');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_kg', 10, 2);
            $table->decimal('remaining_after', 10, 2);
            $table->dateTime('sold_at');
            $table->timestamps();
        });

        Schema::create('waste_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_kg', 10, 2);
            $table->decimal('remaining_after', 10, 2);
            $table->string('reason');
            $table->dateTime('wasted_at');
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('info');
            $table->string('message');
            $table->string('link')->nullable();
            $table->string('dedupe_key', 120)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'dedupe_key']);
        });

        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('subject');
            $table->string('status')->default('open');   // open | replied | resolved
            $table->boolean('vendor_unread')->default(false);
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_admin')->default(false);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('role')->default('system');
            $table->string('action');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'support_messages', 'support_requests', 'app_notifications', 'waste_records', 'sales', 'condition_logs', 'batches', 'fruit_types', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
