@extends('layouts.panel')

@section('title', 'Admin Wilayah — OjekKu')
@section('role_badge', 'Admin Wilayah')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Order Aktif Live</span>
            <p class="text-2xl font-extrabold text-[#101820] mt-1">{{ $kpi['active_orders'] }}</p>
            <span class="text-[11px] font-semibold text-[#00AA13]">Real-time monitoring</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Order Selesai</span>
            <p class="text-2xl font-extrabold text-[#101820] mt-1">{{ $kpi['completed_orders'] }}</p>
            <span class="text-[11px] font-semibold text-[#00AED6]">3 Layanan Inti</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Approval Akun Pending</span>
            <p class="text-2xl font-extrabold text-[#F06400] mt-1">{{ $kpi['pending_accounts'] }}</p>
            <span class="text-[11px] font-semibold text-slate-500">Customer & Driver (KTP)</span>
        </div>
        <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-100">
            <span class="text-xs font-bold text-slate-500">Approval Keuangan</span>
            <p class="text-2xl font-extrabold text-[#00AA13] mt-1">{{ $kpi['pending_finance'] }}</p>
            <span class="text-[11px] font-semibold text-slate-500">Top Up & Penarikan</span>
        </div>
    </div>

    {{-- 1. APPROVE PENDAFTARAN CUSTOMER & DRIVER (DENGAN FOTO KTP) --}}
    <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-extrabold text-[#101820]">1. Approval Pendaftaran Akun Customer & Driver</h2>
                <p class="text-xs text-slate-500">Setujui akun customer baru dan verifikasi foto KTP calon mitra driver</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800">{{ $pendingUsers->count() }} Menunggu</span>
        </div>

        @if ($pendingUsers->isEmpty())
            <p class="text-xs text-slate-400 text-center py-6">Tidak ada pendaftaran akun yang menunggu persetujuan.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($pendingUsers as $u)
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full {{ $u->role === 'driver' ? 'bg-[#E6F7E8] text-[#00AA13]' : 'bg-sky-100 text-[#00AED6]' }}">
                                    {{ strtoupper($u->role) }}
                                </span>
                                <span class="text-[10px] text-slate-400">{{ $u->created_at->diffForHumans() }}</span>
                            </div>
                            <h3 class="text-sm font-extrabold text-[#101820]">{{ $u->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $u->email }} • {{ $u->phone ?? '-' }}</p>

                            @if ($u->role === 'driver' && $u->driverProfile)
                                <p class="text-xs font-semibold text-slate-700 mt-1.5">
                                    {{ strtoupper($u->driverProfile->vehicle_type) }} • {{ $u->driverProfile->vehicle_brand }} ({{ $u->driverProfile->plate_number }})
                                </p>
                                @if ($u->driverProfile->ktp_photo)
                                    <img src="{{ $u->driverProfile->ktp_photo }}" alt="Foto KTP" class="mt-2 w-full h-32 object-cover rounded-xl border border-slate-200 bg-white">
                                @endif
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('admin.users.approve', $u) }}">
                                @csrf
                                <input type="hidden" name="action" value="rejected">
                                <button class="w-full py-2 rounded-xl bg-white border border-slate-200 hover:bg-red-50 hover:text-[#EE2737] text-xs font-bold">Tolak</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.approve', $u) }}">
                                @csrf
                                <input type="hidden" name="action" value="approved">
                                <button class="w-full py-2 rounded-xl bg-[#00AA13] hover:bg-[#00880F] text-white text-xs font-extrabold">Setujui</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 2 & 3. APPROVE TOPUP CUSTOMER & PENARIKAN SALDO DRIVER --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Approve Topup Customer --}}
        <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
            <h2 class="text-base font-extrabold text-[#101820] mb-1">2. Approval Top Up OjekPay (Customer)</h2>
            <p class="text-xs text-slate-500 mb-4">Setujui top up agar saldo OjekPay customer langsung bertambah</p>

            <div class="space-y-3">
                @forelse ($pendingTopups as $tp)
                    <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold text-[#101820]">{{ $tp->user?->name }}</span>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $tp->status === 'approved' ? 'bg-emerald-100 text-[#00AA13]' : ($tp->status === 'rejected' ? 'bg-red-100 text-[#EE2737]' : 'bg-amber-100 text-amber-800') }}">
                                    {{ strtoupper($tp->status) }}
                                </span>
                            </div>
                            <p class="text-sm font-extrabold text-[#00AED6] mt-0.5">Rp {{ number_format($tp->amount, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-slate-500">{{ $tp->payment_method }} {{ $tp->proof_note ? '• ' . $tp->proof_note : '' }}</p>
                        </div>
                        @if ($tp->status === 'pending')
                            <div class="flex gap-1.5">
                                <form method="POST" action="{{ route('admin.topups.process', $tp) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="approved">
                                    <button class="px-3 py-2 rounded-xl bg-[#00AA13] text-white text-xs font-extrabold">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.topups.process', $tp) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="rejected">
                                    <button class="px-3 py-2 rounded-xl bg-red-50 text-[#EE2737] text-xs font-bold">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada pengajuan top up.</p>
                @endforelse
            </div>
        </div>

        {{-- Approve Penarikan Saldo Driver --}}
        <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
            <h2 class="text-base font-extrabold text-[#101820] mb-1">3. Approval Penarikan Saldo Driver</h2>
            <p class="text-xs text-slate-500 mb-4">Verifikasi rekening & setujui pencairan saldo mitra driver</p>

            <div class="space-y-3">
                @forelse ($withdrawals as $wd)
                    <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold text-[#101820]">{{ $wd->driverUser?->name }}</span>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $wd->status === 'approved' ? 'bg-emerald-100 text-[#00AA13]' : ($wd->status === 'rejected' ? 'bg-red-100 text-[#EE2737]' : 'bg-amber-100 text-amber-800') }}">
                                    {{ strtoupper($wd->status) }}
                                </span>
                            </div>
                            <p class="text-sm font-extrabold text-[#00AA13] mt-0.5">Rp {{ number_format($wd->amount, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-slate-500">{{ $wd->bank_name }} • {{ $wd->account_number }} ({{ $wd->account_name }})</p>
                        </div>
                        @if ($wd->status === 'pending')
                            <div class="flex gap-1.5">
                                <form method="POST" action="{{ route('admin.withdrawals.process', $wd) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="approved">
                                    <button class="px-3 py-2 rounded-xl bg-[#00AA13] text-white text-xs font-extrabold">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.withdrawals.process', $wd) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="rejected">
                                    <button class="px-3 py-2 rounded-xl bg-red-50 text-[#EE2737] text-xs font-bold">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada pengajuan penarikan saldo.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 4. MONITORING ORDER LIVE --}}
    <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-extrabold text-[#101820]">Monitoring Order Live</h2>
                <p class="text-xs text-slate-500">Filter berdasarkan 3 layanan inti: Ojek Motor, Ojek Mobil, Paket & Makanan</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['all' => 'Semua', 'motor' => 'Ojek Motor', 'mobil' => 'Ojek Mobil', 'paket_makanan' => 'Paket & Makanan'] as $k => $lbl)
                    <a href="{{ route('admin.dashboard', ['service' => $k]) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $serviceFilter === $k ? 'bg-[#101820] text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-extrabold text-slate-400 uppercase">
                        <th class="py-2.5 px-3">ID Order</th>
                        <th class="py-2.5 px-3">Layanan</th>
                        <th class="py-2.5 px-3">Customer & Driver</th>
                        <th class="py-2.5 px-3">Rute</th>
                        <th class="py-2.5 px-3">Tarif</th>
                        <th class="py-2.5 px-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $ord)
                        <tr>
                            <td class="py-3 px-3 font-extrabold">#{{ $ord->order_code }}</td>
                            <td class="py-3 px-3 font-bold">{{ strtoupper($ord->service_type) }}</td>
                            <td class="py-3 px-3">
                                <div class="font-bold">{{ $ord->customer?->name }}</div>
                                <div class="text-[11px] text-slate-400">Mitra: {{ $ord->driver?->name ?? 'Mencari...' }}</div>
                            </td>
                            <td class="py-3 px-3 text-slate-600">{{ Str::limit($ord->pickup_address, 22) }} → {{ Str::limit($ord->dropoff_address, 22) }}</td>
                            <td class="py-3 px-3 font-extrabold">Rp {{ number_format($ord->fare, 0, ',', '.') }}</td>
                            <td class="py-3 px-3"><span class="px-2.5 py-1 rounded-full bg-emerald-50 text-[#00AA13] font-extrabold text-[10px]">{{ strtoupper($ord->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. TARIF 3 LAYANAN --}}
    <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100">
        <h2 class="text-base font-extrabold text-[#101820] mb-3">Manajemen Tarif Dasar Wilayah</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($services as $svc)
                <form method="POST" action="{{ route('admin.tariffs.update') }}" class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-2.5">
                    @csrf
                    <input type="hidden" name="service_type" value="{{ $svc->service_type }}">
                    <div class="text-xs font-extrabold text-[#00AA13]">{{ $svc->label }}</div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="text-[10px] text-slate-500">Dasar</label>
                            <input type="number" name="base_fare" value="{{ $svc->base_fare }}" class="w-full px-2 py-1.5 rounded-lg border text-xs bg-white">
                        </div>
                        <div>
                            <label class="text-[10px] text-slate-500">Per KM</label>
                            <input type="number" name="per_km_fare" value="{{ $svc->per_km_fare }}" class="w-full px-2 py-1.5 rounded-lg border text-xs bg-white">
                        </div>
                        <div>
                            <label class="text-[10px] text-slate-500">Minimum</label>
                            <input type="number" name="min_fare" value="{{ $svc->min_fare }}" class="w-full px-2 py-1.5 rounded-lg border text-xs bg-white">
                        </div>
                    </div>
                    <button class="w-full py-2 rounded-xl bg-[#101820] text-white text-xs font-extrabold">Simpan Tarif</button>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
