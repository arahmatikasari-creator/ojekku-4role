-- ============================================================
-- OjekKu 4-Role Super-App Transportasi - Supabase PostgreSQL
-- Roles: customer, driver, admin, superadmin
-- ============================================================

CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- 1. Users (4 Roles + Approval Status + OjekPay Balance + Region + 2FA)
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) UNIQUE NOT NULL,
    phone VARCHAR(30) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'driver', 'admin', 'superadmin')),
    approval_status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (approval_status IN ('pending', 'approved', 'rejected')),
    region VARCHAR(80) DEFAULT 'Jabodetabek',
    wallet_balance INTEGER NOT NULL DEFAULT 0,
    points INTEGER NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    remember_token VARCHAR(100),
    api_token VARCHAR(80) UNIQUE,
    biometric_verified_at TIMESTAMPTZ,
    face_verified_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. Drivers (Upload KTP + Nomor Rekening + Lokasi + Status Online)
CREATE TABLE IF NOT EXISTS drivers (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    vehicle_type VARCHAR(20) NOT NULL DEFAULT 'motor' CHECK (vehicle_type IN ('motor', 'mobil')),
    vehicle_brand VARCHAR(80) NOT NULL DEFAULT 'Honda Vario 160',
    plate_number VARCHAR(25) NOT NULL,
    ktp_photo TEXT,
    sim_number VARCHAR(50),
    bank_name VARCHAR(60),
    bank_account_number VARCHAR(50),
    bank_account_name VARCHAR(120),
    is_online BOOLEAN NOT NULL DEFAULT FALSE,
    current_lat DOUBLE PRECISION DEFAULT -6.2088,
    current_lng DOUBLE PRECISION DEFAULT 106.8456,
    rating NUMERIC(3,2) NOT NULL DEFAULT 4.95,
    total_trips INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 3. Service Settings (3 Layanan Inti: Tarif + Komisi Global Super Admin)
CREATE TABLE IF NOT EXISTS service_settings (
    id BIGSERIAL PRIMARY KEY,
    service_type VARCHAR(25) UNIQUE NOT NULL CHECK (service_type IN ('motor', 'mobil', 'paket_makanan')),
    label VARCHAR(60) NOT NULL,
    base_fare INTEGER NOT NULL,
    per_km_fare INTEGER NOT NULL,
    min_fare INTEGER NOT NULL,
    commission_percent INTEGER NOT NULL DEFAULT 15,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 4. Orders (Ojek Motor, Ojek Mobil, Paket & Makanan + QR Code Penjemputan)
CREATE TABLE IF NOT EXISTS orders (
    id BIGSERIAL PRIMARY KEY,
    order_code VARCHAR(40) UNIQUE NOT NULL,
    customer_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    driver_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
    service_type VARCHAR(25) NOT NULL CHECK (service_type IN ('motor', 'mobil', 'paket_makanan')),
    sub_type VARCHAR(40), -- 'Kirim Paket' | 'Antar Makanan'
    item_note TEXT,
    pickup_address TEXT NOT NULL,
    pickup_lat DOUBLE PRECISION NOT NULL,
    pickup_lng DOUBLE PRECISION NOT NULL,
    dropoff_address TEXT NOT NULL,
    dropoff_lat DOUBLE PRECISION NOT NULL,
    dropoff_lng DOUBLE PRECISION NOT NULL,
    distance_km NUMERIC(8,2) NOT NULL DEFAULT 0,
    fare INTEGER NOT NULL DEFAULT 0,
    commission_amount INTEGER NOT NULL DEFAULT 0,
    driver_net_fare INTEGER NOT NULL DEFAULT 0,
    payment_method VARCHAR(20) NOT NULL DEFAULT 'OJEKPAY',
    status VARCHAR(25) NOT NULL DEFAULT 'searching' CHECK (status IN ('searching', 'accepted', 'picked_up', 'completed', 'cancelled')),
    require_qr_code BOOLEAN NOT NULL DEFAULT TRUE,
    qr_code_value VARCHAR(60),
    qr_verified_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 5. Topups (OjekPay Customer -> Approve Admin)
CREATE TABLE IF NOT EXISTS topups (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    amount INTEGER NOT NULL,
    payment_method VARCHAR(40) NOT NULL DEFAULT 'Transfer Bank / QRIS',
    proof_note TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    approved_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    processed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 6. Withdrawals (Penarikan Saldo Driver -> Approve Admin)
CREATE TABLE IF NOT EXISTS withdrawals (
    id BIGSERIAL PRIMARY KEY,
    driver_user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    amount INTEGER NOT NULL,
    bank_name VARCHAR(60) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    account_name VARCHAR(120) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    approved_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    processed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 7. Sessions (Laravel)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);

INSERT INTO service_settings (service_type, label, base_fare, per_km_fare, min_fare, commission_percent)
VALUES
    ('motor', 'Ojek Motor', 4000, 2500, 10000, 15),
    ('mobil', 'Ojek Mobil', 8000, 5000, 20000, 18),
    ('paket_makanan', 'Kirim Paket & Makanan', 5000, 3000, 12000, 20)
ON CONFLICT (service_type) DO NOTHING;
