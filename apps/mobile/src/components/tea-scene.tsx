import { useIsFocused } from 'expo-router';
import { useEffect } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import Animated, {
  cancelAnimation,
  Easing,
  interpolate,
  useAnimatedStyle,
  useReducedMotion,
  useSharedValue,
  withRepeat,
  withTiming,
  type SharedValue,
} from 'react-native-reanimated';
import Svg, { Circle, Defs, LinearGradient, Path, RadialGradient, Stop } from 'react-native-svg';

import { THE_PIGNONS } from '@/theme/assets';

/**
 * « Le thé aux pignons » : photo détourée (théière orientale, verre de thé, plateau ciselé) et
 * animations calées dessus — filet de thé versé, pignons qui tombent puis flottent à la surface,
 * vapeur, éclats dorés. Même scène que le bandeau du site (extension « MiniarDise — Design animé »).
 *
 * Coordonnées des animations = celles de la photo d'origine (1254 × 1254), mises à l'échelle.
 * Animations sur le fil natif (transformations et opacité), une seule horloge, pause quand
 * l'écran n'est pas affiché, figées si « Réduire les animations » est activé.
 */

const VB = 1254;
const CYCLE = 4800; // ms : le thé coule (0 → 50 %), puis les pignons tombent (45 → 75 %).

const NUT_PATH = 'M0-8.6C3.4-7.6 4.4-1.6 2.5 4.8 1.5 7.6-1.5 7.6-2.5 4.8-4.4-1.6-3.4-7.6 0-8.6Z';

function PineNut({ w, h }: { w: number; h: number }) {
  return (
    <Svg width={w} height={h} viewBox="-6 -9 12 18">
      <Defs>
        <LinearGradient id="pn" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#FBEDD0" />
          <Stop offset="0.5" stopColor="#E8CC94" />
          <Stop offset="1" stopColor="#BF8F4E" />
        </LinearGradient>
      </Defs>
      <Path d={NUT_PATH} fill="url(#pn)" stroke="#A8783A" strokeWidth={0.6} />
      <Path d="M-.9-5.6C-1.6-2-1.4 1.5-.5 4" fill="none" stroke="#fff" strokeOpacity={0.75} strokeWidth={0.8} strokeLinecap="round" />
    </Svg>
  );
}

/** Décor doré derrière la photo : halo et arche. */
function Backdrop({ size }: { size: number }) {
  return (
    <Svg width={size} height={size} viewBox={`0 0 ${VB} ${VB}`} style={StyleSheet.absoluteFill}>
      <Defs>
        <RadialGradient id="halo" cx="50%" cy="52%" r="50%">
          <Stop offset="0" stopColor="#FFF6DC" />
          <Stop offset="0.6" stopColor="#F3DFA8" stopOpacity={0.5} />
          <Stop offset="1" stopColor="#F3DFA8" stopOpacity={0} />
        </RadialGradient>
        <LinearGradient id="or" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#F4DC97" />
          <Stop offset="0.45" stopColor="#CFA64A" />
          <Stop offset="1" stopColor="#8F6620" />
        </LinearGradient>
      </Defs>
      <Circle cx={627} cy={660} r={610} fill="url(#halo)" />
      <Path d="M190 1130V600c0-255 196-460 437-460s437 205 437 460v530" fill="none" stroke="url(#or)" strokeWidth={3.5} strokeOpacity={0.6} />
      <Path d="M230 1130V610c0-228 177-412 397-412s397 184 397 412v520" fill="none" stroke="#D6B66A" strokeWidth={2.2} strokeOpacity={0.45} strokeDasharray="5 16" />
    </Svg>
  );
}

/** Filet de thé versé par le bec de la théière, avec l'onde à la surface. */
function TeaStream({ t, k }: { t: SharedValue<number>; k: number }) {
  const stream = useAnimatedStyle(() => ({
    opacity: interpolate(t.value, [0, 0.06, 0.48, 0.56, 1], [0, 1, 1, 0, 0]),
  }));
  const ripple = useAnimatedStyle(() => {
    const p = (t.value * 4.8) % 1; // une onde par seconde
    return {
      opacity: interpolate(p, [0, 1], [0.9, 0]),
      transform: [{ scale: interpolate(p, [0, 1], [0.5, 3.6]) }],
    };
  });
  return (
    <Animated.View style={[StyleSheet.absoluteFill, stream]} pointerEvents="none">
      <Svg width={VB * k} height={VB * k} viewBox={`0 0 ${VB} ${VB}`}>
        <Path d="M893 404C912 412 918 452 917 540" fill="none" stroke="#C67C22" strokeWidth={7} strokeLinecap="round" opacity={0.9} />
        <Path d="M893 404C912 412 918 452 917 540" fill="none" stroke="#FFD98A" strokeWidth={2.4} strokeLinecap="round" strokeDasharray="16 14" />
      </Svg>
      <Animated.View
        style={[
          {
            position: 'absolute',
            left: (917 - 12) * k,
            top: (543 - 3.4) * k,
            width: 24 * k,
            height: 6.8 * k,
            borderRadius: 12 * k,
            borderWidth: Math.max(1, 2.2 * k),
            borderColor: '#FFF3CF',
          },
          ripple,
        ]}
      />
    </Animated.View>
  );
}

/** Pignons flottant à la surface du thé (partie visible, à gauche de la menthe) — jamais au fond. */
function FloatingNuts({ t, k }: { t: SharedValue<number>; k: number }) {
  const style = useAnimatedStyle(() => ({ transform: [{ translateY: Math.sin(t.value * Math.PI * 2 * 1.4) * 4 * k }] }));
  const nuts: [number, number, number][] = [
    [878, 541, 80], [910, 546, -82], [942, 539, 96], [972, 546, -86], [893, 553, -95], [926, 555, 84], [958, 554, -98],
  ];
  return (
    <Animated.View style={[StyleSheet.absoluteFill, style]} pointerEvents="none">
      {nuts.map(([x, y, r]) => (
        <View key={`${x}-${y}`} style={{ position: 'absolute', left: (x - 11) * k, top: (y - 23) * k, transform: [{ rotate: `${r}deg` }] }}>
          <PineNut w={22 * k} h={46 * k} />
        </View>
      ))}
    </Animated.View>
  );
}

/** Pignon qui tombe dans le verre, après le thé. */
function FallingNut({ t, k, delay }: { t: SharedValue<number>; k: number; delay: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value - delay) % 1) + 1) % 1;
    const at = [0.44, 0.47, 0.56, 0.64, 0.7, 0.73];
    return {
      opacity: interpolate(p, [0.44, 0.47, 0.7, 0.73], [0, 1, 1, 0], 'clamp'),
      transform: [
        { translateX: interpolate(p, at, [0, 1, 5, 10, 14, 14], 'clamp') * k },
        { translateY: interpolate(p, at, [0, 20, 120, 250, 355, 355], 'clamp') * k },
        { rotate: `${interpolate(p, at, [0, 40, 130, 230, 300, 300], 'clamp')}deg` },
      ],
    };
  });
  return (
    <Animated.View style={[{ position: 'absolute', left: (868 - 11) * k, top: (185 - 23) * k }, style]} pointerEvents="none">
      <PineNut w={22 * k} h={46 * k} />
    </Animated.View>
  );
}

/** Filet de vapeur qui monte et s'efface au-dessus du verre. */
function Steam({ t, k, x, offset }: { t: SharedValue<number>; k: number; x: number; offset: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value * 1.2 - offset) % 1) + 1) % 1;
    return {
      opacity: interpolate(p, [0, 0.35, 1], [0, 0.55, 0]),
      transform: [{ translateY: interpolate(p, [0, 1], [30, -80]) * k }, { scaleY: interpolate(p, [0, 1], [0.7, 1.1]) }],
    };
  });
  return (
    <Animated.View style={[{ position: 'absolute', left: (x - 20) * k, top: 250 * k }, style]} pointerEvents="none">
      <Svg width={40 * k} height={230 * k} viewBox={`${x - 20} 250 40 230`}>
        <Path d={`M${x} 470c-16-28 16-44 0-72s16-44 0-70`} fill="none" stroke="#fff" strokeWidth={6} strokeLinecap="round" />
      </Svg>
    </Animated.View>
  );
}

/** Éclat doré qui scintille. */
function Sparkle({ t, k, x, y, s, offset }: { t: SharedValue<number>; k: number; x: number; y: number; s: number; offset: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value * 1.6 - offset) % 1) + 1) % 1;
    return {
      opacity: interpolate(p, [0, 0.5, 1], [0, 1, 0]),
      transform: [{ scale: interpolate(p, [0, 0.5, 1], [0.3, 1, 0.3]) }, { rotate: `${p * 90}deg` }],
    };
  });
  return (
    <Animated.View style={[{ position: 'absolute', left: x * k, top: y * k }, style]} pointerEvents="none">
      <Svg width={s * k} height={s * k} viewBox="-5 -5 10 10">
        <Path d="M0-5 1.1-1.1 5 0 1.1 1.1 0 5-1.1 1.1-5 0-1.1-1.1Z" fill="#F6DF9C" />
      </Svg>
    </Animated.View>
  );
}

export function TeaScene({ size = 260 }: { size?: number }) {
  const k = size / VB;
  const t = useSharedValue(0.2);
  const reduce = useReducedMotion();
  const focused = useIsFocused();

  useEffect(() => {
    if (reduce || !focused) {
      cancelAnimation(t);
      return;
    }
    // Reprend là où l'animation s'était arrêtée, puis boucle indéfiniment.
    const reste = (1 - t.value) * CYCLE;
    t.value = withTiming(1, { duration: reste, easing: Easing.linear }, (fini) => {
      if (fini) {
        t.value = 0;
        t.value = withRepeat(withTiming(1, { duration: CYCLE, easing: Easing.linear }), -1, false);
      }
    });
    return () => cancelAnimation(t);
  }, [reduce, focused, t]);

  return (
    <View style={{ width: size, height: size }}>
      <Backdrop size={size} />
      <Image
        source={THE_PIGNONS}
        style={{ position: 'absolute', left: 0, top: 0, width: size, height: size }}
        resizeMode="contain"
        accessible
        accessibilityRole="image"
        accessibilityLabel="Théière orientale dorée et verre de thé à la menthe sur un plateau ciselé, avec des pignons de pin"
      />
      {reduce ? null : <TeaStream t={t} k={k} />}
      <FloatingNuts t={t} k={k} />
      {reduce ? null : [0, 0.046, 0.092, 0.138, 0.183].map((d) => <FallingNut key={d} t={t} k={k} delay={d} />)}
      <Steam t={t} k={k} x={950} offset={0} />
      <Steam t={t} k={k} x={985} offset={0.5} />
      <Sparkle t={t} k={k} x={1150} y={250} s={40} offset={0} />
      <Sparkle t={t} k={k} x={90} y={300} s={30} offset={0.27} />
      <Sparkle t={t} k={k} x={1190} y={720} s={34} offset={0.53} />
      <Sparkle t={t} k={k} x={640} y={40} s={26} offset={0.77} />
    </View>
  );
}
