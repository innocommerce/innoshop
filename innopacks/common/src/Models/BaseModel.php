<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class BaseModel extends Model
{
    /**
     * Route this model to another database connection when configured.
     *
     * Lets one installation keep its own data (settings, articles, orders)
     * in its own database while reading shared master data (merchants,
     * products) from another one. The map lives in config('database.model_connections'):
     *
     *   'model_connections' => [
     *       'Product'   => 'scselects',
     *       'Supplier'  => 'scselects',
     *       'Category'  => 'scselects',
     *   ],
     *
     * Both the FQCN and the short class name are accepted. With no mapping
     * the model keeps the default connection, so single-database installs
     * are unaffected.
     *
     * @return string|null
     */
    public function getConnectionName()
    {
        $map = config('database.model_connections', []);

        $name = $map[static::class] ?? $map[class_basename(static::class)] ?? null;

        return $name ?: parent::getConnectionName();
    }

    /**
     * Build a tree from a flat collection.
     *
     * @return Collection
     */
    public static function tree(): Collection
    {
        $items     = static::all();
        $tree      = collect();
        $itemsById = $items->keyBy('id');

        foreach ($items as $item) {
            if (isset($itemsById[$item->parent_id])) {
                $itemsById[$item->parent_id]->children->push($item);
            } else {
                $tree->push($item);
            }
            $item->children = collect();
        }

        return $tree;
    }
}
