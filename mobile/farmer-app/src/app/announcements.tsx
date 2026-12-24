import React, { useCallback, useState } from 'react';
import { ActivityIndicator, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from 'expo-router';
import { announcementPageSchema, type Announcement } from '../lib/contracts';
import { sampleAnnouncements } from '../lib/sample';
import { useSession } from '../lib/session';
import { Button, Card, Copy, Empty, Heading, colors, styles } from '../components/ui';
import { ScreenHeader } from '../components/screen-header';

/** Notices from the farmer's own LGU agriculture office, newest first. */
export default function Announcements() {
  const { session, request } = useSession();
  const sample = session?.mode === 'sample';
  const [items, setItems] = useState<Announcement[]>([]);
  const [next, setNext] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async (page: number) => {
    setLoading(true); setError('');
    try {
      const result = sample ? { data: sampleAnnouncements, page: 1, next_page: null, as_of: '' } : await request(`/announcements?page=${page}`, announcementPageSchema);
      setItems(current => (page === 1 ? result.data : [...current, ...result.data.filter(item => !current.some(existing => existing.id === item.id))]));
      setNext(result.next_page);
      // The first page holds the newest notices; seeing it clears the badge.
      if (page === 1 && result.data.length && !sample) {
        await request('/announcements/read', null, { method: 'POST', body: { up_to: Math.max(...result.data.map(item => item.id)) } }).catch(() => {});
      }
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Could not load announcements.');
    } finally {
      setLoading(false);
    }
  }, [request, sample]);

  useFocusEffect(useCallback(() => { void load(1); }, [load]));

  return <SafeAreaView style={styles.safe} edges={['top', 'left', 'right', 'bottom']}>
    <ScreenHeader title="Announcements" detail="Notices from your agriculture office" />
    <ScrollView contentContainerStyle={notices.page}>
      {sample && <View style={styles.sample}><Text style={styles.sampleText}>SAMPLE PREVIEW · Fictional notice</Text></View>}
      {!!error && <Card tone="gold"><Text accessibilityRole="alert" style={styles.copy}>{error}</Text><Button label="Try again" secondary onPress={() => void load(1)} /></Card>}
      {!loading && !error && !items.length && <Empty title="No announcements right now" detail="When your agriculture office posts a notice, it appears here and on your home screen." />}
      {items.map(item => <Card key={item.id}>
        <Text style={styles.small}>{item.published_label}</Text>
        <Heading>{item.title}</Heading>
        <Copy>{item.body}</Copy>
        {!!item.expires_at && <Text style={styles.small}>Shown until {new Date(item.expires_at).toLocaleDateString('en-PH', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Manila' })}</Text>}
      </Card>)}
      {loading && <ActivityIndicator color={colors.green} accessibilityLabel="Loading announcements" />}
      {next !== null && !loading && <Button label="Load older announcements" secondary onPress={() => void load(next)} />}
    </ScrollView>
  </SafeAreaView>;
}

const notices = StyleSheet.create({
  page: { width: '100%', maxWidth: 800, alignSelf: 'center', padding: 18, gap: 14, paddingBottom: 32 },
});
