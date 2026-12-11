@extends('layouts.panel')

@section('title', 'Super Admin Pusat — OjekKu')
@section('role_badge', 'Super Admin Pusat')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Total GMV (Selesai)</span>
            <p class="text-2xl font-extrabold text-[#101820] mt-1">Rp {{ number_format($gmv, 0, ',', '.') }}</p>
            <span class="text-[11px] font-bold text-[#00AA13]">3 Layanan Utama</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Pendapatan Bersih (Komisi)</span>
            <p class="text-2xl font-extrabold text-[#00AA13] mt-1">Rp {{ number_format($commission, 0, ',', '.') }}</p>
            <span class="text-[11px] font-bold text-slate-500">Potongan platform</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Total Pengguna</span>
            <p class="text-2xl font-extrabold text-[#101820] mt-1">{{ $totalUsers }}</p>
            <span class="text-[11px] font-bold text-[#00AED6]">Customer & Mitra Driver</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Admin Wilayah Aktif</span>
            <p class="text-2xl font-extrabold text-[#101820] mt-1">{{ $activeAdmins }}</p>
            <span class="text-[11px] font-bold text-slate-500">Seluruh Indonesia</span>
        </div>
    </div>

    {{-- Performa Pendapatan per 3 Layanan Utama --}}
    <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
        <h2 class="text-base font-extrabold text-[#101820] mb-1">Performa Pendapatan per Layanan Utama</h2>
        <p class="text-xs text-slate-500 mb-4">Distribusi transaksi & komisi dari 3 pilar layanan OjekKu</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($services as $svc)
                @php
                    $st = $serviceStats[$svc->service_type] ?? ['gmv' => 0, 'pct' => 0];
                    $barColor = $svc->service_type === 'motor' ? 'bg-[#00AA13]' : ($svc->service_type === 'mobil' ? 'bg-[#00AED6]' : 'bg-[#F06400]');
                @endphp
                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-extrabold text-[#101820]">{{ $svc->label }}</span>
                        <span class="text-xs font-extrabold text-[#00AA13]">{{ $st['pct'] }}%</span>
                    </div>
                    <div class="w-full h-3 bg-slate-200 rounded-full overflow-hidden mb-2">
                        <div class="h-full {{ $barColor }} rounded-full" style="width: {{ max(8, $st['pct']) }}%"></div>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">GMV: Rp {{ number_format($st['gmv'], 0, ',', '.') }}</span>
                        <span class="font-bold text-[#101820]">Komisi: {{ $svc->commission_percent }}%</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Bottom Grid: Global Commission & RBAC Admin Management --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Komisi Platform Global --}}
        <div class="xl:col-span-5 bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
            <h2 class="text-base font-extrabold text-[#101820] mb-1">Komisi Platform per Layanan</h2>
            <p class="text-xs text-slate-500 mb-4">Atur persentase potongan komisi aplikasi dari setiap order</p>

            <form method="POST" action="{{ route('superadmin.commissions.update') }}" class="space-y-3">
                @csrf
                @foreach ($services as $svc)
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-extrabold text-[#101820]">{{ $svc->label }}</p>
                            <p class="text-[11px] text-slate-400">Potongan aplikasi per transaksi</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <input type="number" name="{{ $svc->service_type }}" value="{{ $svc->commission_percent }}" min="5" max="40"
                                   class="w-16 text-center font-extrabold text-sm bg-white border border-slate-300 rounded-xl py-1.5">
                            <span class="text-xs font-bold text-slate-500">%</span>
                        </div>
                    </div>
                @endforeach
                <button type="submit" class="w-full py-3 rounded-2xl bg-[#00AA13] hover:bg-[#00880F] text-white font-extrabold text-xs shadow-md transition">
                    Simpan Pengaturan Komisi
                </button>
            </form>
        </div>

        {{-- RBAC Manajemen Akun Admin Wilayah --}}
        <div class="xl:col-span-7 bg-white rounded-3xl p-5 shadow-sm border border-slate-100 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-[#101820]">Manajemen Akun Admin & Role (RBAC)</h2>
                <p class="text-xs text-slate-500">Tambah admin wilayah baru atau aktif/nonaktifkan akses</p>
            </div>

            <form method="POST" action="{{ route('superadmin.admins.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 bg-slate-50 p-3 rounded-2xl border border-slate-200/70">
                @csrf
                <input type="text" name="name" required placeholder="Nama Admin" class="px-3 py-2 rounded-xl border text-xs bg-white">
                <input type="email" name="email" required placeholder="Email Admin" class="px-3 py-2 rounded-xl border text-xs bg-white">
                <input type="text" name="region" required placeholder="Wilayah (cth: Bandung)" class="px-3 py-2 rounded-xl border text-xs bg-white">
                <button class="py-2 px-3 rounded-xl bg-[#101820] text-white text-xs font-extrabold">+ Tambah Admin</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] font-extrabold text-slate-400 uppercase">
                            <th class="py-2 px-2">Nama Admin</th>
                            <th class="py-2 px-2">Wilayah</th>
                            <th class="py-2 px-2">Status</th>
                            <th class="py-2 px-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($admins as $adm)
                            <tr>
                                <td class="py-2.5 px-2">
                                    <div class="font-extrabold text-[#101820]">{{ $adm->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $adm->email }}</div>
                                </td>
                                <td class="py-2.5 px-2 font-semibold text-slate-600">{{ $adm->region }}</td>
                                <td class="py-2.5 px-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $adm->is_active ? 'bg-emerald-100 text-[#00AA13]' : 'bg-slate-200 text-slate-500' }}">
                                        {{ $adm->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-2 text-right">
                                    <form method="POST" action="{{ route('superadmin.admins.toggle', $adm) }}">
                                        @csrf
                                        <button class="text-[11px] font-bold text-[#00AED6] hover:underline">
                                            {{ $adm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
