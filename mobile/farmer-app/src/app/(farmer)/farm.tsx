import React, { useMemo, useState } from 'react';
import { StyleSheet, Text, View, useWindowDimensions } from 'react-native';
import Ionicons from '@expo/vector-icons/Ionicons';
import { area } from '../../lib/api';
import { areaSummary, keepUnit } from '../../lib/format';
import { pageSchema, parcelSchema, type Parcel } from '../../lib/contracts';
import { sampleDashboard, sampleParcels } from '../../lib/sample';
import { useRecords } from '../../lib/use-records';
import { useSession } from '../../lib/session';
import { Button, Card, Chip, Copy, Empty, Failure, Heading, Loading, Screen, Updated, colors, styles } from '../../components/ui';

const schema = pageSchema(parcelSchema);
export default function Farm() {
  const [page, setPage] = useState(1);
  const { session } = useSession();
  const sample = useMemo(() => ({ data: sampleParcels, page: 1, next_page: null, crop_year: 2026, as_of: sampleDashboard.as_of }), []);
  const { data, busy, error, refresh } = useRecords(`/parcels?page=${page}`, schema, sample);
  const year = data?.crop_year ?? null;
  return <Screen title="My farm" subtitle="Your saved parcels and this year’s recorded crops." refresh={refresh} busy={busy}>
    {busy && <Loading />}{!!error && <Failure message={error} retry={refresh} />}
    {data && <>
      {data.data.length > 0 && <Summary parcels={data.data} complete={page === 1 && data.next_page === null} year={year} />}
      {data.data.length === 0 && <Empty title="No parcels linked yet" />}
      {data.data.map(parcel => <ParcelTile key={parcel.id} parcel={parcel} year={year} />)}
      <View style={styles.row}>{page > 1 && <Button label="Previous parcels" secondary onPress={() => setPage(page - 1)} />}{data.next_page !== null && <Button label="Next parcels" onPress={() => setPage(data.next_page!)} />}</View>
      <Copy muted>Page {page} · up to 15 parcels per page. Crops are what your office recorded for {year ?? 'this year'}, not a live field check.</Copy>
      <Updated value={data.as_of} sample={session?.mode === 'sample'} />
    </>}
  </Screen>;
}

/** Totals of the parcels on screen; a partial page says so instead of implying the whole farm. */
function Summary({ parcels, complete, year }: { parcels: Parcel[]; complete: boolean; year: number | null }) {
  const { total, known } = areaSummary(parcels.map(parcel => parcel.area_ha));
  const planted = parcels.filter(parcel => parcel.crops.length > 0).length;
  return <Card tone="soft"><View style={farmStyles.summary}>
    <Figure value={String(parcels.length)} label={complete ? 'Saved parcels' : 'Parcels on this page'} />
    <Figure value={area(total)} label={known === parcels.length ? 'Recorded area' : `Area of ${known} of ${parcels.length} parcels`} />
    <Figure value={String(planted)} label={`With a ${year ?? 'current'} crop`} />
  </View></Card>;
}
function Figure({ value, label }: { value: string; label: string }) {
  // Three figures share one row; small phones use a smaller size so "2.25 ha" stays on one line.
  const narrow = useWindowDimensions().width < 360;
  return <View style={farmStyles.figure} accessible accessibilityLabel={`${label}: ${value}`}>
    <Text style={[farmStyles.figureValue, narrow && { fontSize: 18, lineHeight: 24 }]}>{keepUnit(value)}</Text><Text style={styles.small}>{label}</Text>
  </View>;
}

function ParcelTile({ parcel, year }: { parcel: Parcel; year: number | null }) {
  const season = year ?? 'this year';
  return <Card>
    <View style={farmStyles.header}>
      <View style={[styles.recordIcon, { backgroundColor: colors.soft }]}><Ionicons name="leaf-outline" size={22} color={colors.green} /></View>
      <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
        <Heading>{parcel.name}</Heading>
        {/* The crop chips below already name each record, so only a missing crop needs words. */}
        {parcel.crops.length === 0 && <Text style={styles.small}>No crop recorded for {season}.</Text>}
      </View>
      <View style={styles.amount}><Text style={styles.amountText}>{area(parcel.area_ha)}</Text></View>
    </View>
    {/* Crops are shown directly; a parcel has at most ten crop-season records. */}
    {parcel.crops.length > 0 && <View style={farmStyles.chips} accessible accessibilityLabel={`Crops for ${season}: ${parcel.crops.map(crop => `${crop.crop}, ${crop.season}`).join('; ')}`}>
      {parcel.crops.map((crop, index) => <Chip key={`${crop.season}-${index}`} label={`${crop.crop} · ${crop.season}`} />)}
    </View>}
  </Card>;
}

const farmStyles = StyleSheet.create({
  summary: { flexDirection: 'row', gap: 10 },
  figure: { flex: 1, minWidth: 0, gap: 3 },
  figureValue: { fontFamily: 'Inter_700Bold', fontSize: 21, lineHeight: 28, color: colors.ink },
  header: { flexDirection: 'row', alignItems: 'flex-start', gap: 12 },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
});
