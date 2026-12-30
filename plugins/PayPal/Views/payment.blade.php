<!-- Set up a container element for the button -->
<div id="paypal-button-container" class="mt-4"></div>

@php
    // 与订单币种保持一致，避免站点默认币种和订单币种不一致导致 PayPal 按钮报错
    $currency = strtoupper((string) ($order->currency_code ?: system_setting('currency')));
    $sandbox  = filter_var($payment_setting['sandbox_mode'] ?? false, FILTER_VALIDATE_BOOLEAN);
    // 下单会话白名单之外的场景（跨浏览器链接）由 URL token 兜底；
    // 页面本身已过收银台鉴权，把 payment_token 传给创建/捕获接口避免弹窗期间 session 变化再次 403。
    $payToken = is_string(request('token')) && request('token') !== '' ? request('token') : (string) $order->payment_token;
@endphp

<!-- Include the PayPal JavaScript SDK -->
@if($sandbox)
    <script src="https://www.paypal.com/sdk/js?client-id={{ plugin_setting('pay_pal.sandbox_client_id') }}&currency={{ $currency }}"></script>
@else
    <script src="https://www.paypal.com/sdk/js?client-id={{ plugin_setting('pay_pal.live_client_id') }}&currency={{ $currency }}"></script>
@endif

<script>
    // Pop a readable alert for gateway errors reported as JSON
    // {error: {message | details}} and reload the page on confirm.
    function showPaymentError(message) {
        layer.alert($('<div>').text(message).html(), {
            title: @json(__('PayPal::common.text_hint')),
            closeBtn: 0,
            area: ['400px', 'auto'],
            btn: [@json(__('PayPal::common.confirm'))]
        }, function (index) {
            window.location.reload();
            layer.close(index);
        });
    }

    function extractErrorMessage(orderData) {
        return orderData.error?.details?.[0]?.description
            || orderData.error?.message
            || '{{ trans('PayPal::common.payment_failed') }}';
    }

    // Render the PayPal button into #paypal-button-container
    paypal.Buttons({
        // Call your server to set up the transaction
        createOrder: function (data, actions) {
            const token = $('meta[name="csrf-token"]').attr('content')
            return fetch('{{ front_route('pay_pal.create') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    orderNumber: "{{$order->number}}",
                    token: @json($payToken),
                })
            }).then(function (res) {
                return res.json();
            }).then(function (orderData) {
                if (orderData.error) {
                    const message = extractErrorMessage(orderData);
                    showPaymentError(message);
                    throw new Error(message);
                }
                return orderData.id;
            });
        },

        // Call your server to finalize the transaction
        onApprove: function (data, actions) {
            const token = $('meta[name="csrf-token"]').attr('content')
            return fetch('{{ front_route('pay_pal.capture') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    orderNumber: "{{$order->number}}",
                    paypalOrderId: data.orderID,
                    token: @json($payToken),
                })
            }).then(function (res) {
                return res.json();
            }).then(function (orderData) {
                if (orderData.error) {
                    const message = extractErrorMessage(orderData);
                    showPaymentError(message);
                    throw new Error(message);
                }
                console.log('Capture result', orderData, JSON.stringify(orderData, null, 2));
                let captureStatus = orderData.status
                if (captureStatus === 'COMPLETED') {
                    @if (current_customer_id() > 0 && (int) $order->customer_id === (int) current_customer_id())
                        window.location.href = "{{ account_route('orders.number_show', $order->number) }}"
                    @else
                        window.location.href = "{{ front_route('payment.success', ['order_number' => $order->number, 'token' => $order->payment_token]) }}"
                    @endif
                } else {
                    const message = '{{ trans('PayPal::common.capture_not_completed', ['status' => '__STATUS__']) }}'.replace('__STATUS__', captureStatus || 'UNKNOWN');
                    showPaymentError(message);
                    throw new Error(message);
                }
            });
        }
    }).render('#paypal-button-container');
</script>
