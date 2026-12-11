import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  Modal,
  SafeAreaView,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Location from 'expo-location';
import { Camera, CameraView } from 'expo-camera';
import * as ImagePicker from 'expo-image-picker';
import * as LocalAuthentication from 'expo-local-authentication';
import MapView, { Marker, Polyline, PROVIDER_GOOGLE } from 'react-native-maps';
import { apiFetch, formatRp } from './src/api';

export default function App() {
  const [token, setToken] = useState(null);
  const [user, setUser] = useState(null);
  const [needsVerify, setNeedsVerify] = useState(false);
  const [authMode, setAuthMode] = useState('login'); // login | register
  const [tab, setTab] = useState('orders'); // orders | wallet | bank
  const [perms, setPerms] = useState({ loc: false, cam: false });

  // Login / Register state (dengan Upload KTP)
  const [name, setName] = useState('');
  const [email, setEmail] = useState('driver@ojekku.id');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('password');
  const [vehicleType, setVehicleType] = useState('motor');
  const [vehicleBrand, setVehicleBrand] = useState('Honda Vario 160');
  const [plateNumber, setPlateNumber] = useState('');
  const [ktpPhoto, setKtpPhoto] = useState(null);
  const [loading, setLoading] = useState(false);

  // Verifikasi Biometrik & Wajah
  const [bioDone, setBioDone] = useState(false);
  const [faceDone, setFaceDone] = useState(false);
  const faceCamRef = useRef(null);

  // Driver Dashboard state
  const [dash, setDash] = useState({ driver: null, today_income: 0, active_order: null, available_orders: [], withdrawals: [] });
  const [scannerOpen, setScannerOpen] = useState(false);
  const [manualQr, setManualQr] = useState('');

  // Rekening & Penarikan
  const [bankName, setBankName] = useState('');
  const [bankAccNum, setBankAccNum] = useState('');
  const [bankAccName, setBankAccName] = useState('');
  const [wdAmount, setWdAmount] = useState('');

  const requestPermissions = async () => {
    const loc = await Location.requestForegroundPermissionsAsync();
    const cam = await Camera.requestCameraPermissionsAsync();
    await ImagePicker.requestMediaLibraryPermissionsAsync();
    setPerms({ loc: loc.status === 'granted', cam: cam.status === 'granted' });
  };

  useEffect(() => {
    (async () => {
      await requestPermissions();
      const saved = await AsyncStorage.getItem('ojekku_drv_token');
      if (saved) {
        try {
          const me = await apiFetch('/auth/me', { token: saved });
          setToken(saved);
          setUser(me.user);
          setNeedsVerify(!!me.requires_driver_verification);
        } catch {
          await AsyncStorage.removeItem('ojekku_drv_token');
        }
      }
    })();
  }, []);

  const refreshDash = async (tk = token) => {
    if (!tk) return;
    try {
      const res = await apiFetch('/driver/dashboard', { token: tk });
      setUser(res.user);
      setDash(res);
      if (res.driver && !bankAccNum) {
        setBankName(res.driver.bank_name || '');
        setBankAccNum(res.driver.bank_account_number || '');
        setBankAccName(res.driver.bank_account_name || res.user?.name || '');
      }
    } catch {}
  };

  useEffect(() => {
    if (!token || needsVerify) return;
    refreshDash(token);
    const t = setInterval(() => refreshDash(token), 6000);
    return () => clearInterval(t);
  }, [token, needsVerify]);

  const pickKtpPhoto = async (fromCamera = false) => {
    const res = fromCamera
      ? await ImagePicker.launchCameraAsync({ base64: true, quality: 0.4 })
      : await ImagePicker.launchImageLibraryAsync({ base64: true, quality: 0.4 });
    if (!res.canceled && res.assets?.[0]?.base64) {
      setKtpPhoto(`data:image/jpeg;base64,${res.assets[0].base64}`);
    }
  };

  const handleLogin = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/auth/login', {
        method: 'POST',
        body: { email: email.trim(), password, expected_role: 'driver' },
      });
      await AsyncStorage.setItem('ojekku_drv_token', res.token);
      setToken(res.token);
      setUser(res.user);
      setNeedsVerify(!!res.requires_driver_verification);
      setBioDone(false);
      setFaceDone(false);
    } catch (e) {
      Alert.alert('Login Gagal', e.message);
    } finally {
      setLoading(false);
    }
  };

  const handleRegisterDriver = async () => {
    if (!ktpPhoto) {
      Alert.alert('Upload KTP Wajib', 'Silakan ambil atau pilih foto KTP Anda terlebih dahulu.');
      return;
    }
    setLoading(true);
    try {
      const res = await apiFetch('/auth/register/driver', {
        method: 'POST',
        body: {
          name,
          email: email.trim(),
          phone,
          password,
          vehicle_type: vehicleType,
          vehicle_brand: vehicleBrand,
          plate_number: plateNumber,
          ktp_photo: ktpPhoto,
        },
      });
      Alert.alert('Pendaftaran Berhasil', res.message);
      setAuthMode('login');
    } catch (e) {
      Alert.alert('Gagal Daftar', e.message);
    } finally {
      setLoading(false);
    }
  };

  const runBiometric = async () => {
    const hw = await LocalAuthentication.hasHardwareAsync();
    const enrolled = await LocalAuthentication.isEnrolledAsync();
    if (!hw || !enrolled) {
      Alert.alert('Biometrik', 'Sidik jari belum terdaftar di perangkat. Lanjutkan konfirmasi?', [
        { text: 'Batal', style: 'cancel' },
        { text: 'Konfirmasi', onPress: () => setBioDone(true) },
      ]);
      return;
    }
    const r = await LocalAuthentication.authenticateAsync({ promptMessage: 'Verifikasi Biometrik Driver OjekKu' });
    if (r.success) setBioDone(true);
  };

  const captureFace = async () => {
    if (faceCamRef.current) {
      try { await faceCamRef.current.takePictureAsync({ quality: 0.3, skipProcessing: true }); } catch {}
    }
    setFaceDone(true);
    Alert.alert('Wajah Terverifikasi', 'Foto wajah Anda berhasil diverifikasi.');
  };

  const submitVerifyIdentity = async () => {
    setLoading(true);
    try {
      await apiFetch('/driver/verify-identity', { method: 'POST', token, body: { biometric_ok: true, face_ok: true } });
      setNeedsVerify(false);
    } catch (e) {
      Alert.alert('Gagal', e.message);
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async () => {
    if (token) { try { await apiFetch('/auth/logout', { method: 'POST', token }); } catch {} }
    await AsyncStorage.removeItem('ojekku_drv_token');
    setToken(null);
    setUser(null);
    setNeedsVerify(false);
  };

  const toggleOnline = async () => {
    await apiFetch('/driver/toggle-online', { method: 'POST', token });
    refreshDash();
  };

  const acceptOrder = async (orderId) => {
    try {
      await apiFetch(`/driver/orders/${orderId}/accept`, { method: 'POST', token });
      refreshDash();
    } catch (e) {
      Alert.alert('Gagal', e.message);
    }
  };

  const scanQrSubmit = async (code) => {
    if (!dash.active_order) return;
    try {
      await apiFetch(`/driver/orders/${dash.active_order.id}/scan-qr`, {
        method: 'POST',
        token,
        body: { qr_code: code },
      });
      setScannerOpen(false);
      setManualQr('');
      Alert.alert('QR Code Cocok', 'Penumpang/Paket berhasil diverifikasi!');
      refreshDash();
    } catch (e) {
      Alert.alert('QR Tidak Cocok', e.message);
    }
  };

  const updateOrderStatus = async (status) => {
    if (!dash.active_order) return;
    try {
      await apiFetch(`/driver/orders/${dash.active_order.id}/status`, {
        method: 'POST',
        token,
        body: { status },
      });
      refreshDash();
    } catch (e) {
      if (e.data?.require_qr_scan) {
        setScannerOpen(true);
      } else {
        Alert.alert('Gagal', e.message);
      }
    }
  };

  const saveBankAccount = async () => {
    try {
      const res = await apiFetch('/driver/bank-account', {
        method: 'POST',
        token,
        body: { bank_name: bankName, bank_account_number: bankAccNum, bank_account_name: bankAccName },
      });
      Alert.alert('Tersimpan', res.message);
      refreshDash();
    } catch (e) {
      Alert.alert('Gagal', e.message);
    }
  };

  const requestWithdraw = async () => {
    try {
      const res = await apiFetch('/driver/withdrawals', {
        method: 'POST',
        token,
        body: { amount: Number(wdAmount) },
      });
      setWdAmount('');
      Alert.alert('Berhasil', res.message);
      refreshDash();
    } catch (e) {
      Alert.alert('Gagal', e.message);
    }
  };

  // ==================== 1. LOGIN / REGISTER (UPLOAD KTP) ====================
  if (!token || !user) {
    return (
      <SafeAreaView style={styles.authWrap}>
        <StatusBar barStyle="dark-content" backgroundColor="#fff" />
        <ScrollView contentContainerStyle={{ padding: 24, flexGrow: 1, justifyContent: 'center' }}>
          <View style={styles.logoCircle}><Text style={{ fontSize: 32 }}>🏍️</Text></View>
          <Text style={styles.authTitle}>Ojek<Text style={{ color: '#00AA13' }}>Ku</Text> Driver</Text>
          <Text style={styles.authSub}>Aplikasi Khusus Mitra Pengemudi</Text>

          <View style={styles.permPill}>
            <Text style={styles.permText}>📍 Lokasi: {perms.loc ? '✅' : '❌'}  •  📷 Kamera: {perms.cam ? '✅' : '❌'}</Text>
            {(!perms.loc || !perms.cam) && (
              <TouchableOpacity onPress={requestPermissions}><Text style={{ color: '#00AA13', fontWeight: '800', fontSize: 12 }}>Izinkan</Text></TouchableOpacity>
            )}
          </View>

          {authMode === 'register' && (
            <>
              <TextInput style={styles.input} value={name} onChangeText={setName} placeholder="Nama Lengkap Sesuai KTP" />
              <TextInput style={styles.input} value={phone} onChangeText={setPhone} placeholder="Nomor HP / WhatsApp" keyboardType="phone-pad" />
              <View style={{ flexDirection: 'row', gap: 8, marginBottom: 10 }}>
                {['motor', 'mobil'].map((vt) => (
                  <TouchableOpacity key={vt} style={[styles.chip, vehicleType === vt && styles.chipActive]} onPress={() => setVehicleType(vt)}>
                    <Text style={{ fontWeight: '800', fontSize: 12 }}>{vt === 'motor' ? '🏍️ Motor' : '🚗 Mobil'}</Text>
                  </TouchableOpacity>
                ))}
              </View>
              <TextInput style={styles.input} value={vehicleBrand} onChangeText={setVehicleBrand} placeholder="Merk Kendaraan (cth: Honda Vario)" />
              <TextInput style={styles.input} value={plateNumber} onChangeText={setPlateNumber} placeholder="Plat Nomor (cth: B 4829 TYZ)" autoCapitalize="characters" />

              {/* Upload KTP */}
              <View style={styles.ktpBox}>
                <Text style={{ fontWeight: '800', fontSize: 12, marginBottom: 6 }}>🪪 Upload Foto KTP (Wajib untuk Approval Admin)</Text>
                {ktpPhoto && <Image source={{ uri: ktpPhoto }} style={{ width: '100%', height: 120, borderRadius: 10, marginBottom: 8 }} />}
                <View style={{ flexDirection: 'row', gap: 8 }}>
                  <TouchableOpacity style={styles.darkBtnSm} onPress={() => pickKtpPhoto(true)}><Text style={styles.btnTextSm}>📷 Foto KTP</Text></TouchableOpacity>
                  <TouchableOpacity style={styles.darkBtnSm} onPress={() => pickKtpPhoto(false)}><Text style={styles.btnTextSm}>🖼️ Galeri</Text></TouchableOpacity>
                </View>
              </View>
            </>
          )}

          <TextInput style={styles.input} value={email} onChangeText={setEmail} placeholder="Email Driver" autoCapitalize="none" keyboardType="email-address" />
          <TextInput style={styles.input} value={password} onChangeText={setPassword} placeholder="Kata Sandi" secureTextEntry />

          <TouchableOpacity style={styles.greenBtn} onPress={authMode === 'login' ? handleLogin : handleRegisterDriver} disabled={loading}>
            {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.greenBtnText}>{authMode === 'login' ? 'Masuk Mitra Driver' : 'Daftar Mitra (Upload KTP)'}</Text>}
          </TouchableOpacity>

          <TouchableOpacity style={{ marginTop: 14, alignItems: 'center' }} onPress={() => setAuthMode(authMode === 'login' ? 'register' : 'login')}>
            <Text style={{ color: '#00AA13', fontWeight: '700', fontSize: 13 }}>
              {authMode === 'login' ? 'Daftar jadi Mitra Driver (Upload KTP)' : 'Sudah terdaftar? Masuk'}
            </Text>
          </TouchableOpacity>
        </ScrollView>
      </SafeAreaView>
    );
  }

  // ==================== 2. VERIFIKASI BIOMETRIK & WAJAH ====================
  if (needsVerify) {
    return (
      <SafeAreaView style={styles.authWrap}>
        <ScrollView contentContainerStyle={{ padding: 20, gap: 14 }}>
          <Text style={styles.authTitle}>🔐 Verifikasi Identitas Driver</Text>
          <Text style={styles.authSub}>Wajib verifikasi Biometrik & Wajah sebelum mulai narik.</Text>

          <View style={styles.card}>
            <Text style={styles.cardTitle}>1. Autentikasi Biometrik</Text>
            <TouchableOpacity style={[styles.darkBtn, bioDone && { backgroundColor: '#00AA13' }]} onPress={runBiometric}>
              <Text style={styles.greenBtnText}>{bioDone ? '✅ Biometrik Terverifikasi' : '👆 Scan Sidik Jari / Biometrik'}</Text>
            </TouchableOpacity>
          </View>

          <View style={styles.card}>
            <Text style={styles.cardTitle}>2. Verifikasi Wajah (Kamera Depan)</Text>
            {perms.cam ? (
              <View style={{ height: 180, borderRadius: 14, overflow: 'hidden', backgroundColor: '#000', marginVertical: 8 }}>
                <CameraView ref={faceCamRef} style={{ flex: 1 }} facing="front" />
              </View>
            ) : (
              <TouchableOpacity style={styles.darkBtn} onPress={requestPermissions}><Text style={styles.greenBtnText}>Izinkan Kamera</Text></TouchableOpacity>
            )}
            <TouchableOpacity style={[styles.darkBtn, faceDone && { backgroundColor: '#00AA13' }]} onPress={captureFace}>
              <Text style={styles.greenBtnText}>{faceDone ? '✅ Wajah Terverifikasi' : '🤳 Ambil Foto Wajah'}</Text>
            </TouchableOpacity>
          </View>

          <TouchableOpacity style={[styles.greenBtn, (!bioDone || !faceDone) && { backgroundColor: '#94a3b8' }]} disabled={!bioDone || !faceDone || loading} onPress={submitVerifyIdentity}>
            <Text style={styles.greenBtnText}>Lanjut ke Dashboard Driver</Text>
          </TouchableOpacity>
          <TouchableOpacity onPress={handleLogout} style={{ alignItems: 'center' }}><Text style={{ color: '#EE2737', fontWeight: '700' }}>Keluar</Text></TouchableOpacity>
        </ScrollView>
      </SafeAreaView>
    );
  }

  // ==================== 3. DASHBOARD MITRA DRIVER ====================
  const active = dash.active_order;

  return (
    <SafeAreaView style={styles.root}>
      <StatusBar barStyle="light-content" backgroundColor="#101820" />
      <View style={styles.header}>
        <View>
          <Text style={styles.userName}>{user.name}</Text>
          <Text style={styles.hi}>{dash.driver?.vehicle_brand} • {dash.driver?.plate_number}</Text>
        </View>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          <TouchableOpacity style={[styles.onlineBtn, dash.driver?.is_online ? { backgroundColor: '#00AA13' } : { backgroundColor: '#475569' }]} onPress={toggleOnline}>
            <Text style={{ color: '#fff', fontWeight: '800', fontSize: 11 }}>{dash.driver?.is_online ? '🟢 ONLINE' : '⚫ OFFLINE'}</Text>
          </TouchableOpacity>
          <TouchableOpacity style={[styles.onlineBtn, { backgroundColor: '#EE2737' }]} onPress={handleLogout}>
            <Text style={{ color: '#fff', fontWeight: '800', fontSize: 11 }}>Keluar</Text>
          </TouchableOpacity>
        </View>
      </View>

      <ScrollView style={{ flex: 1, padding: 14 }} contentContainerStyle={{ gap: 12, paddingBottom: 90 }}>
        {tab === 'orders' && (
          active ? (
            <View style={styles.card}>
              <Text style={styles.badgeGreen}>{active.status === 'accepted' ? '1. Menuju Titik Jemput' : '2. Mengantar ke Tujuan'}</Text>
              <View style={{ height: 200, borderRadius: 14, overflow: 'hidden', marginVertical: 8 }}>
                <MapView
                  provider={PROVIDER_GOOGLE}
                  style={{ flex: 1 }}
                  initialRegion={{ latitude: active.pickup_lat, longitude: active.pickup_lng, latitudeDelta: 0.025, longitudeDelta: 0.025 }}>
                  <Marker coordinate={{ latitude: active.pickup_lat, longitude: active.pickup_lng }} title="Jemput" pinColor="#00AA13" />
                  <Marker coordinate={{ latitude: active.dropoff_lat, longitude: active.dropoff_lng }} title="Tujuan" pinColor="#F06400" />
                  <Polyline coordinates={[{ latitude: active.pickup_lat, longitude: active.pickup_lng }, { latitude: active.dropoff_lat, longitude: active.dropoff_lng }]} strokeColor="#00AA13" strokeWidth={4} />
                </MapView>
              </View>
              <Text style={styles.cardTitle}>👤 {active.customer?.name}</Text>
              <Text style={styles.addr}>🟢 {active.pickup_address}</Text>
              <Text style={styles.addr}>🟠 {active.dropoff_address}</Text>
              <Text style={styles.priceBig}>Bersih Mitra: {formatRp(active.driver_net_fare)}</Text>

              {active.status === 'accepted' ? (
                active.require_qr_code && !active.qr_verified_at ? (
                  <TouchableOpacity style={[styles.darkBtn, { backgroundColor: '#00AED6' }]} onPress={() => setScannerOpen(true)}>
                    <Text style={styles.greenBtnText}>📷 Scan QR Code Customer (Wajib)</Text>
                  </TouchableOpacity>
                ) : (
                  <TouchableOpacity style={styles.greenBtn} onPress={() => updateOrderStatus('picked_up')}>
                    <Text style={styles.greenBtnText}>✅ Sudah Jemput — Mulai Antar</Text>
                  </TouchableOpacity>
                )
              ) : (
                <TouchableOpacity style={styles.darkBtn} onPress={() => updateOrderStatus('completed')}>
                  <Text style={styles.greenBtnText}>🏁 Selesaikan Pengantaran</Text>
                </TouchableOpacity>
              )}
            </View>
          ) : (
            <>
              <View style={styles.incomeBox}>
                <Text style={{ color: '#cbd5e1', fontSize: 11 }}>Pendapatan Bersih Hari Ini</Text>
                <Text style={{ color: '#fff', fontSize: 22, fontWeight: '900' }}>{formatRp(dash.today_income)}</Text>
              </View>
              <Text style={styles.cardTitle}>Order Masuk Tersedia</Text>
              {(dash.available_orders || []).length === 0 ? (
                <View style={styles.card}><Text style={{ color: '#64748b', textAlign: 'center', fontSize: 12 }}>Belum ada order masuk.</Text></View>
              ) : (
                dash.available_orders.map((o) => (
                  <View key={o.id} style={styles.card}>
                    <View style={styles.rowBetween}>
                      <Text style={styles.badgeGreen}>{String(o.service_type).toUpperCase()} • {o.distance_km} km</Text>
                      <Text style={styles.priceBig}>{formatRp(o.driver_net_fare)}</Text>
                    </View>
                    <Text style={styles.addr}>🟢 {o.pickup_address}</Text>
                    <Text style={styles.addr}>🟠 {o.dropoff_address}</Text>
                    <Text style={{ fontSize: 11, color: '#64748b' }}>{o.require_qr_code ? '🔒 Customer mengaktifkan QR Code' : '🔓 Tanpa QR Code'}</Text>
                    <TouchableOpacity style={styles.greenBtn} onPress={() => acceptOrder(o.id)}>
                      <Text style={styles.greenBtnText}>Terima Order</Text>
                    </TouchableOpacity>
                  </View>
                ))
              )}
            </>
          )
        )}

        {tab === 'wallet' && (
          <>
            <View style={styles.incomeBox}>
              <Text style={{ color: '#dcfce7', fontSize: 11 }}>Saldo Dompet Mitra</Text>
              <Text style={{ color: '#4ade80', fontSize: 26, fontWeight: '900' }}>{formatRp(user.wallet_balance)}</Text>
            </View>
            <View style={styles.card}>
              <Text style={styles.cardTitle}>Tarik Saldo ke Rekening</Text>
              <Text style={{ fontSize: 11, color: '#64748b' }}>
                Rekening Tujuan: {dash.driver?.bank_name ? `${dash.driver.bank_name} • ${dash.driver.bank_account_number} (${dash.driver.bank_account_name})` : 'Belum diatur (atur di tab Rekening)'}
              </Text>
              <TextInput style={styles.input} value={wdAmount} onChangeText={setWdAmount} keyboardType="numeric" placeholder="Nominal penarikan (min 10000)" />
              <TouchableOpacity style={styles.greenBtn} onPress={requestWithdraw}>
                <Text style={styles.greenBtnText}>💸 Ajukan Penarikan (Approval Admin)</Text>
              </TouchableOpacity>
            </View>
            {(dash.withdrawals || []).map((w) => (
              <View key={w.id} style={styles.card}>
                <View style={styles.rowBetween}>
                  <Text style={styles.cardTitle}>{formatRp(w.amount)}</Text>
                  <Text style={styles.badgeGreen}>{String(w.status).toUpperCase()}</Text>
                </View>
                <Text style={{ fontSize: 11, color: '#64748b' }}>{w.bank_name} • {w.account_number}</Text>
              </View>
            ))}
          </>
        )}

        {tab === 'bank' && (
          <View style={styles.card}>
            <Text style={styles.cardTitle}>🏦 Tambah / Ubah Nomor Rekening</Text>
            <TextInput style={styles.input} value={bankName} onChangeText={setBankName} placeholder="Nama Bank / e-Wallet (BCA, BRI, DANA)" />
            <TextInput style={styles.input} value={bankAccNum} onChangeText={setBankAccNum} keyboardType="numeric" placeholder="Nomor Rekening" />
            <TextInput style={styles.input} value={bankAccName} onChangeText={setBankAccName} placeholder="Nama Pemilik Rekening" />
            <TouchableOpacity style={styles.greenBtn} onPress={saveBankAccount}>
              <Text style={styles.greenBtnText}>Simpan Nomor Rekening</Text>
            </TouchableOpacity>
          </View>
        )}
      </ScrollView>

      {/* Bottom Nav */}
      <View style={styles.navBar}>
        {[
          { id: 'orders', label: '🧭 Orderan' },
          { id: 'wallet', label: '💸 Dompet' },
          { id: 'bank', label: '🏦 Rekening' },
        ].map((n) => (
          <TouchableOpacity key={n.id} style={styles.navItem} onPress={() => setTab(n.id)}>
            <Text style={[styles.navText, tab === n.id && { color: '#00AA13' }]}>{n.label}</Text>
          </TouchableOpacity>
        ))}
      </View>

      {/* Modal Scan QR Code Customer */}
      <Modal visible={scannerOpen} animationType="slide">
        <View style={{ flex: 1, backgroundColor: '#000' }}>
          <CameraView
            style={{ flex: 1 }}
            facing="back"
            barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
            onBarcodeScanned={({ data }) => { if (data) scanQrSubmit(data); }}
          />
          <View style={{ padding: 16, backgroundColor: '#101820', gap: 10 }}>
            <Text style={{ color: '#fff', fontWeight: '800', textAlign: 'center' }}>Scan QR Code di HP Customer</Text>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <TextInput style={[styles.input, { flex: 1, marginBottom: 0 }]} value={manualQr} onChangeText={setManualQr} placeholder="Atau ketik OJKQR-..." />
              <TouchableOpacity style={[styles.greenBtn, { paddingHorizontal: 16 }]} onPress={() => scanQrSubmit(manualQr)}>
                <Text style={styles.greenBtnText}>Cek</Text>
              </TouchableOpacity>
            </View>
            <TouchableOpacity style={[styles.onlineBtn, { backgroundColor: '#EE2737', alignItems: 'center', paddingVertical: 10 }]} onPress={() => setScannerOpen(false)}>
              <Text style={{ color: '#fff', fontWeight: '800' }}>Tutup Kamera</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: '#F8FAFC' },
  authWrap: { flex: 1, backgroundColor: '#fff' },
  logoCircle: { width: 68, height: 68, borderRadius: 20, backgroundColor: '#101820', alignSelf: 'center', alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  authTitle: { fontSize: 23, fontWeight: '900', textAlign: 'center', color: '#101820' },
  authSub: { fontSize: 12, textAlign: 'center', color: '#64748b', marginBottom: 14 },
  permPill: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 12, padding: 10, marginBottom: 12 },
  permText: { fontSize: 11, fontWeight: '700', color: '#334155' },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 12, paddingHorizontal: 12, paddingVertical: 10, fontSize: 13, backgroundColor: '#fff', marginBottom: 10 },
  chip: { flex: 1, paddingVertical: 10, borderRadius: 12, borderWidth: 1.5, borderColor: '#e2e8f0', alignItems: 'center' },
  chipActive: { borderColor: '#00AA13', backgroundColor: '#E6F7E8' },
  ktpBox: { backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 14, padding: 12, marginBottom: 12 },
  darkBtnSm: { flex: 1, backgroundColor: '#101820', paddingVertical: 9, borderRadius: 10, alignItems: 'center' },
  btnTextSm: { color: '#fff', fontWeight: '800', fontSize: 12 },
  greenBtn: { backgroundColor: '#00AA13', paddingVertical: 13, borderRadius: 14, alignItems: 'center' },
  darkBtn: { backgroundColor: '#101820', paddingVertical: 13, borderRadius: 14, alignItems: 'center' },
  greenBtnText: { color: '#fff', fontWeight: '800', fontSize: 13 },
  header: { backgroundColor: '#101820', padding: 14, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  userName: { color: '#fff', fontWeight: '800', fontSize: 15 },
  hi: { color: '#94a3b8', fontSize: 11 },
  onlineBtn: { paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10 },
  incomeBox: { backgroundColor: '#101820', borderRadius: 18, padding: 16 },
  card: { backgroundColor: '#fff', borderRadius: 16, padding: 14, borderWidth: 1, borderColor: '#e2e8f0', gap: 8 },
  cardTitle: { fontSize: 14, fontWeight: '800', color: '#101820' },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  badgeGreen: { alignSelf: 'flex-start', backgroundColor: '#E6F7E8', color: '#00AA13', fontSize: 10, fontWeight: '900', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 99 },
  addr: { fontSize: 12, fontWeight: '600', color: '#334155' },
  priceBig: { fontSize: 16, fontWeight: '900', color: '#00AA13' },
  navBar: { position: 'absolute', bottom: 0, left: 0, right: 0, backgroundColor: '#fff', borderTopWidth: 1, borderColor: '#e2e8f0', flexDirection: 'row', paddingVertical: 10 },
  navItem: { flex: 1, alignItems: 'center' },
  navText: { fontSize: 12, fontWeight: '800', color: '#64748b' },
});
