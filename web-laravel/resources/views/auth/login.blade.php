@extends('layouts.panel')

@section('title', 'Login Admin & Super Admin — OjekKu')
@section('role_badge', 'Login Portal')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center p-4">
    <div class="bg-white rounded-[28px] shadow-xl border border-slate-200/80 max-w-md w-full p-7">
        <div class="text-center mb-6">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#E6F7E8] text-[#00AA13] flex items-center justify-center mb-3">
                <i data-lucide="shield-check" class="w-7 h-7"></i>
            </div>
            <h1 class="text-xl font-extrabold text-[#101820]">Portal Web OjekKu</h1>
            <p class="text-xs text-slate-500 mt-1">Masuk sebagai <strong>Admin Wilayah</strong> atau <strong>Super Admin Pusat</strong></p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-2xl bg-red-50 border border-red-200 text-[#EE2737] text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" id="emailInput" value="{{ old('email', 'admin@ojekku.id') }}" required
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-[#00AA13] outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" value="password" required
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-[#00AA13] outline-none text-sm">
            </div>
            <button type="submit" class="w-full py-3.5 rounded-2xl bg-[#00AA13] hover:bg-[#00880F] text-white font-extrabold text-sm shadow-lg shadow-[#00AA13]/25 transition">
                Masuk ke Dashboard
            </button>
        </form>

        <div class="mt-6 p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-2">
            <p class="text-[11px] font-bold text-slate-500 text-center">Akun Demo Cepat (Password: <code>password</code>)</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="document.getElementById('emailInput').value='admin@ojekku.id'" class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold hover:border-[#00AA13]">
                    🛡️ Admin Wilayah
                </button>
                <button type="button" onclick="document.getElementById('emailInput').value='superadmin@ojekku.id'" class="py-2 px-3 rounded-xl bg-[#101820] text-white text-xs font-bold">
                    👑 Super Admin
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
