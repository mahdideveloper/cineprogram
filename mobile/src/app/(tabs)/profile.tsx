import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api, Me, saveSession, session } from '@/lib/api';
import { stopTracking } from '@/lib/tracking';
import { Button, C, Card, fa, s, T } from '@/lib/ui';

export default function Profile() {
  const [me, setMe] = useState<Me | null>(null);
  const [tenant, setTenant] = useState<string | null>(null);
  const [unread, setUnread] = useState(0);
  const [items, setItems] = useState<{ id: string; data: { title?: string; body?: string }; read: boolean }[]>([]);

  useFocusEffect(useCallback(() => {
    (async () => {
      setMe((await api<{ data: Me }>('/me')).data);
      setTenant((await session()).tenant);
      const n = await api<{ unread: number; items: typeof items }>('/notifications');
      setUnread(n.unread); setItems(n.items.slice(0, 15));
    })().catch(() => {});
  }, []));

  const logout = async () => {
    await stopTracking();
    await api('/auth/logout', { method: 'POST' }).catch(() => {});
    await saveSession({ token: null });
    router.replace('/login');
  };

  return (
    <SafeAreaView style={s.screen} edges={['top']}>
      <ScrollView contentContainerStyle={{ padding: 16, gap: 14 }}>
        <T size={24} bold>حساب من</T>
        {me && (
          <Card>
            <T bold size={18}>{me.name}</T>
            <T dim style={{ textAlign: 'left' }}>{fa(me.phone)}</T>
            <T dim size={11} style={{ marginTop: 6 }}>شماره‌ی شما برای سایر اعضا نمایش داده نمی‌شود.</T>
          </Card>
        )}
        {me && me.tenants.length > 1 && (
          <Card>
            <T bold>فضای کاری</T>
            <View style={{ gap: 8, marginTop: 10 }}>
              {me.tenants.map((t) => (
                <Pressable key={t.id} onPress={async () => { await saveSession({ tenant: t.slug }); setTenant(t.slug); }} style={{ borderWidth: 1, borderColor: tenant === t.slug ? C.gold : C.border, borderRadius: 12, padding: 12 }}><T>{t.name}</T></Pressable>
              ))}
            </View>
          </Card>
        )}
        <Card>
          <View style={{ flexDirection: 'row-reverse', justifyContent: 'space-between' }}>
            <T bold>اعلان‌ها</T>
            {unread > 0 && <Pressable onPress={async () => { await api('/notifications/read', { method: 'POST' }); setUnread(0); }}><T size={12} style={{ color: C.gold }}>خواندن همه ({fa(unread)})</T></Pressable>}
          </View>
          {items.map((n) => (
            <View key={n.id} style={{ paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: C.border, opacity: n.read ? 0.6 : 1 }}>
              <T size={13} bold>{n.data.title}</T>
              {n.data.body ? <T dim size={12}>{n.data.body}</T> : null}
            </View>
          ))}
          {!items.length && <T dim size={12} style={{ marginTop: 8 }}>اعلانی نیست</T>}
        </Card>
        <Button title="خروج" variant="ghost" onPress={logout} />
      </ScrollView>
    </SafeAreaView>
  );
}
