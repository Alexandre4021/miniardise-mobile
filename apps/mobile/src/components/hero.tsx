import { LinearGradient } from 'expo-linear-gradient';
import { ScrollView, StyleSheet, useWindowDimensions, View } from 'react-native';

import { Button } from '@/components/button';
import { TeaScene } from '@/components/tea-scene';
import { Text } from '@/components/text';
import { HERO_ATOUTS, HERO_INTRO, HERO_KICKER, HERO_TITLE, HERO_TITLE_ACCENT, SCENE_TEXTE, SCENE_TITRE } from '@/theme/brand';
import { colors, radius, spacing } from '@/theme/tokens';

/**
 * Bandeau d'accueil (même message que le site) : illustration animée du thé aux pignons et sa
 * légende, puis accroche générale sur les fruits secs, appel à l'action et atouts. Le dégradé se termine sur la couleur de fond de l'écran
 * pour se fondre dans la suite de la page (pas de coupure nette).
 */
export function Hero({ onShop, onPignons }: { onShop: () => void; onPignons?: () => void }) {
  const { width } = useWindowDimensions();
  const scene = Math.min(260, Math.round(width * 0.68));
  return (
    <LinearGradient
      colors={['#FFFAF0', '#F8EED6', '#F1E2BD', colors.cream]}
      locations={[0, 0.35, 0.75, 1]}
      start={{ x: 0.85, y: 0 }}
      end={{ x: 0.5, y: 1 }}
      style={styles.hero}>
      <View style={styles.glow} pointerEvents="none" />
      <View style={styles.scene}>
        <TeaScene size={scene} />
        <Text style={styles.sceneTitle}>{SCENE_TITRE}</Text>
        <Text variant="small" color="muted" style={styles.sceneText}>
          {SCENE_TEXTE}
          {onPignons ? (
            <Text variant="small" style={styles.sceneLink} accessibilityRole="link" onPress={onPignons}>
              {' '}Nos pignons de pin →
            </Text>
          ) : null}
        </Text>
      </View>
      <View style={styles.kickerRow}>
        <View style={styles.kickerLine} />
        <Text variant="caption" style={styles.kicker}>{HERO_KICKER}</Text>
      </View>
      <Text style={styles.title} accessibilityRole="header">
        {HERO_TITLE}
        {'\n'}
        <Text style={styles.accent}>{HERO_TITLE_ACCENT}</Text>
      </Text>
      <Text color="ink2" style={styles.intro}>{HERO_INTRO}</Text>
      <View style={styles.actions}>
        <Button title="Découvrir la boutique" onPress={onShop} style={styles.cta} />
      </View>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.atouts} style={styles.atoutsWrap}>
        {HERO_ATOUTS.map((a) => (
          <View key={a} style={styles.chip}>
            <View style={styles.dot} />
            <Text variant="small" color="ink2">{a}</Text>
          </View>
        ))}
      </ScrollView>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  hero: {
    borderTopLeftRadius: radius.md,
    borderTopRightRadius: radius.md,
    paddingTop: spacing.md,
    paddingBottom: spacing.lg,
    paddingHorizontal: spacing.lg,
    gap: spacing.sm,
    overflow: 'hidden',
  },
  glow: {
    position: 'absolute',
    right: -120,
    top: -80,
    width: 340,
    height: 340,
    borderRadius: 170,
    backgroundColor: 'rgba(214,175,85,0.16)',
  },
  scene: { alignItems: 'center', marginBottom: spacing.sm, gap: 2 },
  sceneTitle: { fontSize: 17, lineHeight: 22, fontStyle: 'italic', fontWeight: '600', color: colors.goldText, textAlign: 'center' },
  sceneText: { textAlign: 'center', maxWidth: 300 },
  sceneLink: { color: colors.goldText, fontWeight: '700' },
  kickerRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  kickerLine: { width: 28, height: 1, backgroundColor: colors.gold },
  kicker: { color: colors.goldText, letterSpacing: 1.6, fontWeight: '700' },
  title: { fontSize: 32, lineHeight: 36, fontWeight: '700', color: colors.ink },
  accent: { fontSize: 32, lineHeight: 36, fontStyle: 'italic', fontWeight: '600', color: colors.goldText },
  intro: { fontSize: 15, lineHeight: 23 },
  actions: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: spacing.md, marginTop: spacing.xs },
  cta: { paddingHorizontal: spacing.lg },
  atoutsWrap: { marginHorizontal: -spacing.lg },
  atouts: { gap: spacing.sm, paddingHorizontal: spacing.lg },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(255,255,255,0.6)',
    borderWidth: 1,
    borderColor: colors.line,
  },
  dot: { width: 7, height: 7, borderRadius: 4, backgroundColor: colors.gold },
});
