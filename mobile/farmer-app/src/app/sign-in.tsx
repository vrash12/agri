import React, { useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, TextInput, View, useWindowDimensions } from 'react-native';
import Ionicons from '@expo/vector-icons/Ionicons';
import { apiBase, useSession } from '../lib/session';
import { Button, Card, Copy, Screen, colors, styles } from '../components/ui';
import { FarmVisual } from '../components/farm-visual';
import { PressFeedback } from '../components/motion';

export default function SignIn() {
  const { signIn, preview, notice } = useSession();
  const [id, setId] = useState('');
  const [password, setPassword] = useState('');
  const [revealed, setRevealed] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const live = !!apiBase;
  // Short phones skip the decorative banner so the whole form fits without scrolling.
  const roomy = useWindowDimensions().height >= 640;
  async function submit() {
    if (busy) return;
    setBusy(true); setError('');
    try { await signIn(id, password); }
    catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not sign in.'); }
    finally { setPassword(''); setBusy(false); }
  }
  return <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
    <Screen title="Your farm, closer." subtitle={live ? 'Sign in to see the records your agriculture office keeps for you.' : 'See how your parcels, assistance and harvests will look on your phone.'}>
      {roomy && <FarmVisual banner />}
      {(notice || error) ? <Card tone="gold"><Text accessibilityRole="alert" style={styles.copy}>{error || notice}</Text></Card> : null}
      {live ? <Card>
        <Text accessibilityRole="header" style={styles.heading}>Farmer sign in</Text>
        <Text nativeID="farmer-id-label" style={styles.copy}>AgriLGU ID or RSBSA number</Text>
        <TextInput accessibilityLabel="AgriLGU ID or RSBSA number" accessibilityLabelledBy="farmer-id-label" autoCapitalize="characters" autoCorrect={false} autoComplete="username" textContentType="username" maxLength={100} value={id} onChangeText={setId} editable={!busy} placeholder="AGRI-F-000001" placeholderTextColor={colors.muted} style={styles.input} />
        <Text nativeID="password-label" style={styles.copy}>Password</Text>
        <View style={signInStyles.passwordRow}>
          <TextInput accessibilityLabel="Password" accessibilityLabelledBy="password-label" secureTextEntry={!revealed} autoCapitalize="none" autoCorrect={false} autoComplete="current-password" textContentType="password" maxLength={72} value={password} onChangeText={setPassword} editable={!busy} style={[styles.input, signInStyles.passwordInput]} returnKeyType="go" onSubmitEditing={() => { if (id.trim() && password) void submit(); }} />
          <PressFeedback accessibilityRole="button" accessibilityLabel={revealed ? 'Hide password' : 'Show password'} accessibilityState={{ selected: revealed }} onPress={() => setRevealed(!revealed)} style={signInStyles.toggle}>
            <View style={signInStyles.toggleContent}><Ionicons name={revealed ? 'eye-off-outline' : 'eye-outline'} size={18} color={colors.green} /><Text style={signInStyles.toggleText}>{revealed ? 'Hide' : 'Show'}</Text></View>
          </PressFeedback>
        </View>
        <Button label={busy ? 'Signing in…' : 'Open my dashboard'} disabled={busy || !id.trim() || !password} onPress={() => void submit()} />
        <Copy muted>Use your existing farmer portal account. For activation or a forgotten password, contact your agriculture office.</Copy>
      </Card> : <Card tone="soft">
        {/* Without a configured server the sample is the only working path, so it leads. */}
        <Text accessibilityRole="header" style={styles.heading}>Try the sample dashboard</Text>
        <Copy>Live sign-in is not set up in this version of the app. The sample shows how your farm records will appear.</Copy>
        <Button label="Preview sample dashboard" disabled={busy} onPress={preview} />
        <Copy muted>Fictional records only. No account is created and no office data changes.</Copy>
      </Card>}
      {live && <View style={{ gap: 10 }}>
        <Button label="Preview sample dashboard" secondary disabled={busy} onPress={preview} />
        <Copy muted>The preview uses fictional records. It does not create an account or change office data.</Copy>
      </View>}
    </Screen>
  </KeyboardAvoidingView>;
}

const signInStyles = StyleSheet.create({
  passwordRow: { position: 'relative', justifyContent: 'center' },
  passwordInput: { paddingRight: 92 },
  toggle: { position: 'absolute', right: 6, top: 6, bottom: 6, minWidth: 76, borderRadius: 9, justifyContent: 'center', backgroundColor: colors.soft },
  toggleContent: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 5, paddingHorizontal: 10 },
  toggleText: { fontFamily: 'Inter_600SemiBold', fontSize: 14, color: colors.green },
});
