<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use InnoShop\Front\Services\SitemapService;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

/**
 * Pre-build sitemap XML files on disk so Nginx can serve them directly as
 * static files (`try_files` + `gzip_static`), falling back to the dynamic
 * Laravel sitemap route only when a file has not been generated yet.
 */
class GenerateSitemapCommand extends Command
{
    /**
     * Lock TTL (seconds) guarding concurrent static sitemap generations.
     */
    public const LOCK_NAME = 'sitemap_static_generate_lock';

    protected $signature = 'sitemap:generate
        {--dir= : Output directory (defaults to public/sitemaps)}';

    protected $description = 'Generate static sitemap XML and pre-compressed .xml.gz page cache files';

    public function handle(SitemapService $sitemapService): int
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        $dir = rtrim((string) ($this->option('dir') ?: public_path('sitemaps')), '/');
        if ($dir === '') {
            $this->error('Invalid output directory.');

            return self::FAILURE;
        }

        $lock = Cache::lock(self::LOCK_NAME, 1800);
        if (! $lock->get()) {
            $this->warn('Another sitemap:generate process is already running; skipped.');

            return self::SUCCESS;
        }

        try {
            $startedAt = microtime(true);
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
                throw new RuntimeException("Unable to create output directory: {$dir}");
            }

            $entries       = $sitemapService->childIndexEntries();
            $expectedFiles = ['sitemap.xml' => true];
            $written       = 0;

            foreach ($entries as $entry) {
                $relative = $this->relativePathForEntry($entry['url'], $entry['locale'], $entry['type'], $entry['page']);
                if ($relative === null) {
                    continue;
                }
                $expectedFiles[$relative] = true;
            }

            // Write all child files first, then publish the index last so the
            // index never references a child file that is missing on disk.
            foreach ($entries as $entry) {
                $relative = $this->relativePathForEntry($entry['url'], $entry['locale'], $entry['type'], $entry['page']);
                if ($relative === null) {
                    continue;
                }

                $xml = $sitemapService->renderChildXml($entry['locale'], $entry['type'], $entry['page']);
                $this->writeAtomically($dir.'/'.$relative, $xml);
                unset($xml);
                $written++;
            }

            $indexXml = $sitemapService->buildIndexXml();
            $this->writeAtomically($dir.'/sitemap.xml', $indexXml);
            unset($indexXml);

            $removed = $this->pruneStaleFiles($dir, $expectedFiles);
            gc_collect_cycles();

            $elapsed = round(microtime(true) - $startedAt, 2);
            $this->info("Static sitemap generated in {$dir}: {$written} child files + index in {$elapsed}s (pruned {$removed} stale files).");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Static sitemap generation failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }

    /**
     * Map a child sitemap URL from childIndexEntries() to its on-disk relative
     * path under the output root (matching Nginx root public/sitemaps + $uri).
     */
    private function relativePathForEntry(string $url, string $locale, string $type, int $page): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $path = ltrim(rawurldecode($path), '/');

        if (preg_match('#^(?:[a-z]{2,3}(?:-[a-z]{2,4})?/)?sitemap_[a-z]+_[0-9]+\.xml$#', $path) === 1) {
            return $path;
        }

        if (preg_match('#^[a-z]{2,3}(?:-[a-z]{2,4})?$#', $locale) !== 1) {
            return null;
        }

        return $locale.'/sitemap_'.$type.'_'.$page.'.xml';
    }

    /**
     * Write XML and its gzip sibling via temp files + atomic rename so Nginx
     * never serves a partially written file.
     */
    private function writeAtomically(string $path, string $content): void
    {
        $directory = dirname($path);
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create directory: {$directory}");
        }

        $suffix = '.tmp.'.getmypid().'.'.bin2hex(random_bytes(4));
        $this->atomicRename($path.$suffix, $path, $content);

        $gz = gzencode($content, 5);
        if ($gz === false) {
            throw new RuntimeException("gzip compression failed for {$path}");
        }
        $this->atomicRename($path.'.gz'.$suffix, $path.'.gz', $gz);
    }

    private function atomicRename(string $tmpPath, string $targetPath, string $bytes): void
    {
        if (file_put_contents($tmpPath, $bytes, LOCK_EX) === false) {
            throw new RuntimeException("Unable to write temporary file: {$tmpPath}");
        }
        @chmod($tmpPath, 0644);

        if (! rename($tmpPath, $targetPath)) {
            @unlink($tmpPath);
            throw new RuntimeException("Unable to rename {$tmpPath} to {$targetPath}");
        }
    }

    /**
     * Remove obsolete child .xml / .xml.gz files (e.g. after product count
     * shrinks below a page boundary). Non-XML files are left untouched.
     *
     * @param  array<string, bool>  $expectedFiles
     */
    private function pruneStaleFiles(string $dir, array $expectedFiles): int
    {
        $removed = 0;
        $base    = realpath($dir);
        if ($base === false) {
            return 0;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        $dirs = [];
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $dirs[] = $file->getPathname();

                continue;
            }
            if (! $file->isFile()) {
                continue;
            }

            $pathname = $file->getPathname();
            $relative = ltrim(substr($pathname, strlen($base)), '/');
            if (str_ends_with($pathname, '.xml')) {
                $expected = isset($expectedFiles[$relative]);
            } elseif (str_ends_with($pathname, '.xml.gz')) {
                $expected = isset($expectedFiles[substr($relative, 0, -3)]);
            } else {
                continue;
            }

            if (! $expected && @unlink($pathname)) {
                $removed++;
            }
        }

        // Remove now-empty locale directories (rmdir only removes empty ones).
        foreach ($dirs as $subDir) {
            if ($subDir !== $base) {
                @rmdir($subDir);
            }
        }

        return $removed;
    }
}
