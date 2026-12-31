<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_varients', function (Blueprint $table): void {
            // Keep a normal index on product_id in case a foreign key relies on it
            $table->index('product_id', 'product_varients_product_id_idx');

            $table->dropUnique('product_varients_product_title_unique');

            $table->unique(
                ['product_id', 'title', 'size'],
                'product_variant_product_title_size_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('product_varients', function (Blueprint $table): void {
            $table->dropUnique('product_variant_product_title_size_unique');
            $table->unique(['product_id', 'title'], 'product_varients_product_title_unique');
            $table->dropIndex('product_varients_product_id_idx');
        });
    }
};