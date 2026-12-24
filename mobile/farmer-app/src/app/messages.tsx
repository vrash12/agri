import React, { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from 'expo-router';
import Ionicons from '@expo/vector-icons/Ionicons';
import { sentSchema, threadSchema, type Message } from '../lib/contracts';
import { sampleThread } from '../lib/sample';
import { useSession } from '../lib/session';
import { Button, colors, styles } from '../components/ui';
import { PressFeedback } from '../components/motion';
import { ScreenHeader } from '../components/screen-header';

const POLL_MS = 15000;
// Checking stops after five quiet minutes so an open screen never keeps an idle session alive.
const ACTIVE_MS = 5 * 60 * 1000;

/** The farmer's private conversation with their own LGU agriculture office. */
export default function Messages() {
  const { session, request } = useSession();
  const sample = session?.mode === 'sample';
  const [messages, setMessages] = useState<Message[]>([]);
  const [office, setOffice] = useState('Your agriculture office');
  const [older, setOlder] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [draft, setDraft] = useState('');
  const [sending, setSending] = useState(false);
  const scroller = useRef<React.ComponentRef<typeof ScrollView>>(null);
  // Set when the screen gains focus and on each interaction.
  const lastActive = useRef(0);
  const newest = messages.length ? messages[messages.length - 1].id : 0;
  const touch = () => { lastActive.current = Date.now(); };

  const merge = useCallback((incoming: Message[]) => setMessages(current => {
    const seen = new Set(current.map(message => message.id));
    return [...current, ...incoming.filter(message => !seen.has(message.id))].sort((a, b) => a.id - b.id);
  }), []);

  const load = useCallback(async (quiet: boolean) => {
    if (!quiet) { setLoading(true); setError(''); }
    try {
      const thread = sample ? sampleThread : await request('/messages', threadSchema);
      setOffice(thread.office);
      merge(thread.data);
      if (!quiet) setOlder(thread.older);
      const last = thread.data.length ? thread.data[thread.data.length - 1].id : 0;
      // The newest page is on screen, so the farmer has seen these messages.
      if (!sample && last > 0) await request('/messages/read', null, { method: 'POST', body: { up_to: last } }).catch(() => {});
    } catch (reason) {
      if (!quiet) setError(reason instanceof Error ? reason.message : 'Could not load your messages.');
    } finally {
      if (!quiet) setLoading(false);
    }
  }, [merge, request, sample]);

  useFocusEffect(useCallback(() => {
    lastActive.current = Date.now();
    void load(false);
    const timer = setInterval(() => { if (!sample && Date.now() - lastActive.current < ACTIVE_MS) void load(true); }, POLL_MS);
    return () => clearInterval(timer);
  }, [load, sample]));

  // Follow the conversation only when a newer message arrives, not when earlier ones load.
  useEffect(() => { if (newest) scroller.current?.scrollToEnd({ animated: false }); }, [newest]);

  async function loadOlder() {
    if (older === null || sample) return;
    touch();
    try {
      const thread = await request(`/messages?before=${older}`, threadSchema);
      merge(thread.data);
      setOlder(thread.older);
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Could not load earlier messages.');
    }
  }

  async function send() {
    const body = draft.trim();
    if (!body || sending) return;
    touch();
    setSending(true); setError(''); setNotice('');
    try {
      if (sample) {
        merge([{ id: Math.max(newest, 1000) + 1, from: 'farmer', mine: true, author: 'You', body, sent_at: null, sent_label: 'Sample · not sent' }]);
        setNotice('Sample preview: this message was not sent to any office.');
      } else {
        const result = await request('/messages', sentSchema, { method: 'POST', body: { body } });
        merge([result.message]);
      }
      setDraft('');
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Could not send your message. Please try again.');
    } finally {
      setSending(false);
    }
  }

  const blocked = sending || !draft.trim();
  return <SafeAreaView style={styles.safe} edges={['top', 'left', 'right', 'bottom']}>
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
      <ScreenHeader title="Messages" detail={office} />
      {sample && <View style={[styles.sample, chat.banner]}><Text style={styles.sampleText}>SAMPLE PREVIEW · Fictional messages, nothing is sent</Text></View>}
      <ScrollView ref={scroller} style={{ flex: 1 }} contentContainerStyle={chat.list} onScrollBeginDrag={touch} keyboardShouldPersistTaps="handled">
        {older !== null && <Button label="Show earlier messages" secondary onPress={() => void loadOlder()} />}
        {loading && <ActivityIndicator color={colors.green} accessibilityLabel="Loading messages" />}
        {!loading && !messages.length && !error && <Text style={chat.empty}>No messages yet. Ask your agriculture office a question below.</Text>}
        {messages.map(message => <Bubble key={message.id} message={message} />)}
      </ScrollView>
      {(error || notice) ? <Text accessibilityRole="alert" style={[chat.status, !!error && chat.error]}>{error || notice}</Text> : null}
      <View style={chat.composer}>
        <TextInput accessibilityLabel={`Message to ${office}`} value={draft} onChangeText={value => { touch(); setDraft(value); }}
          placeholder="Write your message…" placeholderTextColor={colors.muted} multiline maxLength={2000} editable={!sending} style={chat.input} />
        <PressFeedback accessibilityRole="button" accessibilityLabel="Send message" accessibilityState={{ disabled: blocked }} disabled={blocked} onPress={() => void send()}
          style={({ pressed }) => [chat.send, blocked && { opacity: 0.45 }, pressed && { opacity: 0.7 }]}>
          <View style={{ alignItems: 'center' }}>{sending ? <ActivityIndicator color="#fff" /> : <Ionicons name="send" size={19} color="#fff" />}</View>
        </PressFeedback>
      </View>
      <Text style={chat.hint}>Only your own LGU agriculture office can read this. Never send your password.</Text>
    </KeyboardAvoidingView>
  </SafeAreaView>;
}

function Bubble({ message }: { message: Message }) {
  return <View accessible accessibilityLabel={`${message.author}, ${message.sent_label}: ${message.body}`} style={[chat.bubble, message.mine ? chat.mine : chat.theirs]}>
    <Text style={[chat.meta, message.mine && { color: '#d7ecdf' }]}>{message.author} · {message.sent_label}</Text>
    <Text selectable style={[chat.body, message.mine && { color: '#fff' }]}>{message.body}</Text>
  </View>;
}

const chat = StyleSheet.create({
  banner: { marginHorizontal: 14, marginTop: 10 },
  list: { padding: 14, gap: 10, flexGrow: 1, justifyContent: 'flex-end' },
  empty: { fontFamily: 'Inter_400Regular', fontSize: 14, lineHeight: 21, color: colors.muted, textAlign: 'center', paddingVertical: 24 },
  bubble: { maxWidth: '84%', paddingVertical: 9, paddingHorizontal: 12, borderRadius: 16, gap: 3 },
  mine: { alignSelf: 'flex-end', backgroundColor: colors.green, borderBottomRightRadius: 5 },
  theirs: { alignSelf: 'flex-start', backgroundColor: '#fff', borderWidth: 1, borderColor: colors.line, borderBottomLeftRadius: 5 },
  meta: { fontFamily: 'Inter_600SemiBold', fontSize: 11.5, lineHeight: 16, color: colors.muted },
  body: { fontFamily: 'Inter_400Regular', fontSize: 15, lineHeight: 22, color: colors.ink },
  status: { marginHorizontal: 14, marginBottom: 6, fontFamily: 'Inter_400Regular', fontSize: 13, lineHeight: 19, color: colors.muted },
  error: { color: '#9a3412' },
  composer: { flexDirection: 'row', alignItems: 'flex-end', gap: 8, paddingHorizontal: 12, paddingTop: 8, borderTopWidth: 1, borderTopColor: colors.line, backgroundColor: '#fff' },
  input: { flex: 1, minHeight: 46, maxHeight: 130, paddingHorizontal: 13, paddingVertical: 11, borderWidth: 1, borderColor: '#9aaca0', borderRadius: 14, fontSize: 16, color: colors.ink, backgroundColor: '#fff' },
  send: { width: 46, height: 46, borderRadius: 23, justifyContent: 'center', backgroundColor: colors.green },
  hint: { paddingHorizontal: 14, paddingTop: 4, paddingBottom: 8, fontFamily: 'Inter_400Regular', fontSize: 11.5, lineHeight: 16, color: colors.muted, backgroundColor: '#fff' },
});
