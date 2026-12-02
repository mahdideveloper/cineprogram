import { Tabs } from 'expo-router/tabs';
import { ColorValue, Text } from 'react-native';
import { C } from '@/lib/ui';

const icon = (glyph: string) => ({ color }: { color: ColorValue }) => <Text style={{ color, fontSize: 20 }}>{glyph}</Text>;

export default function TabsLayout() {
  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarStyle: { backgroundColor: '#0b0b14', borderTopColor: C.border, height: 64, paddingBottom: 8 },
        tabBarActiveTintColor: C.gold,
        tabBarInactiveTintColor: C.dim,
        tabBarLabelStyle: { fontSize: 11, fontWeight: '600' },
        sceneStyle: { backgroundColor: C.bg },
      }}
    >
      <Tabs.Screen name="index" options={{ title: 'آفیش', tabBarIcon: icon('⏰') }} />
      <Tabs.Screen name="chat" options={{ title: 'پیام‌ها', tabBarIcon: icon('💬') }} />
      <Tabs.Screen name="profile" options={{ title: 'من', tabBarIcon: icon('👤') }} />
    </Tabs>
  );
}
