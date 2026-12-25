<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use InnoShop\Panel\Services\ThemeService;

/**
 * Import a theme's demo data from the command line.
 *
 * The same operation is available in the panel (POST /panel/themes/{code}/import-demo);
 * this command is the CLI counterpart, handy for deployment scripts and for
 * seeding a local site without a browser.
 */
class ImportThemeDemo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'theme:import-demo
        {code : Theme directory name under themes/, e.g. techpro}
        {--clear-default-catalog : Remove the default catalog data before importing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import a theme demo data (themes/{code}/setup/seeder.php + demo images)';

    /**
     * Execute the console command.
     *
     * @throws Exception
     */
    public function handle(): int
    {
        $code = (string) $this->argument('code');
        $dir  = base_path('themes/'.$code);

        if (! is_dir($dir)) {
            $this->error("Theme not found: {$dir}");

            return self::FAILURE;
        }

        $service = ThemeService::getInstance();

        if (! $service->hasDemo($dir)) {
            $this->error("Theme [{$code}] has no demo data (setup/seeder.php not found).");

            return self::FAILURE;
        }

        $clearCatalog = (bool) $this->option('clear-default-catalog');

        try {
            $service->runDemoSeeder($dir, $clearCatalog);
        } catch (Exception $e) {
            $this->error('Demo import failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Theme [{$code}] demo data imported.");

        return self::SUCCESS;
    }
}
