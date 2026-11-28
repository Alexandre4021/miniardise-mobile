import { useIsFocused } from 'expo-router';
import { useEffect } from 'react';
import { StyleSheet, View } from 'react-native';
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
import Svg, { Circle, Defs, Ellipse, G, LinearGradient, Path, RadialGradient, Stop } from 'react-native-svg';

/**
 * « Le thé aux pignons » : un bol en laiton verse des pignons dans un verre de thé à la menthe.
 * Même dessin que le bandeau du site (extension WordPress « MiniarDise — Design animé »).
 *
 * Le décor fixe est un seul SVG ; les éléments animés sont de petites vues animées sur le fil
 * natif (transformations et opacité uniquement), toutes pilotées par une horloge unique.
 * Animation en pause quand l'écran n'est pas affiché ; figée si « Réduire les animations » est activé.
 */

const VB = 420; // taille de la zone de dessin (identique au site)
const CYCLE = 4800; // ms

function PineNut({ w, h }: { w: number; h: number }) {
  return (
    <Svg width={w} height={h} viewBox="-6 -9 12 18">
      <Defs>
        <LinearGradient id="pn" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#FFF4DA" />
          <Stop offset="0.6" stopColor="#ECD29B" />
          <Stop offset="1" stopColor="#C89C5C" />
        </LinearGradient>
      </Defs>
      <Path d="M0-8.2C3.6-7.4 5-1.6 2.6 4.6 1.6 7.2-1.6 7.2-2.6 4.6-5-1.6-3.6-7.4 0-8.2Z" fill="url(#pn)" stroke="#B78C4F" strokeWidth={0.7} />
      <Path d="M-1-5.5C-1.8-2-1.6 1.5-.6 4" fill="none" stroke="#fff" strokeOpacity={0.7} strokeWidth={0.9} strokeLinecap="round" />
    </Svg>
  );
}

/** Pignon posé (décor fixe), dessiné directement dans le SVG principal. */
function StaticNut({ x, y, r, s = 1, o = 1 }: { x: number; y: number; r: number; s?: number; o?: number }) {
  return (
    <G transform={`translate(${x} ${y}) rotate(${r}) scale(${s * 0.9})`} opacity={o}>
      <Path d="M0-8.2C3.6-7.4 5-1.6 2.6 4.6 1.6 7.2-1.6 7.2-2.6 4.6-5-1.6-3.6-7.4 0-8.2Z" fill="url(#pnS)" stroke="#B78C4F" strokeWidth={0.7} />
    </G>
  );
}

function Backdrop({ size }: { size: number }) {
  return (
    <Svg width={size} height={size} viewBox={`0 0 ${VB} ${VB}`} style={StyleSheet.absoluteFill}>
      <Defs>
        <RadialGradient id="halo" cx="50%" cy="45%" r="55%">
          <Stop offset="0" stopColor="#FFF6DC" />
          <Stop offset="0.55" stopColor="#F3DFA8" stopOpacity={0.55} />
          <Stop offset="1" stopColor="#F3DFA8" stopOpacity={0} />
        </RadialGradient>
        <LinearGradient id="or" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#F4DC97" />
          <Stop offset="0.45" stopColor="#CFA64A" />
          <Stop offset="1" stopColor="#8F6620" />
        </LinearGradient>
        <LinearGradient id="plateau" x1="0" y1="0" x2="0" y2="1">
          <Stop offset="0" stopColor="#F0D68C" />
          <Stop offset="0.5" stopColor="#C79A3E" />
          <Stop offset="1" stopColor="#7D5718" />
        </LinearGradient>
        <LinearGradient id="the" x1="0" y1="0" x2="0" y2="1">
          <Stop offset="0" stopColor="#E0A23E" />
          <Stop offset="0.45" stopColor="#B56A1C" />
          <Stop offset="1" stopColor="#6B3410" />
        </LinearGradient>
        <LinearGradient id="verre" x1="0" y1="0" x2="1" y2="0">
          <Stop offset="0" stopColor="#fff" stopOpacity={0.55} />
          <Stop offset="0.25" stopColor="#fff" stopOpacity={0.12} />
          <Stop offset="0.75" stopColor="#fff" stopOpacity={0.06} />
          <Stop offset="1" stopColor="#fff" stopOpacity={0.4} />
        </LinearGradient>
        <LinearGradient id="menthe" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#8DBB6A" />
          <Stop offset="1" stopColor="#3F6E33" />
        </LinearGradient>
        <LinearGradient id="pnS" x1="0" y1="0" x2="1" y2="1">
          <Stop offset="0" stopColor="#FFF4DA" />
          <Stop offset="0.6" stopColor="#ECD29B" />
          <Stop offset="1" stopColor="#C89C5C" />
        </LinearGradient>
      </Defs>
      <Circle cx={210} cy={215} r={200} fill="url(#halo)" />
      <Path d="M110 372V190c0-62 45-112 100-112s100 50 100 112v182" fill="none" stroke="url(#or)" strokeWidth={1.4} strokeOpacity={0.55} />
      <Path d="M124 372V194c0-55 39-100 86-100s86 45 86 100v178" fill="none" stroke="#D6B66A" strokeWidth={0.8} strokeOpacity={0.45} strokeDasharray="2 6" />
      {/* Plateau */}
      <Ellipse cx={210} cy={366} rx={168} ry={30} fill="#6F4C16" opacity={0.25} />
      <Ellipse cx={210} cy={358} rx={166} ry={30} fill="url(#plateau)" />
      <Ellipse cx={210} cy={354} rx={148} ry={23} fill="none" stroke="#FFF2C6" strokeOpacity={0.6} strokeWidth={1.2} strokeDasharray="1 5" />
      <Ellipse cx={210} cy={354} rx={124} ry={17} fill="none" stroke="#8B6420" strokeOpacity={0.5} />
      <StaticNut x={97} y={350} r={-24} />
      <StaticNut x={109} y={358} r={38} />
      <StaticNut x={311} y={352} r={70} />
      <StaticNut x={323} y={361} r={-10} />
      <StaticNut x={299} y={363} r={115} s={0.9} />
      {/* Verre de thé */}
      <Ellipse cx={210} cy={349} rx={50} ry={8} fill="#5A2A0A" opacity={0.28} />
      <Path d="M157 206H263L253.4 337C253 343 249.5 345.5 243.4 345.5H176.6C170.5 345.5 167 343 166.6 337Z" fill="url(#the)" opacity={0.93} />
      <Ellipse cx={210} cy={206} rx={53} ry={6.6} fill="#F1C169" />
      <Path d="M150 170h120l-14 168c-.6 7-5 11-12 11h-68c-7 0-11.4-4-12-11Z" fill="url(#verre)" stroke="#fff" strokeOpacity={0.7} strokeWidth={1.6} />
      <Path d="M152.5 180.5h115M153.6 193h112.8" stroke="url(#or)" strokeWidth={2} />
      <Path d="M153.2 187h113.6" stroke="#D9B45A" strokeWidth={3.2} strokeDasharray="1.2 5.2" strokeLinecap="round" />
      <Ellipse cx={210} cy={170} rx={60} ry={8.5} fill="none" stroke="url(#or)" strokeWidth={2.6} />
      <Path d="M163 200c-2 40 0 90 7 138" fill="none" stroke="#fff" strokeOpacity={0.6} strokeWidth={4} strokeLinecap="round" />
      <Path d="M262 168c14-26 40-30 52-24-6 18-28 30-52 24Z" fill="url(#menthe)" />
      <Path d="M262 168c16-10 30-16 46-22" stroke="#CFE3B6" strokeWidth={1} fill="none" />
      <Path d="M258 166c-2-26 14-44 28-46 2 18-10 38-28 46Z" fill="url(#menthe)" opacity={0.9} />
    </Svg>
  );
}

/** Pignons flottant à la surface du thé (légère oscillation). */
function FloatingNuts({ t, k }: { t: SharedValue<number>; k: number }) {
  const style = useAnimatedStyle(() => ({ transform: [{ translateY: Math.sin(t.value * Math.PI * 2 * 1.4) * 1.6 * k }] }));
  // Uniquement à la surface du thé (jamais au fond), sur deux rangs serrés.
  const nuts: [number, number, number][] = [
    [172, 203, 84], [186, 202, -70], [200, 203, 100], [214, 202, -96], [228, 203, 70], [242, 202, 95],
    [179, 208, -80], [193, 209, 95], [207, 208, -85], [221, 209, 75], [235, 208, -100], [249, 207, 88],
  ];
  return (
    <Animated.View style={[StyleSheet.absoluteFill, style]} pointerEvents="none">
      {nuts.map(([x, y, r]) => (
        <View key={`${x}-${y}`} style={{ position: 'absolute', left: (x - 5) * k, top: (y - 7.5) * k, transform: [{ rotate: `${r}deg` }] }}>
          <PineNut w={10 * k} h={15 * k} />
        </View>
      ))}
    </Animated.View>
  );
}

/** Bol en laiton qui bascule pour verser. */
function Bowl({ t, k }: { t: SharedValue<number>; k: number }) {
  const style = useAnimatedStyle(() => ({
    transform: [{ rotate: `${interpolate(t.value, [0, 0.4, 0.6, 1], [6, 20, 20, 6])}deg` }],
  }));
  return (
    <Animated.View style={[{ position: 'absolute', left: 58 * k, top: 52 * k, width: 116 * k, height: 68 * k }, style]} pointerEvents="none">
      <Svg width={116 * k} height={68 * k} viewBox="58 52 116 68">
        <Defs>
          <LinearGradient id="bol" x1="0" y1="0" x2="1" y2="1">
            <Stop offset="0" stopColor="#F6E09E" />
            <Stop offset="0.5" stopColor="#C3913A" />
            <Stop offset="1" stopColor="#6F4B14" />
          </LinearGradient>
          <LinearGradient id="orB" x1="0" y1="0" x2="1" y2="1">
            <Stop offset="0" stopColor="#F4DC97" />
            <Stop offset="0.45" stopColor="#CFA64A" />
            <Stop offset="1" stopColor="#8F6620" />
          </LinearGradient>
          <LinearGradient id="pnB" x1="0" y1="0" x2="1" y2="1">
            <Stop offset="0" stopColor="#FFF4DA" />
            <Stop offset="1" stopColor="#D8B57A" />
          </LinearGradient>
        </Defs>
        <Path d="M98 108h36l5 10h-46Z" fill="#7A5414" />
        <Path d="M60 66c2 30 27 46 56 46s54-16 56-46Z" fill="url(#bol)" />
        <Path d="M68 82c14 14 82 14 96 0" fill="none" stroke="#FBE7A8" strokeOpacity={0.7} strokeWidth={2.2} strokeDasharray="1 4.5" strokeLinecap="round" />
        <Ellipse cx={116} cy={66} rx={56} ry={11} fill="url(#orB)" />
        <Ellipse cx={116} cy={66} rx={49} ry={8} fill="#5A3A0C" opacity={0.6} />
        {[[101, 66, 80], [117, 64, -60], [133, 66, 100], [145, 67, 40]].map(([x, y, r]) => (
          <G key={`${x}`} transform={`translate(${x} ${y}) rotate(${r}) scale(.9)`}>
            <Path d="M0-8.2C3.6-7.4 5-1.6 2.6 4.6 1.6 7.2-1.6 7.2-2.6 4.6-5-1.6-3.6-7.4 0-8.2Z" fill="url(#pnB)" stroke="#B78C4F" strokeWidth={0.7} />
          </G>
        ))}
      </Svg>
    </Animated.View>
  );
}

/** Pignon qui tombe du bol au verre (trajectoire en arc, rotation incluse). */
function FallingNut({ t, k, offset }: { t: SharedValue<number>; k: number; offset: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value - offset) % 1) + 1) % 1;
    const at = [0.3, 0.33, 0.4, 0.47, 0.53, 0.58, 0.6];
    return {
      opacity: interpolate(p, [0.29, 0.31, 0.57, 0.6], [0, 1, 1, 0], 'clamp'),
      transform: [
        { translateX: interpolate(p, at, [0, 6, 17, 27, 34, 40, 40], 'clamp') * k },
        { translateY: interpolate(p, at, [0, 2, 14, 40, 76, 120, 120], 'clamp') * k },
        { rotate: `${interpolate(p, at, [0, 40, 110, 190, 260, 320, 320], 'clamp')}deg` },
      ],
    };
  });
  return (
    <Animated.View style={[{ position: 'absolute', left: (166 - 5.5) * k, top: (84 - 8) * k }, style]} pointerEvents="none">
      <PineNut w={11 * k} h={16 * k} />
    </Animated.View>
  );
}

/** Filet de vapeur qui monte et s'efface. */
function Steam({ t, k, x, offset }: { t: SharedValue<number>; k: number; x: number; offset: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value * 1.2 - offset) % 1) + 1) % 1;
    return {
      opacity: interpolate(p, [0, 0.35, 1], [0, 0.8, 0]),
      transform: [{ translateY: interpolate(p, [0, 1], [14, -26]) * k }, { scaleY: interpolate(p, [0, 1], [0.7, 1.1]) }],
    };
  });
  return (
    <Animated.View style={[{ position: 'absolute', left: (x - 10) * k, top: 84 * k }, style]} pointerEvents="none">
      <Svg width={20 * k} height={76 * k} viewBox={`${x - 10} 84 20 76`}>
        <Path d={`M${x} 158c-8-14 8-22 0-36s8-22 0-34`} fill="none" stroke="#FFFAF0" strokeWidth={3} strokeLinecap="round" />
      </Svg>
    </Animated.View>
  );
}

/** Éclat doré qui scintille. */
function Sparkle({ t, k, x, y, s, offset }: { t: SharedValue<number>; k: number; x: number; y: number; s: number; offset: number }) {
  const style = useAnimatedStyle(() => {
    const p = (((t.value * 1.6 - offset) % 1) + 1) % 1;
    const v = interpolate(p, [0, 0.5, 1], [0.3, 1, 0.3]);
    return { opacity: interpolate(p, [0, 0.5, 1], [0, 1, 0]), transform: [{ scale: v }, { rotate: `${p * 90}deg` }] };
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
    <View
      style={{ width: size, height: size }}
      accessible
      accessibilityRole="image"
      accessibilityLabel="Pignons de pin versés dans un verre de thé à la menthe, sur un plateau doré">
      <Backdrop size={size} />
      <FloatingNuts t={t} k={k} />
      <Steam t={t} k={k} x={190} offset={0} />
      <Steam t={t} k={k} x={212} offset={0.33} />
      <Steam t={t} k={k} x={234} offset={0.66} />
      <Bowl t={t} k={k} />
      {reduce ? null : [0, 0.104, 0.208, 0.313, 0.417].map((o) => <FallingNut key={o} t={t} k={k} offset={o} />)}
      <Sparkle t={t} k={k} x={300} y={96} s={14} offset={0} />
      <Sparkle t={t} k={k} x={84} y={190} s={10} offset={0.27} />
      <Sparkle t={t} k={k} x={334} y={230} s={12} offset={0.53} />
      <Sparkle t={t} k={k} x={262} y={62} s={9} offset={0.77} />
    </View>
  );
}
