<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ServiceSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    private function guardSuperAdmin(): void
    {
        if (Auth::user()->role !== 'superadmin') {
            abort(403, 'Akses khusus Super Admin Pusat.');
        }
    }

    public function dashboard(): View
    {
        $this->guardSuperAdmin();
        ServiceSetting::ensureDefaults();

        $services = ServiceSetting::orderBy('id')->get();
        $admins = User::where('role', 'admin')->latest()->get();

        $gmv = Order::where('status', 'completed')->sum('fare');
        $commission = Order::where('status', 'completed')->sum('commission_amount');
        $totalUsers = User::whereIn('role', ['customer', 'driver'])->count();
        $activeAdmins = User::where('role', 'admin')->where('is_active', true)->count();

        $serviceStats = [];
        foreach ($services as $svc) {
            $svcGmv = Order::where('service_type', $svc->service_type)->where('status', 'completed')->sum('fare');
            $serviceStats[$svc->service_type] = [
                'gmv' => $svcGmv,
                'pct' => $gmv > 0 ? round(($svcGmv / $gmv) * 100) : 0,
            ];
        }

        return view('superadmin.dashboard', compact('services', 'admins', 'gmv', 'commission', 'totalUsers', 'activeAdmins', 'serviceStats'));
    }

    public function updateCommissions(Request $request): RedirectResponse
    {
        $this->guardSuperAdmin();
        $data = $request->validate([
            'motor' => ['required', 'integer', 'min:5', 'max:40'],
            'mobil' => ['required', 'integer', 'min:5', 'max:40'],
            'paket_makanan' => ['required', 'integer', 'min:5', 'max:40'],
        ]);

        foreach ($data as $serviceType => $pct) {
            ServiceSetting::where('service_type', $serviceType)->update(['commission_percent' => $pct]);
        }

        return back()->with('success', 'Pengaturan komisi platform global berhasil disimpan!');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $this->guardSuperAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'region' => ['required', 'string', 'max:80'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'] ?: 'password'),
            'role' => 'admin',
            'approval_status' => 'approved',
            'region' => $data['region'],
            'is_active' => true,
        ]);

        return back()->with('success', "Admin wilayah {$data['name']} berhasil ditambahkan!");
    }

    public function toggleAdmin(User $user): RedirectResponse
    {
        $this->guardSuperAdmin();
        if ($user->role !== 'admin') {
            abort(403);
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "Status akun {$user->name} diperbarui.");
    }
}
