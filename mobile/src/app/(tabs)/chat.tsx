// Conversations of the selected project (project group, unit groups, cross-unit groups, DMs).
import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api } from '@/lib/api';
import { C, fa, s, T } from '@/lib/ui';

type Project = { id: number; title: string };
type Conv = { id: number; type: string; title: string; subtitle: string; color: string | null; unread: number; last: { body: string; sender: string } | null };

export default function Chat() {
  const [projects, setProjects] = useState<Project[]>([]);
  const [pid, setPid] = useState<number | null>(null);
  const [list, setList] = useState<Conv[]>([]);
  const [loading, setLoading] = useState(false);

  const load = useCallback(async (projectId?: number | null) => {
    setLoading(true);
    try {
      const p = await api<{ projects: Project[] }>('/projects');
      setProjects(p.projects);
      const id = projectId ?? pid ?? p.projects[0]?.id ?? null;
      setPid(id);
      if (id) setList((await api<{ conversations: Conv[] }>(`/projects/${id}/conversations`)).conversations);
    } finally { setLoading(false); }
  }, [pid]);
  useFocusEffect(useCallback(() => { load(); }, [load]));

  return (
    <SafeAreaView style={s.screen} edges={['top']}>
      <View style={{ padding: 16, paddingBottom: 4 }}><T size={24} bold>پیام‌ها</T></View>
      {projects.length > 1 && (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ paddingHorizontal: 16, gap: 8, flexDirection: 'row-reverse' }} style={{ flexGrow: 0, marginBottom: 8 }}>
          {projects.map((p) => (
            <Pressable key={p.id} onPress={() => load(p.id)} style={{ borderWidth: 1, borderColor: pid === p.id ? C.gold : C.border, borderRadius: 99, paddingHorizontal: 14, paddingVertical: 7 }}><T size={12}>{p.title}</T></Pressable>
          ))}
        </ScrollView>
      )}
      <FlatList
        data={list}
        keyExtractor={(c) => String(c.id)}
        refreshControl={<RefreshControl refreshing={loading} onRefresh={() => load()} tintColor={C.gold} />}
        contentContainerStyle={{ paddingHorizontal: 16, gap: 8, paddingBottom: 24 }}
        ListEmptyComponent={<T dim style={{ textAlign: 'center', marginTop: 40 }}>گفتگویی نیست</T>}
        renderItem={({ item: c }) => (
          <Pressable onPress={() => router.push({ pathname: '/chat/[project]/[id]', params: { project: String(pid), id: String(c.id), title: c.title } })} style={({ pressed }) => [s.card, { flexDirection: 'row-reverse', alignItems: 'center', gap: 12, opacity: pressed ? 0.8 : 1 }]}>
            <View style={{ width: 46, height: 46, borderRadius: 23, backgroundColor: (c.color ?? C.violet) + '33', alignItems: 'center', justifyContent: 'center' }}>
              <T bold size={18} style={{ textAlign: 'center' }}>{c.type === 'direct' ? c.title[0] : c.type === 'project' ? '🎬' : '#'}</T>
            </View>
            <View style={{ flex: 1 }}>
              <T bold numberOfLines={1}>{c.title}</T>
              <T dim size={12}>{c.last ? `${c.last.sender}: ${c.last.body}` : c.subtitle}</T>
            </View>
            {c.unread > 0 && <View style={{ backgroundColor: C.gold, borderRadius: 99, minWidth: 22, paddingHorizontal: 6, paddingVertical: 2 }}><T bold size={11} style={{ color: '#07070c', textAlign: 'center' }}>{fa(c.unread)}</T></View>}
          </Pressable>
        )}
      />
    </SafeAreaView>
  );
}
