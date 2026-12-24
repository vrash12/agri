import React, { useEffect, useState } from 'react';
import { AppState, Platform, StyleSheet, View } from 'react-native';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { useFonts } from 'expo-font';
import { Inter_400Regular } from '@expo-google-fonts/inter/400Regular';
import { Inter_600SemiBold } from '@expo-google-fonts/inter/600SemiBold';
import { Inter_700Bold } from '@expo-google-fonts/inter/700Bold';
import { SessionProvider, useSession } from '../lib/session';
import { Brand, Loading, colors } from '../components/ui';
import { MotionProvider } from '../components/motion';

function Navigation() {
  const { session, ready } = useSession();
  const [hidden, setHidden] = useState(false);
  useEffect(() => {
    const listener = AppState.addEventListener('change', state => setHidden(state !== 'active'));
    return () => listener.remove();
  }, []);
  if (!ready) return <Loading />;
  return <View style={{ flex: 1, width: '100%', maxWidth: Platform.OS === 'web' ? 480 : undefined, alignSelf: 'center', backgroundColor: colors.background }}>
    <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.background } }}>
      <Stack.Protected guard={!session}><Stack.Screen name="sign-in" /></Stack.Protected>
      <Stack.Protected guard={!!session}><Stack.Screen name="(farmer)" /><Stack.Screen name="messages" /><Stack.Screen name="announcements" /></Stack.Protected>
    </Stack>
    {hidden && <View style={[StyleSheet.absoluteFill, { backgroundColor: colors.background, alignItems: 'center', justifyContent: 'center' }]}><Brand /></View>}
  </View>;
}
export default function Layout() {
  const [fontsLoaded, fontError] = useFonts({ Inter_400Regular, Inter_600SemiBold, Inter_700Bold });
  if (!fontsLoaded && !fontError) return <Loading />;
  return <SafeAreaProvider><MotionProvider><SessionProvider><StatusBar style="dark" /><Navigation /></SessionProvider></MotionProvider></SafeAreaProvider>;
}
