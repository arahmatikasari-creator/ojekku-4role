<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('customer')->after('password');
            }
            if (! Schema::hasColumn('users', 'approval_status')) {
                $table->string('approval_status', 20)->default('pending')->after('role');
            }
            if (! Schema::hasColumn('users', 'region')) {
                $table->string('region', 80)->default('Jabodetabek')->after('approval_status');
            }
            if (! Schema::hasColumn('users', 'wallet_balance')) {
                $table->unsignedInteger('wallet_balance')->default(0)->after('region');
            }
            if (! Schema::hasColumn('users', 'points')) {
                $table->unsignedInteger('points')->default(0)->after('wallet_balance');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('points');
            }
            if (! Schema::hasColumn('users', 'api_token')) {
                $table->string('api_token', 80)->nullable()->unique()->after('remember_token');
            }
            if (! Schema::hasColumn('users', 'biometric_verified_at')) {
                $table->timestamp('biometric_verified_at')->nullable()->after('api_token');
            }
            if (! Schema::hasColumn('users', 'face_verified_at')) {
                $table->timestamp('face_verified_at')->nullable()->after('biometric_verified_at');
            }
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle_type', 20)->default('motor');
            $table->string('vehicle_brand', 80)->default('Honda Vario 160');
            $table->string('plate_number', 25);
            $table->longText('ktp_photo')->nullable();
            $table->string('sim_number', 50)->nullable();
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_name', 120)->nullable();
            $table->boolean('is_online')->default(false);
            $table->double('current_lat')->default(-6.2088);
            $table->double('current_lng')->default(106.8456);
            $table->decimal('rating', 3, 2)->default(4.95);
            $table->unsignedInteger('total_trips')->default(0);
            $table->timestamps();
        });

        Schema::create('service_settings', function (Blueprint $table) {
            $table->id();
            $table->string('service_type', 25)->unique();
            $table->string('label', 60);
            $table->unsignedInteger('base_fare');
            $table->unsignedInteger('per_km_fare');
            $table->unsignedInteger('min_fare');
            $table->unsignedInteger('commission_percent')->default(15);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 40)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service_type', 25);
            $table->string('sub_type', 40)->nullable();
            $table->text('item_note')->nullable();
            $table->text('pickup_address');
            $table->double('pickup_lat');
            $table->double('pickup_lng');
            $table->text('dropoff_address');
            $table->double('dropoff_lat');
            $table->double('dropoff_lng');
            $table->decimal('distance_km', 8, 2)->default(0);
            $table->unsignedInteger('fare')->default(0);
            $table->unsignedInteger('commission_amount')->default(0);
            $table->unsignedInteger('driver_net_fare')->default(0);
            $table->string('payment_method', 20)->default('OJEKPAY');
            $table->string('status', 25)->default('searching');
            $table->boolean('require_qr_code')->default(true);
            $table->string('qr_code_value', 60)->nullable();
            $table->timestamp('qr_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('topups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('payment_method', 40)->default('Transfer Bank / QRIS');
            $table->text('proof_note')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('bank_name', 60);
            $table->string('account_number', 50);
            $table->string('account_name', 120);
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('topups');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('service_settings');
        Schema::dropIfExists('drivers');
    }
};
