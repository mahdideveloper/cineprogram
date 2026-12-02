import { LinearGradient } from 'expo-linear-gradient';
import { router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api, ApiError, Me, saveSession, session } from '@/lib/api';
import { registerPush } from '@/lib/push';
import { Button, C, fa, s, T } from '@/lib/ui';

const toLatin = (v: string) => v.replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)));

export default function Login() {
  const [step, setStep] = useState<'phone' | 'code'>('phone');
  const [phone, setPhone] = useState('');
  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [server, setServer] = useState('');
  const [showServer, setShowServer] = useState(false);

  const send = async () => {
    setBusy(true); setError('');
    try {
      if (server) await saveSession({ apiUrl: server.trim() });
      const r = await api<{ dev_code?: string }>('/auth/otp', { body: { phone: toLatin(phone) } });
      if (r.dev_code) setCode(r.dev_code);
      setStep('code');
    } catch (e) { setError((e as ApiError).message); }
    setBusy(false);
  };

  const verify = async () => {
    setBusy(true); setError('');
    try {
      const r = await api<{ token: string; user: Me }>('/auth/verify', { body: { phone: toLatin(phone), code: toLatin(code), name: name || undefined, device_name: Platform.OS } });
      await saveSession({ token: r.token, tenant: (await session()).tenant || r.user.tenants[0]?.slug || null });
      registerPush();
      router.replace('/(tabs)');
    } catch (e) { setError((e as ApiError).message); }
    setBusy(false);
  };

  return (
    <SafeAreaView style={s.screen}>
      <LinearGradient colors={['rgba(255,181,71,0.25)', 'transparent']} style={{ position: 'absolute', top: 0, left: 0, right: 0, height: 360 }} />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, justifyContent: 'center', padding: 24, gap: 14 }}>
        <View style={{ alignItems: 'center', marginBottom: 24 }}>
          <LinearGradient colors={[C.gold, C.rose]} style={{ width: 72, height: 72, borderRadius: 24, alignItems: 'center', justifyContent: 'center' }}>
            <T size={34} bold style={{ color: '#07070c', textAlign: 'center' }}>🎬</T>
          </LinearGradient>
          <T size={28} bold style={{ marginTop: 16, textAlign: 'center' }}>سینه‌پروگرام</T>
          <T dim style={{ textAlign: 'center', marginTop: 4 }}>آفیش، حضور و ارتباط تیم تولید</T>
        </View>

        {step === 'phone' ? (
          <>
            <T dim>شماره موبایل</T>
            <TextInput value={phone} onChangeText={setPhone} keyboardType="phone-pad" placeholder="۰۹۱۲۰۰۰۰۰۰۰" placeholderTextColor={C.dim} style={[s.input, { textAlign: 'left' }]} maxLength={11} />
            <Button title="دریافت کد ورود" onPress={send} loading={busy} />
          </>
        ) : (
          <>
            <T dim>کد ارسال‌شده به {fa(phone)}</T>
            <TextInput value={code} onChangeText={setCode} keyboardType="number-pad" placeholder="- - - - -" placeholderTextColor={C.dim} style={[s.input, { textAlign: 'center', fontSize: 24, letterSpacing: 10 }]} maxLength={6} autoFocus />
            <TextInput value={name} onChangeText={setName} placeholder="نام و نام خانوادگی (فقط بار اول)" placeholderTextColor={C.dim} style={s.input} />
            <Button title="ورود" onPress={verify} loading={busy} />
            <Button title="تغییر شماره" variant="ghost" onPress={() => setStep('phone')} />
          </>
        )}
        {!!error && <T style={{ color: C.rose, textAlign: 'center' }}>{error}</T>}

        <Pressable onPress={() => setShowServer(!showServer)} style={{ marginTop: 24 }}><T dim size={12} style={{ textAlign: 'center' }}>تنظیم آدرس سرور</T></Pressable>
        {showServer && <TextInput value={server} onChangeText={setServer} autoCapitalize="none" placeholder="https://cineprogram.ir/api/v1" placeholderTextColor={C.dim} style={[s.input, { textAlign: 'left', fontSize: 13 }]} />}
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
