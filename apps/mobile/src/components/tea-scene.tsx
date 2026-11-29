import RNMaskedView, { type MaskedViewProps } from '@react-native-masked-view/masked-view';
import { LinearGradient as Gradient } from 'expo-linear-gradient';
import { useIsFocused } from 'expo-router';
import { useEffect, type ComponentType } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import Animated, {
  cancelAnimation,
  Easing,
  interpolate,
  useAnimatedStyle,
  useReducedMotion,
  useSharedValue,
  withDelay,
  withRepeat,
  withTiming,
} from 'react-native-reanimated';
import Svg, { Defs, Ellipse, LinearGradient, Path, RadialGradient, Stop } from 'react-native-svg';

import { THE_SERVICE, THE_SERVICE_RATIO } from '@/theme/assets';

/**
 * « Le thé aux pignons » : même scène que le bandeau du site (extension « MiniarDise — Design animé » 1.3.0).
 * La photo reste fixe et nette ; seuls bougent le halo doré qui respire, un reflet de lumière qui
 * balaie la théière (découpé par la photo elle-même) et une vapeur douce au-dessus du verre et du bec.
 *
 * Coordonnées du décor = celles de la photo d'origine (1428 × 1028), mises à l'échelle.
 * Animations sur le fil natif (transformations et opacité), en pause quand l'écran n'est pas affiché,
 * absentes si « Réduire les animations » est activé.
 */

// Les types fournis par la bibliothèque (0.3.2) datent d'avant React 19 : composant identique, type corrigé.
const MaskedView = RNMaskedView as unknown as ComponentType<MaskedViewProps>;

const VBW = 1428;
const VBH = 1028;

/** Horloge en boucle (0 → 1), démarrée seulement si `active`. */
function useLoop(duration: number, active: boolean, delay = 0) {
  const t = useSharedValue(0);
  useEffect(() => {
    if (!active) {
      cancelAnimation(t);
      return;
    }
    t.value = 0;
    t.value = withDelay(delay, withRepeat(withTiming(1, { duration, easing: Easing.linear }), -1, false));
    return () => cancelAnimation(t);
  }, [active, delay, duration, t]);
  return t;
}

/** Décor doré derrière la photo : halo (qui respire) et arche. */
function Backdrop({ w, h, active }: { w: number; h: number; active: boolean }) {
  const t = useLoop(7000, active);
  const breathe = useAnimatedStyle(() => {
    const s = Math.sin(t.value * Math.PI * 2);
    return { opacity: 0.92 + 0.08 * s, transform: [{ scale: 1 + 0.025 * s }] };
  });
  return (
    <>
      <Animated.View style={[StyleSheet.absoluteFill, breathe]} pointerEvents="none">
        <Svg width={w} height={h} viewBox={`0 0 ${VBW} ${VBH}`}>
          <Defs>
            <RadialGradient id="halo" cx="50%" cy="50%" r="50%">
              <Stop offset="0" stopColor="#FFF8E6" />
              <Stop offset="0.55" stopColor="#F6E7BF" stopOpacity={0.55} />
              <Stop offset="1" stopColor="#F6E7BF" stopOpacity={0} />
            </RadialGradient>
          </Defs>
          <Ellipse cx={740} cy={520} rx={700} ry={520} fill="url(#halo)" />
        </Svg>
      </Animated.View>
      <Svg width={w} height={h} viewBox={`0 0 ${VBW} ${VBH}`} style={StyleSheet.absoluteFill} pointerEvents="none">
        <Defs>
          <LinearGradient id="or" x1="0" y1="0" x2="1" y2="1">
            <Stop offset="0" stopColor="#F4DC97" />
            <Stop offset="0.45" stopColor="#CFA64A" />
            <Stop offset="1" stopColor="#8F6620" />
          </LinearGradient>
          <RadialGradient id="ombre" cx="50%" cy="50%" r="50%">
            <Stop offset="0" stopColor="#8A6420" stopOpacity={0.22} />
            <Stop offset="1" stopColor="#8A6420" stopOpacity={0} />
          </RadialGradient>
        </Defs>
        <Path d="M210 1028V590c0-292 230-530 515-530s515 238 515 530v438" fill="none" stroke="url(#or)" strokeWidth={3.5} strokeOpacity={0.45} />
        <Ellipse cx={536} cy={1000} rx={300} ry={24} fill="url(#ombre)" />
        <Ellipse cx={988} cy={930} rx={210} ry={18} fill="url(#ombre)" />
      </Svg>
    </>
  );
}

/** Reflet de lumière qui balaie la théière toutes les 7 s, découpé par la photo (jamais sur le fond). */
function Shimmer({ w, h, active }: { w: number; h: number; active: boolean }) {
  const t = useLoop(7000, active, 1200);
  // Zone de la théière : 48 % → 100 % en largeur, 0 → 78 % en hauteur (pas la menthe ni le verre).
  const zone = { left: w * 0.48, top: 0, width: w * 0.52, height: h * 0.78 };
  const band = w * 0.2;
  const sweep = useAnimatedStyle(() => {
    const p = Math.min(1, t.value / 0.3); // balayage pendant 30 % du cycle, puis pause
    return {
      opacity: p < 1 ? 1 : 0,
      transform: [{ translateX: interpolate(p, [0, 1], [-band * 1.4, zone.width + band * 0.4]) }, { skewX: '-14deg' }],
    };
  });
  return (
    <MaskedView
      style={StyleSheet.absoluteFill}
      pointerEvents="none"
      maskElement={<Image source={THE_SERVICE} style={{ width: w, height: h }} resizeMode="contain" />}>
      <View style={[{ position: 'absolute', overflow: 'hidden' }, zone]}>
        <Animated.View style={[{ position: 'absolute', top: -h * 0.1, width: band, height: zone.height + h * 0.2 }, sweep]}>
          <Gradient
            colors={['rgba(255,246,214,0)', 'rgba(255,248,226,0.55)', 'rgba(255,255,255,0.7)', 'rgba(255,248,226,0.55)', 'rgba(255,246,214,0)']}
            locations={[0, 0.42, 0.5, 0.58, 1]}
            start={{ x: 0, y: 0.5 }}
            end={{ x: 1, y: 0.5 }}
            style={StyleSheet.absoluteFill}
          />
        </Animated.View>
      </View>
    </MaskedView>
  );
}

/** Une volute de vapeur floue qui monte en ondulant puis s'efface. */
function Wisp({
  w, h, left, bottom, width, height, duration, delay, active,
}: {
  w: number; h: number; left: number; bottom: number; width: number; height: number; duration: number; delay: number; active: boolean;
}) {
  const t = useLoop(duration, active, delay);
  const box = { position: 'absolute' as const, left: w * left, top: h * (1 - bottom) - h * height, width: w * width, height: h * height };
  const style = useAnimatedStyle(() => {
    const p = t.value;
    return {
      opacity: interpolate(p, [0, 0.2, 0.55, 1], [0, 0.9, 0.6, 0]),
      transform: [
        { translateY: interpolate(p, [0, 0.55, 1], [0.2, -0.45, -1.1]) * box.height },
        { translateX: interpolate(p, [0, 0.55, 1], [0, -0.18, 0.14]) * box.width },
        { scaleX: interpolate(p, [0, 0.55, 1], [0.6, 1, 1.35]) },
        { scaleY: interpolate(p, [0, 0.55, 1], [0.7, 1.15, 1.4]) },
      ],
    };
  });
  return (
    <Animated.View style={[box, style]} pointerEvents="none">
      <Svg width={box.width} height={box.height} viewBox="0 0 100 100" preserveAspectRatio="none">
        <Defs>
          <RadialGradient id="vap" cx="50%" cy="60%" r="50%">
            <Stop offset="0" stopColor="#FFFFFF" stopOpacity={0.95} />
            <Stop offset="0.45" stopColor="#CEB284" stopOpacity={0.42} />
            <Stop offset="1" stopColor="#C4A87A" stopOpacity={0} />
          </RadialGradient>
        </Defs>
        <Ellipse cx={50} cy={50} rx={50} ry={50} fill="url(#vap)" />
      </Svg>
    </Animated.View>
  );
}

/** Vapeur au-dessus du verre (3 volutes) et du bec de la théière (2 volutes). */
function Steam({ w, h, active }: { w: number; h: number; active: boolean }) {
  const common = { w, h, active };
  return (
    <>
      <Wisp {...common} left={0.27} bottom={0.64} width={0.1} height={0.26} duration={5600} delay={0} />
      <Wisp {...common} left={0.32} bottom={0.64} width={0.09} height={0.26} duration={5600} delay={1900} />
      <Wisp {...common} left={0.37} bottom={0.64} width={0.08} height={0.26} duration={5600} delay={3700} />
      <Wisp {...common} left={0.475} bottom={0.72} width={0.06} height={0.18} duration={6400} delay={800} />
      <Wisp {...common} left={0.485} bottom={0.72} width={0.05} height={0.16} duration={6400} delay={4000} />
    </>
  );
}

/** Scène complète. `size` = largeur ; la hauteur suit les proportions de la photo. */
export function TeaScene({ size = 300 }: { size?: number }) {
  const w = size;
  const h = Math.round(size / THE_SERVICE_RATIO);
  const reduce = useReducedMotion();
  const focused = useIsFocused();
  const active = !reduce && focused;

  return (
    <View style={{ width: w, height: h }}>
      <Backdrop w={w} h={h} active={active} />
      <Image
        source={THE_SERVICE}
        style={{ position: 'absolute', left: 0, top: 0, width: w, height: h }}
        resizeMode="contain"
        accessible
        accessibilityRole="image"
        accessibilityLabel="Théière orientale dorée et verre de thé à la menthe garni de pignons de pin sur une soucoupe ciselée, avec un bol de pignons"
      />
      {reduce ? null : <Shimmer w={w} h={h} active={active} />}
      {reduce ? null : <Steam w={w} h={h} active={active} />}
    </View>
  );
}

