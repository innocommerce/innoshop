<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InnoShop\Common\Repositories\SettingRepo;
use Throwable;

class UseTheme extends Command
{
    protected $signature = 'theme:use {code : Theme directory name under themes/, or "default" for the built-in front theme}';

    protected $description = 'Switch active frontend theme and sync theme static assets.';

    public function handle(): int
    {
        $code = trim((string) $this->argument('code'));

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
            $this->error("Invalid theme code: {$code}");

            return self::FAILURE;
        }

        $isDefault = $code === 'default';
        if (! $isDefault && ! is_dir(theme_path($code))) {
            $available = $this->availableThemes();
            $this->error("Theme directory [themes/{$code}] does not exist.");
            if ($available !== []) {
                $this->line('Available themes: '.implode(', ', $available));
            }

            return self::FAILURE;
        }

        try {
            SettingRepo::getInstance()->updateSystemValue('theme', $isDefault ? '' : $code);
        } catch (Throwable $e) {
            $this->error('Failed to update theme setting: '.$e->getMessage());

            return self::FAILURE;
        }

        $copied = $isDefault ? 0 : $this->syncPublicAssets($code);

        $this->call('view:clear');

        $label = $isDefault ? 'default (built-in)' : $code;
        $this->info("Frontend theme switched to [{$label}].");
        if ($copied > 0) {
            $this->line("Synced {$copied} static asset file(s) to public/static/themes/{$code}.");
        }

        return self::SUCCESS;
    }

    /**
     * @return string[]
     */
    private function availableThemes(): array
    {
        $themes = [];
        foreach (glob(theme_path('*'), GLOB_ONLYDIR) ?: [] as $dir) {
            if (is_dir($dir.'/views') || is_file($dir.'/config.json')) {
                $themes[] = basename($dir);
            }
        }
        sort($themes);

        return $themes;
    }

    private function syncPublicAssets(string $code): int
    {
        $source = theme_path($code.'/public');
        $target = public_path('static/themes/'.$code);
        if (! is_dir($source)) {
            return 0;
        }

        $copied = 0;
        foreach (File::allFiles($source) as $file) {
            $dest = $target.'/'.$file->getRelativePathname();
            if (! File::exists($dest) || $file->getMTime() > File::lastModified($dest)) {
                File::ensureDirectoryExists(dirname($dest));
                File::copy($file->getPathname(), $dest);
                $copied++;
            }
        }

        return $copied;
    }
}
