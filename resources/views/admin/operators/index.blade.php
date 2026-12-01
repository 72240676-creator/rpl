@extends('layouts.app')

@section('title', 'Manajemen Operator SPKLU')

@section('content')
<style>
    .op-password-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
    }
    .op-password-wrapper input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 44px 10px 12px !important;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
    }
    .op-toggle-eye {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        padding: 4px;
        cursor: pointer;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: color 0.2s ease;
    }
    .op-toggle-eye:hover {
        color: #059669;
    }
    .op-gen-btn {
        background: #f0fdf4;
        color: #047857;
        border: 1px solid #bbf7d0;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .op-gen-btn:hover {
        background: #dcfce7;
    }
</style>

<div style="max-width: 1280px; width: 100%; margin: 0 auto; padding: 20px 16px 40px;">

    <!-- Flash Alert -->
    @if(session('success'))
        <div style="background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-weight: 500;">
            ✓ {{ session('success') }}
        </div>
    @endif

    <!-- Kartu Kredensial Sementara (Tampil Sekali Setelah Buat / Reset Sandi - Aman sesuai NFR-01) -->
    @if(session('created_credentials'))
        @php $cred = session('created_credentials'); @endphp
        <div id="credentialBox" style="background: #fffbeb; border: 1px solid #fcd34d; border-left: 5px solid #d97706; border-radius: 12px; padding: 18px 20px; margin-bottom: 20px; box-shadow: 0 4px 14px rgba(217, 119, 6, 0.08);">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <div style="font-weight: 700; color: #92400e; font-size: 15px; margin-bottom: 4px;">
                        🔑 Kredensial Login Operator ({{ $cred['action'] === 'dibuat' ? 'Akun Baru' : 'Reset Kata Sandi' }})
                    </div>
                    <p style="margin: 0 0 12px 0; font-size: 12px; color: #b45309;">
                        Demi keamanan (enkripsi Bcrypt), kata sandi tidak disimpan dalam teks biasa dan <strong>hanya tampil satu kali ini</strong>. Silakan salin dan kirimkan ke petugas.
                    </p>
                </div>
                <button type="button" id="btnCopyCredential" onclick="copyOperatorCredentials()" style="background: #d97706; color: #ffffff; border: none; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                    📋 Salin Email &amp; Sandi
                </button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; background: #ffffff; border: 1px solid #fde68a; border-radius: 10px; padding: 12px 16px;">
                <div>
                    <div style="font-size: 11px; color: #64748b; font-weight: 600;">Nama Petugas</div>
                    <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-top: 2px;">{{ $cred['nama'] }}</div>
                </div>
                <div>
                    <div style="font-size: 11px; color: #64748b; font-weight: 600;">Email Login</div>
                    <div id="credEmail" style="font-size: 13px; font-weight: 700; color: #0f172a; font-family: monospace; margin-top: 2px;">{{ $cred['email'] }}</div>
                </div>
                <div>
                    <div style="font-size: 11px; color: #64748b; font-weight: 600;">Kata Sandi Sementara</div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-top: 2px;">
                        <span id="credPasswordText" data-password="{{ $cred['password'] }}" data-visible="true" style="font-size: 14px; font-weight: 700; color: #047857; font-family: monospace;">{{ $cred['password'] }}</span>
                        <button type="button" onclick="toggleFlashPassword()" title="Sembunyikan / Lihat sandi" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 2px 6px; cursor: pointer; font-size: 12px; color: #334155;">👁️</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;">
            <strong>⚠️ Perhatian:</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Action -->
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">👥 Manajemen Operator SPKLU</h1>
            <p style="font-size: 14px; color: #64748b; margin: 0;">Kelola akun petugas operasional dan penugasan stasiun pengisian daya (FR-09).</p>
        </div>
        <div>
            <button type="button" onclick="openAddModal()" style="background: #059669; color: #ffffff; border: none; padding: 11px 20px; border-radius: 10px; font-weight: 600; font-size: 14px; cursor: pointer; box-shadow: 0 4px 12px rgba(5,150,105,0.25);">
                + Tambah Operator Baru
            </button>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">Total Akun Operator</span>
            <h3 style="font-size: 24px; font-weight: 700; color: #0f172a; margin: 8px 0 0 0;">{{ $stats['total'] }} Petugas</h3>
        </div>
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">Operator Aktif</span>
            <h3 style="font-size: 24px; font-weight: 700; color: #059669; margin: 8px 0 0 0;">{{ $stats['active'] }} Aktif</h3>
        </div>
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">SPKLU Tertugaskan</span>
            <h3 style="font-size: 24px; font-weight: 700; color: #2563eb; margin: 8px 0 0 0;">{{ $stats['assigned_locations'] }} Lokasi</h3>
        </div>
    </div>

    <!-- Tabel Daftar Operator -->
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow-x: auto; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; font-weight: 600;">
                    <th style="padding: 14px 18px;">ID / Nama Petugas</th>
                    <th style="padding: 14px 18px;">Kontak (Email &amp; No. HP)</th>
                    <th style="padding: 14px 18px;">Kata Sandi</th>
                    <th style="padding: 14px 18px;">Wilayah Penugasan SPKLU</th>
                    <th style="padding: 14px 18px;">Status Akun</th>
                    <th style="padding: 14px 18px; text-align: right;">Aksi Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($operators as $op)
                <tr style="border-bottom: 1px solid #f1f5f9; color: #334155;">
                    <td style="padding: 14px 18px;">
                        <div style="font-weight: 700; color: #0f172a; font-size: 14px;">{{ $op->nama }}</div>
                        <span style="font-size: 11px; color: #64748b; font-family: monospace;">ID: #OP-{{ str_pad($op->id_user, 4, '0', STR_PAD_LEFT) }}</span>
                    </td>
                    <td style="padding: 14px 18px;">
                        <div>{{ $op->email }}</div>
                        <div style="font-size: 12px; color: #64748b;">📞 {{ $op->nomor_telepon ?? '-' }}</div>
                    </td>
                    <td style="padding: 14px 18px;">
                        <span title="Kata sandi dienkripsi satu arah (Bcrypt) demi keamanan. Gunakan tombol Reset Sandi untuk membuat kata sandi baru." style="display: inline-flex; align-items: center; gap: 5px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 999px;">
                            🔒 Terenkripsi
                        </span>
                    </td>
                    <td style="padding: 14px 18px;">
                        @if($op->assignedLocations->count() > 0)
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                @foreach($op->assignedLocations as $loc)
                                    <span style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size: 11px; padding: 3px 8px; border-radius: 6px; font-weight: 600;">
                                        ⚡ {{ $loc->nama_lokasi }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <span style="color: #94a3b8; font-style: italic;">Belum ditugaskan</span>
                        @endif
                    </td>
                    <td style="padding: 14px 18px;">
                        @if($op->status_akun === 'aktif')
                            <span style="background: #d1fae5; color: #065f46; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px;">
                                AKTIF
                            </span>
                        @else
                            <span style="background: #fee2e2; color: #991b1b; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px;">
                                NONAKTIF
                            </span>
                        @endif
                    </td>
                    <td style="padding: 14px 18px; text-align: right;">
                        <div style="display: inline-flex; gap: 8px;">
                            <button type="button" onclick="openEditModal({{ json_encode($op) }}, {{ json_encode($op->assignedLocations->pluck('id_location')) }})" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                Edit
                            </button>
                            <button type="button" onclick="openResetModal({{ $op->id_user }}, '{{ addslashes($op->nama) }}')" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                Reset Sandi
                            </button>
                            <form action="{{ route('admin.operators.destroy', $op->id_user) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun operator {{ addslashes($op->nama) }}?');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 30px; text-align: center; color: #64748b;">
                        Belum ada data operator terdaftar. Klik tombol <strong>+ Tambah Operator Baru</strong> untuk menambahkan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

<!-- Modal Tambah Operator -->
<div id="modalAddOperator" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 520px; border-radius: 16px; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <h3 style="margin: 0 0 16px 0; font-size: 18px; font-weight: 700; color: #0f172a;">Tambah Akun Operator Baru</h3>
        <form id="formAddOperator" action="{{ route('admin.operators.store') }}" method="POST" autocomplete="off">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Nama Lengkap</label>
                <input type="text" name="nama" required autocomplete="off" placeholder="Contoh: Budi Santoso" style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Alamat Email</label>
                <input type="email" name="email" required autocomplete="new-email" placeholder="operator@spklu.com" style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Nomor Telepon / WhatsApp</label>
                <input type="text" name="nomor_telepon" required autocomplete="off" placeholder="081234567890" style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <label for="add_password" style="font-size: 12px; font-weight: 600; color: #475569;">Kata Sandi (Password)</label>
                    <button type="button" class="op-gen-btn" onclick="generatePasswordFor('add_password', 'toggleAddPassword')">🎲 Buat Sandi Otomatis</button>
                </div>
                <div class="op-password-wrapper">
                    <input type="password" id="add_password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <button type="button" id="toggleAddPassword" class="op-toggle-eye" onclick="toggleOpPassword('add_password', this)" aria-label="Tampilkan atau sembunyikan kata sandi" title="Lihat kata sandi">
                        <span class="eye-open">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </span>
                        <span class="eye-closed" style="display: none;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </span>
                    </button>
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Tugaskan ke Lokasi SPKLU (Bisa pilih lebih dari satu)</label>
                <select name="assigned_locations[]" multiple size="4" style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
                    @foreach($allLocations as $loc)
                        <option value="{{ $loc->id_location }}">{{ $loc->nama_lokasi }} ({{ $loc->alamat }})</option>
                    @endforeach
                </select>
                <small style="color: #64748b; font-size: 11px;">Tahan tombol Ctrl (Windows) untuk memilih beberapa stasiun.</small>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="document.getElementById('modalAddOperator').style.display = 'none'" style="background: #f1f5f9; color: #475569; border: none; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                <button type="submit" style="background: #059669; color: #ffffff; border: none; padding: 10px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Simpan Operator</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Operator -->
<div id="modalEditOperator" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 520px; border-radius: 16px; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <h3 style="margin: 0 0 16px 0; font-size: 18px; font-weight: 700; color: #0f172a;">Perbarui Data Operator</h3>
        <form id="formEditOperator" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Nama Lengkap</label>
                <input type="text" id="edit_nama" name="nama" required style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Alamat Email</label>
                <input type="email" id="edit_email" name="email" required style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Nomor Telepon</label>
                <input type="text" id="edit_nomor_telepon" name="nomor_telepon" required style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Status Akun</label>
                <select id="edit_status_akun" name="status_akun" style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Wilayah Penugasan SPKLU</label>
                <select id="edit_assigned_locations" name="assigned_locations[]" multiple size="4" style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
                    @foreach($allLocations as $loc)
                        <option value="{{ $loc->id_location }}">{{ $loc->nama_lokasi }} ({{ $loc->alamat }})</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="document.getElementById('modalEditOperator').style.display = 'none'" style="background: #f1f5f9; color: #475569; border: none; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="modalResetPassword" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 440px; border-radius: 16px; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <h3 style="margin: 0 0 8px 0; font-size: 18px; font-weight: 700; color: #0f172a;">Reset Kata Sandi</h3>
        <p id="reset_operator_name" style="color: #64748b; font-size: 13px; margin: 0 0 16px 0;"></p>
        <form id="formResetPassword" method="POST" autocomplete="off">
            @csrf
            <div style="margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <label for="reset_new_password" style="font-size: 12px; font-weight: 600; color: #475569;">Kata Sandi Baru</label>
                    <button type="button" class="op-gen-btn" onclick="generatePasswordFor('reset_new_password', 'toggleResetPassword')">🎲 Buat Sandi Otomatis</button>
                </div>
                <div class="op-password-wrapper">
                    <input type="password" id="reset_new_password" name="new_password" required minlength="8" autocomplete="new-password" placeholder="Masukkan minimal 8 karakter">
                    <button type="button" id="toggleResetPassword" class="op-toggle-eye" onclick="toggleOpPassword('reset_new_password', this)" aria-label="Tampilkan atau sembunyikan kata sandi baru" title="Lihat kata sandi">
                        <span class="eye-open">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </span>
                        <span class="eye-closed" style="display: none;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </span>
                    </button>
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="document.getElementById('modalResetPassword').style.display = 'none'" style="background: #f1f5f9; color: #475569; border: none; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                <button type="submit" style="background: #d97706; color: #ffffff; border: none; padding: 10px 20px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Reset Sandi</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleOpPassword(inputId, btnEl) {
        const input = document.getElementById(inputId);
        if (!input || !btnEl) return;

        const isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');

        const eyeOpen = btnEl.querySelector('.eye-open');
        const eyeClosed = btnEl.querySelector('.eye-closed');
        if (eyeOpen && eyeClosed) {
            eyeOpen.style.display = isPassword ? 'none' : 'inline-flex';
            eyeClosed.style.display = isPassword ? 'inline-flex' : 'none';
        }
        btnEl.setAttribute('title', isPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
    }

    function generatePasswordFor(inputId, toggleBtnId) {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$';
        let pwd = 'Op';
        for (let i = 0; i < 8; i++) {
            pwd += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        const input = document.getElementById(inputId);
        const btn = document.getElementById(toggleBtnId);
        if (input) {
            input.value = pwd;
            if (input.getAttribute('type') === 'password' && btn) {
                toggleOpPassword(inputId, btn);
            }
        }
    }

    function openAddModal() {
        const form = document.getElementById('formAddOperator');
        if (form) form.reset();
        const pwdInput = document.getElementById('add_password');
        const toggleBtn = document.getElementById('toggleAddPassword');
        if (pwdInput && pwdInput.getAttribute('type') === 'text' && toggleBtn) {
            toggleOpPassword('add_password', toggleBtn);
        }
        document.getElementById('modalAddOperator').style.display = 'flex';
    }

    function openEditModal(operator, assignedLocIds) {
        document.getElementById('formEditOperator').action = '/admin/operators/' + operator.id_user;
        document.getElementById('edit_nama').value = operator.nama;
        document.getElementById('edit_email').value = operator.email;
        document.getElementById('edit_nomor_telepon').value = operator.nomor_telepon || '';
        document.getElementById('edit_status_akun').value = operator.status_akun || 'aktif';

        const selectLoc = document.getElementById('edit_assigned_locations');
        for (let i = 0; i < selectLoc.options.length; i++) {
            selectLoc.options[i].selected = assignedLocIds.includes(parseInt(selectLoc.options[i].value));
        }

        document.getElementById('modalEditOperator').style.display = 'flex';
    }

    function openResetModal(idUser, nama) {
        const form = document.getElementById('formResetPassword');
        if (form) form.reset();
        const pwdInput = document.getElementById('reset_new_password');
        const toggleBtn = document.getElementById('toggleResetPassword');
        if (pwdInput && pwdInput.getAttribute('type') === 'text' && toggleBtn) {
            toggleOpPassword('reset_new_password', toggleBtn);
        }
        document.getElementById('formResetPassword').action = '/admin/operators/' + idUser + '/reset-password';
        document.getElementById('reset_operator_name').innerText = 'Mengubah kata sandi untuk operator: ' + nama;
        document.getElementById('modalResetPassword').style.display = 'flex';
    }

    function toggleFlashPassword() {
        const span = document.getElementById('credPasswordText');
        if (!span) return;
        const isVisible = span.getAttribute('data-visible') === 'true';
        if (isVisible) {
            span.textContent = '••••••••••';
            span.setAttribute('data-visible', 'false');
        } else {
            span.textContent = span.getAttribute('data-password');
            span.setAttribute('data-visible', 'true');
        }
    }

    function copyOperatorCredentials() {
        const emailEl = document.getElementById('credEmail');
        const passEl = document.getElementById('credPasswordText');
        const btn = document.getElementById('btnCopyCredential');
        if (!emailEl || !passEl) return;

        const text = `Akun Operator EV Charge:\nEmail: ${emailEl.textContent.trim()}\nKata Sandi: ${passEl.getAttribute('data-password')}\nLogin di: ${window.location.origin}/login`;
        navigator.clipboard.writeText(text).then(() => {
            if (btn) {
                const orig = btn.innerText;
                btn.innerText = '✓ Tersalin!';
                setTimeout(() => { btn.innerText = orig; }, 2000);
            }
        });
    }
</script>
@endsection
