import { router } from 'expo-router';
import { useEffect } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { session } from '@/lib/api';
import { C } from '@/lib/ui';

export default function Boot() {
  useEffect(() => {
    session().then((s) => router.replace(s.token ? '/(tabs)' : '/login'));
  }, []);
  return (
    <View style={{ flex: 1, backgroundColor: C.bg, alignItems: 'center', justifyContent: 'center' }}>
      <ActivityIndicator color={C.gold} />
    </View>
  );
}
