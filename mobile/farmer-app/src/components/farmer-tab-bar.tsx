import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import Ionicons from '@expo/vector-icons/Ionicons';
import type { BottomTabBarProps } from 'expo-router/js-tabs';
import { PressFeedback } from './motion';
import { colors } from './ui';

const icons: Record<string, { active: React.ComponentProps<typeof Ionicons>['name']; rest: React.ComponentProps<typeof Ionicons>['name'] }> = {
  index: { active: 'home', rest: 'home-outline' },
  farm: { active: 'leaf', rest: 'leaf-outline' },
  services: { active: 'apps', rest: 'apps-outline' },
  records: { active: 'file-tray-full', rest: 'file-tray-full-outline' },
  profile: { active: 'person-circle', rest: 'person-circle-outline' },
};

/** A single Expo Router navigation bar shared by native and web. */
export function FarmerTabBar({ state, descriptors, emitter, navigateToTab, insets }: BottomTabBarProps) {
  return <View style={[navigation.shell, { paddingBottom: Math.max(insets.bottom, 8), paddingLeft: insets.left, paddingRight: insets.right }]}>
    <View role="tablist" accessibilityLabel="Farmer navigation" style={navigation.row}>
      {state.routes.map((route, index) => {
        const selected = state.index === index;
        const central = route.name === 'services';
        const title = descriptors[route.key].options.title || route.name;
        const icon = icons[route.name] || icons.index;
        function openTab() {
          const event = emitter.emit({ type: 'tabPress', target: route.key, canPreventDefault: true });
          if (!selected && !event.defaultPrevented) navigateToTab(route.key);
        }
        return <PressFeedback key={route.key} accessibilityRole="tab" accessibilityLabel={title} accessibilityState={{ selected }}
          onPress={openTab} onLongPress={() => emitter.emit({ type: 'tabLongPress', target: route.key })}
          style={({ pressed }) => [navigation.tab, central && navigation.centralTab, { opacity: pressed ? 0.7 : 1 }]}>
          <View style={navigation.content}>
            <View aria-hidden importantForAccessibility="no-hide-descendants" style={[navigation.icon, selected && !central && navigation.activeIcon, central && navigation.centralIcon, central && selected && navigation.centralSelected]}>
              <Ionicons accessible={false} name={selected ? icon.active : icon.rest} size={central ? 26 : 23} color={central ? '#fff' : selected ? colors.green : colors.muted} />
            </View>
            <Text style={[navigation.label, selected && navigation.selectedLabel]}>{title}</Text>
            <View style={[navigation.dot, { backgroundColor: selected ? colors.green : 'transparent' }]} />
          </View>
        </PressFeedback>;
      })}
    </View>
  </View>;
}

const navigation = StyleSheet.create({
  shell: { backgroundColor: '#fff', borderTopWidth: 1, borderTopColor: colors.line, boxShadow: '0px -4px 18px rgba(23, 62, 45, 0.05)' },
  row: { flexDirection: 'row', alignItems: 'flex-end', width: '100%', maxWidth: 800, alignSelf: 'center', paddingHorizontal: 8, paddingTop: 6 },
  tab: { flex: 1, minWidth: 0, minHeight: 64, borderRadius: 14, justifyContent: 'flex-end' },
  centralTab: { marginTop: -26 },
  content: { alignItems: 'center', gap: 3, paddingBottom: 2 },
  icon: { width: 43, height: 32, borderRadius: 16, alignItems: 'center', justifyContent: 'center' },
  activeIcon: { backgroundColor: colors.soft },
  centralIcon: { width: 56, height: 56, borderRadius: 28, borderWidth: 4, borderColor: '#fff', backgroundColor: colors.green, boxShadow: '0px 3px 9px rgba(23, 62, 45, 0.18)' },
  centralSelected: { backgroundColor: colors.deep },
  label: { color: colors.muted, fontSize: 11, lineHeight: 16, fontFamily: 'Inter_600SemiBold', textAlign: 'center' },
  selectedLabel: { color: colors.green, fontFamily: 'Inter_700Bold' },
  dot: { width: 4, height: 4, borderRadius: 2 },
});
