// One conversation: message list with polling (every 4s) and a composer.
import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { FlatList, KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api, Member } from '@/lib/api';
import { C, hm, s, T } from '@/lib/ui';

type Msg = { id: number; kind: string; body: string | null; deleted: boolean; created_at: string; sender: Member | null; media: { id: number; name?: string; url: string }[] };

export default function Conversation() {
  const { project, id, title } = useLocalSearchParams<{ project: string; id: string; title?: string }>();
  const base = `/projects/${project}/conversations/${id}/messages`;
  const [msgs, setMsgs] = useState<Msg[]>([]);
  const [me, setMe] = useState<number | null>(null);
  const [text, setText] = useState('');
  const list = useRef<FlatList<Msg>>(null);
  const lastId = useRef(0);

  const load = useCallback(async () => {
    const r = await api<{ messages: Msg[]; me: number }>(lastId.current ? `${base}?after=${lastId.current}` : base);
    setMe(r.me);
    if (r.messages.length) {
      lastId.current = r.messages[r.messages.length - 1].id;
      setMsgs((m) => [...m, ...r.messages.filter((x) => !m.some((y) => y.id === x.id))]);
    }
  }, [base]);
  useEffect(() => { load(); const t = setInterval(load, 4000); return () => clearInterval(t); }, [load]);

  const send = async () => {
    const body = text.trim();
    if (!body) return;
    setText('');
    await api(base, { body: { body } });
    load();
  };

  return (
    <SafeAreaView style={s.screen} edges={['bottom']}>
      <Stack.Screen options={{ headerTitle: title || 'گفتگو' }} />
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={90}>
        <FlatList
          ref={list}
          data={msgs}
          keyExtractor={(m) => String(m.id)}
          onContentSizeChange={() => list.current?.scrollToEnd({ animated: false })}
          contentContainerStyle={{ padding: 12, gap: 8 }}
          renderItem={({ item: m }) => {
            const mine = m.sender?.member_id === me;
            if (m.kind === 'system') return <T dim size={12} style={{ textAlign: 'center' }}>{m.body}</T>;
            return (
              <View style={{ alignSelf: mine ? 'flex-start' : 'flex-end', maxWidth: '82%', backgroundColor: mine ? 'rgba(255,181,71,0.16)' : 'rgba(255,255,255,0.06)', borderRadius: 18, padding: 10, borderColor: mine ? C.gold + '44' : C.border, borderWidth: 1 }}>
                {!mine && <T size={11} bold style={{ color: C.gold }}>{m.sender?.name} <T dim size={10}>· {m.sender?.title}</T></T>}
                <T>{m.deleted ? 'این پیام حذف شد' : m.body ?? (m.media.length ? '📎 ' + (m.media[0].name ?? 'فایل') : '')}</T>
                <T dim size={10} style={{ textAlign: 'left', marginTop: 2 }}>{hm(m.created_at)}</T>
              </View>
            );
          }}
        />
        <View style={{ flexDirection: 'row-reverse', gap: 8, padding: 10, borderTopWidth: 1, borderTopColor: C.border }}>
          <TextInput value={text} onChangeText={setText} placeholder="پیام…" placeholderTextColor={C.dim} style={[s.input, { flex: 1, paddingVertical: 10 }]} multiline />
          <Pressable onPress={send} style={{ backgroundColor: C.gold, borderRadius: 14, paddingHorizontal: 16, justifyContent: 'center' }}><T bold style={{ color: '#07070c' }}>ارسال</T></Pressable>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
