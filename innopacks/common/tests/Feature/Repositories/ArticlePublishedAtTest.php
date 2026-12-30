<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Tests\Feature\Repositories;

use InnoShop\Common\Models\Article;
use InnoShop\Common\Repositories\ArticleRepo;
use InnoShop\Common\Tests\TestCase;

/**
 * articles.published_at (chuanmao/tickets#90): editable publish date for
 * backfilling older articles; NULL falls back to created_at everywhere.
 */
class ArticlePublishedAtTest extends TestCase
{
    public function test_create_stores_published_at_and_publish_date_prefers_it(): void
    {
        $article = $this->makeArticle(['published_at' => '2025-01-15 09:30:00']);

        $this->assertSame('2025-01-15 09:30:00', $article->published_at->format('Y-m-d H:i:s'));
        $this->assertSame('2025-01-15 09:30', $article->publish_date->format('Y-m-d H:i'));
    }

    public function test_publish_date_falls_back_to_created_at_when_published_at_is_null(): void
    {
        $article = $this->makeArticle(['published_at' => null]);

        $this->assertNull($article->published_at);
        $this->assertSame($article->created_at->format('Y-m-d H:i:s'), $article->publish_date->format('Y-m-d H:i:s'));
    }

    public function test_update_without_published_at_key_keeps_saved_value(): void
    {
        $article = $this->makeArticle(['published_at' => '2025-01-15 09:30:00']);

        ArticleRepo::getInstance()->update($article, [
            'slug'         => $article->slug,
            'image'        => '',
            'active'       => true,
            'translations' => [['locale' => 'en', 'title' => 'EN', 'content' => 'body']],
        ]);

        $this->assertSame('2025-01-15 09:30:00', $article->fresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_update_can_backdate_and_clear_published_at(): void
    {
        $article = $this->makeArticle(['published_at' => '2025-01-15 09:30:00']);
        $repo    = ArticleRepo::getInstance();

        $repo->update($article, [
            'slug'         => $article->slug,
            'active'       => true,
            'published_at' => '2024-06-01 08:00:00',
            'translations' => [['locale' => 'en', 'title' => 'EN', 'content' => 'body']],
        ]);
        $this->assertSame('2024-06-01 08:00:00', $article->fresh()->published_at->format('Y-m-d H:i:s'));

        $repo->update($article, [
            'slug'         => $article->slug,
            'active'       => true,
            'published_at' => '',
            'translations' => [['locale' => 'en', 'title' => 'EN', 'content' => 'body']],
        ]);
        $this->assertNull($article->fresh()->published_at);
    }

    public function test_patch_keeps_published_at_unless_explicitly_changed(): void
    {
        $article = $this->makeArticle(['published_at' => '2025-01-15 09:30:00']);
        $repo    = ArticleRepo::getInstance();

        $repo->patch($article, ['active' => true]);
        $this->assertSame('2025-01-15 09:30:00', $article->fresh()->published_at->format('Y-m-d H:i:s'));

        $repo->patch($article, ['published_at' => '2023-03-03 03:03:00']);
        $this->assertSame('2023-03-03 03:03:00', $article->fresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_date_filter_can_use_published_at_basis(): void
    {
        $article = $this->makeArticle(['published_at' => '2025-01-15 09:30:00']);

        $filters = [
            'active'      => true,
            'date_filter' => 'custom',
            'start_date'  => '2025-01-01',
            'end_date'    => '2025-01-31',
        ];

        $byPublished = ArticleRepo::getInstance()->builder($filters + ['date_basis' => 'published_at'])->pluck('id')->all();
        $this->assertContains($article->id, $byPublished);

        $byCreated = ArticleRepo::getInstance()->builder($filters)->pluck('id')->all();
        $this->assertNotContains($article->id, $byCreated);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeArticle(array $overrides = []): Article
    {
        $data = array_merge([
            'slug'         => 'published-at-test-'.uniqid(),
            'active'       => true,
            'translations' => [['locale' => 'en', 'title' => 'EN', 'content' => 'body']],
        ], $overrides);

        return ArticleRepo::getInstance()->create($data);
    }
}
