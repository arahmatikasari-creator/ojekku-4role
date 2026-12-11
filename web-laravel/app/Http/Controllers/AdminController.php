<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ServiceSetting;
use App\Models\Topup;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminController extends Controller
{
    private function guardAdmin(): void
    {
        if (! in_array(Auth::user()->role, ['admin', 'superadmin'], true)) {
            abort(403, 'Akses khusus Admin Wilayah.');
        }
    }

    public function dashboard(Request $request): View
    {
        $this->guardAdmin();
        ServiceSetting::ensureDefaults();

        $serviceFilter = $request->query('service', 'all');
        $ordersQuery = Order::with(['customer', 'driver'])->latest();
        if (in_array($serviceFilter, ['motor', 'mobil', 'paket_makanan'], true)) {
            $ordersQuery->where('service_type', $serviceFilter);
        }

        return view('admin.dashboard', [
            'orders' => $ordersQuery->limit(30)->get(),
            'serviceFilter' => $serviceFilter,
            'pendingUsers' => User::with('driverProfile')
                ->whereIn('role', ['customer', 'driver'])
                ->where('approval_status', 'pending')
                ->latest()
                ->get(),
            'pendingTopups' => Topup::with('user')->latest()->limit(30)->get(),
            'withdrawals' => Withdrawal::with('driverUser')->latest()->limit(30)->get(),
            'services' => ServiceSetting::orderBy('id')->get(),
            'kpi' => [
                'active_orders' => Order::whereIn('status', ['searching', 'accepted', 'picked_up'])->count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'pending_accounts' => User::whereIn('role', ['customer', 'driver'])->where('approval_status', 'pending')->count(),
                'pending_finance' => Topup::where('status', 'pending')->count() + Withdrawal::where('status', 'pending')->count(),
            ],
        ]);
    }

    public function approveUser(Request $request, User $user): RedirectResponse
    {
        $this->guardAdmin();
        $action = $request->validate(['action' => ['required', 'in:approved,rejected']])['action'];
        $user->update(['approval_status' => $action]);

        return back()->with('success', "Pendaftaran {$user->name} ({$user->role}) telah di-{$action}.");
    }

    public function processTopup(Request $request, Topup $topup): RedirectResponse
    {
        $this->guardAdmin();
        if ($topup->status !== 'pending') {
            return back()->with('error', 'Top up ini sudah diproses.');
        }

        $action = $request->validate(['action' => ['required', 'in:approved,rejected']])['action'];
        $topup->update([
            'status' => $action,
            'approved_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        if ($action === 'approved') {
            $topup->user->increment('wallet_balance', $topup->amount);
        }

        return back()->with('success', $action === 'approved'
            ? 'Top up disetujui & saldo OjekPay customer telah ditambahkan!'
            : 'Permintaan top up ditolak.');
    }

    public function processWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $this->guardAdmin();
        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Penarikan saldo ini sudah diproses.');
        }

        $action = $request->validate(['action' => ['required', 'in:approved,rejected']])['action'];
        $withdrawal->update([
            'status' => $action,
            'approved_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        if ($action === 'rejected') {
            $withdrawal->driverUser->increment('wallet_balance', $withdrawal->amount);
        }

        return back()->with('success', $action === 'approved'
            ? 'Penarikan saldo driver disetujui!'
            : 'Penarikan ditolak & saldo driver dikembalikan.');
    }

    public function updateTariff(Request $request): RedirectResponse
    {
        $this->guardAdmin();
        $data = $request->validate([
            'service_type' => ['required', 'in:motor,mobil,paket_makanan'],
            'base_fare' => ['required', 'integer', 'min:1000'],
            'per_km_fare' => ['required', 'integer', 'min:500'],
            'min_fare' => ['required', 'integer', 'min:5000'],
        ]);

        ServiceSetting::where('service_type', $data['service_type'])->update($data);

        return back()->with('success', 'Tarif layanan berhasil diperbarui.');
    }
}
