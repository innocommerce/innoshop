<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands\DBGuard;

use Illuminate\Database\Console\Migrations\MigrateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `migrate --schema-path=dump.sql` loads a schema dump, and a schema dump
 * contains `DROP TABLE IF EXISTS` — so it is destructive as well. A plain
 * `migrate` (the normal case) is not guarded.
 */
#[AsCommand(name: 'migrate')]
class MigrateSchemaPathGuard extends MigrateCommand
{
    use GuardsDestructiveDatabase;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('schema-path') && ! $this->destructiveDatabaseAllowed()) {
            return self::FAILURE;
        }

        return parent::handle();
    }

    protected function destructiveGuardCommandName(): string
    {
        return 'migrate --schema-path';
    }

    protected function destructiveGuardExample(): string
    {
        return 'migrate --schema-path=dump.sql --force';
    }
}
