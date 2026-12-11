<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\ServiceSetting;
use App\Models\Topup;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MobileV1Controller extends Controller
{
    private function authUser(Request $request): ?User
    {
        $token = $request->bearerToken();
        if (! $token) {
            return null;
        }
        return User::with('driverProfile')->where('api_token', $token)->first();
    }

    // ==================== AUTH (CUSTOMER & DRIVER) ====================

    public function registerCustomer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
            'approval_status' => 'pending', // Wajib di-approve Admin!
            'wallet_balance' => 0,
        ]);

        return response()->json([
            'message' => 'Pendaftaran customer berhasil! Akun Anda menunggu persetujuan Admin.',
            'user' => $user,
        ], 201);
    }

    public function registerDriver(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
            'vehicle_type' => ['required', 'in:motor,mobil'],
            'vehicle_brand' => ['required', 'string', 'max:80'],
            'plate_number' => ['required', 'string', 'max:25'],
            'ktp_photo' => ['required', 'string'], // Base64 / data URI foto KTP wajib!
            'bank_name' => ['nullable', 'string', 'max:60'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'driver',
            'approval_status' => 'pending', // Wajib di-approve Admin!
            'wallet_balance' => 0,
        ]);

        Driver::create([
            'user_id' => $user->id,
            'vehicle_type' => $data['vehicle_type'],
            'vehicle_brand' => $data['vehicle_brand'],
            'plate_number' => strtoupper($data['plate_number']),
            'ktp_photo' => $data['ktp_photo'],
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'bank_account_name' => $data['bank_account_name'] ?? null,
            'is_online' => false,
        ]);

        return response()->json([
            'message' => 'Pendaftaran driver & upload KTP berhasil! Menunggu persetujuan Admin.',
            'user' => $user->load('driverProfile'),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'expected_role' => ['required', 'in:customer,driver'],
        ]);

        $user = User::with('driverProfile')->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        if ($user->role !== $data['expected_role']) {
            return response()->json([
                'message' => "Akun ini bukan akun {$data['expected_role']}. Gunakan aplikasi yang sesuai.",
            ], 403);
        }

        if ($user->approval_status !== 'approved') {
            $msg = $user->approval_status === 'rejected'
                ? 'Pendaftaran akun Anda ditolak oleh Admin.'
                : 'Akun Anda masih menunggu persetujuan (approval) dari Admin.';
            return response()->json(['message' => $msg, 'approval_status' => $user->approval_status], 403);
        }

        $token = Str::random(60);
        $updates = ['api_token' => $token];
        if ($user->role === 'driver') {
            $updates['biometric_verified_at'] = null;
            $updates['face_verified_at'] = null;
        }
        $user->update($updates);

        return response()->json([
            'token' => $token,
            'user' => $user->fresh('driverProfile'),
            'requires_driver_verification' => $user->role === 'driver',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        return response()->json([
            'user' => $user,
            'requires_driver_verification' => $user->role === 'driver' && (! $user->biometric_verified_at || ! $user->face_verified_at),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if ($user) {
            $user->update(['api_token' => null]);
        }
        return response()->json(['ok' => true]);
    }

    // ==================== SERVICES & ESTIMATE ====================

    public function services(): JsonResponse
    {
        ServiceSetting::ensureDefaults();
        return response()->json(['services' => ServiceSetting::orderBy('id')->get()]);
    }

    public function estimate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pickup_lat' => ['required', 'numeric'],
            'pickup_lng' => ['required', 'numeric'],
            'dropoff_lat' => ['required', 'numeric'],
            'dropoff_lng' => ['required', 'numeric'],
            'service_type' => ['required', 'in:motor,mobil,paket_makanan'],
        ]);

        $km = $this->distanceKm((float) $data['pickup_lat'], (float) $data['pickup_lng'], (float) $data['dropoff_lat'], (float) $data['dropoff_lng']);
        $fare = $this->calcFare($km, $data['service_type']);

        return response()->json([
            'distance_km' => $km,
            'fare' => $fare,
            'eta_minutes' => max(4, (int) round($km * 2.8)),
        ]);
    }

    // ==================== CUSTOMER ENDPOINTS ====================

    public function customerDashboard(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'customer') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $activeOrder = Order::with(['driver.driverProfile'])
            ->where('customer_id', $user->id)
            ->whereIn('status', ['searching', 'accepted', 'picked_up'])
            ->latest()
            ->first();

        $history = Order::with('driver')
            ->where('customer_id', $user->id)
            ->latest()
            ->limit(20)
            ->get();

        $topups = Topup::where('user_id', $user->id)->latest()->limit(10)->get();

        return response()->json([
            'user' => $user,
            'active_order' => $activeOrder,
            'history' => $history,
            'topups' => $topups,
        ]);
    }

    public function requestTopup(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'customer') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'proof_note' => ['nullable', 'string', 'max:200'],
        ]);

        $topup = Topup::create([
            'user_id' => $user->id,
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'] ?: 'Transfer Bank / QRIS',
            'proof_note' => $data['proof_note'] ?? null,
            'status' => 'pending', // Wajib di-approve Admin!
        ]);

        return response()->json([
            'message' => 'Pengajuan Top Up terkirim! Saldo OjekPay akan bertambah setelah di-approve Admin.',
            'topup' => $topup,
        ], 201);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'customer') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'service_type' => ['required', 'in:motor,mobil,paket_makanan'],
            'sub_type' => ['nullable', 'string', 'max:40'],
            'item_note' => ['nullable', 'string', 'max:255'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'pickup_lat' => ['required', 'numeric'],
            'pickup_lng' => ['required', 'numeric'],
            'dropoff_address' => ['required', 'string', 'max:255'],
            'dropoff_lat' => ['required', 'numeric'],
            'dropoff_lng' => ['required', 'numeric'],
            'payment_method' => ['required', 'in:OJEKPAY,CASH'],
            'require_qr_code' => ['sometimes', 'boolean'],
        ]);

        ServiceSetting::ensureDefaults();
        $setting = ServiceSetting::where('service_type', $data['service_type'])->first();
        $km = $this->distanceKm((float) $data['pickup_lat'], (float) $data['pickup_lng'], (float) $data['dropoff_lat'], (float) $data['dropoff_lng']);
        $fare = $this->calcFare($km, $data['service_type']);

        if ($data['payment_method'] === 'OJEKPAY') {
            if ($user->wallet_balance < $fare) {
                return response()->json(['message' => 'Saldo OjekPay tidak cukup. Silakan Top Up terlebih dahulu.'], 422);
            }
            $user->decrement('wallet_balance', $fare);
        }

        $commPct = $setting?->commission_percent ?? 15;
        $commission = (int) round($fare * ($commPct / 100));
        $net = $fare - $commission;

        $order = Order::create([
            'order_code' => 'ORD-' . strtoupper(Str::random(6)),
            'customer_id' => $user->id,
            'service_type' => $data['service_type'],
            'sub_type' => $data['sub_type'] ?? null,
            'item_note' => $data['item_note'] ?? null,
            'pickup_address' => $data['pickup_address'],
            'pickup_lat' => $data['pickup_lat'],
            'pickup_lng' => $data['pickup_lng'],
            'dropoff_address' => $data['dropoff_address'],
            'dropoff_lat' => $data['dropoff_lat'],
            'dropoff_lng' => $data['dropoff_lng'],
            'distance_km' => $km,
            'fare' => $fare,
            'commission_amount' => $commission,
            'driver_net_fare' => $net,
            'payment_method' => $data['payment_method'],
            'status' => 'searching',
            'require_qr_code' => (bool) ($data['require_qr_code'] ?? true),
            'qr_code_value' => 'OJKQR-' . strtoupper(Str::random(8)),
        ]);

        return response()->json(['order' => $order, 'wallet_balance' => $user->fresh()->wallet_balance], 201);
    }

    public function toggleOrderQr(Request $request, Order $order): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $order->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $order->update([
            'require_qr_code' => ! $order->require_qr_code,
            'qr_code_value' => $order->qr_code_value ?: 'OJKQR-' . strtoupper(Str::random(8)),
        ]);

        return response()->json(['order' => $order->fresh('driver.driverProfile')]);
    }

    public function cancelOrder(Request $request, Order $order): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $order->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (in_array($order->status, ['searching', 'accepted'], true)) {
            $order->update(['status' => 'cancelled']);
            if ($order->payment_method === 'OJEKPAY') {
                $user->increment('wallet_balance', $order->fare);
            }
        }

        return response()->json(['ok' => true]);
    }

    // ==================== DRIVER ENDPOINTS ====================

    public function driverVerifyIdentity(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'biometric_ok' => ['required', 'boolean'],
            'face_ok' => ['required', 'boolean'],
        ]);

        if (! $data['biometric_ok'] || ! $data['face_ok']) {
            return response()->json(['message' => 'Verifikasi biometrik & wajah wajib lolos.'], 422);
        }

        $user->update([
            'biometric_verified_at' => now(),
            'face_verified_at' => now(),
        ]);

        return response()->json(['verified' => true]);
    }

    public function driverDashboard(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $driver = $user->driverProfile;
        $activeOrder = Order::with('customer')
            ->where('driver_id', $user->id)
            ->whereIn('status', ['accepted', 'picked_up'])
            ->latest()
            ->first();

        $availableOrders = ($driver && $driver->is_online && ! $activeOrder)
            ? Order::with('customer')->where('status', 'searching')->latest()->limit(15)->get()
            : collect();

        $withdrawals = Withdrawal::where('driver_user_id', $user->id)->latest()->limit(15)->get();
        $todayIncome = Order::where('driver_id', $user->id)
            ->where('status', 'completed')
            ->whereDate('updated_at', today())
            ->sum('driver_net_fare');

        return response()->json([
            'user' => $user,
            'driver' => $driver,
            'today_income' => (int) $todayIncome,
            'active_order' => $activeOrder,
            'available_orders' => $availableOrders,
            'withdrawals' => $withdrawals,
        ]);
    }

    public function driverToggleOnline(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        $driver = Driver::where('user_id', $user->id)->firstOrFail();
        $driver->update(['is_online' => ! $driver->is_online]);

        return response()->json(['driver' => $driver->fresh()]);
    }

    public function driverSaveBankAccount(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        $driver = Driver::where('user_id', $user->id)->firstOrFail();
        $driver->update($data);

        return response()->json(['message' => 'Nomor rekening berhasil disimpan!', 'driver' => $driver->fresh()]);
    }

    public function driverAcceptOrder(Request $request, Order $order): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        if ($order->status !== 'searching') {
            return response()->json(['message' => 'Order sudah diambil driver lain.'], 409);
        }

        $order->update(['driver_id' => $user->id, 'status' => 'accepted']);
        return response()->json(['order' => $order->fresh('customer')]);
    }

    public function driverScanQr(Request $request, Order $order): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $order->driver_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $code = trim((string) $request->validate(['qr_code' => ['required', 'string']])['qr_code']);
        if ($code !== trim((string) $order->qr_code_value)) {
            return response()->json(['message' => 'QR Code tidak cocok dengan pesanan customer!'], 422);
        }

        $order->update(['qr_verified_at' => now(), 'status' => 'picked_up']);
        return response()->json(['verified' => true, 'order' => $order->fresh('customer')]);
    }

    public function driverUpdateOrderStatus(Request $request, Order $order): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $order->driver_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $status = $request->validate(['status' => ['required', 'in:picked_up,completed']])['status'];
        if ($status === 'picked_up' && $order->require_qr_code && ! $order->qr_verified_at) {
            return response()->json([
                'message' => 'Customer mengaktifkan QR Code. Driver wajib scan QR Code customer terlebih dahulu!',
                'require_qr_scan' => true,
            ], 422);
        }

        $order->update(['status' => $status]);
        if ($status === 'completed') {
            $user->increment('wallet_balance', $order->driver_net_fare);
            Driver::where('user_id', $user->id)->increment('total_trips');
        }

        return response()->json(['order' => $order->fresh('customer'), 'wallet_balance' => $user->fresh()->wallet_balance]);
    }

    public function driverRequestWithdrawal(Request $request): JsonResponse
    {
        $user = $this->authUser($request);
        if (! $user || $user->role !== 'driver') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_name' => ['nullable', 'string', 'max:120'],
        ]);

        $bankName = ($data['bank_name'] ?? null) ?: $driver->bank_name;
        $accNum = ($data['account_number'] ?? null) ?: $driver->bank_account_number;
        $accName = ($data['account_name'] ?? null) ?: $driver->bank_account_name;

        if (! $bankName || ! $accNum || ! $accName) {
            return response()->json(['message' => 'Silakan tambahkan nomor rekening Anda terlebih dahulu.'], 422);
        }
        if ($data['amount'] > $user->wallet_balance) {
            return response()->json(['message' => 'Saldo tidak mencukupi.'], 422);
        }

        $user->decrement('wallet_balance', $data['amount']);

        $wd = Withdrawal::create([
            'driver_user_id' => $user->id,
            'amount' => $data['amount'],
            'bank_name' => $bankName,
            'account_number' => $accNum,
            'account_name' => $accName,
            'status' => 'pending', // Wajib di-approve Admin!
        ]);

        return response()->json([
            'message' => 'Pengajuan penarikan saldo berhasil! Menunggu persetujuan Admin.',
            'withdrawal' => $wd,
            'wallet_balance' => $user->fresh()->wallet_balance,
        ], 201);
    }

    // ==================== HELPERS ====================

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return max(1.0, round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)) * 1.25, 2));
    }

    private function calcFare(float $km, string $serviceType): int
    {
        ServiceSetting::ensureDefaults();
        $s = ServiceSetting::where('service_type', $serviceType)->first();
        $raw = ($s?->base_fare ?? 4000) + ($km * ($s?->per_km_fare ?? 2500));
        return max($s?->min_fare ?? 10000, (int) (ceil($raw / 500) * 500));
    }
}
