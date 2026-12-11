<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Order;
use App\Models\ServiceSetting;
use App\Models\Topup;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ServiceSetting::ensureDefaults();

        // 1. Super Admin
        User::updateOrCreate(
            ['email' => 'superadmin@ojekku.id'],
            [
                'name' => 'Super Admin Pusat',
                'phone' => '081100000001',
                'password' => Hash::make('password'),
                'role' => 'superadmin',
                'approval_status' => 'approved',
                'region' => 'Nasional',
                'is_active' => true,
            ]
        );

        // 2. Admin Wilayah
        User::updateOrCreate(
            ['email' => 'admin@ojekku.id'],
            [
                'name' => 'Anisa Rahmawati',
                'phone' => '081100000002',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'approval_status' => 'approved',
                'region' => 'Jabodetabek',
                'is_active' => true,
            ]
        );

        // 3. Customer Aktif (Raka Pratama - sesuai prototipe)
        $customer = User::updateOrCreate(
            ['email' => 'customer@ojekku.id'],
            [
                'name' => 'Raka Pratama',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'approval_status' => 'approved',
                'region' => 'Jabodetabek',
                'wallet_balance' => 185000,
                'points' => 1240,
                'is_active' => true,
            ]
        );

        // 4. Driver Aktif (Budi Santoso - sesuai prototipe)
        $driverUser = User::updateOrCreate(
            ['email' => 'driver@ojekku.id'],
            [
                'name' => 'Budi Santoso',
                'phone' => '081298765432',
                'password' => Hash::make('password'),
                'role' => 'driver',
                'approval_status' => 'approved',
                'region' => 'Jabodetabek',
                'wallet_balance' => 485000,
                'is_active' => true,
            ]
        );

        Driver::updateOrCreate(
            ['user_id' => $driverUser->id],
            [
                'vehicle_type' => 'motor',
                'vehicle_brand' => 'Honda Vario 160',
                'plate_number' => 'B 4829 TYZ',
                'sim_number' => 'SIM-C-9928371',
                'bank_name' => 'BCA',
                'bank_account_number' => '8820192834',
                'bank_account_name' => 'Budi Santoso',
                'is_online' => true,
                'current_lat' => -6.2088,
                'current_lng' => 106.8456,
                'rating' => 4.95,
                'total_trips' => 9,
            ]
        );

        // 5. Sample Calon Customer & Calon Driver Pending Approval (untuk demo Admin)
        User::updateOrCreate(
            ['email' => 'calon.customer@ojekku.id'],
            [
                'name' => 'Nadia Kusuma',
                'phone' => '081355551111',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'approval_status' => 'pending',
                'region' => 'Jabodetabek',
            ]
        );

        $pendingDriver = User::updateOrCreate(
            ['email' => 'calon.driver@ojekku.id'],
            [
                'name' => 'Rizky Ramadhan',
                'phone' => '081355552222',
                'password' => Hash::make('password'),
                'role' => 'driver',
                'approval_status' => 'pending',
                'region' => 'Jabodetabek',
            ]
        );

        Driver::updateOrCreate(
            ['user_id' => $pendingDriver->id],
            [
                'vehicle_type' => 'motor',
                'vehicle_brand' => 'Yamaha NMAX',
                'plate_number' => 'B 3910 KLP',
                'sim_number' => 'SIM-C-4411223',
                'ktp_photo' => 'https://placehold.co/480x300/E6F7E8/00AA13?text=KTP+Rizky+Ramadhan',
            ]
        );

        // 6. Sample Pending Topup & Pending Withdrawal
        if (Topup::count() === 0) {
            Topup::create([
                'user_id' => $customer->id,
                'amount' => 100000,
                'payment_method' => 'Transfer BCA',
                'proof_note' => 'Ref #BCA-20261211',
                'status' => 'pending',
            ]);
        }

        if (Withdrawal::count() === 0) {
            Withdrawal::create([
                'driver_user_id' => $driverUser->id,
                'amount' => 150000,
                'bank_name' => 'BCA',
                'account_number' => '8820192834',
                'account_name' => 'Budi Santoso',
                'status' => 'pending',
            ]);
        }

        // 7. Sample Order untuk Monitoring
        if (Order::count() === 0) {
            Order::create([
                'order_code' => 'ORD-915',
                'customer_id' => $customer->id,
                'driver_id' => $driverUser->id,
                'service_type' => 'motor',
                'pickup_address' => 'Jl. Jenderal Sudirman Kav. 21',
                'pickup_lat' => -6.2146,
                'pickup_lng' => 106.8205,
                'dropoff_address' => 'Apartemen Taman Rasuna Tower 5',
                'dropoff_lat' => -6.2215,
                'dropoff_lng' => 106.8350,
                'distance_km' => 4.2,
                'fare' => 14000,
                'commission_amount' => 2100,
                'driver_net_fare' => 11900,
                'payment_method' => 'OJEKPAY',
                'status' => 'completed',
                'require_qr_code' => true,
                'qr_code_value' => 'OJKQR-DEMO915',
            ]);
        }
    }
}
