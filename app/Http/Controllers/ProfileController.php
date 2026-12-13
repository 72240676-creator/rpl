<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        // Memanggil relasi vehicles yang sudah kita atur di Model User
        $vehicles = $user->vehicles; 
        
        return view('profile.index', compact('user', 'vehicles'));
    }

    public function storeVehicle(Request $request)
    {
        $validated = $this->validateVehicleData($request);

        Vehicle::create([
            'id_user' => Auth::user()->id_user,
            'merek' => $validated['merek'],
            'model' => $validated['model'],
            'nomor_polisi' => $validated['nomor_polisi'],
            'tipe_konektor' => $validated['tipe_konektor'],
            'battery_capacity_kwh' => !empty($validated['battery_capacity_kwh']) ? (float) $validated['battery_capacity_kwh'] : 50.0,
            'current_battery_soc' => 25,
        ]);

        return back()->with('success', 'Kendaraan listrik berhasil didaftarkan!');
    }

    public function updateVehicle(Request $request, Vehicle $vehicle)
    {
        $userId = Auth::user()->id_user ?? Auth::id();
        if ($vehicle->id_user != $userId) {
            abort(403, 'Anda tidak memiliki hak untuk memperbarui kendaraan ini.');
        }

        $validated = $this->validateVehicleData($request);

        $vehicle->update([
            'merek' => $validated['merek'],
            'model' => $validated['model'],
            'nomor_polisi' => $validated['nomor_polisi'],
            'tipe_konektor' => $validated['tipe_konektor'],
            'battery_capacity_kwh' => !empty($validated['battery_capacity_kwh']) ? (float) $validated['battery_capacity_kwh'] : 50.0,
        ]);

        return back()->with('success', 'Data kendaraan ' . $vehicle->nomor_polisi . ' berhasil diperbarui!');
    }

    /**
     * Validasi dan normalisasi data kendaraan termasuk format resmi nomor polisi (TNKB Indonesia).
     */
    private function validateVehicleData(Request $request): array
    {
        $normalizedPlate = preg_replace('/\s+/', ' ', trim(strtoupper((string) $request->input('nomor_polisi'))));
        $request->merge(['nomor_polisi' => $normalizedPlate]);

        return $request->validate([
            'merek' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'nomor_polisi' => [
                'required',
                'string',
                'max:15',
                'regex:/^[A-Z]{1,2} [0-9]{1,4}(?: [A-Z]{1,3})?$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (preg_match('/^([A-Z]{1,2}) ([0-9]{1,4})(?: ([A-Z]{1,3}))?$/', (string) $value, $matches)) {
                        if ((int) $matches[2] <= 0) {
                            $fail('Angka pada nomor polisi tidak boleh bernilai nol (contoh benar: AB 1234 CD).');
                        }
                    }
                },
            ],
            'tipe_konektor' => ['required', 'string'],
            'battery_capacity_kwh' => ['nullable', 'numeric', 'min:5', 'max:250'],
        ], [
            'nomor_polisi.required' => 'Nomor polisi kendaraan wajib diisi.',
            'nomor_polisi.regex' => 'Format nomor polisi harus sesuai aturan TNKB: 1–2 huruf kode wilayah, spasi, 1–4 angka, lalu opsional spasi & 1–3 huruf seri (contoh: AB 1234 CD atau B 1 EV).',
            'battery_capacity_kwh.min' => 'Kapasitas baterai minimal 5 kWh.',
            'battery_capacity_kwh.max' => 'Kapasitas baterai maksimal 250 kWh.',
        ]);
    }

    public function selectVehicle(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|integer',
        ]);

        $vehicle = Auth::user()->vehicles()
            ->where('id_vehicle', $validated['vehicle_id'])
            ->firstOrFail();

        $request->session()->put('selected_vehicle_id', $vehicle->id_vehicle);

        return redirect()->route('dashboard')->with(
            'success',
            'Kendaraan aktif diubah ke ' . $vehicle->merek . ' ' . $vehicle->model . '.'
        );
    }

    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $phoneSpec = User::phoneValidationSpec();

        $request->merge([
            'nomor_telepon' => User::normalizePhoneNumber($request->input('nomor_telepon')),
        ]);

        $request->validate([
            'nama' => 'required|string|max:255',
            'nomor_telepon' => $phoneSpec['rules'],
            'password' => 'nullable|string|min:8|confirmed',
        ], $phoneSpec['messages']);

        $data = [
            'nama' => $request->nama,
            'nomor_telepon' => $request->nomor_telepon,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', 'Informasi profil berhasil diperbarui!');
    }

    /**
     * Hapus data kendaraan milik pengguna.
     */
    public function destroyVehicle(Vehicle $vehicle)
    {
        $userId = Auth::user()->id_user ?? Auth::id();
        if ($vehicle->id_user != $userId) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus kendaraan ini.');
        }

        $vehicleName = $vehicle->merek . ' ' . $vehicle->model . ' (' . $vehicle->nomor_polisi . ')';
        $vehicleId = $vehicle->id_vehicle;
        $vehicle->delete();

        // Jika kendaraan yang dihapus adalah kendaraan aktif di session, reset ke kendaraan pertama atau null
        if (session('selected_vehicle_id') == $vehicleId) {
            $nextVehicle = Auth::user()->vehicles()->first();
            if ($nextVehicle) {
                session(['selected_vehicle_id' => $nextVehicle->id_vehicle]);
            } else {
                session()->forget('selected_vehicle_id');
            }
        }

        return back()->with('success', "Kendaraan {$vehicleName} berhasil dihapus.");
    }

    /**
     * Simulasi berkendara: mengurangi daya baterai mobil ke 20% (untuk kebutuhan demo / pengujian).
     */
    public function discharge(Vehicle $vehicle)
    {
        $userId = Auth::user()->id_user ?? Auth::id();
        if ($vehicle->id_user != $userId) {
            abort(403);
        }

        $vehicle->update(['current_battery_soc' => 20]);

        return back()->with('success', 'Simulasi berkendara berhasil! Baterai mobil kini tersisa 20% (siap untuk pengisian ulang).');
    }
}