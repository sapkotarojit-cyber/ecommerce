<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6f9;font-family:Arial,sans-serif;color:#1e293b;">
    @php
        $orderList = $orders ?? collect([$order]);
        $firstOrder = $orderList->first();
        $greetingName = $firstOrder?->recipientName()
            ?? $firstOrder?->user?->name
            ?? $firstOrder?->guest_name
            ?? 'Customer';
    @endphp

    <div style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <h1 style="margin-top:0;color:#0f1a3a;">Payment Successful</h1>

        <p>
            Hello {{ $greetingName }},
        </p>

        <p>
            Your payment has been successfully confirmed.
            Thank you for shopping with Nep Stride.
        </p>

        @foreach ($orderList as $itemOrder)
            <div style="padding:16px;background:#f8fafc;border-radius:8px;margin:20px 0;">
                <h3 style="margin-top:0;">Order {{ $itemOrder->tracking_number }}</h3>

                <p><strong>Payment method:</strong> {{ strtoupper((string) $itemOrder->payment_method) }}</p>
                <p><strong>Payment status:</strong> {{ ucfirst((string) ($itemOrder->payment_status ?: 'paid')) }}</p>
                <p><strong>Order status:</strong> {{ ucfirst((string) $itemOrder->order_status) }}</p>
                <p><strong>Order amount:</strong> NPR {{ number_format((float) $itemOrder->total_amount, 2) }}</p>

                @if ($itemOrder->dokan)
                    <p><strong>Vendor:</strong> {{ $itemOrder->dokan->company_name ?? $itemOrder->dokan->name }}</p>
                @endif
            </div>
        @endforeach

        <p>You can check your orders through your account or keep this email as your receipt.</p>
        <p>Thank you for choosing Nep Stride.</p>
    </div>
</body>
</html>