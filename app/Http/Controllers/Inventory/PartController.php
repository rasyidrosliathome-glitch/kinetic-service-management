<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Models\SupplierPartQuote;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartController extends Controller
{
    public function updatePreferredSupplier(Request $request, Part $part): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('supplier_part_quotes', 'supplier_id')->where('part_id', $part->id),
            ],
        ]);

        $hasActiveQuote = SupplierPartQuote::query()
            ->where('part_id', $part->id)
            ->where('supplier_id', $validated['supplier_id'])
            ->whereHas('supplier', fn ($query) => $query->where('is_active', true))
            ->exists();

        if (! $hasActiveQuote) {
            return back()->withErrors(['supplier_id' => 'Choose an active supplier with a saved quote for this part.']);
        }

        $part->preferred_supplier_id = $validated['supplier_id'];
        $part->save();

        return back()->with('status', 'Preferred supplier updated.');
    }

    public function updatePhoto(Request $request, Part $part): RedirectResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photoPath = $validated['photo']->store("part-photos/{$part->id}", 'local');

        if ($photoPath === false) {
            throw new RuntimeException('The part photo could not be saved.');
        }

        $previousPhotoPath = $part->photo_path;
        $part->photo_path = $photoPath;
        try {
            $part->save();
        } catch (QueryException $exception) {
            if (! Storage::disk('local')->delete($photoPath)) {
                Log::warning('Unable to remove a part photo after its update failed.', [
                    'part_id' => $part->id,
                    'photo_path' => $photoPath,
                ]);
            }

            throw $exception;
        }

        if ($previousPhotoPath && ! Storage::disk('local')->delete($previousPhotoPath)) {
            Log::warning('Unable to remove the previous part photo.', [
                'part_id' => $part->id,
                'photo_path' => $previousPhotoPath,
            ]);
        }

        return back()->with('status', 'Part photo updated.');
    }

    public function photo(Part $part): StreamedResponse
    {
        abort_unless($part->photo_path && Storage::disk('local')->exists($part->photo_path), 404);

        return Storage::disk('local')->response($part->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
