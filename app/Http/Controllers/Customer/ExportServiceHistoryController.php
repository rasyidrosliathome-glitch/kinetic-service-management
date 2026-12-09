<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportServiceHistoryController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $userId = Auth::id();

        return response()->streamDownload(function () use ($userId): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Unable to open the service history export stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Registration Number',
                'Vehicle',
                'Year',
                'Current Mileage (km)',
                'Service Date',
                'Service Mileage (km)',
                'Service Summary',
                'Parts Used',
                'Technician Remarks',
                'Next Service Due Date',
                'Next Service Due Mileage (km)',
            ], ',', '"', '');

            Vehicle::query()
                ->where('user_id', $userId)
                ->with(['serviceLogs' => fn ($query) => $query->orderByDesc('serviced_at')])
                ->chunkById(100, function ($vehicles) use ($output): void {
                    foreach ($vehicles as $vehicle) {
                        foreach ($vehicle->serviceLogs as $serviceLog) {
                            fputcsv($output, [
                                self::spreadsheetSafe($vehicle->registration_number),
                                self::spreadsheetSafe($vehicle->brand . ' ' . $vehicle->model),
                                $vehicle->year,
                                $vehicle->current_mileage,
                                $serviceLog->serviced_at,
                                $serviceLog->service_mileage,
                                self::spreadsheetSafe($serviceLog->service_summary),
                                self::spreadsheetSafe($serviceLog->parts_used_summary),
                                self::spreadsheetSafe($serviceLog->technician_remarks),
                                $serviceLog->next_service_due_date,
                                $serviceLog->next_service_due_mileage,
                            ], ',', '"', '');
                        }
                    }
                });

            fclose($output);
        }, 'kinetic-service-history.csv', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private static function spreadsheetSafe(?string $value): string
    {
        $value = $value ?? '';

        return preg_match('/^\s*[=+\-@]/u', $value) === 1
            ? "'" . $value
            : $value;
    }
}
