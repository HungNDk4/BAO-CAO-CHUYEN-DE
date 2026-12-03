<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('perfume.vietqr.gateway_redirecting') }} · Maison P&amp;H</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #07111e;
            color: #f3efe6;
            font-family: 'Be Vietnam Pro', system-ui, -apple-system, sans-serif;
            padding: 24px;
        }
        .sepay-redirect-card {
            max-width: 460px;
            width: 100%;
            background: #0d1c2c;
            border: 1px solid rgba(212, 182, 124, 0.28);
            border-radius: 16px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .sepay-redirect-brand {
            font-size: 12px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: #ead2a1;
            margin-bottom: 12px;
        }
        .sepay-redirect-title {
            font-size: 20px;
            font-weight: 600;
            margin: 0 0 10px;
            color: #f3efe6;
        }
        .sepay-redirect-order {
            font-size: 14px;
            color: #b9c4c9;
            margin: 0 0 24px;
        }
        .sepay-redirect-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #d7bd8b, #be9b60);
            color: #0b1420;
            border: 0;
            border-radius: 10px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .sepay-redirect-btn:hover {
            filter: brightness(1.08);
        }
    </style>
</head>
<body>
    <div class="sepay-redirect-card">
        <div class="sepay-redirect-brand">Maison P&amp;H · SePay Sandbox</div>
        <h1 class="sepay-redirect-title">{{ __('perfume.vietqr.gateway_redirecting') }}</h1>
        <p class="sepay-redirect-order">#{{ $order->increment_id }} · {{ core()->formatPrice((float) $order->grand_total, $order->order_currency_code) }}</p>

        <form id="sepay-redirect-form" method="POST" action="{{ $checkoutUrl }}">
            @foreach ($fields as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach

            <button type="submit" class="sepay-redirect-btn">
                {{ __('perfume.vietqr.gateway_submit_manual') }}
            </button>
        </form>
    </div>

    <script>
        (function () {
            const form = document.getElementById('sepay-redirect-form');
            if (form) {
                form.submit();
            }
        })();
    </script>
</body>
</html>
