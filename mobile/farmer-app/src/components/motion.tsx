import React, { createContext, useContext, useEffect, useRef, useState } from 'react';
import { AccessibilityInfo, Animated, Platform, Pressable, type PressableProps, type StyleProp, type ViewStyle } from 'react-native';

const ReducedMotion = createContext(true);
const nativeDriver = Platform.OS !== 'web';

export function MotionProvider({ children }: { children: React.ReactNode }) {
  // Remain still until the device preference is known.
  const [reduced, setReduced] = useState(true);
  useEffect(() => {
    let mounted = true;
    AccessibilityInfo.isReduceMotionEnabled().then(value => { if (mounted) setReduced(value); }).catch(() => {});
    const listener = AccessibilityInfo.addEventListener('reduceMotionChanged', setReduced);
    return () => { mounted = false; listener.remove(); };
  }, []);
  return <ReducedMotion.Provider value={reduced}>{children}</ReducedMotion.Provider>;
}
export function useReducedMotion() { return useContext(ReducedMotion); }

export function Reveal({ children, delay = 0, style }: { children: React.ReactNode; delay?: number; style?: StyleProp<ViewStyle> }) {
  const reduced = useReducedMotion();
  // Lazy state keeps one Animated value on native and react-native-web alike.
  const [progress] = useState(() => new Animated.Value(reduced ? 1 : 0));
  useEffect(() => {
    if (reduced) { progress.setValue(1); return; }
    const animation = Animated.timing(progress, { toValue: 1, duration: 280, delay: Math.min(delay, 240), useNativeDriver: nativeDriver });
    animation.start();
    return () => animation.stop();
  }, [progress, delay, reduced]);
  return <Animated.View style={[style, { opacity: progress, transform: [{ translateY: progress.interpolate({ inputRange: [0, 1], outputRange: [10, 0] }) }] }]}>{children}</Animated.View>;
}

export function PressFeedback({ children, style, onPressIn, onPressOut, onFocus, onBlur, accessibilityState, ...props }: PressableProps & { children: React.ReactNode }) {
  const reduced = useReducedMotion();
  const [scale] = useState(() => new Animated.Value(1));
  const animation = useRef<Animated.CompositeAnimation | null>(null);
  const [focused, setFocused] = useState(false);
  useEffect(() => {
    if (reduced) { animation.current?.stop(); scale.setValue(1); }
    return () => animation.current?.stop();
  }, [reduced, scale]);
  function animate(value: number) {
    if (reduced) return;
    animation.current?.stop();
    animation.current = Animated.spring(scale, { toValue: value, speed: 32, bounciness: 0, useNativeDriver: nativeDriver });
    animation.current.start();
  }
  // Keep the press target stable; only its contents scale, so neighbouring targets never move.
  // react-native-web 0.21 needs the explicit ARIA properties as well as native state.
  return <Pressable {...props} accessibilityState={accessibilityState}
    aria-selected={props['aria-selected'] ?? (props.accessibilityRole === 'tab' ? accessibilityState?.selected : undefined)}
    aria-pressed={props.accessibilityRole === 'button' ? accessibilityState?.selected : undefined}
    aria-expanded={props['aria-expanded'] ?? accessibilityState?.expanded} aria-disabled={props['aria-disabled'] ?? accessibilityState?.disabled}
    style={state => [typeof style === 'function' ? style(state) : style, focused && { outlineColor: '#3c9367', outlineWidth: 3, outlineOffset: 3 }]} onFocus={event => { setFocused(true); onFocus?.(event); }} onBlur={event => { setFocused(false); onBlur?.(event); }} onPressIn={event => { animate(0.975); onPressIn?.(event); }} onPressOut={event => { animate(1); onPressOut?.(event); }}>
    <Animated.View style={{ transform: [{ scale }], width: '100%' }}>{children}</Animated.View>
  </Pressable>;
}
