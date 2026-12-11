<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'OjekKu — Portal Admin')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F1F5F9] text-[#101820] antialiased min-h-screen flex flex-col">
    <header class="sticky top-0 z-50 bg-[#101820]/95 backdrop-blur-md text-white border-b border-white/10 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-[#00AA13] flex items-center justify-center shadow-md shadow-[#00AA13]/30">
                    <i data-lucide="navigation" class="w-5 h-5 text-white fill-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-lg tracking-tight">Ojek<span class="text-[#00AA13]">Ku</span></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-white/10 text-emerald-300 border border-emerald-500/30">
                            @yield('role_badge', 'Admin Portal')
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 hidden sm:block">3 Layanan Inti • Portal Manajemen Web Laravel</p>
                </div>
            </div>

            @auth
                <div class="flex items-center gap-2">
                    @if (auth()->user()->role === 'superadmin')
                        <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ request()->routeIs('superadmin.*') ? 'bg-[#00AA13] text-white' : 'bg-white/10 text-slate-300 hover:text-white' }}">
                            Super Admin
                        </a>
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ request()->routeIs('admin.*') ? 'bg-[#00AA13] text-white' : 'bg-white/10 text-slate-300 hover:text-white' }}">
                            Admin Wilayah
                        </a>
                    @endif
                    <span class="text-xs text-slate-300 px-2 hidden sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-500/20 hover:bg-red-500/30 text-red-200 text-xs font-bold transition">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    @if (session('success'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 pt-4">
            <div class="bg-[#101820] text-white border-l-4 border-[#00AA13] rounded-2xl px-4 py-3 text-xs font-bold shadow">
                ✅ {{ session('success') }}
            </div>
        </div>
    @endif
    @if (session('error'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 pt-4">
            <div class="bg-[#101820] text-white border-l-4 border-[#EE2737] rounded-2xl px-4 py-3 text-xs font-bold shadow">
                ⚠️ {{ session('error') }}
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
    </script>
</body>
</html>
