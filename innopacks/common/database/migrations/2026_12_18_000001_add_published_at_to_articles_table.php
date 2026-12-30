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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * articles.published_at — operator-controlled publish date used by the
     * storefront and backdatable so older articles can be backfilled
     * (chuanmao/tickets#90). NULL falls back to created_at everywhere.
     */
    public function up(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        if (! Schema::hasColumn('articles', 'published_at')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dateTime('published_at')->nullable()->after('active')->comment('Published at (backdatable)');
            });
        }

        // Existing rows publish at their creation time — storefront output
        // stays byte-identical right after the upgrade.
        DB::table('articles')->whereNull('published_at')->update(['published_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        if (Schema::hasColumn('articles', 'published_at')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dropColumn('published_at');
            });
        }
    }
};
