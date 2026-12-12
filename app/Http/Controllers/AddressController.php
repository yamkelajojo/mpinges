<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\Geocoding\GeocoderManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function store(Request $request, GeocoderManager $geocoders): RedirectResponse
    {
        $data = $request->validate([
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal' => ['nullable', 'string', 'max:32'],
            'country' => ['required', 'string', 'size:2'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
        ]);

        $request->user()->addresses()->create($this->withCoordinates($data, $geocoders));

        return back()->with('success', 'Address saved.');
    }

    public function update(Request $request, Address $address, GeocoderManager $geocoders): RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        $address->update($this->withCoordinates($request->validate([
            'line1' => ['sometimes', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal' => ['nullable', 'string', 'max:32'],
            'country' => ['sometimes', 'string', 'size:2'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
        ]), $geocoders, $address));

        return back()->with('success', 'Address updated.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }

    // Fill missing coordinates from the geocoder. Explicit customer
    // coordinates always win.
    private function withCoordinates(array $data, GeocoderManager $geocoders, ?Address $address = null): array
    {
        if (isset($data['lat'], $data['lng'])) {
            return $data;
        }

        $coords = $geocoders->coordinatesFor(
            $data['line1'] ?? $address?->line1 ?? '',
            $data['city'] ?? $address?->city ?? '',
            $data['state'] ?? $address?->state,
            $data['postal'] ?? $address?->postal,
            $data['country'] ?? $address?->country ?? 'ZA',
        );

        if ($coords) {
            $data['lat'] = $coords->lat;
            $data['lng'] = $coords->lng;
        }

        return $data;
    }
}
