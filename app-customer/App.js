import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  Modal,
  SafeAreaView,
  ScrollView,
  StatusBar,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Location from 'expo-location';
import MapView, { Marker, Polyline, PROVIDER_GOOGLE } from 'react-native-maps';
import { apiFetch, formatRp } from './src/api';

export default function App() {
  const [token, setToken] = useState(null);
  const [user, setUser] = useState(null);
  const [authMode, setAuthMode] = useState('login'); // login | register
  const [tab, setTab] = useState('home'); // home | orders | account
  const [locGranted, setLocGranted] = useState(false);

  // Auth form
  const [name, setName] = useState('');
  const [email, setEmail] = useState('customer@ojekku.id');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('password');
  const [loading, setLoading] = useState(false);

  // Dashboard & Order state
  const [dash, setDash] = useState({ active_order: null, history: [], topups: [] });
  const [serviceType, setServiceType] = useState('motor'); // motor | mobil | paket_makanan
  const [subType, setSubType] = useState('Kirim Paket');
  const [itemNote, setItemNote] = useState('');
  const [requireQr, setRequireQr] = useState(true);
  const [paymentMethod, setPaymentMethod] = useState('OJEKPAY');
  const [pickup, setPickup] = useState({ lat: -6.2146, lng: 106.8205, address: 'Jl. Jenderal Sudirman Kav. 21' });
  const [dropoff, setDropoff] = useState({ lat: -6.2215, lng: 106.8350, address: 'Apartemen Taman Rasuna Tower 5' });
  const [estimate, setEstimate] = useState({ distance_km: 2.8, fare: 11000, eta_minutes: 8 });
  const [topupModal, setTopupModal] = useState(false);
  const [topupAmount, setTopupAmount] = useState('50000');

  const requestLocation = async () => {
    const { status } = await Location.requestForegroundPermissionsAsync();
    const ok = status === 'granted';
    setLocGranted(ok);
    if (ok) {
      const pos = await Location.getCurrentPositionAsync({});
      setPickup({
        lat: Number(pos.coords.latitude.toFixed(6)),
        lng: Number(pos.coords.longitude.toFixed(6)),
        address: `Lokasi GPS (${pos.coords.latitude.toFixed(4)}, ${pos.coords.longitude.toFixed(4)})`,
      });
    }
  };

  useEffect(() => {
    (async () => {
      await requestLocation();
      const saved = await AsyncStorage.getItem('ojekku_cust_token');
      if (saved) {
        try {
          const res = await apiFetch('/customer/dashboard', { token: saved });
          setToken(saved);
          setUser(res.user);
          setDash(res);
        } catch {
          await AsyncStorage.removeItem('ojekku_cust_token');
        }
      }
    })();
  }, []);

  const refreshDashboard = async (tk = token) => {
    if (!tk) return;
    try {
      const res = await apiFetch('/customer/dashboard', { token: tk });
      setUser(res.user);
      setDash(res);
    } catch {}
  };

  useEffect(() => {
    if (!token) return;
    const t = setInterval(() => refreshDashboard(token), 6000);
    return () => clearInterval(t);
  }, [token]);

  useEffect(() => {
    (async () => {
      try {
        const est = await apiFetch('/orders/estimate', {
          method: 'POST',
          body: {
            pickup_lat: pickup.lat,
            pickup_lng: pickup.lng,
            dropoff_lat: dropoff.lat,
            dropoff_lng: dropoff.lng,
            service_type: serviceType,
          },
        });
        setEstimate(est);
      } catch {}
    })();
  }, [pickup.lat, pickup.lng, dropoff.lat, dropoff.lng, serviceType]);

  const handleLogin = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/auth/login', {
        method: 'POST',
        body: { email: email.trim(), password, expected_role: 'customer' },
      });
      await AsyncStorage.setItem('ojekku_cust_token', res.token);
      setToken(res.token);
      setUser(res.user);
      refreshDashboard(res.token);
    } catch (e) {
      Alert.alert('Login Gagal', e.message);
    } finally {
      setLoading(false);
    }
  };

  const handleRegister = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/auth/register/customer', {
        method: 'POST',
        body: { name, email: email.trim(), phone, password },
      });
      Alert.alert('Pendaftaran Berhasil', res.message);
      setAuthMode('login');
    } catch (e) {
      Alert.alert('Gagal Daftar', e.message);
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async () => {
    if (token) { try { await apiFetch('/auth/logout', { method: 'POST', token }); } catch {} }
    await AsyncStorage.removeItem('ojekku_cust_token');
    setToken(null);
    setUser(null);
  };

  const handleCreateOrder = async () => {
    setLoading(true);
    try {
      await apiFetch('/customer/orders', {
        method: 'POST',
        token,
        body: {
          service_type: serviceType,
          sub_type: serviceType === 'paket_makanan' ? subType : null,
          item_note: itemNote || null,
          pickup_address: pickup.address,
          pickup_lat: pickup.lat,
          pickup_lng: pickup.lng,
          dropoff_address: dropoff.address,
          dropoff_lat: dropoff.lat,
          dropoff_lng: dropoff.lng,
          payment_method: paymentMethod,
          require_qr_code: requireQr,
        },
      });
      refreshDashboard();
      Alert.alert('Order Dibuat', 'Mencari Mitra Driver terdekat...');
    } catch (e) {
      Alert.alert('Gagal Pesan', e.message);
    } finally {
      setLoading(false);
    }
  };

  const handleToggleOrderQr = async (orderId) => {
    await apiFetch(`/customer/orders/${orderId}/toggle-qr`, { method: 'POST', token });
    refreshDashboard();
  };

  const handleCancelOrder = async (orderId) => {
    await apiFetch(`/customer/orders/${orderId}/cancel`, { method: 'POST', token });
    refreshDashboard();
  };

  const handleRequestTopup = async () => {
    try {
      const res = await apiFetch('/customer/topups', {
        method: 'POST',
        token,
        body: { amount: Number(topupAmount), payment_method: 'Transfer Bank / QRIS' },
      });
      setTopupModal(false);
      Alert.alert('Top Up Diajukan', res.message);
      refreshDashboard();
    } catch (e) {
      Alert.alert('Gagal Top Up', e.message);
    }
  };

  if (!token || !user) {
    return (
      <SafeAreaView style={styles.authWrap}>
        <StatusBar barStyle="dark-content" backgroundColor="#fff" />
        <ScrollView contentContainerStyle={{ padding: 24, flexGrow: 1, justifyContent: 'center' }}>
          <View style={styles.logoCircle}><Text style={{ fontSize: 34 }}>🛵</Text></View>
          <Text style={styles.authTitle}>Ojek<Text style={{ color: '#00AA13' }}>Ku</Text> Customer</Text>
          <Text style={styles.authSub}>Aplikasi Khusus Pelanggan • Google Maps</Text>

          <View style={styles.permPill}>
            <Text style={styles.permText}>📍 Izin Lokasi: {locGranted ? '✅ Aktif' : '❌ Belum Diizinkan'}</Text>
            {!locGranted && (
              <TouchableOpacity onPress={requestLocation}><Text style={styles.permLink}>Izinkan</Text></TouchableOpacity>
            )}
          </View>

          {authMode === 'register' && (
            <>
              <TextInput style={styles.input} value={name} onChangeText={setName} placeholder="Nama Lengkap" />
              <TextInput style={styles.input} value={phone} onChangeText={setPhone} placeholder="Nomor HP / WhatsApp" keyboardType="phone-pad" />
            </>
          )}
          <TextInput style={styles.input} value={email} onChangeText={setEmail} placeholder="Email" autoCapitalize="none" keyboardType="email-address" />
          <TextInput style={styles.input} value={password} onChangeText={setPassword} placeholder="Kata Sandi" secureTextEntry />

          <TouchableOpacity style={styles.greenBtn} onPress={authMode === 'login' ? handleLogin : handleRegister} disabled={loading}>
            {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.greenBtnText}>{authMode === 'login' ? 'Masuk Pelanggan' : 'Daftar Akun (Approval Admin)'}</Text>}
          </TouchableOpacity>

          <TouchableOpacity style={{ marginTop: 14, alignItems: 'center' }} onPress={() => setAuthMode(authMode === 'login' ? 'register' : 'login')}>
            <Text style={{ color: '#00AA13', fontWeight: '700', fontSize: 13 }}>
              {authMode === 'login' ? 'Belum punya akun? Daftar Customer' : 'Sudah punya akun? Masuk'}
            </Text>
          </TouchableOpacity>
        </ScrollView>
      </SafeAreaView>
    );
  }

  const active = dash.active_order;
  const qrImgUrl = active?.qr_code_value
    ? `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(active.qr_code_value)}`
    : null;

  return (
    <SafeAreaView style={styles.root}>
      <StatusBar barStyle="light-content" backgroundColor="#00AA13" />
      <View style={styles.header}>
        <View>
          <Text style={styles.hi}>Selamat Pagi 👋</Text>
          <Text style={styles.userName}>{user.name}</Text>
        </View>
        <TouchableOpacity style={styles.topBtn} onPress={requestLocation}>
          <Text style={styles.topBtnText}>📍 GPS</Text>
        </TouchableOpacity>
      </View>

      {tab === 'home' && (
        <ScrollView style={{ flex: 1 }} contentContainerStyle={{ paddingBottom: 90 }}>
          {/* OjekPay Card */}
          <View style={styles.walletCard}>
            <View>
              <Text style={styles.ojekpayLabel}>OJEKPAY</Text>
              <Text style={styles.walletVal}>{formatRp(user.wallet_balance)}</Text>
            </View>
            <TouchableOpacity style={styles.topupBtn} onPress={() => setTopupModal(true)}>
              <Text style={styles.topupBtnText}>+ Top Up</Text>
            </TouchableOpacity>
          </View>

          {/* Google Maps dengan Marker Draggable */}
          <View style={styles.mapWrap}>
            <MapView
              provider={PROVIDER_GOOGLE}
              style={{ flex: 1 }}
              initialRegion={{
                latitude: active ? active.pickup_lat : pickup.lat,
                longitude: active ? active.pickup_lng : pickup.lng,
                latitudeDelta: 0.025,
                longitudeDelta: 0.025,
              }}>
              <Marker
                coordinate={{ latitude: active ? active.pickup_lat : pickup.lat, longitude: active ? active.pickup_lng : pickup.lng }}
                title="Titik Jemput (Geser)"
                pinColor="#00AA13"
                draggable={!active}
                onDragEnd={(e) => {
                  const c = e.nativeEvent.coordinate;
                  setPickup({ lat: Number(c.latitude.toFixed(6)), lng: Number(c.longitude.toFixed(6)), address: `Jemput (${c.latitude.toFixed(4)}, ${c.longitude.toFixed(4)})` });
                }}
              />
              <Marker
                coordinate={{ latitude: active ? active.dropoff_lat : dropoff.lat, longitude: active ? active.dropoff_lng : dropoff.lng }}
                title="Titik Tujuan (Geser)"
                pinColor="#F06400"
                draggable={!active}
                onDragEnd={(e) => {
                  const c = e.nativeEvent.coordinate;
                  setDropoff({ lat: Number(c.latitude.toFixed(6)), lng: Number(c.longitude.toFixed(6)), address: `Tujuan (${c.latitude.toFixed(4)}, ${c.longitude.toFixed(4)})` });
                }}
              />
              <Polyline
                coordinates={[
                  { latitude: active ? active.pickup_lat : pickup.lat, longitude: active ? active.pickup_lng : pickup.lng },
                  { latitude: active ? active.dropoff_lat : dropoff.lat, longitude: active ? active.dropoff_lng : dropoff.lng },
                ]}
                strokeColor="#00AA13"
                strokeWidth={4}
              />
            </MapView>
            {!active && (
              <View style={styles.dragChip}>
                <Text style={{ fontSize: 10, fontWeight: '700', color: '#101820' }}>Tahan & geser pin di Google Maps</Text>
              </View>
            )}
          </View>

          <View style={{ padding: 14, gap: 12 }}>
            {active ? (
              <View style={styles.activeBox}>
                <View style={styles.rowBetween}>
                  <Text style={styles.badgeGreen}>{String(active.status).toUpperCase()}</Text>
                  <Text style={{ fontSize: 11, fontWeight: '700', color: '#64748b' }}>#{active.order_code}</Text>
                </View>
                <Text style={styles.addr}>🟢 {active.pickup_address}</Text>
                <Text style={styles.addr}>🟠 {active.dropoff_address}</Text>
                <Text style={styles.priceBig}>{formatRp(active.fare)} • {active.payment_method}</Text>

                {/* Toggle QR Code ON/OFF */}
                <View style={styles.switchRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.switchTitle}>QR Code Penjemputan</Text>
                    <Text style={styles.switchSub}>{active.require_qr_code ? 'Aktif (Driver wajib scan)' : 'Nonaktif'}</Text>
                  </View>
                  <Switch value={!!active.require_qr_code} onValueChange={() => handleToggleOrderQr(active.id)} trackColor={{ true: '#00AA13' }} />
                </View>

                {active.require_qr_code && qrImgUrl && (
                  <View style={styles.qrBox}>
                    <Image source={{ uri: qrImgUrl }} style={{ width: 165, height: 165 }} />
                    <Text style={{ fontWeight: '800', marginTop: 4 }}>{active.qr_code_value}</Text>
                    <Text style={{ fontSize: 11, color: '#64748b' }}>
                      {active.qr_verified_at ? '✅ Sudah di-scan driver' : 'Tunjukkan QR ini ke Driver saat jemput'}
                    </Text>
                  </View>
                )}

                {['searching', 'accepted'].includes(active.status) && (
                  <TouchableOpacity style={styles.cancelBtn} onPress={() => handleCancelOrder(active.id)}>
                    <Text style={{ color: '#EE2737', fontWeight: '800', fontSize: 12 }}>Batalkan Pesanan</Text>
                  </TouchableOpacity>
                )}
              </View>
            ) : (
              <>
                {/* 3 Layanan Inti */}
                <View style={styles.svcRow}>
                  {[
                    { id: 'motor', icon: '🏍️', label: 'Ojek Motor' },
                    { id: 'mobil', icon: '🚗', label: 'Ojek Mobil' },
                    { id: 'paket_makanan', icon: '📦', label: 'Paket & Makan' },
                  ].map((s) => (
                    <TouchableOpacity key={s.id} style={[styles.svcCard, serviceType === s.id && styles.svcActive]} onPress={() => setServiceType(s.id)}>
                      <Text style={{ fontSize: 22 }}>{s.icon}</Text>
                      <Text style={styles.svcLabel}>{s.label}</Text>
                    </TouchableOpacity>
                  ))}
                </View>

                {serviceType === 'paket_makanan' && (
                  <View style={styles.subBox}>
                    <View style={styles.svcRow}>
                      {['Kirim Paket', 'Antar Makanan'].map((st) => (
                        <TouchableOpacity key={st} style={[styles.subChip, subType === st && styles.subChipActive]} onPress={() => setSubType(st)}>
                          <Text style={{ fontSize: 11, fontWeight: '800', color: subType === st ? '#fff' : '#F06400' }}>{st}</Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                    <TextInput style={[styles.input, { marginTop: 8, marginBottom: 0 }]} value={itemNote} onChangeText={setItemNote} placeholder="Catatan barang/menu (cth: Nasi Goreng 2x)" />
                  </View>
                )}

                <TextInput style={styles.input} value={pickup.address} onChangeText={(t) => setPickup({ ...pickup, address: t })} placeholder="Alamat Jemput" />
                <TextInput style={styles.input} value={dropoff.address} onChangeText={(t) => setDropoff({ ...dropoff, address: t })} placeholder="Alamat Tujuan" />

                {/* Switch Aktifkan/Nonaktifkan QR Code */}
                <View style={styles.switchRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.switchTitle}>Aktifkan QR Code Penjemputan</Text>
                    <Text style={styles.switchSub}>Driver wajib scan QR saat menjemput Anda</Text>
                  </View>
                  <Switch value={requireQr} onValueChange={setRequireQr} trackColor={{ true: '#00AA13' }} />
                </View>

                <View style={styles.svcRow}>
                  {['OJEKPAY', 'CASH'].map((pm) => (
                    <TouchableOpacity key={pm} style={[styles.payChip, paymentMethod === pm && styles.svcActive]} onPress={() => setPaymentMethod(pm)}>
                      <Text style={{ fontSize: 12, fontWeight: '800' }}>{pm === 'OJEKPAY' ? '💳 OjekPay' : '💵 Tunai'}</Text>
                    </TouchableOpacity>
                  ))}
                </View>

                <View style={styles.orderBar}>
                  <View>
                    <Text style={{ color: '#cbd5e1', fontSize: 11 }}>{estimate.distance_km} km • {estimate.eta_minutes} mnt</Text>
                    <Text style={{ color: '#4ade80', fontSize: 20, fontWeight: '900' }}>{formatRp(estimate.fare)}</Text>
                  </View>
                  <TouchableOpacity style={styles.ctaBtn} onPress={handleCreateOrder} disabled={loading}>
                    <Text style={{ color: '#101820', fontWeight: '900', fontSize: 13 }}>Pesan Sekarang</Text>
                  </TouchableOpacity>
                </View>
              </>
            )}
          </View>
        </ScrollView>
      )}

      {tab === 'orders' && (
        <ScrollView style={{ flex: 1, padding: 14 }} contentContainerStyle={{ gap: 10, paddingBottom: 90 }}>
          <Text style={styles.secTitle}>Riwayat Pesanan & Top Up</Text>
          {(dash.history || []).map((o) => (
            <View key={o.id} style={styles.histCard}>
              <View style={styles.rowBetween}>
                <Text style={{ fontWeight: '800', color: '#00AA13', fontSize: 12 }}>{String(o.service_type).toUpperCase()}</Text>
                <Text style={{ fontSize: 11, fontWeight: '700' }}>{String(o.status).toUpperCase()}</Text>
              </View>
              <Text style={styles.addr}>{o.pickup_address} → {o.dropoff_address}</Text>
              <Text style={{ fontWeight: '800', marginTop: 4 }}>{formatRp(o.fare)}</Text>
            </View>
          ))}
        </ScrollView>
      )}

      {tab === 'account' && (
        <View style={{ flex: 1, padding: 18, gap: 12 }}>
          <View style={styles.histCard}>
            <Text style={styles.secTitle}>{user.name}</Text>
            <Text style={{ color: '#64748b', fontSize: 12 }}>{user.email} • {user.phone}</Text>
            <Text style={{ color: '#00AA13', fontWeight: '800', marginTop: 6 }}>Saldo OjekPay: {formatRp(user.wallet_balance)}</Text>
          </View>
          <TouchableOpacity style={styles.cancelBtn} onPress={handleLogout}>
            <Text style={{ color: '#EE2737', fontWeight: '800' }}>Keluar Akun</Text>
          </TouchableOpacity>
        </View>
      )}

      {/* Bottom Navigation */}
      <View style={styles.navBar}>
        {[
          { id: 'home', label: '🏠 Beranda' },
          { id: 'orders', label: '🧾 Pesanan' },
          { id: 'account', label: '👤 Akun' },
        ].map((n) => (
          <TouchableOpacity key={n.id} style={styles.navItem} onPress={() => setTab(n.id)}>
            <Text style={[styles.navText, tab === n.id && { color: '#00AA13' }]}>{n.label}</Text>
          </TouchableOpacity>
        ))}
      </View>

      {/* Modal Top Up */}
      <Modal visible={topupModal} transparent animationType="slide">
        <View style={styles.modalBg}>
          <View style={styles.modalCard}>
            <Text style={styles.secTitle}>Top Up OjekPay</Text>
            <Text style={{ fontSize: 11, color: '#64748b', marginBottom: 10 }}>Pengajuan top up akan disetujui oleh Admin Wilayah.</Text>
            <TextInput style={[styles.input, { width: '100%' }]} value={topupAmount} onChangeText={setTopupAmount} keyboardType="numeric" placeholder="Nominal (min 10000)" />
            <TouchableOpacity style={[styles.greenBtn, { width: '100%' }]} onPress={handleRequestTopup}>
              <Text style={styles.greenBtnText}>Ajukan Top Up</Text>
            </TouchableOpacity>
            <TouchableOpacity style={{ marginTop: 10 }} onPress={() => setTopupModal(false)}>
              <Text style={{ color: '#64748b', fontWeight: '700' }}>Batal</Text>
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
  logoCircle: { width: 70, height: 70, borderRadius: 20, backgroundColor: '#E6F7E8', alignSelf: 'center', alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  authTitle: { fontSize: 24, fontWeight: '900', textAlign: 'center', color: '#101820' },
  authSub: { fontSize: 12, textAlign: 'center', color: '#64748b', marginBottom: 16 },
  permPill: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 12, padding: 10, marginBottom: 14 },
  permText: { fontSize: 12, fontWeight: '700', color: '#334155' },
  permLink: { fontSize: 12, fontWeight: '800', color: '#00AA13' },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 12, paddingHorizontal: 12, paddingVertical: 10, fontSize: 13, backgroundColor: '#fff', marginBottom: 10 },
  greenBtn: { backgroundColor: '#00AA13', paddingVertical: 13, borderRadius: 14, alignItems: 'center' },
  greenBtnText: { color: '#fff', fontWeight: '800', fontSize: 14 },
  header: { backgroundColor: '#00AA13', paddingHorizontal: 16, paddingVertical: 12, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  hi: { color: '#dcfce7', fontSize: 11 },
  userName: { color: '#fff', fontSize: 16, fontWeight: '800' },
  topBtn: { backgroundColor: '#fff', paddingHorizontal: 12, paddingVertical: 6, borderRadius: 10 },
  topBtnText: { color: '#00AA13', fontWeight: '800', fontSize: 11 },
  walletCard: { margin: 14, marginBottom: 10, backgroundColor: '#fff', borderRadius: 18, padding: 14, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', elevation: 2 },
  ojekpayLabel: { fontSize: 10, fontWeight: '900', color: '#00AED6' },
  walletVal: { fontSize: 18, fontWeight: '900', color: '#101820' },
  topupBtn: { backgroundColor: '#00AA13', paddingHorizontal: 14, paddingVertical: 8, borderRadius: 12 },
  topupBtnText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  mapWrap: { height: 250, marginHorizontal: 14, borderRadius: 18, overflow: 'hidden', borderWidth: 1, borderColor: '#e2e8f0' },
  dragChip: { position: 'absolute', top: 10, left: 10, backgroundColor: 'rgba(255,255,255,0.92)', paddingHorizontal: 10, paddingVertical: 5, borderRadius: 99 },
  svcRow: { flexDirection: 'row', gap: 8 },
  svcCard: { flex: 1, backgroundColor: '#fff', borderRadius: 14, padding: 10, alignItems: 'center', borderWidth: 1.5, borderColor: '#e2e8f0' },
  svcActive: { borderColor: '#00AA13', backgroundColor: '#E6F7E8' },
  svcLabel: { fontSize: 11, fontWeight: '800', color: '#101820', marginTop: 3 },
  subBox: { backgroundColor: '#FFF7ED', borderRadius: 14, padding: 10, borderWidth: 1, borderColor: '#FDBA74' },
  subChip: { flex: 1, paddingVertical: 8, borderRadius: 10, alignItems: 'center', backgroundColor: '#fff', borderWidth: 1, borderColor: '#F06400' },
  subChipActive: { backgroundColor: '#F06400' },
  switchRow: { flexDirection: 'row', alignItems: 'center', backgroundColor: '#fff', padding: 12, borderRadius: 14, borderWidth: 1, borderColor: '#e2e8f0' },
  switchTitle: { fontSize: 13, fontWeight: '800', color: '#101820' },
  switchSub: { fontSize: 11, color: '#64748b' },
  payChip: { flex: 1, backgroundColor: '#fff', paddingVertical: 10, borderRadius: 12, alignItems: 'center', borderWidth: 1.5, borderColor: '#e2e8f0' },
  orderBar: { backgroundColor: '#101820', borderRadius: 18, padding: 14, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  ctaBtn: { backgroundColor: '#4ade80', paddingHorizontal: 16, paddingVertical: 11, borderRadius: 12 },
  activeBox: { backgroundColor: '#E6F7E8', borderRadius: 18, padding: 14, borderWidth: 1.5, borderColor: '#00AA13', gap: 8 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  badgeGreen: { backgroundColor: '#00AA13', color: '#fff', fontSize: 10, fontWeight: '900', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 99 },
  addr: { fontSize: 12, fontWeight: '700', color: '#101820' },
  priceBig: { fontSize: 17, fontWeight: '900', color: '#00880F' },
  qrBox: { backgroundColor: '#fff', borderRadius: 14, padding: 12, alignItems: 'center' },
  cancelBtn: { backgroundColor: '#FEE2E2', paddingVertical: 11, borderRadius: 12, alignItems: 'center' },
  secTitle: { fontSize: 15, fontWeight: '800', color: '#101820', marginBottom: 4 },
  histCard: { backgroundColor: '#fff', borderRadius: 14, padding: 14, borderWidth: 1, borderColor: '#e2e8f0' },
  navBar: { position: 'absolute', bottom: 0, left: 0, right: 0, backgroundColor: '#fff', borderTopWidth: 1, borderColor: '#e2e8f0', flexDirection: 'row', paddingVertical: 10 },
  navItem: { flex: 1, alignItems: 'center' },
  navText: { fontSize: 12, fontWeight: '800', color: '#64748b' },
  modalBg: { flex: 1, backgroundColor: 'rgba(0,0,0,0.55)', justifyContent: 'center', padding: 24 },
  modalCard: { backgroundColor: '#fff', borderRadius: 20, padding: 20, alignItems: 'center' },
});
