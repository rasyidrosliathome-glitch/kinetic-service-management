<?php

namespace App\Services;

use App\Models\JobCard;

class JobCardInvoiceCalculator
{
    /**
     * @return list<array{type: string, description: string, quantity: float, unit_price: float, line_total: float}>
     */
    public function linesFor(JobCard $jobCard): array
    {
        $jobCard->loadMissing(['appointment', 'requisitions.part']);

        $lines = [];
        $laborHours = (float) $jobCard->labor_hours;
        $laborRate = (float) config('workshop.labor_rate_per_hour', 80);

        if ($laborHours > 0) {
            $lines[] = [
                'type' => 'labor',
                'description' => 'Labor - '.($jobCard->appointment?->service_type ?? 'Workshop service'),
                'quantity' => $laborHours,
                'unit_price' => $laborRate,
                'line_total' => round($laborHours * $laborRate, 2),
            ];
        }

        foreach ($jobCard->requisitions->where('status', 'fulfilled') as $requisition) {
            if (! $requisition->part) {
                continue;
            }

            $quantity = (float) $requisition->quantity_requested;
            $unitPrice = (float) ($requisition->unit_price ?? $requisition->part->unit_price);

            $lines[] = [
                'type' => 'part',
                'description' => $requisition->part->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($quantity * $unitPrice, 2),
            ];
        }

        return $lines;
    }
}
