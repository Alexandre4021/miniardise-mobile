import { useEffect } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import Animated, {
  Easing,
  cancelAnimation,
  interpolate,
  useAnimatedStyle,
  useReducedMotion,
  useSharedValue,
  withRepeat,
  withTiming,
} from 'react-native-reanimated';

import { Text } from '@/components/text';
import { LOGO } from '@/theme/assets';
import { colors, spacing } from '@/theme/tokens';

/**
 * Indicateur de chargement aux couleurs de la marque (même design que le site) : logo qui
 * respire et barre dorée qui progresse. Remplace la roue de chargement système.
 */
export function GoldLoader({ label = 'Chargement', compact = false }: { label?: string; compact?: boolean }) {
  const t = useSharedValue(0);
  const reduce = useReducedMotion();

  useEffect(() => {
    if (reduce) return;
    t.value = withRepeat(withTiming(1, { duration: 1600, easing: Easing.inOut(Easing.quad) }), -1, false);
    return () => cancelAnimation(t);
  }, [reduce, t]);

  const logo = useAnimatedStyle(() => ({ transform: [{ scale: interpolate(t.value, [0, 0.5, 1], [1, 1.05, 1]) }] }));
  const bar = useAnimatedStyle(() => ({
    transform: [{ translateX: interpolate(t.value, [0, 1], [-TRACK, TRACK]) }],
  }));

  const size = compact ? 56 : 80;
  return (
    <View style={styles.box} accessible accessibilityRole="progressbar" accessibilityLabel={label}>
      <Animated.View style={reduce ? null : logo}>
        <Image source={LOGO} style={{ width: size, height: size }} resizeMode="contain" />
      </Animated.View>
      <View style={styles.track}>
        <Animated.View style={[styles.bar, reduce ? styles.barStatic : bar]} />
      </View>
      {compact ? null : <Text variant="caption" color="muted" style={styles.label}>{label.toUpperCase()}</Text>}
    </View>
  );
}

const TRACK = 160;

const styles = StyleSheet.create({
  box: { alignItems: 'center', gap: spacing.sm },
  track: { width: TRACK, height: 4, borderRadius: 2, backgroundColor: colors.line, overflow: 'hidden' },
  bar: { width: TRACK * 0.55, height: 4, borderRadius: 2, backgroundColor: colors.gold },
  barStatic: { width: TRACK * 0.6 },
  label: { letterSpacing: 2 },
});
