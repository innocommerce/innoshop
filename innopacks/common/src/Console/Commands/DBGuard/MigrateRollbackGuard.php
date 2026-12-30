<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands\DBGuard;

use Illuminate\Database\Console\Migrations\RollbackCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `migrate:rollback` is destructive as well: after `migrate:fresh` every
 * migration sits in batch 1, so a plain rollback drops the whole schema.
 *
 * A *bounded* rollback (`--step=N`, optionally with `--path=`) only reverts
 * the given number of migrations — that is the plugin uninstall path
 * (PluginService::rollbackDatabase) and stays allowed.
 */
#[AsCommand(name: 'migrate:rollback')]
class MigrateRollbackGuard extends RollbackCommand
{
    use GuardsDestructiveDatabase;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (! $this->rollbackIsBounded() && ! $this->destructiveDatabaseAllowed()) {
            return self::FAILURE;
        }

        return parent::handle();
    }

    /**
     * Whether the rollback is limited to an explicit number of migrations.
     */
    protected function rollbackIsBounded(): bool
    {
        $batch = $this->option('batch');
        $step  = $this->option('step');

        if ($batch !== null && $batch !== '') {
            return false;
        }

        return $step !== null && (int) $step > 0;
    }

    protected function destructiveGuardCommandName(): string
    {
        return 'migrate:rollback';
    }
}
