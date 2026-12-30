<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands\DBGuard;

use Illuminate\Database\Console\Migrations\FreshCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'migrate:fresh')]
class MigrateFreshGuard extends FreshCommand
{
    use GuardsDestructiveDatabase;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (! $this->destructiveDatabaseAllowed()) {
            return self::FAILURE;
        }

        return parent::handle();
    }

    protected function destructiveGuardCommandName(): string
    {
        return 'migrate:fresh';
    }
}
