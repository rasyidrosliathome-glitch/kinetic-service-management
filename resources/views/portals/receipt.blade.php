<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->receipt_number }} — Kinetic</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; background: #f1f5f9; color: #172033; font: 14px/1.5 Arial, sans-serif; }
        main { max-width: 760px; margin: 0 auto; padding: 40px; border: 1px solid #e2e8f0; border-radius: 18px; background: #fff; }
        header { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 24px; border-bottom: 2px solid #f97316; }
        header strong { color: #c2410c; letter-spacing: .12em; }
        h1 { margin: 4px 0 0; font-size: 24px; }
        h2 { margin: 28px 0 12px; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; }
        .muted { color: #64748b; }
        .meta, .details { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px; }
        .meta div, .details div { padding: 14px; border-radius: 10px; background: #f8fafc; }
        .label { display: block; margin-bottom: 3px; color: #64748b; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { color: #64748b; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        .total { display: flex; justify-content: space-between; margin-top: 18px; padding: 16px; border-radius: 10px; background: #fff7ed; font-size: 18px; font-weight: 700; }
        .demo-note { margin-top: 18px; padding: 12px; border: 1px solid #fcd34d; border-radius: 10px; background: #fffbeb; color: #92400e; font-size: 12px; }
        footer { margin-top: 30px; color: #64748b; font-size: 12px; text-align: center; }
        @media (max-width: 560px) {
            body { padding: 12px; }
            main { padding: 22px 16px; }
            .meta, .details { grid-template-columns: 1fr; }
            header { flex-direction: column; }
            table { font-size: 12px; }
        }
        @media print {
            body { padding: 0; background: #fff; }
            main { max-width: none; padding: 0; border: 0; border-radius: 0; }
        }
    </style>
</head>
<body>
    <main>
        <header>
            <div>
                <strong>KINETIC SERVICE MANAGEMENT</strong>
                <h1>Payment receipt</h1>
                <span class="muted">Thank you for choosing Kinetic.</span>
            </div>
            <div>
                <span class="label">Receipt number</span>
                <strong>{{ $payment->receipt_number }}</strong>
            </div>
        </header>

        <div class="meta">
            <div>
                <span class="label">Customer</span>
                <strong>{{ $payment->customer->name }}</strong><br>
                <span class="muted">{{ $payment->customer->email }}</span>
            </div>
            <div>
                <span class="label">Payment</span>
                <strong>{{ $payment->method_label }}</strong><br>
                <span class="muted">Paid {{ $payment->paid_at?->format('d M Y, h:i A') ?? 'date unavailable' }}</span>
            </div>
        </div>

        <h2>Vehicle and service</h2>
        <div class="details">
            <div>
                <span class="label">Vehicle</span>
                <strong>{{ $payment->jobCard->vehicle->brand }} {{ $payment->jobCard->vehicle->model }}</strong><br>
                <span class="muted">{{ $payment->jobCard->vehicle->registration_number }} · {{ $payment->jobCard->vehicle->year }}</span>
            </div>
            <div>
                <span class="label">Service</span>
                <strong>{{ $payment->jobCard->appointment?->service_type ?? 'Workshop service' }}</strong><br>
                <span class="muted">Job {{ $payment->jobCard->job_number }}</span>
            </div>
        </div>

        <h2>Itemized charges</h2>
        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="number">Qty / hrs</th>
                    <th class="number">Unit price</th>
                    <th class="number">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payment->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="number">{{ number_format((float) $item->quantity, 2) }}</td>
                        <td class="number">RM {{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="number">RM {{ number_format((float) $item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total">
            <span>Total paid</span>
            <span>RM {{ number_format((float) $payment->amount, 2) }}</span>
        </div>

        @if ($payment->method !== 'cash')
            <p class="demo-note">Demo checkout only: no card or bank payment was processed and no real funds were collected.</p>
        @endif

        <footer>
            This receipt records the service, parts, and payment details held by Kinetic Service Management.
        </footer>
    </main>
</body>
</html>
