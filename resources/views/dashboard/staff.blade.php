@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Kelola Akun Staf</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Manajemen Hak Akses (P1.1)</p>
        <h1 class="text-xl font-extrabold text-gray-900">Kelola Akun Staf Gudang</h1>
    </div>
    <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-3 py-1.5 rounded-lg border border-gray-200">
        Total Staf Aktif: {{ $staffs->count() }} Orang
    </span>
</div>

@if (session('success'))
    <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs">
        <ul class="list-disc pl-4 space-y-1 font-medium">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Tambah Akun Staf Baru (1 Kolom) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 h-fit">
        <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-gray-100">
            <div class="w-9 h-9 rounded-xl bg-gray-900 text-white flex items-center justify-center">
                <i class="fa-solid fa-user-plus text-xs"></i>
            </div>
            <div>
                <h2 class="text-sm font-extrabold text-gray-900">Tambah Akun Staf</h2>
                <p class="text-[11px] text-gray-400">Akses Kasir POS & Operasional Gudang</p>
            </div>
        </div>

        <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap Staf</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Email Login</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="staf@digitalstock.com" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="phone_number" value="{{ old('phone_number') }}" placeholder="6281234567890"
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Password Awal</label>
                <input type="password" name="password" placeholder="Minimal 6 karakter" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <button type="submit"
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2.5 rounded-xl transition shadow-sm">
                Simpan Akun Staf
            </button>
        </form>
    </div>

    {{-- Tabel Daftar Akun Staf (2 Kolom) --}}
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
            <h2 class="text-sm font-extrabold text-gray-900">Daftar Operator Staf Gudang</h2>
            <p class="text-xs text-gray-400">Akun berikut hanya memiliki hak akses Kasir POS, Lokasi Gudang, Mutasi Stok, dan Damage Log.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/40">
                        <th class="text-left px-5 py-3">Nama & Email</th>
                        <th class="text-left px-5 py-3">Kontak</th>
                        <th class="text-left px-5 py-3">Reset Password</th>
                        <th class="text-center px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($staffs as $st)
                    <tr class="hover:bg-gray-50/60 transition align-middle">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-gray-800 text-xs">{{ $st->name }}</p>
                            <p class="text-[11px] text-gray-500">{{ $st->email }}</p>
                        </td>

                        <td class="px-5 py-3.5 text-xs text-gray-600">
                            {{ $st->phone_number ?: '-' }}
                        </td>

                        <td class="px-5 py-3.5">
                            <form action="{{ route('admin.staff.reset-password', $st->id) }}" method="POST" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <input type="password" name="new_password" placeholder="Password baru" required
                                    class="w-28 px-2.5 py-1.5 text-[11px] bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:bg-white">
                                <button type="submit"
                                    class="text-[11px] font-bold text-blue-600 bg-blue-50 hover:bg-blue-100 border border-blue-100 px-2.5 py-1.5 rounded-lg transition">
                                    Simpan
                                </button>
                            </form>
                        </td>

                        <td class="px-5 py-3.5 text-center">
                            <form action="{{ route('admin.staff.destroy', $st->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus akun staf {{ $st->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-100 px-2.5 py-1.5 rounded-lg transition">
                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-xs text-gray-400">
                            Belum ada akun staf gudang yang terdaftar.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
