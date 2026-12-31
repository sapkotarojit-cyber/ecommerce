<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_varients', function (Blueprint $table) {
            $table->string('gender', 16)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('product_varients', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};