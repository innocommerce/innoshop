<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Console\Commands;

use Illuminate\Console\Command;
use InnoShop\Panel\Repositories\RouteRepo;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissions extends Command
{
    protected $signature = 'admin:permission-sync';

    protected $description = 'Create the Spatie permissions that the deployed panel routes need but the database lacks';

    /**
     * @return int
     */
    public function handle(): int
    {
        $created = RouteRepo::getInstance()->syncMissingPermissions();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if ($created > 0) {
            $this->info("Created {$created} missing panel permission(s).");

            return self::SUCCESS;
        }

        $this->info('Panel permissions are already up to date.');

        return self::SUCCESS;
    }
}
