import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import Ionicons from '@expo/vector-icons/Ionicons';
import { PressFeedback } from './motion';
import { colors, styles } from './ui';

/** A back button and title for screens opened on top of the tabs (messages, announcements). */
export function ScreenHeader({ title, detail }: { title: string; detail: string }) {
  return <View style={header.bar}>
    <PressFeedback accessibilityRole="button" accessibilityLabel="Back" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} style={header.back}>
      <View style={{ alignItems: 'center' }}><Ionicons name="chevron-back" size={24} color={colors.green} /></View>
    </PressFeedback>
    <View style={{ flex: 1, minWidth: 0 }}>
      <Text accessibilityRole="header" style={header.title}>{title}</Text>
      <Text style={styles.small} numberOfLines={1}>{detail}</Text>
    </View>
  </View>;
}

const header = StyleSheet.create({
  bar: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 12, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: colors.line, backgroundColor: '#fff' },
  back: { width: 44, height: 44, borderRadius: 22, justifyContent: 'center' },
  title: { fontFamily: 'Inter_700Bold', fontSize: 19, lineHeight: 25, color: colors.ink },
});
