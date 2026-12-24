import React, { useState } from 'react';
import { Image, StyleSheet, Text, View } from 'react-native';
import { Reveal } from './motion';

/** Decorative artwork is labeled and never presented as a farmer's parcel or evidence. */
export function FarmVisual({ harvest = false, compact = false, banner = false, children }: { harvest?: boolean; compact?: boolean; banner?: boolean; children?: React.ReactNode }) {
  const [failed, setFailed] = useState(false);
  // A banner keeps the brand image but leaves room for the content below it on small phones.
  return <Reveal><View style={visual.card}>
    <View style={{ height: banner ? 104 : compact ? 142 : 184, backgroundColor: '#dce9d8', overflow: 'hidden' }}>
      {!failed && <Image source={harvest ? require('../../assets/harvest-basket.jpg') : require('../../assets/farm-morning.jpg')} style={[StyleSheet.absoluteFill, { width: '100%', height: '100%' }]} resizeMode="cover" accessible={false} onError={() => setFailed(true)} />}
      <View style={visual.tag}><Text style={visual.tagText}>{failed ? 'AGRICULTURE' : 'ILLUSTRATIVE IMAGE'}</Text></View>
    </View>
    {!!children && <View style={visual.content}>{children}</View>}
  </View></Reveal>;
}
export const visual = StyleSheet.create({
  card: { borderRadius: 24, overflow: 'hidden', backgroundColor: '#173e2d' },
  tag: { position: 'absolute', bottom: 12, right: 12, borderRadius: 8, backgroundColor: '#173e2deb', paddingVertical: 5, paddingHorizontal: 8 },
  tagText: { color: '#fff', fontSize: 9, letterSpacing: 1, fontFamily: 'Inter_600SemiBold' },
  content: { padding: 22, gap: 12 },
  eyebrow: { color: '#d2e7d6', fontFamily: 'Inter_600SemiBold', fontSize: 11, letterSpacing: 1.3 },
  title: { color: '#fff', fontFamily: 'Inter_700Bold', fontSize: 25, lineHeight: 34, letterSpacing: -0.5 },
  detail: { color: '#dcebdc', fontFamily: 'Inter_400Regular', fontSize: 14, lineHeight: 22 },
});
