<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Charger;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function index()
    {
        $locations = Location::with('chargers')->latest()->get();
        return view('admin.stations.index', compact('locations'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateStationData($request);

        Location::create($validated);

        return redirect()->back()->with('success', 'Stasiun SPKLU berhasil ditambahkan!');
    }

    public function edit($id_location)
    {
        $station = Location::findOrFail($id_location);
        return view('admin.stations.edit', compact('station'));
    }

    public function update(Request $request, $id_location)
    {
        $location = Location::findOrFail($id_location);

        $validated = $this->validateStationData($request);

        $location->update($validated);

        return redirect()->route('operator.stations.index')->with('success', 'Data stasiun berhasil diperbarui!');
    }

    /**
     * Validasi payload tambah/ubah stasiun termasuk batas koordinat geografis
     * agar tidak memicu numeric overflow di kolom DECIMAL(10,7).
     */
    private function validateStationData(Request $request): array
    {
        $validated = $request->validate([
            'nama_lokasi'     => ['required', 'string', 'max:255'],
            'alamat'          => ['required', 'string'],
            'latitude'        => ['required', 'numeric', 'between:-90,90'],
            'longitude'       => ['required', 'numeric', 'between:-180,180'],
            'jam_operasional' => ['required', 'string', 'max:255'],
            'fasilitas'       => ['nullable', 'string'],
            'status'          => ['required', 'in:aktif,tutup_sementara,penuh,perawatan'],
            'foto'            => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'latitude.between'  => 'Latitude harus berada di antara -90 sampai 90 (contoh: -7.7828).',
            'longitude.between' => 'Longitude harus berada di antara -180 sampai 180 (contoh: 110.3671).',
            'latitude.numeric'  => 'Latitude harus berupa angka koordinat yang valid.',
            'longitude.numeric' => 'Longitude harus berupa angka koordinat yang valid.',
        ]);

        $validated['latitude'] = round((float) $validated['latitude'], 7);
        $validated['longitude'] = round((float) $validated['longitude'], 7);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('stations', 'public');
        }

        return $validated;
    }


    public function destroy($id_location)
    {
        Location::findOrFail($id_location)->delete();
        return redirect()->back()->with('success', 'Stasiun berhasil dihapus!');
    }

    public function storeCharger(Request $request, $id_location)
    {
        $validated = $request->validate([
            'device_number'  => ['required', 'string', 'max:255', 'unique:chargers,device_number'],
            'connector_type' => ['required', 'string', 'max:255'],
            'max_power_kw'   => ['required', 'numeric', 'min:1', 'max:999999.99'],
            'price_per_kwh'  => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'is_online'      => ['required', 'boolean'],
            'status'         => ['required', 'in:tersedia,digunakan,rusak'],
        ], [
            'max_power_kw.max'  => 'Daya maksimum charger maksimal 999.999,99 kW.',
            'price_per_kwh.max' => 'Tarif per kWh maksimal Rp 99.999.999,99.',
        ]);

        Charger::create([
            'id_location'    => $id_location,
            'device_number'  => $validated['device_number'],
            'connector_type' => $validated['connector_type'],
            'max_power_kw'   => $validated['max_power_kw'],
            'price_per_kwh'  => $validated['price_per_kwh'],
            'is_online'      => $validated['is_online'],
            'status'         => $validated['status'],
        ]);

        return redirect()->back()->with('success', 'Perangkat charger berhasil ditambahkan!');
    }

    public function updateChargerTariff(Request $request, int $id_charger)
    {
        $validated = $request->validate([
            'price_per_kwh' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
        ]);

        $charger = Charger::findOrFail($id_charger);
        $charger->update(['price_per_kwh' => $validated['price_per_kwh']]);

        return redirect()
            ->route('operator.stations.index')
            ->with('success', "Tarif charger {$charger->device_number} berhasil diperbarui.");
    }

    public function destroyCharger(int $id_charger)
    {
        Charger::findOrFail($id_charger)->delete();
        return redirect()->back()->with('success', 'Charger berhasil dihapus!');
    }
}