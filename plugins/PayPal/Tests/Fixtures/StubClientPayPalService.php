<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Tests\Fixtures;

use Plugin\PayPal\Services\PayPalService;
use Srmklive\PayPal\Services\PayPal;

class StubClientPayPalService extends PayPalService
{
    public function __construct($order, private ?PayPal $stubClient = null)
    {
        parent::__construct($order);
    }

    protected function makePayPalClient(array $config): PayPal
    {
        return $this->stubClient ?? parent::makePayPalClient($config);
    }
}
