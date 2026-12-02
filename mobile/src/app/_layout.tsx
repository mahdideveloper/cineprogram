import '@/lib/tracking'; // registers the background location task at startup
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { I18nManager } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { C } from '@/lib/ui';

// Persian UI: right-to-left everywhere (takes effect after the first reload).
I18nManager.allowRTL(true);
I18nManager.forceRTL(true);

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <StatusBar style="light" />
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: C.bg }, animation: 'fade' }}>
        <Stack.Screen name="index" />
        <Stack.Screen name="login" />
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="chat/[project]/[id]" options={{ headerShown: true, headerTitle: 'گفتگو', headerStyle: { backgroundColor: C.bg }, headerTintColor: C.text, animation: 'slide_from_left' }} />
      </Stack>
    </SafeAreaProvider>
  );
}
