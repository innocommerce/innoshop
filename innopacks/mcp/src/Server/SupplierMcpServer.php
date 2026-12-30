<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Mcp\Server;

use InnoShop\Aicore\Contracts\ToolInterface;
use InnoShop\Aicore\Services\ToolRegistry;
use InnoShop\Aicore\Support\ToolScope;
use InnoShop\Aicore\Tools\BaseTool;
use InnoShop\Mcp\McpAccess;
use InnoShop\Mcp\ShopIdentity;
use InnoShop\Mcp\Tools\RegistryToolAdapter;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Contracts\Transport;
use Laravel\Mcp\Server\ServerContext;

/**
 * Supplier-facing MCP server (/supplier/mcp). Exposes only supplier-scoped
 * tools: they take no supplier_id argument and act on the merchant resolved
 * from the bearer token (see EnsureMcpSupplier). The write gate is the same
 * panel setting as the admin endpoint.
 */
#[Name('InnoShop Supplier')]
#[Version('1.0.0')]
#[Instructions('InnoShop supplier MCP server. Exposes the authenticated merchant\'s own catalog, orders and inquiries. Write tools appear only when the platform enabled them in the panel.')]
class SupplierMcpServer extends Server
{
    protected array $capabilities = [
        self::CAPABILITY_TOOLS => [
            'listChanged' => false,
        ],
    ];

    public int $defaultPaginationLength = 100;

    public int $maxPaginationLength = 200;

    public function __construct(Transport $transport, ToolRegistry $registry, private readonly ShopIdentity $shopIdentity)
    {
        parent::__construct($transport);

        $this->tools = array_map(
            fn (ToolInterface $tool) => new RegistryToolAdapter($tool),
            array_values(McpAccess::filterTools(ToolScope::filter($registry->all(), BaseTool::SCOPE_SUPPLIER)))
        );
    }

    public function createContext(): ServerContext
    {
        $context = parent::createContext();

        $context->instructions .= "\n\nServer: {$this->shopIdentity->host()}";

        return $context;
    }
}
