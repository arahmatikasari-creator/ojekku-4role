<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Topup;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OjekKu4RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_4_role_workflow(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@ojekku.id')->firstOrFail();
        $superadmin = User::where('email', 'superadmin@ojekku.id')->firstOrFail();

        // 1. Customer register -> pending -> cannot login until approved by Admin
        $this->postJson('/api/v1/auth/register/customer', [
            'name' => 'Dina Customer',
            'email' => 'dina@ojekku.id',
            'phone' => '081200011122',
            'password' => 'password',
        ])->assertCreated();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'dina@ojekku.id',
            'password' => 'password',
            'expected_role' => 'customer',
        ])->assertStatus(403);

        $dina = User::where('email', 'dina@ojekku.id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.users.approve', $dina), ['action' => 'approved'])->assertRedirect();

        // 2. Driver register WITH KTP photo -> pending -> Admin approves
        $this->postJson('/api/v1/auth/register/driver', [
            'name' => 'Joko Driver',
            'email' => 'joko@ojekku.id',
            'phone' => '081200033344',
            'password' => 'password',
            'vehicle_type' => 'motor',
            'vehicle_brand' => 'Honda Beat',
            'plate_number' => 'B 7777 JKO',
            'ktp_photo' => 'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
        ])->assertCreated();

        $joko = User::where('email', 'joko@ojekku.id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.users.approve', $joko), ['action' => 'approved'])->assertRedirect();

        // 3. Dina logs in & requests Topup -> Admin approves -> balance increases
        $dinaToken = $this->postJson('/api/v1/auth/login', [
            'email' => 'dina@ojekku.id',
            'password' => 'password',
            'expected_role' => 'customer',
        ])->assertOk()->json('token');

        $topupId = $this->withToken($dinaToken)->postJson('/api/v1/customer/topups', [
            'amount' => 50000,
            'payment_method' => 'Transfer BCA',
        ])->assertCreated()->json('topup.id');

        $topup = Topup::findOrFail($topupId);
        $this->actingAs($admin)->post(route('admin.topups.process', $topup), ['action' => 'approved'])->assertRedirect();
        $this->assertEquals(50000, $dina->fresh()->wallet_balance);

        // 4. Dina creates order with QR Code enabled (Ojek Mobil -> fare >= 20000)
        $orderRes = $this->withToken($dinaToken)->postJson('/api/v1/customer/orders', [
            'service_type' => 'mobil',
            'pickup_address' => 'Sudirman',
            'pickup_lat' => -6.2146,
            'pickup_lng' => 106.8205,
            'dropoff_address' => 'Rasuna',
            'dropoff_lat' => -6.2215,
            'dropoff_lng' => 106.8350,
            'payment_method' => 'OJEKPAY',
            'require_qr_code' => true,
        ])->assertCreated();

        $orderId = $orderRes->json('order.id');
        $qrCode = $orderRes->json('order.qr_code_value');

        // 5. Joko logs in -> verifies Biometric + Face -> adds Bank Account -> accepts order -> scans QR -> completes -> withdraws -> Admin approves
        $jokoToken = $this->postJson('/api/v1/auth/login', [
            'email' => 'joko@ojekku.id',
            'password' => 'password',
            'expected_role' => 'driver',
        ])->assertOk()->json('token');

        $this->withToken($jokoToken)->postJson('/api/v1/driver/verify-identity', [
            'biometric_ok' => true,
            'face_ok' => true,
        ])->assertOk();

        $this->withToken($jokoToken)->postJson('/api/v1/driver/bank-account', [
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Joko Driver',
        ])->assertOk();

        $this->withToken($jokoToken)->postJson("/api/v1/driver/orders/{$orderId}/accept")->assertOk();
        // Cannot pick up without QR scan
        $this->withToken($jokoToken)->postJson("/api/v1/driver/orders/{$orderId}/status", ['status' => 'picked_up'])->assertStatus(422);
        // Scan QR succeeds
        $this->withToken($jokoToken)->postJson("/api/v1/driver/orders/{$orderId}/scan-qr", ['qr_code' => $qrCode])->assertOk();
        // Complete order
        $this->withToken($jokoToken)->postJson("/api/v1/driver/orders/{$orderId}/status", ['status' => 'completed'])->assertOk();

        // Driver withdraws saldo & Admin approves
        $joko->refresh();
        $wdId = $this->withToken($jokoToken)->postJson('/api/v1/driver/withdrawals', [
            'amount' => 10000,
        ])->assertCreated()->json('withdrawal.id');

        $wd = Withdrawal::findOrFail($wdId);
        $this->actingAs($admin)->post(route('admin.withdrawals.process', $wd), ['action' => 'approved'])->assertRedirect();
        $this->assertEquals('approved', $wd->fresh()->status);

        // 6. Super Admin dashboard & commission update
        $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
        $this->actingAs($superadmin)->post(route('superadmin.commissions.update'), [
            'motor' => 16,
            'mobil' => 19,
            'paket_makanan' => 21,
        ])->assertRedirect();
    }
}
