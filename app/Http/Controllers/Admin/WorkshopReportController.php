<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkshopReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);
        $paidPayments = $this->paidPaymentsBetween($from, $to);
        $paidCount = (clone $paidPayments)->count();
        $revenue = (float) (clone $paidPayments)->sum('amount');

        $paymentMethods = (clone $paidPayments)
            ->selectRaw('method, channel, COUNT(*) AS transaction_count, SUM(amount) AS total_amount')
            ->groupBy('method', 'channel')
            ->orderBy('method')
            ->get()
            ->map(fn ($row) => [
                'label' => (new Payment(['method' => $row->method, 'channel' => $row->channel]))->method_label,
                'transactions' => (int) $row->transaction_count,
                'total' => (float) $row->total_amount,
            ])
            ->sortBy('label')
            ->values();

        return view('portals.reports', [
            'from' => $from,
            'to' => $to,
            'metrics' => [
                'revenue' => $revenue,
                'paid_count' => $paidCount,
                'average_payment' => $paidCount > 0 ? $revenue / $paidCount : 0,
                'completed_jobs' => JobCard::query()
                    ->where('status', 'completed')
                    ->whereBetween('completed_at', [$from, $to])
                    ->count(),
                'appointments' => Appointment::query()
                    ->whereBetween('scheduled_at', [$from, $to])
                    ->count(),
            ],
            'paymentMethods' => $paymentMethods,
            'payments' => (clone $paidPayments)
                ->with(['customer', 'jobCard.vehicle', 'jobCard.appointment'])
                ->orderByDesc('paid_at')
                ->limit(25)
                ->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);

        return response()->streamDownload(function () use ($from, $to): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Unable to open the workshop report export stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Paid At',
                'Receipt',
                'Customer',
                'Vehicle Registration',
                'Service',
                'Payment Method',
                'Amount (RM)',
            ], ',', '"', '');

            $this->paidPaymentsBetween($from, $to)
                ->with(['customer', 'jobCard.vehicle', 'jobCard.appointment'])
                ->orderBy('id')
                ->chunkById(100, function ($payments) use ($output): void {
                    foreach ($payments as $payment) {
                        fputcsv($output, [
                            $payment->paid_at?->format('Y-m-d H:i:s') ?? '',
                            self::spreadsheetSafe($payment->receipt_number),
                            self::spreadsheetSafe($payment->customer?->name),
                            self::spreadsheetSafe($payment->jobCard?->vehicle?->registration_number),
                            self::spreadsheetSafe($payment->jobCard?->appointment?->service_type),
                            self::spreadsheetSafe($payment->method_label),
                            number_format((float) $payment->amount, 2, '.', ''),
                        ], ',', '"', '');
                    }
                });

            fclose($output);
        }, 'kinetic-workshop-payments-'.$from->format('Y-m-d').'-'.$to->format('Y-m-d').'.csv', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $from = CarbonImmutable::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = CarbonImmutable::parse($validated['to'] ?? now()->toDateString())->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'to' => 'The end date must be on or after the start date.',
            ]);
        }

        return [$from, $to];
    }

    private function paidPaymentsBetween(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from, $to]);
    }

    private static function spreadsheetSafe(?string $value): string
    {
        $value = $value ?? '';

        return preg_match('/^\s*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }
}
