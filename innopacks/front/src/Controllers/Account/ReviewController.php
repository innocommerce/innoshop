<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Front\Controllers\Account;

use Exception;
use Illuminate\Http\Request;
use InnoShop\Common\Models\Order\Item;
use InnoShop\Common\Models\Product;
use InnoShop\Common\Models\Review;
use InnoShop\Common\Repositories\ReviewRepo;
use InnoShop\Restapi\FrontApiControllers\BaseController;
use Throwable;

class ReviewController extends BaseController
{
    /**
     * @return mixed
     */
    public function index(): mixed
    {
        $filters = [
            'customer_id' => current_customer_id(),
        ];

        $data = [
            'reviews' => ReviewRepo::getInstance()->list($filters),
        ];

        return inno_view('account.reviews_index', $data);
    }

    /**
     * @param  Request  $request
     * @return mixed
     * @throws Throwable
     */
    public function store(Request $request): mixed
    {
        // The Referer header is client-controlled; redirect to its path only
        // so this endpoint can never bounce the customer off-site.
        $referrerUrl  = (string) (parse_url((string) $request->header('referer', ''), PHP_URL_PATH) ?: '/');
        $referrerPath = $referrerUrl;

        try {
            $data = $request->validate([
                'product_id'    => 'required_without:order_item_id|integer',
                'order_item_id' => 'required_without:product_id|integer',
                'rating'        => 'required|integer|between:1,5',
                'content'       => 'nullable|string',
            ]);

            $customerId = current_customer_id();
            if (empty($customerId)) {
                throw new Exception('Unauthorized.');
            }

            // A review tied to an order item may only reference the caller's
            // own purchase — arbitrary items (other customers') are rejected.
            if (! empty($data['order_item_id'])) {
                $orderItem = Item::query()->find($data['order_item_id']);
                if (! $orderItem || (int) ($orderItem->order->customer_id ?? 0) !== (int) $customerId) {
                    throw new Exception('Invalid order item.');
                }
                $data['product_id'] = $data['product_id'] ?? $orderItem->product_id;
            } else {
                Product::query()->findOrFail($data['product_id']);
            }

            $data['customer_id'] = $customerId;

            ReviewRepo::getInstance()->create($data);

            return redirect($referrerPath)
                ->with('success', front_trans('common.saved_success'));
        } catch (Exception $e) {
            return redirect($referrerPath)
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  Review  $review
     * @return mixed
     */
    public function destroy(Review $review): mixed
    {
        try {
            if ($review->customer_id !== current_customer_id()) {
                return json_fail('Unauthorized: You can only delete your own reviews', null, 403);
            }

            $review->delete();

            return delete_json_success();
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }
}
