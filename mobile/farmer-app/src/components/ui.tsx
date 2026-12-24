import React from 'react';
import { ActivityIndicator, Image, Platform, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Ionicons from '@expo/vector-icons/Ionicons';
import { useSession } from '../lib/session';
import { quantity } from '../lib/api';
import type { Assistance, Harvest } from '../lib/contracts';
import { PressFeedback, Reveal } from './motion';

export const colors = { green: '#236344', deep: '#173e2d', yellow: '#facc15', background: '#f8faf8', ink: '#20362c', muted: '#607269', line: '#dce6df', soft: '#eaf3e9', blue: '#eaf1fc', gold: '#fff5d5' };
export function Copy({ children, muted = false, large = false }: { children: React.ReactNode; muted?: boolean; large?: boolean }) {
  return <Text style={[styles.copy, muted && styles.muted, large && styles.large]}>{children}</Text>;
}
export function Heading({ children }: { children: React.ReactNode }) {
  return <Text accessibilityRole="header" style={styles.heading}>{children}</Text>;
}
export function Card({ children, tone = 'white' }: { children: React.ReactNode; tone?: 'white' | 'gold' | 'soft' | 'blue' }) {
  return <Reveal><View style={[styles.card, { backgroundColor: tone === 'white' ? '#fff' : colors[tone] }]}>{children}</View></Reveal>;
}
export function Button({ label, onPress, secondary = false, disabled = false, selected }: { label: string; onPress: () => void; secondary?: boolean; disabled?: boolean; selected?: boolean }) {
  return <PressFeedback accessibilityRole="button" accessibilityLabel={label} accessibilityState={{ disabled, selected }} disabled={disabled} onPress={onPress}
    style={({ pressed }) => [styles.button, secondary && styles.secondary, (pressed || disabled) && { opacity: 0.55 }]}>
    <Text style={[styles.buttonText, secondary && { color: colors.green }]}>{label}</Text>
  </PressFeedback>;
}
export function Brand() {
  return <View style={{ gap: 3 }}>
    <Image source={require('../../assets/brand-wordmark.png')} style={{ width: 150, height: 34 }} resizeMode="contain" accessibilityLabel="AgriLGU logo" />
    <Text style={[styles.brandLabel, { paddingLeft: 3 }]}>FARMER PORTAL</Text>
  </View>;
}
export function Screen({ title, subtitle, children, refresh, busy = false }: { title: string; subtitle?: string; children: React.ReactNode; refresh?: () => void; busy?: boolean }) {
  const { session } = useSession();
  return <SafeAreaView style={styles.safe} edges={['top', 'left', 'right']}>
    <ScrollView contentContainerStyle={styles.page} keyboardShouldPersistTaps="handled" refreshControl={refresh && Platform.OS !== 'web' ? <RefreshControl refreshing={busy} onRefresh={refresh} tintColor={colors.green} colors={[colors.green]} /> : undefined}>
      <View style={styles.top}><Brand />{refresh && <PressFeedback accessibilityRole="button" accessibilityLabel="Refresh records" accessibilityState={{ disabled: busy }} disabled={busy} onPress={refresh} style={styles.refresh}>
        <View style={{ alignItems: 'center' }}>
        {busy ? <ActivityIndicator color={colors.green} /> : <Ionicons name="refresh-outline" size={22} color={colors.green} />}
        </View>
      </PressFeedback>}</View>
      {session?.mode === 'sample' && <View style={styles.sample}><Text style={styles.sampleText}>SAMPLE PREVIEW · Fictional records, no live account</Text></View>}
      <View style={{ gap: 6 }}><Text accessibilityRole="header" style={styles.title}>{title}</Text>{!!subtitle && <Copy muted>{subtitle}</Copy>}</View>
      {children}
      <Text style={styles.footer}>Your farm. Your records. Your local agriculture office.</Text>
    </ScrollView>
  </SafeAreaView>;
}
export function Loading() { return <View style={styles.loading}><ActivityIndicator color={colors.green} /><Copy muted>Loading your records…</Copy></View>; }
export function Failure({ message, retry }: { message: string; retry: () => void }) {
  return <Card tone="gold"><Text accessibilityRole="alert" style={styles.copy}>{message}</Text><Button label="Try again" onPress={retry} secondary /></Card>;
}
export function Empty({ title, detail = 'Your agriculture office can help check or update your record.' }: { title: string; detail?: string }) {
  return <Card><Ionicons name="file-tray-outline" size={26} color={colors.muted} /><Heading>{title}</Heading><Copy muted>{detail}</Copy></Card>;
}
export function recordedDate(value: string | null) {
  if (!value) return 'Date not recorded';
  const date = new Date(value.length === 10 ? `${value}T00:00:00Z` : value);
  return Number.isNaN(date.getTime()) ? 'Date not recorded' : date.toLocaleDateString('en-PH', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
}
export function AssistanceRow({ row }: { row: Assistance }) {
  const category = row.category.replaceAll('_', ' ');
  return <RecordRow icon="gift-outline" tint={colors.gold} title={row.item || category} meta={`${recordedDate(row.date)} · ${category}`}
    amount={row.quantity === null ? null : quantity(row.quantity, row.unit)} />;
}
export function HarvestRow({ row }: { row: Harvest }) {
  return <RecordRow icon="basket-outline" tint={colors.soft} title={row.commodity} meta={`${recordedDate(row.date)} · ${row.season}`}
    detail={row.parcel ? `Parcel · ${row.parcel}` : null} amount={row.quantity === null ? null : quantity(row.quantity, row.unit)} />;
}
/** One record per line: what and when on the left, the recorded amount in a pill on the right. */
function RecordRow({ icon, tint, title, meta, detail = null, amount }: { icon: React.ComponentProps<typeof Ionicons>['name']; tint: string; title: string; meta: string; detail?: string | null; amount: string | null }) {
  // Screen readers hear one complete record instead of four separate fragments.
  return <View style={styles.record} accessible accessibilityLabel={[title, meta, amount ?? 'Quantity not recorded', detail].filter(Boolean).join('. ')}>
    <View style={[styles.recordIcon, { backgroundColor: tint }]}><Ionicons name={icon} size={21} color={colors.green} /></View>
    <View style={styles.recordBody}>
      <Text style={styles.recordTitle}>{title}</Text>
      <Text style={styles.small}>{meta}</Text>
      {!!detail && <Text style={styles.small}>{detail}</Text>}
      {amount === null && <Text style={[styles.small, { fontStyle: 'italic' }]}>Quantity not recorded</Text>}
    </View>
    {amount !== null && <View style={styles.amount}><Text style={styles.amountText}>{amount}</Text></View>}
  </View>;
}
export function Chip({ label, tone = 'soft' }: { label: string; tone?: 'soft' | 'gold' | 'blue' }) {
  return <View style={[styles.chip, { backgroundColor: colors[tone] }]}><Text style={styles.chipText}>{label}</Text></View>;
}
/** A small section label such as a year above its records. */
export function GroupHeader({ title, detail }: { title: string; detail?: string }) {
  return <View accessibilityRole="header" style={styles.groupHeader}><Text style={styles.groupTitle}>{title}</Text>{!!detail && <Text style={styles.small}>{detail}</Text>}</View>;
}
export function Updated({ value, sample = false }: { value: string; sample?: boolean }) {
  return <Copy muted>{sample ? 'Sample snapshot' : 'Loaded from your office'} · {recordedDate(value)}</Copy>;
}
export const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  page: { width: '100%', maxWidth: 800, alignSelf: 'center', padding: 22, gap: 22, paddingBottom: 32 },
  copy: { fontFamily: 'Inter_400Regular', fontSize: 15, lineHeight: 23, color: colors.ink }, muted: { color: colors.muted }, large: { fontSize: 18, lineHeight: 28 },
  title: { fontFamily: 'Inter_700Bold', fontSize: 30, color: colors.ink, letterSpacing: -0.8 },
  heading: { fontFamily: 'Inter_700Bold', fontSize: 17, lineHeight: 24, color: colors.ink },
  card: { borderRadius: 20, padding: 20, borderWidth: 1, borderColor: colors.line, gap: 12, boxShadow: '0px 3px 14px rgba(23, 62, 45, 0.035)' },
  button: { minHeight: 50, paddingVertical: 13, paddingHorizontal: 18, borderRadius: 12, backgroundColor: colors.green, alignItems: 'center', justifyContent: 'center' },
  buttonText: { fontFamily: 'Inter_600SemiBold', color: '#fff', fontSize: 15, lineHeight: 22, textAlign: 'center' },
  secondary: { backgroundColor: '#fff', borderWidth: 1, borderColor: colors.line },
  brand: { flexDirection: 'row', alignItems: 'center', gap: 9 },
  brandName: { fontSize: 22, fontWeight: '800', color: colors.green, letterSpacing: -0.7 }, brandLabel: { fontSize: 9, letterSpacing: 2, color: colors.muted, fontWeight: '700' },
  top: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  refresh: { width: 48, height: 48, alignItems: 'center', justifyContent: 'center', borderRadius: 24, backgroundColor: '#fff', borderWidth: 1, borderColor: colors.line },
  sample: { backgroundColor: colors.gold, borderRadius: 10, padding: 12, borderWidth: 1, borderColor: '#e1c86e' }, sampleText: { fontSize: 12, fontWeight: '600', color: '#684d0a', lineHeight: 19 },
  footer: { fontSize: 12, lineHeight: 19, color: colors.muted, textAlign: 'center' },
  loading: { padding: 32, alignItems: 'center', gap: 12 },
  record: { flexDirection: 'row', alignItems: 'flex-start', gap: 12, paddingVertical: 10 }, recordIcon: { width: 42, height: 42, borderRadius: 13, alignItems: 'center', justifyContent: 'center' }, recordBody: { flex: 1, minWidth: 0, gap: 3 },
  recordTitle: { fontFamily: 'Inter_600SemiBold', fontSize: 16, lineHeight: 22, color: colors.ink },
  small: { fontFamily: 'Inter_400Regular', fontSize: 13, lineHeight: 19, color: colors.muted },
  amount: { maxWidth: '42%', marginTop: 2, paddingVertical: 6, paddingHorizontal: 10, borderRadius: 999, backgroundColor: colors.soft },
  amountText: { fontFamily: 'Inter_700Bold', fontSize: 14, lineHeight: 19, color: colors.green, textAlign: 'center' },
  chip: { paddingVertical: 6, paddingHorizontal: 11, borderRadius: 999 },
  chipText: { fontFamily: 'Inter_600SemiBold', fontSize: 13, lineHeight: 18, color: colors.ink },
  groupHeader: { flexDirection: 'row', alignItems: 'baseline', justifyContent: 'space-between', gap: 8, paddingHorizontal: 4 },
  groupTitle: { fontFamily: 'Inter_700Bold', fontSize: 14, letterSpacing: 1, color: colors.green },
  row: { flexDirection: 'row', gap: 12, flexWrap: 'wrap' },
  input: { minHeight: 52, fontSize: 16, padding: 14, borderWidth: 1, borderColor: '#9aaca0', borderRadius: 12, backgroundColor: '#fff', color: colors.ink },
});
