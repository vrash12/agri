import React from 'react';
import { Tabs } from 'expo-router';
import { useReducedMotion } from '../../components/motion';
import { FarmerTabBar } from '../../components/farmer-tab-bar';

export default function FarmerTabs() {
  const reduced = useReducedMotion();
  return <Tabs tabBar={props => <FarmerTabBar {...props} />} screenOptions={{ headerShown: false, animation: reduced ? 'none' : 'fade' }}>
    <Tabs.Screen name="index" options={{ title: 'Home' }} />
    <Tabs.Screen name="farm" options={{ title: 'My farm' }} />
    <Tabs.Screen name="services" options={{ title: 'Services' }} />
    <Tabs.Screen name="records" options={{ title: 'Records' }} />
    <Tabs.Screen name="profile" options={{ title: 'Profile' }} />
  </Tabs>;
}
