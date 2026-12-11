<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Aicore\Tests\Unit\Services;

use InnoShop\Aicore\Services\ProviderRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MiniMaxProviderPresetTest extends TestCase
{
    #[Test]
    public function test_regional_presets_share_the_provider_code_and_chat_model(): void
    {
        $presets = collect((new ProviderRegistry)->getPresets())->where('code', 'minimax');

        $this->assertSame([
            'MiniMax (Global)' => 'https://api.minimax.io/v1',
            'MiniMax (China)'  => 'https://api.minimaxi.com/v1',
        ], $presets->pluck('base_url', 'name')->all());

        foreach ($presets as $preset) {
            $this->assertSame('MiniMax-M3.1-Flash', $preset['models']['text']);
        }
    }

    #[Test]
    public function test_legacy_credentials_keep_their_existing_endpoint_and_model(): void
    {
        config(['inno.system.ai_providers' => [], 'inno.system.minimax_api_key' => 'example']);
        $registry = new ProviderRegistry;
        $legacy   = collect($registry->getUserProviders())->firstWhere('code', 'minimax');
        $this->assertSame('https://api.minimax.chat/v1', $legacy['base_url']);
        $this->assertSame('MiniMax-Text-01', $legacy['models']['text']);

        config(['inno.system.minimax_base_url' => 'https://example.test/v1']);
        $configured = collect($registry->getUserProviders())->firstWhere('code', 'minimax');
        $this->assertSame('https://example.test/v1', $configured['base_url']);
    }
}
