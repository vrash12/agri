import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { router, type Href } from 'expo-router';
import Ionicons from '@expo/vector-icons/Ionicons';
import { Card, Copy, Heading, Screen, colors } from '../../components/ui';
import { PressFeedback, Reveal } from '../../components/motion';
import { FarmVisual, visual } from '../../components/farm-visual';

const shortcuts: { title: string; detail: string; icon: React.ComponentProps<typeof Ionicons>['name']; color: string; background: string; href: Href }[] = [
  { title: 'My farm', detail: 'Parcels & crops', icon: 'leaf-outline', color: colors.green, background: colors.soft, href: '/farm' },
  { title: 'Assistance', detail: 'Recorded releases', icon: 'gift-outline', color: '#8b6510', background: colors.gold, href: { pathname: '/records', params: { kind: 'assistance' } } },
  { title: 'Harvests', detail: 'Saved harvest records', icon: 'basket-outline', color: '#35649b', background: colors.blue, href: { pathname: '/records', params: { kind: 'harvests' } } },
  { title: 'My profile', detail: 'Registry details', icon: 'person-circle-outline', color: '#786241', background: '#f4eee2', href: '/profile' },
  { title: 'Message my LGU', detail: 'Chat with the office', icon: 'chatbubble-ellipses-outline', color: colors.green, background: colors.soft, href: '/messages' },
  { title: 'Announcements', detail: 'Notices for farmers', icon: 'megaphone-outline', color: '#8b6510', background: colors.gold, href: '/announcements' },
];

export default function Services() {
  return <Screen title="Farmer services" subtitle="Your everyday farm records, one tap away.">
    <FarmVisual compact><Text style={visual.eyebrow}>GROWING WITH YOUR COMMUNITY</Text><Text style={[visual.title, { fontSize: 22, lineHeight: 29 }]}>Stay connected to your agriculture office.</Text></FarmVisual>
    <View style={{ gap: 18 }}><Heading>What would you like to check?</Heading>
      <View style={service.grid}>{shortcuts.map((item, index) => <PressFeedback key={item.title} accessibilityRole="button" accessibilityLabel={`${item.title}. ${item.detail}`} onPress={() => router.navigate(item.href)} style={({ pressed }) => [service.tile, { opacity: pressed ? 0.65 : 1 }]}>
        <Reveal delay={index * 40} style={service.tileContent}>
          <View aria-hidden importantForAccessibility="no-hide-descendants" style={[service.circle, { backgroundColor: item.background }]}><Ionicons accessible={false} name={item.icon} size={29} color={item.color} /></View>
          <Text style={service.title}>{item.title}</Text><Text style={service.detail}>{item.detail}</Text>
        </Reveal>
      </PressFeedback>)}</View>
    </View>
    <Card tone="gold"><Heading>Before your office visit</Heading><Copy>Check your saved profile and farm records. If something is missing or needs correcting, ask your local agriculture office to verify it with you.</Copy><Copy muted>The app displays recorded services. It does not submit a new assistance request.</Copy></Card>
  </Screen>;
}

const service = StyleSheet.create({
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  tile: { flexGrow: 1, flexBasis: '45%', minWidth: 120, backgroundColor: '#fff', borderWidth: 1, borderColor: colors.line, borderRadius: 20, padding: 16 },
  tileContent: { alignItems: 'center', gap: 8 },
  circle: { width: 64, height: 64, borderRadius: 32, alignItems: 'center', justifyContent: 'center', marginBottom: 3 },
  title: { fontSize: 15, lineHeight: 22, color: colors.ink, fontFamily: 'Inter_700Bold', textAlign: 'center' },
  detail: { fontSize: 12, lineHeight: 18, color: colors.muted, fontFamily: 'Inter_400Regular', textAlign: 'center' },
});
