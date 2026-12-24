import React, { useCallback, useRef } from 'react';
import { StyleSheet, Text, View, useWindowDimensions } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import Ionicons from '@expo/vector-icons/Ionicons';
import { area } from '../../lib/api';
import { dashboardSchema, notificationSchema } from '../../lib/contracts';
import { sampleDashboard, sampleNotifications } from '../../lib/sample';
import { useRecords } from '../../lib/use-records';
import { useSession } from '../../lib/session';
import { greeting, keepUnit } from '../../lib/format';
import { AssistanceRow, Button, Card, Copy, Empty, Failure, HarvestRow, Heading, Loading, Screen, Updated, colors, styles } from '../../components/ui';
import { FarmVisual, visual } from '../../components/farm-visual';
import { PressFeedback, Reveal } from '../../components/motion';

export default function Dashboard() {
  const { data, busy, error, refresh } = useRecords('/dashboard', dashboardSchema, sampleDashboard);
  const { session } = useSession();
  return <Screen title="My dashboard" subtitle={`${greeting()}! Here is what your agriculture office has on record.`} refresh={refresh} busy={busy}>
    {busy && <Loading />}{!!error && <Failure message={error} retry={refresh} />}
    {data && <>
      <FarmVisual compact>
        <Text style={visual.eyebrow}>ROOTED IN YOUR COMMUNITY</Text>
        <Text accessibilityRole="header" style={visual.title}>{data.profile.name}</Text>
        <Text style={visual.detail}>{data.profile.municipality}</Text>
        <View style={{ borderTopColor: '#4b6d56', borderTopWidth: 1, paddingTop: 12, gap: 5 }}><Text style={visual.eyebrow}>REGISTRY REFERENCE</Text><Text selectable style={{ color: '#fff', fontSize: 16, fontFamily: 'Inter_600SemiBold' }}>{data.profile.registry_id}</Text></View>
      </FarmVisual>
      <View style={{ gap: 6 }}><Heading>My farm at a glance</Heading><Copy muted>{data.period_label} · your records only</Copy></View>
      <View style={styles.row}>
        <Stat title="Farm parcels" value={String(data.totals.parcels)} note="Saved parcel records" icon="leaf-outline" tone="soft" onPress={() => router.navigate('/farm')} />
        <Stat title="Recorded area" value={area(data.totals.area_ha)} note={`${data.totals.area_recorded} of ${data.totals.parcels} parcels have an area`} icon="resize-outline" tone="blue" onPress={() => router.navigate('/farm')} />
        <Stat title="Assistance" value={String(data.totals.assistance)} note="Recorded releases" icon="gift-outline" tone="gold" onPress={() => router.navigate({ pathname: '/records', params: { kind: 'assistance' } })} />
        <Stat title="Harvests" value={String(data.totals.harvests)} note="Recorded harvest entries" icon="basket-outline" tone="soft" onPress={() => router.navigate({ pathname: '/records', params: { kind: 'harvests' } })} />
      </View>
      <InboxCard />
      {data.totals.parcels > 0 && <Card><Heading>Parcel area coverage</Heading><Copy muted>{data.totals.area_recorded} of {data.totals.parcels} saved parcels have a recorded area.</Copy><View accessibilityRole="progressbar" accessibilityLabel="Parcel area coverage" accessibilityValue={{ min: 0, max: data.totals.parcels, now: data.totals.area_recorded }} style={{ height: 9, borderRadius: 9, backgroundColor: colors.soft, overflow: 'hidden' }}><View style={{ width: `${Math.min(100, data.totals.area_recorded / data.totals.parcels * 100)}%`, height: 9, borderRadius: 9, backgroundColor: colors.green }} /></View></Card>}
      <Card><View style={styles.top}><Heading>Recent assistance</Heading><Ionicons name="gift-outline" size={21} color={colors.green} /></View>
        {data.recent_assistance.length ? data.recent_assistance.map(row => <AssistanceRow key={row.id} row={row} />) : <Copy muted>No assistance releases recorded yet.</Copy>}
        <Button label="View assistance records" secondary onPress={() => router.navigate({ pathname: '/records', params: { kind: 'assistance' } })} />
      </Card>
      <Card><View style={styles.top}><Heading>Latest harvests</Heading><Ionicons name="basket-outline" size={21} color={colors.green} /></View>{data.recent_harvests.length ? data.recent_harvests.map(row => <HarvestRow key={row.id} row={row} />) : <Copy muted>No harvest records yet.</Copy>}
        <Button label="View harvest records" secondary onPress={() => router.navigate({ pathname: '/records', params: { kind: 'harvests' } })} />
      </Card>
      {data.totals.parcels === 0 && <Empty title="No parcels linked yet" />}
      <Card tone="gold"><Heading>Something needs updating?</Heading><Copy>Ask your agriculture office to check the record. This app shows saved office information; totals may change when staff update it.</Copy></Card>
      <Updated value={data.as_of} sample={session?.mode === 'sample'} />
    </>}
  </Screen>;
}
function Stat({ title, value, note, icon, tone, onPress }: { title: string; value: string; note: string; icon: React.ComponentProps<typeof Ionicons>['name']; tone: 'soft' | 'blue' | 'gold'; onPress: () => void }) {
  // Small phones fit "2.25 ha" on one line in a half-width tile.
  const narrow = useWindowDimensions().width < 360;
  return <PressFeedback onPress={onPress} accessibilityRole="button" accessibilityLabel={`${title}: ${value}. ${note}. View records`} style={({ pressed }) => ({ flexGrow: 1, flexBasis: '45%', minWidth: 130, padding: 18, borderRadius: 20, backgroundColor: colors[tone], opacity: pressed ? 0.65 : 1 })}>
    <Reveal delay={80} style={{ gap: 8 }}><View style={styles.top}><Ionicons name={icon} color={colors.green} size={23} /><Ionicons name="chevron-forward" color={colors.muted} size={18} /></View><Text style={{ color: colors.ink, fontSize: narrow ? 23 : 27, fontFamily: 'Inter_700Bold' }}>{keepUnit(value)}</Text><Heading>{title}</Heading><Text style={{ color: colors.muted, fontFamily: 'Inter_400Regular', fontSize: 12, lineHeight: 18 }}>{note}</Text></Reveal>
  </PressFeedback>;
}

/** Unread messages and announcements from the farmer's own LGU office. */
function InboxCard() {
  const { data, refresh } = useRecords('/notifications', notificationSchema, sampleNotifications);
  const first = useRef(true);
  // Coming back from Messages or Announcements refreshes the counts.
  useFocusEffect(useCallback(() => { if (first.current) { first.current = false; return; } refresh(); }, [refresh]));
  return <Card tone="blue">
    <View style={styles.top}><Heading>Your agriculture office</Heading><Ionicons name="chatbubbles-outline" size={22} color={colors.green} /></View>
    <Copy muted>Ask a question or read the latest notices for farmers.</Copy>
    <View style={inbox.row}>
      <InboxLink label="Messages" count={data?.messages ?? 0} icon="chatbubble-ellipses-outline" onPress={() => router.push('/messages')} />
      <InboxLink label="Announcements" count={data?.announcements ?? 0} icon="megaphone-outline" onPress={() => router.push('/announcements')} />
    </View>
  </Card>;
}
function InboxLink({ label, count, icon, onPress }: { label: string; count: number; icon: React.ComponentProps<typeof Ionicons>['name']; onPress: () => void }) {
  return <PressFeedback accessibilityRole="button" accessibilityLabel={count > 0 ? `${label}, ${count} new` : label} onPress={onPress}
    style={({ pressed }) => [inbox.link, pressed && { opacity: 0.7 }]}>
    <View style={inbox.linkContent}>
      <Ionicons name={icon} size={20} color={colors.green} />
      <Text style={inbox.linkText} numberOfLines={1}>{label}</Text>
      {count > 0 && <View style={inbox.badge}><Text style={inbox.badgeText}>{count > 99 ? '99+' : count}</Text></View>}
      <Ionicons name="chevron-forward" size={18} color={colors.muted} />
    </View>
  </PressFeedback>;
}
// Full-width rows: two side-by-side buttons could not fit a label and a count on a narrow phone.
const inbox = StyleSheet.create({
  row: { gap: 10 },
  link: { minHeight: 52, borderRadius: 12, backgroundColor: '#fff', borderWidth: 1, borderColor: colors.line, justifyContent: 'center' },
  linkContent: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 14 },
  linkText: { flex: 1, fontFamily: 'Inter_600SemiBold', fontSize: 15, color: colors.green },
  badge: { minWidth: 22, height: 22, paddingHorizontal: 6, borderRadius: 11, backgroundColor: '#c2410c', alignItems: 'center', justifyContent: 'center' },
  badgeText: { fontFamily: 'Inter_700Bold', fontSize: 12, color: '#fff' },
});