<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fruit_types', function (Blueprint $table) {
            $table->string('default_unit', 20)->default('kg');
        });
        Schema::table('batches', function (Blueprint $table) {
            $table->string('unit', 20)->default('kg');   // quantities of a batch, its sales and its waste use this unit
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
        Schema::table('fruit_types', function (Blueprint $table) {
            $table->dropColumn('default_unit');
        });
    }
};
