<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sizes of one product are separate rows that share a variant_group. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('variant_group', 60)->nullable()->index()->after('is_combo');
            $table->unsignedSmallInteger('variant_sort')->default(0)->after('variant_group');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['variant_group']);
            $table->dropColumn(['variant_group', 'variant_sort']);
        });
    }
};
