<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\JobCard;
use App\Models\Payment;
use App\Models\User;
use App\Services\JobCardInvoiceCalculator;
use App\Services\WorkspaceActivity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    private const BANK_CHANNELS = [
        'maybank2u',
        'rhb',
        'cimb_clicks',
        'bank_islam',
        'public_bank',
        'hong_leong',
        'ambank',
        'bank_rakyat',
    ];

    public function store(Request $request, JobCard $jobCard, JobCardInvoiceCalculator $calculator): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', Rule::in(['cash', 'card', 'online'])],
            'channel' => ['nullable', 'string', Rule::in(['debit', 'credit', ...self::BANK_CHANNELS])],
        ]);
        $method = $validated['method'];
        $channel = $validated['channel'] ?? null;

        if ($method === 'card' && ! in_array($channel, ['debit', 'credit'], true)) {
            throw ValidationException::withMessages(['channel' => 'Choose debit or credit card.']);
        }

        if ($method === 'online' && ! in_array($channel, self::BANK_CHANNELS, true)) {
            throw ValidationException::withMessages(['channel' => 'Choose an online banking provider.']);
        }

        if ($method === 'cash') {
            $channel = null;
        }

        abort_unless($jobCard->appointment()->where('user_id', $request->user()->id)->exists(), 404);

        if ($jobCard->status !== 'completed') {
            throw ValidationException::withMessages(['payment' => 'Only completed services can be paid.']);
        }

        if ($method !== 'cash' && config('workshop.payment_mode') !== 'demo') {
            throw ValidationException::withMessages(['payment' => 'A live payment gateway has not been configured.']);
        }

        $payment = DB::transaction(function () use ($request, $jobCard, $calculator, $method, $channel): Payment {
            $lockedJob = JobCard::with(['appointment', 'requisitions.part', 'payment.items'])
                ->lockForUpdate()
                ->findOrFail($jobCard->id);

            abort_unless($lockedJob->appointment?->user_id === $request->user()->id, 404);

            if ($lockedJob->status !== 'completed') {
                throw ValidationException::withMessages(['payment' => 'Only completed services can be paid.']);
            }

            $payment = $lockedJob->payment;

            if ($payment?->status === 'paid') {
                throw ValidationException::withMessages(['payment' => 'This service has already been paid.']);
            }

            $items = $calculator->linesFor($lockedJob);

            if ($items === []) {
                throw ValidationException::withMessages(['payment' => 'This service has no billable labor or fulfilled parts.']);
            }

            $amount = round(array_sum(array_column($items, 'line_total')), 2);

            if (! $payment) {
                $payment = new Payment([
                    'job_card_id' => $lockedJob->id,
                    'receipt_number' => 'KIN-'.Str::upper(Str::random(10)),
                ]);
            }

            $payment->fill([
                'user_id' => $request->user()->id,
                'method' => $method,
                'channel' => $channel,
                'status' => $method === 'cash' ? 'awaiting_cash_confirmation' : 'paid',
                'amount' => $amount,
                'paid_at' => $method === 'cash' ? null : now(),
            ]);
            $payment->save();
            $payment->items()->delete();
            $payment->items()->createMany($items);

            return $payment;
        });

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            $method === 'cash' ? 'Cash payment needs confirmation' : 'Payment received',
            'Receipt '.$payment->receipt_number.' for job '.$jobCard->job_number.' is RM '.number_format((float) $payment->amount, 2).'.',
            route('admin.dashboard', [], false).($method === 'cash' ? '#admin-cash-confirmations' : '#admin-recent-payments'),
            'payments',
        );

        return back()->with(
            'status',
            $method === 'cash'
                ? 'Cash payment recorded. Your receipt will be ready after staff confirms payment.'
                : 'Demo payment completed. No real funds were charged.'
        );
    }

    public function confirmCash(Payment $payment): RedirectResponse
    {
        DB::transaction(function () use ($payment) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->method !== 'cash' || $lockedPayment->status !== 'awaiting_cash_confirmation') {
                throw ValidationException::withMessages(['payment' => 'This payment is not awaiting cash confirmation.']);
            }

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        });

        app(WorkspaceActivity::class)->notifyUser(
            User::findOrFail($payment->user_id),
            'Cash payment confirmed',
            'Your cash payment for receipt '.$payment->receipt_number.' is confirmed. Your receipt is ready.',
            route('customer.dashboard', [], false).'#customer-payments',
            'payments',
        );

        return back()->with('status', 'Cash payment confirmed. The customer can now download their receipt.');
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        abort_unless($payment->status === 'paid', 404);

        $payment->load(['customer', 'jobCard.vehicle', 'jobCard.appointment', 'jobCard.mechanic', 'items']);

        return Pdf::loadView('portals.receipt', ['payment' => $payment])
            ->setPaper('a4')
            ->download('receipt-'.$payment->receipt_number.'.pdf');
    }
}
