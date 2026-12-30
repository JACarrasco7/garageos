<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\PhotoStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class VehiclePhotoController extends Controller
{
    public function index(Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        return Inertia::render('Vehicle/VehiclePhotos', self::pageProps($vehicle));
    }

    /** Lo mismo en web y en móvil. */
    public static function pageProps(Vehicle $vehicle): array
    {
        return [
            'vehicle' => $vehicle->only(['id', 'brand', 'model']),
            'photos' => $vehicle->photos->map->only(['id', 'url', 'thumbnail_url', 'category']),
            'categories' => collect(VehiclePhoto::CATEGORIES)->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'private' => in_array($value, VehiclePhoto::PRIVATE_CATEGORIES, true),
            ])->values(),
        ];
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $validated = $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'category' => ['required', Rule::in(array_keys(VehiclePhoto::CATEGORIES))],
        ]);

        $order = (int) $vehicle->photos()->max('sort_order');
        $disk = in_array($validated['category'], VehiclePhoto::PRIVATE_CATEGORIES, true)
            ? VehiclePhoto::PRIVATE_DISK
            : VehiclePhoto::PUBLIC_DISK;

        foreach ($validated['files'] as $file) {
            $path = PhotoStore::store($file, "vehicles/{$vehicle->id}/photos", $disk, field: 'files');

            $vehicle->photos()->create([
                'file_path' => $path,
                'category' => $validated['category'],
                'sort_order' => ++$order,
                'file_type' => 'image/jpeg',
                'file_size' => Storage::disk($disk)->size($path),
            ]);
        }

        return back()->with('success', count($validated['files']) === 1 ? 'Foto subida' : 'Fotos subidas');
    }

    public function update(Request $request, Vehicle $vehicle, VehiclePhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);
        abort_unless($photo->vehicle_id === $vehicle->id, 404);

        $photo->update($request->validate([
            'category' => ['required', Rule::in(array_keys(VehiclePhoto::CATEGORIES))],
        ]));

        return back();
    }

    public function reorder(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $validated = $request->validate([
            'photo_ids' => ['required', 'array'],
            'photo_ids.*' => ['required', 'integer'],
        ]);

        foreach ($validated['photo_ids'] as $index => $id) {
            $vehicle->photos()->whereKey($id)->update(['sort_order' => $index + 1]);
        }

        return back();
    }

    public function destroy(Vehicle $vehicle, VehiclePhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);
        abort_unless($photo->vehicle_id === $vehicle->id, 404);

        $photo->delete();

        return back()->with('success', 'Foto borrada');
    }

    public function file(Vehicle $vehicle, VehiclePhoto $photo): SymfonyResponse
    {
        return $this->serve($vehicle, $photo, false);
    }

    public function thumb(Vehicle $vehicle, VehiclePhoto $photo): SymfonyResponse
    {
        return $this->serve($vehicle, $photo, true);
    }

    private function serve(Vehicle $vehicle, VehiclePhoto $photo, bool $thumbnail): SymfonyResponse
    {
        Gate::authorize('view', $vehicle->garage);
        abort_unless($photo->vehicle_id === $vehicle->id && ! $photo->isExternal(), 404);

        return $photo->serve($thumbnail);
    }
}
