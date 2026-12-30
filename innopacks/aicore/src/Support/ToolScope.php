<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Aicore\Support;

use InnoShop\Aicore\Contracts\ToolInterface;
use InnoShop\Aicore\Tools\BaseTool;

/**
 * Reads a tool's audience scope without requiring the ToolInterface contract
 * to change: tools built on BaseTool expose scope(); anything else (external
 * plugins implementing the interface directly) defaults to "admin".
 */
final class ToolScope
{
    public static function of(ToolInterface $tool): string
    {
        if (method_exists($tool, 'scope')) {
            $scope = (string) $tool->scope();
            if ($scope !== '') {
                return $scope;
            }
        }

        return BaseTool::SCOPE_ADMIN;
    }

    /**
     * @param  array<string, ToolInterface>  $tools
     * @return array<string, ToolInterface>
     */
    public static function filter(array $tools, string $scope): array
    {
        return array_filter($tools, fn (ToolInterface $tool) => self::of($tool) === $scope);
    }
}
