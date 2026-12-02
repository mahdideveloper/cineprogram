// Theme + small shared components (dark cinematic look, matching the web app).
import { LinearGradient } from 'expo-linear-gradient';
import { ReactNode } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, TextProps, TextStyle, View, ViewStyle } from 'react-native';

export const C = {
  bg: '#07070c', card: 'rgba(255,255,255,0.04)', border: 'rgba(255,255,255,0.08)', text: '#f4f4f8', dim: '#8b8ba7',
  gold: '#ffb547', rose: '#ff4f8b', cyan: '#3fd5ff', violet: '#a78bfa', emerald: '#34d399',
};

const digits = '۰۱۲۳۴۵۶۷۸۹';
export const fa = (v: unknown) => (v === null || v === undefined ? '' : String(v).replace(/\d/g, (d) => digits[+d]));
const f = (o: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat('fa-IR-u-ca-persian', o);
export const hm = (v: string) => f({ hour: '2-digit', minute: '2-digit' }).format(new Date(v));
export const day = (v: string) => f({ weekday: 'long', month: 'long', day: 'numeric' }).format(new Date(v));

export const STATUS: Record<string, [string, string]> = {
  scheduled: ['زمان‌بندی‌شده', C.dim], notified: ['اطلاع‌رسانی‌شده', C.gold], confirmed: ['تأییدشده', C.violet], problem: ['اعلام مشکل', C.rose],
  en_route: ['در مسیر', C.cyan], arrived: ['رسیده', C.emerald], late: ['تأخیر', C.rose], absent: ['غایب', C.rose],
};

export function Badge({ status }: { status: string }) {
  const [label, color] = STATUS[status] ?? [status, C.dim];
  return (
    <View style={[s.badge, { borderColor: color + '55', backgroundColor: color + '18' }]}>
      <View style={[s.dot, { backgroundColor: color }]} />
      <Text style={{ color, fontSize: 11, fontWeight: '600' }}>{label}</Text>
    </View>
  );
}

export function Card({ children, style }: { children: ReactNode; style?: ViewStyle }) {
  return <View style={[s.card, style]}>{children}</View>;
}

export function Button({ title, onPress, variant = 'primary', loading, style }: { title: string; onPress: () => void; variant?: 'primary' | 'ghost'; loading?: boolean; style?: ViewStyle }) {
  if (variant === 'ghost') {
    return (
      <Pressable onPress={onPress} style={({ pressed }) => [s.ghost, pressed && { opacity: 0.7 }, style]}>
        <Text style={s.ghostText}>{title}</Text>
      </Pressable>
    );
  }
  return (
    <Pressable onPress={onPress} disabled={loading} style={({ pressed }) => [{ borderRadius: 14, overflow: 'hidden', opacity: pressed ? 0.85 : 1 }, style]}>
      <LinearGradient colors={[C.gold, C.rose]} start={{ x: 1, y: 0 }} end={{ x: 0, y: 1 }} style={s.primary}>
        {loading ? <ActivityIndicator color="#07070c" /> : <Text style={s.primaryText}>{title}</Text>}
      </LinearGradient>
    </Pressable>
  );
}

export function T({ children, style, dim, size = 14, bold, ...rest }: { children?: ReactNode; style?: TextStyle; dim?: boolean; size?: number; bold?: boolean } & Omit<TextProps, 'style'>) {
  return <Text {...rest} style={[{ color: dim ? C.dim : C.text, fontSize: size, fontWeight: bold ? '800' : '400', textAlign: 'right', writingDirection: 'rtl' }, style]}>{children}</Text>;
}

export const s = StyleSheet.create({
  screen: { flex: 1, backgroundColor: C.bg },
  card: { backgroundColor: C.card, borderColor: C.border, borderWidth: 1, borderRadius: 20, padding: 16 },
  badge: { flexDirection: 'row-reverse', alignItems: 'center', gap: 6, borderWidth: 1, borderRadius: 99, paddingHorizontal: 10, paddingVertical: 3, alignSelf: 'flex-start' },
  dot: { width: 6, height: 6, borderRadius: 3 },
  primary: { paddingVertical: 14, paddingHorizontal: 18, alignItems: 'center' },
  primaryText: { color: '#07070c', fontWeight: '800', fontSize: 15 },
  ghost: { borderWidth: 1, borderColor: C.border, borderRadius: 14, paddingVertical: 13, paddingHorizontal: 16, alignItems: 'center' },
  ghostText: { color: C.text, fontWeight: '600' },
  input: { backgroundColor: 'rgba(255,255,255,0.05)', borderColor: C.border, borderWidth: 1, borderRadius: 14, color: C.text, paddingHorizontal: 16, paddingVertical: 14, fontSize: 16, textAlign: 'right' },
});
