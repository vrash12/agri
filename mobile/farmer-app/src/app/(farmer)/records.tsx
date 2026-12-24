import React, { useMemo, useState } from 'react';
import { View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { assistanceSchema, harvestSchema, pageSchema } from '../../lib/contracts';
import { sampleAssistance, sampleDashboard, sampleHarvests } from '../../lib/sample';
import { useRecords } from '../../lib/use-records';
import { useSession } from '../../lib/session';
import { groupByYear, recordYear } from '../../lib/format';
import { AssistanceRow, Button, Card, Copy, Empty, Failure, GroupHeader, HarvestRow, Loading, Screen, Updated, styles } from '../../components/ui';

const assistancePage = pageSchema(assistanceSchema);
const harvestPage = pageSchema(harvestSchema);
export default function Records() {
  const { kind: selected } = useLocalSearchParams<{ kind?: string }>();
  const kind = selected === 'harvests' ? 'harvests' : 'assistance';
  return <Screen title="My records" subtitle="Assistance and harvests recorded by your agriculture office.">
    <View style={[styles.row, { padding: 6, backgroundColor: '#eaf0e9', borderRadius: 17 }]}><View style={{ flex: 1 }}><Button label="Assistance" selected={kind === 'assistance'} secondary={kind !== 'assistance'} onPress={() => router.setParams({ kind: 'assistance' })} /></View><View style={{ flex: 1 }}><Button label="Harvests" selected={kind === 'harvests'} secondary={kind !== 'harvests'} onPress={() => router.setParams({ kind: 'harvests' })} /></View></View>
    <RecordList key={kind} kind={kind} />
  </Screen>;
}
function RecordList({ kind }: { kind: 'assistance' | 'harvests' }) {
  // Separate typed components keep a harvest response from being treated as an assistance row.
  return kind === 'assistance' ? <AssistanceList /> : <HarvestList />;
}
function AssistanceList() {
  const [page, setPage] = useState(1);
  const { session } = useSession();
  const sample = useMemo(() => ({ data: sampleAssistance, page: 1, next_page: null, crop_year: null, as_of: sampleDashboard.as_of }), []);
  const { data, busy, error, refresh } = useRecords(`/assistance?page=${page}`, assistancePage, sample);
  return <>{busy && <Loading />}{!!error && <Failure message={error} retry={refresh} />}{data && <>
    <Copy muted>All recorded years · {data.data.length} {data.data.length === 1 ? 'release' : 'releases'} on this page</Copy>
    {data.data.length ? groupByYear(data.data, row => recordYear(row.date)).map(group => <View key={group.key} style={{ gap: 8 }}>
      <GroupHeader title={group.label} detail={`${group.rows.length} ${group.rows.length === 1 ? 'release' : 'releases'}`} />
      <Card>{group.rows.map(row => <AssistanceRow key={row.id} row={row} />)}</Card>
    </View>) : <Empty title="No assistance releases recorded yet" />}
    <Pager page={page} next={data.next_page} change={setPage} refresh={refresh} />
    <Updated value={data.as_of} sample={session?.mode === 'sample'} />
  </>}</>;
}
function HarvestList() {
  const [page, setPage] = useState(1);
  const { session } = useSession();
  const sample = useMemo(() => ({ data: sampleHarvests, page: 1, next_page: null, crop_year: null, as_of: sampleDashboard.as_of }), []);
  const { data, busy, error, refresh } = useRecords(`/harvests?page=${page}`, harvestPage, sample);
  return <>{busy && <Loading />}{!!error && <Failure message={error} retry={refresh} />}{data && <>
    <Copy muted>All recorded years · {data.data.length} {data.data.length === 1 ? 'harvest' : 'harvests'} on this page</Copy>
    {/* The stated harvest year leads; the harvest date is the fallback. */}
    {data.data.length ? groupByYear(data.data, row => row.year ?? recordYear(row.date)).map(group => <View key={group.key} style={{ gap: 8 }}>
      <GroupHeader title={group.label} detail={`${group.rows.length} ${group.rows.length === 1 ? 'harvest' : 'harvests'}`} />
      <Card>{group.rows.map(row => <HarvestRow key={row.id} row={row} />)}</Card>
    </View>) : <Empty title="No harvest records yet" />}
    <Pager page={page} next={data.next_page} change={setPage} refresh={refresh} />
    <Updated value={data.as_of} sample={session?.mode === 'sample'} />
  </>}</>;
}
function Pager({ page, next, change, refresh }: { page: number; next: number | null; change: (page: number) => void; refresh: () => void }) {
  return <><View style={styles.row}>{page > 1 && <Button label="Previous records" secondary onPress={() => change(page - 1)} />}{next !== null && <Button label="Next records" onPress={() => change(next)} />}<Button label="Refresh records" secondary onPress={refresh} /></View><Copy muted>Page {page} · up to 15 records per page</Copy></>;
}
