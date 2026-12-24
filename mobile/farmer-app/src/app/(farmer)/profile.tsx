import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import Ionicons from '@expo/vector-icons/Ionicons';
import { area } from '../../lib/api';
import { initials } from '../../lib/format';
import { profileSchema } from '../../lib/contracts';
import { sampleDashboard } from '../../lib/sample';
import { useRecords } from '../../lib/use-records';
import { useSession } from '../../lib/session';
import { Button, Card, Copy, Failure, Heading, Loading, Screen, colors, styles } from '../../components/ui';

export default function Profile() {
  const { session, signOut } = useSession();
  const { data, busy, error, refresh } = useRecords('/profile', profileSchema, sampleDashboard.profile);
  const letters = data ? initials(data.name) : null;
  return <Screen title="My profile" subtitle="Your agriculture office’s saved registry details." refresh={refresh} busy={busy}>
    {busy && <Loading />}{!!error && <Failure message={error} retry={refresh} />}
    {data && <>
      <Card tone="soft">
        <View style={profileStyles.identity}>
          {/* Decorative: the name beside it is the accessible label. */}
          <View aria-hidden importantForAccessibility="no-hide-descendants" style={profileStyles.avatar}>
            {letters ? <Text style={profileStyles.avatarText}>{letters}</Text> : <Ionicons name="person-outline" size={28} color="#fff" />}
          </View>
          <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
            <Text accessibilityRole="header" style={profileStyles.name}>{data.name}</Text>
            <Text style={styles.small}>Registered with {data.municipality}</Text>
          </View>
        </View>
        <View style={profileStyles.reference}>
          <Ionicons name="id-card-outline" size={20} color={colors.green} />
          <View style={{ flex: 1, minWidth: 0 }}><Text style={styles.small}>Registry reference</Text><Text selectable style={profileStyles.referenceValue}>{data.registry_id}</Text></View>
        </View>
      </Card>
      <Card>
        <Heading>Farm details</Heading>
        <Field icon="business-outline" label="Agriculture office / LGU" value={data.municipality} />
        <Field icon="location-outline" label="Recorded farm location" value={data.farm_location} />
        <Field icon="resize-outline" label="Declared farm area" value={data.declared_area_ha === null ? null : area(data.declared_area_ha)} />
        <Field icon="water-outline" label="Ecosystem" value={data.ecosystem} />
        <Copy muted>This profile is not a national government ID. Declared farm area may differ from the total area of your saved parcels.</Copy>
      </Card>
    </>}
    <Card tone="gold"><Heading>Need a correction or account help?</Heading><Copy>Contact your agriculture office. Changes to identity, farm records and account access require office verification.</Copy></Card>
    <Button label={session?.mode === 'sample' ? 'Exit sample preview' : 'Sign out'} secondary onPress={() => void signOut()} />
  </Screen>;
}
function Field({ icon, label, value }: { icon: React.ComponentProps<typeof Ionicons>['name']; label: string; value: string | null }) {
  return <View style={profileStyles.field} accessible accessibilityLabel={`${label}: ${value || 'Not recorded'}`}>
    <View style={profileStyles.fieldIcon}><Ionicons name={icon} size={19} color={colors.green} /></View>
    <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
      <Text style={styles.small}>{label}</Text>
      <Text style={[styles.copy, !value && profileStyles.missing]}>{value || 'Not recorded'}</Text>
    </View>
  </View>;
}

const profileStyles = StyleSheet.create({
  identity: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  avatar: { width: 58, height: 58, borderRadius: 29, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.green },
  avatarText: { color: '#fff', fontFamily: 'Inter_700Bold', fontSize: 21, letterSpacing: 0.5 },
  name: { fontFamily: 'Inter_700Bold', fontSize: 19, lineHeight: 26, color: colors.ink },
  reference: { flexDirection: 'row', alignItems: 'center', gap: 10, padding: 12, borderRadius: 14, backgroundColor: '#fff' },
  referenceValue: { fontFamily: 'Inter_600SemiBold', fontSize: 16, lineHeight: 22, color: colors.ink, letterSpacing: 0.3 },
  field: { flexDirection: 'row', alignItems: 'flex-start', gap: 12, paddingVertical: 6 },
  fieldIcon: { width: 36, height: 36, borderRadius: 11, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.soft },
  missing: { color: colors.muted, fontStyle: 'italic' },
});
