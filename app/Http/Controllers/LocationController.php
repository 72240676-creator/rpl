<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Location;

class LocationController extends Controller
{
    // Menampilkan daftar lokasi di sisi pengemudi / pencarian (FR-02)
    public function index(Request $request)
    {
        $query = Location::with('chargers');

        // Fitur Filter berdasarkan status atau pencarian nama / alamat
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lokasi', 'like', '%' . $search . '%')
                  ->orWhere('alamat', 'like', '%' . $search . '%');
            });
        }

        // Filter tipe konektor (CCS2, Type 2, CHAdeMO)
        if ($request->filled('connector_type') && $request->connector_type !== 'all') {
            $connector = $request->connector_type;
            $query->whereHas('chargers', function ($q) use ($connector) {
                $q->where('connector_type', 'like', '%' . $connector . '%');
            });
        }

        // Filter status ketersediaan (hanya SPKLU dengan charger tersedia dan online)
        if ($request->boolean('available_only') || $request->input('availability') === 'available') {
            $query->whereHas('chargers', function ($q) {
                $q->where('status', 'tersedia')
                  ->where('is_online', true);
            });
        }

        // Filter daya minimum (misal: fast charging >= 50 kW)
        if ($request->filled('min_power') && $request->min_power !== 'all') {
            $minPower = (float) $request->min_power;
            $query->whereHas('chargers', function ($q) use ($minPower) {
                $q->where('max_power_kw', '>=', $minPower);
            });
        }

        $locations = $query->get();

        // Pengurutan jarak jika GPS lat & lng dikirimkan pengguna (Formula Haversine)
        if ($request->filled('lat') && $request->filled('lng')) {
            $userLat = (float) $request->lat;
            $userLng = (float) $request->lng;

            $locations = $locations->sortBy(function ($loc) use ($userLat, $userLng) {
                $earthRadius = 6371; // km
                $dLat = deg2rad((float) $loc->latitude - $userLat);
                $dLon = deg2rad((float) $loc->longitude - $userLng);
                $a = sin($dLat / 2) * sin($dLat / 2) +
                     cos(deg2rad($userLat)) * cos(deg2rad((float) $loc->latitude)) *
                     sin($dLon / 2) * sin($dLon / 2);
                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                return $earthRadius * $c;
            })->values();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'count' => $locations->count(),
                'data' => $locations,
            ]);
        }

        return view('locations.index', compact('locations'));
    }

    // Menampilkan panel khusus operator untuk mengelola lokasi (FR-03)
    public function operatorIndex()
    {
        $locations = Location::all();
        return view('operator.locations', compact('locations'));
    }

    // Menyimpan data lokasi baru oleh operator
    public function store(Request $request)
    {
        $data = $this->validateLocationData($request);

        Location::create($data);

        return redirect()->back()->with('success', 'Stasiun SPKLU berhasil ditambahkan!');
    }

    // Mengubah status atau data lokasi
    public function update(Request $request, $id)
    {
        $location = Location::findOrFail($id);

        $data = $this->validateLocationData($request);

        $location->update($data);

        return back()->with('success', 'Data lokasi SPKLU berhasil diperbarui!');
    }

    /**
     * Validasi payload lokasi operator dengan batas koordinat geografis.
     */
    private function validateLocationData(Request $request): array
    {
        $validated = $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'jam_operasional' => ['required', 'string', 'max:255'],
            'fasilitas' => ['nullable', 'string'],
            'status' => ['required', 'in:aktif,tutup_sementara,penuh,perawatan'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'latitude.between' => 'Latitude harus berada di antara -90 sampai 90 (contoh: -7.7828).',
            'longitude.between' => 'Longitude harus berada di antara -180 sampai 180 (contoh: 110.3671).',
            'latitude.numeric' => 'Latitude harus berupa angka koordinat yang valid.',
            'longitude.numeric' => 'Longitude harus berupa angka koordinat yang valid.',
        ]);

        $validated['latitude'] = round((float) $validated['latitude'], 7);
        $validated['longitude'] = round((float) $validated['longitude'], 7);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('stations', 'public');
        }

        return $validated;
    }
}