// "My call times": next call hero with countdown, confirm / report a problem, consent, tracking state.
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Alert, Linking, Modal, Pressable, RefreshControl, ScrollView, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api, ApiError, CallTime } from '@/lib/api';
import { syncTracking } from '@/lib/tracking';
import { Badge, Button, C, Card, day, fa, hm, s, T } from '@/lib/ui';

const PROBLEMS = ['بیمار هستم', 'دیرتر می‌رسم', 'وسیله‌ی رفت‌وآمد ندارم', 'تداخل برنامه دارم'];

export default function CallTimes() {
  const [calls, setCalls] = useState<CallTime[]>([]);
  const [consent, setConsent] = useState(false);
  const [tracking, setTracking] = useState<CallTime | null>(null);
  const [loading, setLoading] = useState(false);
  const [now, setNow] = useState(Date.now());
  const [problemFor, setProblemFor] = useState<CallTime | null>(null);
  const [problem, setProblem] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const r = await api<{ calls: CallTime[]; consent: boolean }>('/call-times');
      setCalls(r.calls); setConsent(r.consent);
      setTracking(await syncTracking(r.calls, r.consent));
    } catch (e) { Alert.alert('خطا', (e as ApiError).message); }
    setLoading(false);
  }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  useEffect(() => { const t = setInterval(() => setNow(Date.now()), 30_000); return () => clearInterval(t); }, []);

  const next = calls.find((c) => !c.arrived_at && new Date(c.call_at).getTime() > now - 3 * 3600_000);
  const mins = next ? Math.round((new Date(next.call_at).getTime() - now) / 60000) : 0;
  const countdown = mins <= 0 ? 'زمان آفیش رسیده' : [Math.floor(mins / 1440) && fa(Math.floor(mins / 1440)) + ' روز', Math.floor((mins % 1440) / 60) && fa(Math.floor((mins % 1440) / 60)) + ' ساعت', fa(mins % 60) + ' دقیقه'].filter(Boolean).join(' و ') + ' مانده';

  const confirm = async (c: CallTime) => { await api(`/call-times/${c.id}/confirm`, { method: 'POST' }); load(); };
  const sendProblem = async () => {
    if (!problemFor || !problem) return;
    await api(`/call-times/${problemFor.id}/problem`, { body: { text: problem } });
    setProblemFor(null); setProblem(''); load();
  };
  const toggleConsent = async (accept: boolean) => {
    const r = await api<{ consent: boolean }>('/consent/tracking', { body: { accept } });
    setConsent(r.consent); setTracking(await syncTracking(calls, r.consent));
  };

  return (
    <SafeAreaView style={s.screen} edges={['top']}>
      <ScrollView contentContainerStyle={{ padding: 16, gap: 14 }} refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor={C.gold} />}>
        <T size={24} bold>آفیش‌های من</T>

        {next ? (
          <View style={{ borderRadius: 28, overflow: 'hidden', borderWidth: 1, borderColor: C.border }}>
            <LinearGradient colors={['rgba(255,181,71,0.28)', 'rgba(255,79,139,0.16)', 'rgba(167,139,250,0.12)']} start={{ x: 1, y: 0 }} end={{ x: 0, y: 1 }} style={{ padding: 22, gap: 6 }}>
              <T dim>{next.project?.title} · روز {fa(next.day_number)}</T>
              <T bold size={64} style={{ color: C.gold, textAlign: 'right', letterSpacing: 1 }}>{hm(next.call_at)}</T>
              <T bold size={16}>{day(next.call_at)}</T>
              <T dim>📍 {next.location?.title ?? 'لوکیشن اعلام می‌شود'}</T>
              {next.note ? <T dim>📝 {next.note}</T> : null}
              <T style={{ color: C.gold, marginTop: 6 }}>{countdown}</T>
              <View style={{ marginTop: 8 }}><Badge status={next.status} /></View>
              {!next.confirmed_at ? (
                <View style={{ flexDirection: 'row-reverse', gap: 10, marginTop: 14 }}>
                  <Button title="تأیید می‌کنم، می‌آیم" onPress={() => confirm(next)} style={{ flex: 1 }} />
                  <Button title="مشکل دارم" variant="ghost" onPress={() => setProblemFor(next)} />
                </View>
              ) : <T style={{ color: C.emerald, marginTop: 10 }}>✓ حضورتان را تأیید کرده‌اید</T>}
              {next.location?.lat ? <Button title="مسیریابی تا لوکیشن" variant="ghost" style={{ marginTop: 10 }} onPress={() => Linking.openURL(`geo:${next.location!.lat},${next.location!.lng}?q=${next.location!.lat},${next.location!.lng}`)} /> : null}
            </LinearGradient>
          </View>
        ) : (
          <Card><T dim style={{ textAlign: 'center' }}>آفیش جدیدی برای شما ثبت نشده است.</T></Card>
        )}

        {tracking && (
          <Card style={{ borderColor: C.cyan + '55', backgroundColor: C.cyan + '10' }}>
            <T style={{ color: C.cyan }} bold>● ارسال موقعیت فعال است</T>
            <T dim size={12}>فقط تا رسیدن به لوکیشن یا پایان بازه‌ی آفیش ({hm(tracking.window.to)}). بعد خودکار خاموش می‌شود.</T>
            {tracking.eta_minutes ? <T style={{ marginTop: 4 }}>حدود {fa(tracking.eta_minutes)} دقیقه تا رسیدن</T> : null}
          </Card>
        )}

        <Card>
          <T bold>رضایت ردیابی موقعیت</T>
          <T dim size={12} style={{ marginVertical: 6, lineHeight: 20 }}>موقعیت شما فقط در بازه‌ی کوتاه قبل و بعد از آفیش و تا لحظه‌ی رسیدن ثبت می‌شود و فقط سرپرست یونیت و برنامه‌ریز آن را می‌بینند. هر زمان می‌توانید لغو کنید.</T>
          {consent ? <Button title="لغو رضایت" variant="ghost" onPress={() => toggleConsent(false)} /> : <Button title="موافقم" onPress={() => toggleConsent(true)} />}
        </Card>

        {calls.filter((c) => c.id !== next?.id).map((c) => (
          <Card key={c.id} style={{ flexDirection: 'row-reverse', alignItems: 'center', gap: 12 }}>
            <View style={{ width: 52, height: 52, borderRadius: 16, backgroundColor: 'rgba(255,255,255,0.06)', alignItems: 'center', justifyContent: 'center' }}>
              <T dim size={10} style={{ textAlign: 'center' }}>روز</T><T bold size={18} style={{ textAlign: 'center' }}>{fa(c.day_number)}</T>
            </View>
            <View style={{ flex: 1 }}>
              <T bold>{day(c.call_at)} — <T style={{ color: C.gold }} bold>{hm(c.call_at)}</T></T>
              <T dim size={12}>{c.project?.title} · {c.location?.title ?? '—'}</T>
            </View>
            <Badge status={c.status} />
          </Card>
        ))}
      </ScrollView>

      <Modal visible={!!problemFor} transparent animationType="slide" onRequestClose={() => setProblemFor(null)}>
        <Pressable style={{ flex: 1, backgroundColor: '#000a', justifyContent: 'flex-end' }} onPress={() => setProblemFor(null)}>
          <Pressable style={{ backgroundColor: '#12121c', borderTopLeftRadius: 28, borderTopRightRadius: 28, padding: 20, gap: 12 }}>
            <T bold size={18}>اعلام مشکل برای آفیش</T>
            <View style={{ flexDirection: 'row-reverse', flexWrap: 'wrap', gap: 8 }}>
              {PROBLEMS.map((p) => (
                <Pressable key={p} onPress={() => setProblem(p)} style={{ borderWidth: 1, borderColor: problem === p ? C.gold : C.border, borderRadius: 99, paddingHorizontal: 12, paddingVertical: 6 }}><T size={12}>{p}</T></Pressable>
              ))}
            </View>
            <TextInput value={problem} onChangeText={setProblem} placeholder="توضیح کوتاه…" placeholderTextColor={C.dim} style={[s.input, { minHeight: 80 }]} multiline />
            <Button title="ارسال برای سرپرست و برنامه‌ریز" onPress={sendProblem} />
          </Pressable>
        </Pressable>
      </Modal>
    </SafeAreaView>
  );
}
