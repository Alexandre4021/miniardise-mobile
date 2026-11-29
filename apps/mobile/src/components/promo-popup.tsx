import { useQuery } from '@tanstack/react-query';
import { useIsFocused } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, useWindowDimensions, View } from 'react-native';
import Svg, { Path } from 'react-native-svg';

import { Button } from '@/components/button';
import { SlideCarousel, useOpenSlide } from '@/components/news-carousel';
import { Text } from '@/components/text';
import { homeQuery } from '@/features/home/queries';
import { secureStore } from '@/lib/secure-storage';
import { BRAND_NAME } from '@/theme/brand';
import { colors, spacing, tapTarget } from '@/theme/tokens';

/** Délai avant ouverture (laisse l'accueil s'afficher) et intervalle minimal entre deux ouvertures. */
export const POPUP_DELAY_MS = 1500;
export const POPUP_INTERVAL_MS = 12 * 3600 * 1000;
const KEY = 'mocar_vu';

/** Une seule ouverture par lancement de l'app, même si l'accueil est réaffiché. */
let shownThisLaunch = false;
/** Pour les tests. */
export function resetPromoPopupForTests() {
  shownThisLaunch = false;
}

/**
 * Doit-on ouvrir la fenêtre ? Oui si le site est réglé en mode « fenêtre », qu'il y a des diapositives,
 * qu'elle n'a pas déjà été ouverte pendant ce lancement, ni depuis moins de 12 h.
 */
function usePromoPopup(enabled: boolean) {
  const [visible, setVisible] = useState(false);
  useEffect(() => {
    if (!enabled || shownThisLaunch) return;
    let cancelled = false;
    const timer = setTimeout(async () => {
      const last = Number(await secureStore.get(KEY).catch(() => null)) || 0;
      if (cancelled || shownThisLaunch || Date.now() - last < POPUP_INTERVAL_MS) return;
      shownThisLaunch = true;
      setVisible(true);
      void secureStore.set(KEY, String(Date.now())).catch(() => undefined);
    }, POPUP_DELAY_MS);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [enabled]);
  return [visible, setVisible] as const;
}

/**
 * Fenêtre « Nos promotions et derniers arrivages » à l'ouverture de l'app : le même carrousel que la
 * fenêtre d'entrée du site (extension « MiniarDise Carrousel » 1.4, réglage « fenêtre »).
 * Se ferme avec la croix, « Continuer ma visite », un appui à côté ou le bouton retour d'Android.
 */
export function PromoPopup() {
  const { data } = useQuery(homeQuery());
  const focused = useIsFocused();
  const { width: screen } = useWindowDimensions();
  const slides = data?.carousel.slides ?? [];
  const settings = data?.carousel.settings;
  const enabled = focused && !!settings && settings.display === 'popup' && slides.length > 0;
  const [visible, setVisible] = usePromoPopup(enabled);
  const close = useCallback(() => setVisible(false), [setVisible]);
  const open = useOpenSlide(close);

  if (!settings) return null;
  const cardWidth = Math.min(screen - spacing.md * 2, 520);
  const carouselWidth = cardWidth - spacing.md * 2;

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={close} statusBarTranslucent>
      <View style={styles.backdrop}>
        <Pressable style={StyleSheet.absoluteFill} onPress={close} accessibilityLabel="Fermer la fenêtre" accessibilityRole="button" />
        <View style={[styles.card, { width: cardWidth }]} accessibilityViewIsModal>
          <ScrollView bounces={false} contentContainerStyle={styles.content}>
            <View style={styles.head}>
              <View style={styles.headText}>
                <Text variant="caption" color="goldText" style={styles.kicker}>{BRAND_NAME.toUpperCase()}</Text>
                <Text variant="display" accessibilityRole="header" style={styles.title}>{settings.popup_title}</Text>
              </View>
              <Pressable onPress={close} accessibilityRole="button" accessibilityLabel="Fermer la fenêtre" hitSlop={8} style={styles.close}>
                <Svg width={20} height={20} viewBox="0 0 24 24">
                  <Path d="M6 6l12 12M18 6L6 18" stroke={colors.ink} strokeWidth={2.2} strokeLinecap="round" />
                </Svg>
              </Pressable>
            </View>
            <SlideCarousel slides={slides} settings={settings} width={carouselWidth} variant="popup" onOpen={open} />
            <View style={styles.foot}>
              <Pressable
                onPress={() => open({ ...slides[0], link: '' })}
                accessibilityRole="link"
                hitSlop={8}
                style={styles.shopLink}>
                <Text variant="bodyStrong" color="goldText" style={styles.underline}>Voir toute la boutique</Text>
              </Pressable>
              <Button title="Continuer ma visite" variant="secondary" compact onPress={close} />
            </View>
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(30,24,12,0.55)' },
  card: {
    maxHeight: '90%',
    borderRadius: 22,
    backgroundColor: colors.cream,
    borderWidth: 1,
    borderColor: 'rgba(196,154,60,0.45)',
    shadowColor: '#28190A',
    shadowOpacity: 0.35,
    shadowRadius: 30,
    shadowOffset: { width: 0, height: 18 },
    elevation: 18,
    overflow: 'hidden',
  },
  content: { padding: spacing.md, gap: spacing.md },
  head: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.sm },
  headText: { flex: 1, gap: 2 },
  kicker: { letterSpacing: 2 },
  title: { fontSize: 24, lineHeight: 29 },
  close: {
    width: tapTarget,
    height: tapTarget,
    borderRadius: tapTarget / 2,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.white,
    borderWidth: 1,
    borderColor: colors.line,
  },
  foot: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: spacing.sm, flexWrap: 'wrap' },
  shopLink: { minHeight: tapTarget, justifyContent: 'center' },
  underline: { textDecorationLine: 'underline' },
});
