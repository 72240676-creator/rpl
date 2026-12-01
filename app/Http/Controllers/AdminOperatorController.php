<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminOperatorController extends Controller
{
    public function index()
    {
        $operators = User::where('peran', 'operator')
            ->with('assignedLocations')
            ->latest('id_user')
            ->get();

        $allLocations = Location::orderBy('nama_lokasi')->get();

        $stats = [
            'total' => $operators->count(),
            'active' => $operators->where('status_akun', 'aktif')->count(),
            'inactive' => $operators->where('status_akun', 'nonaktif')->count(),
            'assigned_locations' => Location::whereNotNull('operator_id')->count(),
        ];

        return view('admin.operators.index', compact('operators', 'allLocations', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'assigned_locations' => ['nullable', 'array'],
            'assigned_locations.*' => ['integer', 'exists:locations,id_location'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            $operator = User::create([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'nomor_telepon' => $validated['nomor_telepon'],
                'password' => Hash::make($validated['password']),
                'peran' => 'operator',
                'status_akun' => 'aktif',
            ]);

            if (!empty($validated['assigned_locations'])) {
                Location::whereIn('id_location', $validated['assigned_locations'])
                    ->update(['operator_id' => $operator->id_user]);
            }
        });

        return redirect()->route('admin.operators.index')
            ->with('success', 'Akun operator baru berhasil didaftarkan dan ditugaskan.')
            ->with('created_credentials', [
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'action' => 'dibuat',
            ]);
    }

    public function update(Request $request, int $id_user)
    {
        $operator = User::where('peran', 'operator')->findOrFail($id_user);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($operator->id_user, 'id_user')],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'status_akun' => ['required', 'in:aktif,nonaktif'],
            'assigned_locations' => ['nullable', 'array'],
            'assigned_locations.*' => ['integer', 'exists:locations,id_location'],
        ]);

        DB::transaction(function () use ($operator, $validated) {
            $operator->update([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'nomor_telepon' => $validated['nomor_telepon'],
                'status_akun' => $validated['status_akun'],
            ]);

            // Lepaskan penugasan lama
            Location::where('operator_id', $operator->id_user)->update(['operator_id' => null]);

            // Tetapkan penugasan baru
            if (!empty($validated['assigned_locations'])) {
                Location::whereIn('id_location', $validated['assigned_locations'])
                    ->update(['operator_id' => $operator->id_user]);
            }
        });

        return redirect()->route('admin.operators.index')
            ->with('success', "Data operator {$operator->nama} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, int $id_user)
    {
        $operator = User::where('peran', 'operator')->findOrFail($id_user);

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ], [
            'new_password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
        ]);

        $operator->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return redirect()->route('admin.operators.index')
            ->with('success', "Kata sandi operator {$operator->nama} berhasil direset.")
            ->with('created_credentials', [
                'nama' => $operator->nama,
                'email' => $operator->email,
                'password' => $validated['new_password'],
                'action' => 'direset',
            ]);
    }

    public function destroy(int $id_user)
    {
        $operator = User::where('peran', 'operator')->findOrFail($id_user);

        DB::transaction(function () use ($operator) {
            // Lepaskan relasi lokasi
            Location::where('operator_id', $operator->id_user)->update(['operator_id' => null]);
            $operator->delete();
        });

        return redirect()->route('admin.operators.index')
            ->with('success', "Akun operator {$operator->nama} berhasil dihapus.");
    }
}
