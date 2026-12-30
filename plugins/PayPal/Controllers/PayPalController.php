<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InnoShop\Common\Models\Order\Payment as OrderPayment;
use InnoShop\Common\Repositories\Order\PaymentRepo;
use InnoShop\Common\Repositories\OrderRepo;
use InnoShop\Common\Services\StateMachineService;
use Plugin\PayPal\Exceptions\PayPalGatewayException;
use Plugin\PayPal\Services\PayPalService;
use Srmklive\PayPal\Services\PayPal;
use Throwable;

class PayPalController
{
    private PayPal $paypalClient;

    /**
     * Init PayPal
     *
     * @throws Throwable
     */
    private function initPayPal($order): void
    {
        $paypalService      = app(PayPalService::class, ['order' => $order]);
        $this->paypalClient = $paypalService->paypalClient;
    }

    /**
     * Create PayPal order.
     *
     * @param  Request  $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function create(Request $request): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true) ?: [];
        $orderNumber = $requestData['orderNumber'] ?? '';

        $order = OrderRepo::getInstance()->getOrderByNumber($orderNumber);
        if (empty($order)) {
            return response()->json(['error' => ['message' => 'Order not found']], 404);
        }

        if ($denied = $this->authorizeOrder($order, $requestData)) {
            return $denied;
        }

        if ($this->isAlreadyPaid($order)) {
            return response()->json(['error' => ['message' => trans('PayPal::common.already_paid')]], 422);
        }

        try {
            $this->initPayPal($order);
            $amount = PayPalService::resolveOrderAmount($order);

            $paypalOrder = $this->paypalClient->createOrder([
                'intent'         => 'CAPTURE',
                'purchase_units' => [
                    [
                        'custom_id'  => $order->number,
                        'invoice_id' => $order->number,
                        'amount'     => [
                            'currency_code' => $amount['currency'],
                            'value'         => $amount['value'],
                        ],
                        'description' => $order->number,
                    ],
                ],
            ]);
        } catch (PayPalGatewayException $e) {
            Log::error('PayPal gateway init failed: '.$e->getMessage(), [
                'order' => $orderNumber,
                'code'  => $e->reasonCode,
            ]);

            return response()->json([
                'error' => ['message' => $e->getMessage(), 'code' => $e->reasonCode],
            ], 422);
        } catch (Throwable $e) {
            Log::error('PayPal create order failed: '.$e->getMessage(), ['order' => $orderNumber, 'exception' => $e]);

            return response()->json(['error' => ['message' => trans('PayPal::common.payment_failed'), 'code' => 'unexpected']], 500);
        }

        // srmklive returns ['error' => payload] instead of throwing on API
        // failures, so surface it as a readable JSON error rather than a
        // silent 200 that breaks the cashier.
        if (is_array($paypalOrder) && isset($paypalOrder['error'])) {
            $message = $this->extractErrorMessage($paypalOrder['error']);
            Log::error('PayPal create order API error', ['order' => $orderNumber, 'response' => $paypalOrder['error']]);

            return response()->json([
                'error' => ['message' => $message, 'code' => $this->extractErrorCode($paypalOrder['error'])],
            ], 422);
        }

        return response()->json($paypalOrder);
    }

    /**
     * Callback after capture.
     *
     * @param  Request  $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function capture(Request $request): JsonResponse
    {
        $requestData   = json_decode($request->getContent(), true) ?: [];
        $orderNumber   = $requestData['orderNumber'] ?? '';
        $paypalOrderId = $requestData['paypalOrderId'] ?? '';

        $order = OrderRepo::getInstance()->getOrderByNumber($orderNumber);
        if (empty($order)) {
            return response()->json(['error' => ['message' => 'Order not found']], 404);
        }

        if ($denied = $this->authorizeOrder($order, $requestData)) {
            return $denied;
        }

        if (empty($paypalOrderId)) {
            return response()->json(['error' => ['message' => trans('PayPal::common.missing_order_id')]], 422);
        }

        if ($this->isAlreadyPaid($order)) {
            return response()->json([
                'status' => 'FAILED',
                'error'  => ['message' => trans('PayPal::common.already_paid')],
            ], 422);
        }

        try {
            $this->initPayPal($order);
            $remoteOrder = $this->paypalClient->showOrderDetails($paypalOrderId);
        } catch (PayPalGatewayException $e) {
            Log::error('PayPal gateway init failed on capture: '.$e->getMessage(), ['order' => $orderNumber, 'code' => $e->reasonCode]);

            return response()->json([
                'status' => 'FAILED',
                'error'  => ['message' => $e->getMessage(), 'code' => $e->reasonCode],
            ], 422);
        } catch (Throwable $e) {
            Log::error('PayPal order lookup failed: '.$e->getMessage(), ['order' => $orderNumber, 'exception' => $e]);

            return response()->json(['error' => ['message' => trans('PayPal::common.payment_failed'), 'code' => 'unexpected']], 500);
        }

        if (! is_array($remoteOrder) || isset($remoteOrder['error']) || empty($remoteOrder['status'])) {
            $this->recordFailedPayment($order, $requestData, $remoteOrder, $paypalOrderId);
            Log::warning('PayPal order lookup rejected', ['order' => $orderNumber, 'response' => $remoteOrder]);

            return $this->paypalErrorResponse($remoteOrder);
        }

        // The PayPal order must belong to this order and carry the exact
        // amount/currency, otherwise a PayPal order paid for another (cheaper)
        // order could be replayed to mark this one as paid.
        $remoteUnit     = $remoteOrder['purchase_units'][0] ?? [];
        $boundNumber    = (string) ($remoteUnit['custom_id'] ?? ($remoteUnit['invoice_id'] ?? ''));
        $remoteCurrency = strtoupper((string) ($remoteUnit['amount']['currency_code'] ?? ''));
        $remoteValue    = (float) ($remoteUnit['amount']['value'] ?? 0);
        $expectedCents  = (int) round(PayPalService::resolveOrderAmount($order)['float'] * 100);

        if ($boundNumber !== (string) $order->number
            || $remoteCurrency !== strtoupper((string) $order->currency_code)
            || (int) round($remoteValue * 100) !== $expectedCents) {
            Log::warning('PayPal order binding mismatch', [
                'order'           => $orderNumber,
                'paypal_order_id' => $paypalOrderId,
                'bound_number'    => $boundNumber,
                'amount'          => $remoteUnit['amount'] ?? null,
            ]);

            return response()->json([
                'status' => 'FAILED',
                'error'  => ['message' => trans('PayPal::common.order_mismatch')],
            ], 422);
        }

        try {
            $result = $this->paypalClient->capturePaymentOrder($paypalOrderId);
        } catch (PayPalGatewayException $e) {
            return response()->json([
                'status' => 'FAILED',
                'error'  => ['message' => $e->getMessage(), 'code' => $e->reasonCode],
            ], 422);
        } catch (Throwable $e) {
            Log::error('PayPal capture failed: '.$e->getMessage(), ['order' => $orderNumber, 'exception' => $e]);

            return response()->json(['error' => ['message' => trans('PayPal::common.payment_failed')]], 500);
        }

        // PayPal reports business failures (e.g. INSTRUMENT_DECLINED) as an
        // error payload instead of throwing. Handle that before touching the
        // order state so a declined card never produces a 500.
        if (! is_array($result) || isset($result['error']) || empty($result['status'])) {
            $this->recordFailedPayment($order, $requestData, $result, $paypalOrderId);
            Log::warning('PayPal capture rejected', ['order' => $orderNumber, 'response' => $result]);

            return $this->paypalErrorResponse($result);
        }

        $isCompleted = $result['status'] === 'COMPLETED';
        $captureUnit = $result['purchase_units'][0]['payments']['captures'][0] ?? [];
        $captured    = $captureUnit['amount'] ?? [];

        if ($isCompleted && ! empty($captured)
            && (strtoupper((string) ($captured['currency_code'] ?? '')) !== PayPalService::resolveOrderAmount($order)['currency']
                || (int) round((float) ($captured['value'] ?? 0) * 100) !== $expectedCents)) {
            $this->recordFailedPayment($order, $requestData, $result, $paypalOrderId);
            Log::warning('PayPal captured amount mismatch', ['order' => $orderNumber, 'captured' => $captured]);

            return response()->json([
                'status' => 'FAILED',
                'error'  => ['message' => trans('PayPal::common.order_mismatch')],
            ], 422);
        }

        PaymentRepo::getInstance()->createOrUpdatePayment($order->id, [
            'charge_id'    => $captureUnit['id'] ?? $paypalOrderId,
            'amount'       => (float) ($captured['value'] ?? PayPalService::resolveOrderAmount($order)['float']),
            'handling_fee' => (float) ($captureUnit['seller_receivable_breakdown']['paypal_fee']['value'] ?? 0),
            'paid'         => $isCompleted,
            'reference'    => ['request' => $requestData, 'response' => $result],
        ]);

        if (! $isCompleted) {
            Log::warning('PayPal capture status not completed', ['order' => $orderNumber, 'paypal_status' => $result['status']]);

            return response()->json([
                'status' => $result['status'],
                'error'  => [
                    'message' => trans('PayPal::common.capture_not_completed', ['status' => $result['status']]),
                    'code'    => 'capture_not_completed',
                ],
            ], 422);
        }

        try {
            DB::beginTransaction();
            if ($isCompleted) {
                StateMachineService::getInstance($order)->changeStatus(StateMachineService::PAID);
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('PayPal capture state change failed: '.$e->getMessage(), ['order' => $orderNumber, 'exception' => $e]);

            return response()->json(['error' => ['message' => trans('PayPal::common.payment_failed')]], 500);
        }

        return response()->json($result);
    }

    /**
     * Reject callers that do not own the order (same rules as core
     * PaymentController::resolveOrderFromRequest).
     */
    private function authorizeOrder($order, array $requestData): ?JsonResponse
    {
        $customerId = current_customer_id();
        if ($customerId > 0 && (int) $order->customer_id === $customerId) {
            return null;
        }

        $whitelist = (array) session()->get('guest_payment_order_numbers', []);
        if (in_array($order->number, $whitelist, true)) {
            return null;
        }

        $storedToken   = (string) ($order->payment_token ?? '');
        $suppliedToken = (string) ($requestData['token'] ?? '');
        if ($storedToken !== '' && $suppliedToken !== '' && hash_equals($storedToken, $suppliedToken)) {
            return null;
        }

        return response()->json(['error' => ['message' => trans('PayPal::common.unauthorized')]], 403);
    }

    private function isAlreadyPaid($order): bool
    {
        return in_array($order->status, [
            StateMachineService::PAID,
            StateMachineService::SHIPPED,
            StateMachineService::COMPLETED,
        ], true);
    }

    /**
     * Store a failed attempt for auditing without clobbering a successful one.
     */
    private function recordFailedPayment($order, array $requestData, $result, string $paypalOrderId): void
    {
        if (! is_array($result)) {
            return;
        }

        $existing = OrderPayment::query()->where('order_id', $order->id)->first();
        if ($existing && $existing->paid) {
            return;
        }

        PaymentRepo::getInstance()->createOrUpdatePayment($order->id, [
            'charge_id'    => $paypalOrderId,
            'amount'       => (float) $order->total,
            'handling_fee' => 0,
            'paid'         => false,
            'reference'    => ['request' => $requestData, 'response' => $result],
        ]);
    }

    /**
     * Map a PayPal error payload to a stable, localized JSON error.
     */
    private function paypalErrorResponse($result): JsonResponse
    {
        $error = is_array($result) ? ($result['error'] ?? null) : null;
        $issue = is_array($error) ? (string) ($error['details'][0]['issue'] ?? '') : '';

        $message = match ($issue) {
            'INSTRUMENT_DECLINED'    => trans('PayPal::common.instrument_declined'),
            'ORDER_ALREADY_CAPTURED' => trans('PayPal::common.already_paid'),
            default                  => $this->extractErrorMessage($error),
        };

        $payload = ['message' => $message];
        if ($issue !== '') {
            $payload['issue'] = $issue;
        }
        if (is_array($error) && ! empty($error['debug_id'])) {
            $payload['debug_id'] = $error['debug_id'];
        }

        return response()->json(['status' => 'FAILED', 'error' => $payload], 422);
    }

    /**
     * Extract a user-readable message from a PayPal error payload: PayPal's own
     * message plus the first detail issue/description and debug_id for support.
     */
    private function extractErrorMessage(mixed $error): string
    {
        if (is_string($error) && $error !== '') {
            return $error;
        }

        if (! is_array($error)) {
            return trans('PayPal::common.payment_failed');
        }

        $parts = [];
        foreach ([$error['message'] ?? null, $error['error_description'] ?? null] as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                $parts[] = $candidate;
                break;
            }
        }

        $details = $error['details'][0] ?? [];
        if (is_array($details)) {
            $issue = is_string($details['issue'] ?? null) ? $details['issue'] : '';
            $desc  = is_string($details['description'] ?? null) ? $details['description'] : '';
            if ($issue !== '') {
                $parts[] = $issue.($desc !== '' ? " ($desc)" : '');
            } elseif ($desc !== '') {
                $parts[] = $desc;
            }
        }

        if (empty($parts) && isset($error['name']) && is_string($error['name'])) {
            $parts[] = $error['name'];
        }

        if (empty($parts) && isset($error['error']) && is_string($error['error'])) {
            $parts[] = $error['error'];
        }

        $message = $parts ? implode(' | ', array_unique($parts)) : trans('PayPal::common.payment_failed');
        if (! empty($error['debug_id']) && is_string($error['debug_id'])) {
            $message .= ' ['.$error['debug_id'].']';
        }

        return $message;
    }

    private function extractErrorCode(mixed $error): string
    {
        if (is_array($error)) {
            $issue = $error['details'][0]['issue'] ?? null;
            if (is_string($issue) && $issue !== '') {
                return $issue;
            }
            foreach ([$error['name'] ?? null, $error['error'] ?? null] as $candidate) {
                if (is_string($candidate) && $candidate !== '') {
                    return $candidate;
                }
            }
        }

        return 'paypal_error';
    }
}
