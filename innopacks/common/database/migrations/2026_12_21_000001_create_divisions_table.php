<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Global administrative-division tree below countries/states.
     *
     * Country-agnostic: `code` holds the country's native subdivision code
     * (GB/T 2260 6-digit for CN, FIPS/ISO elsewhere, nullable when absent).
     * `state_id` bridges level-1 nodes to the existing `states` table used
     * by checkout/shipping; deeper levels carry the same `state_id` for
     * O(1) province filtering without walking the parent chain.
     */
    public function up(): void
    {
        if (Schema::hasTable('divisions')) {
            return;
        }

        Schema::create('divisions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('country_id')->index()->comment('FK countries.id');
            $table->unsignedBigInteger('state_id')->nullable()->index()->comment('FK states.id (level-1 bridge)');
            $table->unsignedBigInteger('parent_id')->default(0)->index()->comment('0 = root (level 1)');
            $table->unsignedTinyInteger('level')->comment('1 state/province, 2 city, 3 district, 4 town, 5 village');
            $table->string('code', 16)->nullable()->comment('Native subdivision code (e.g. GB/T 2260 for CN)');
            $table->string('name', 191);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['country_id', 'code'], 'divisions_country_code_unique');
            $table->index(['parent_id', 'level'], 'divisions_parent_level_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('divisions');
    }
};
