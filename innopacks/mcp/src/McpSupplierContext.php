<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Mcp;

use LogicException;

/**
 * Per-request holder for the supplier that a /supplier/mcp token resolves to.
 *
 * EnsureMcpSupplier binds the resolved Supplier model here; supplier-scoped
 * tools read it back instead of accepting a supplier_id argument, so a token
 * can never act on another merchant's data. Typed as object (not the
 * Supplier model) because the supplier pack is optional and this pack must
 * not hard-depend on it.
 */
class McpSupplierContext
{
    private ?object $supplier = null;

    public function set(object $supplier): void
    {
        $this->supplier = $supplier;
    }

    public function has(): bool
    {
        return $this->supplier !== null;
    }

    public function supplier(): object
    {
        if (! $this->supplier) {
            throw new LogicException('No supplier bound to the current MCP request.');
        }

        return $this->supplier;
    }

    public function id(): int
    {
        return (int) $this->supplier()->id;
    }
}
