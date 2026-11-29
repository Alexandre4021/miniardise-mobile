import { useQuery } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
  AccessibilityInfo,
  FlatList,
  Pressable,
  StyleSheet,
  useWindowDimensions,
  View,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
} from 'react-native';

import type { HomeContent, Slide } from '@/api/mobile/home';
import { Text } from '@/components/text';
import { categoriesQuery } from '@/features/catalog/queries';
import { homeQuery } from '@/features/home/queries';
import { colors, radius, spacing } from '@/theme/tokens';
import { resolveSiteLink } from '@/utils/site-link';

const GUTTER = spacing.md;
const CAPTION = 52; // hauteur de la ligne « nom — prix » sous une photo produit

/** Couleur du badge selon le type : promotion (rouge), arrivage (vert), photo libre (encre). */
const BADGE_BG: Record<Slide['kind'], string> = { promo: '#9E2A22', arrivage: '#2F5A2B', '': colors.ink };

/** Ouvre la destination d'une diapositive (fiche produit, catégorie, boutique ou page web). */
export function useOpenSlide(after?: () => void) {
  const categories = useQuery(categoriesQuery()).data;
  return useCallback(
    (slide: Slide) => {
      after?.();
      const target = resolveSiteLink(slide.link);
      if (target.type === 'product') router.push({ pathname: '/produit/[id]', params: { id: target.slug } });
      else if (target.type === 'category') {
        const cat = categories?.find((c) => c.slug === target.slug);
        router.navigate({ pathname: '/boutique', params: cat ? { categorie: String(cat.id) } : {} });
      } else if (target.type === 'web') void WebBrowser.openBrowserAsync(target.url);
      else router.navigate('/boutique');
    },
    [after, categories],
  );
}

type Props = {
  slides: Slide[];
  settings: NonNullable<HomeContent['carousel']['settings']>;
  width: number;
  /** « popup » : cadre presque carré, nom et prix sous les photos produit. */
  variant?: 'page' | 'popup';
  onOpen: (slide: Slide) => void;
};

/**
 * Carrousel des diapositives de l'extension « MiniarDise Carrousel » (photos, promotions, derniers arrivages).
 * Défilement automatique coupé si l'utilisateur a demandé à réduire les animations, ou dès qu'il fait
 * défiler à la main.
 */
export function SlideCarousel({ slides, settings, width, variant = 'page', onOpen }: Props) {
  const listRef = useRef<FlatList<Slide>>(null);
  const [index, setIndex] = useState(0);
  const [paused, setPaused] = useState(false);
  const [reduceMotion, setReduceMotion] = useState(false);

  useEffect(() => {
    AccessibilityInfo.isReduceMotionEnabled().then(setReduceMotion).catch(() => undefined);
  }, []);

  const popup = variant === 'popup';
  const ratio = popup ? Math.max(1, Math.min(1.5, settings.frame_ratio)) : settings.frame_ratio;
  const hasProducts = slides.some((s) => s.kind !== '');
  const imageHeight = Math.round(width / ratio);
  const height = imageHeight + (hasProducts ? CAPTION : 0);

  useEffect(() => {
    if (!settings.autoplay || paused || reduceMotion || slides.length < 2) return;
    const t = setInterval(() => {
      setIndex((i) => {
        const next = (i + 1) % slides.length;
        listRef.current?.scrollToOffset({ offset: next * width, animated: true });
        return next;
      });
    }, settings.speed_ms);
    return () => clearInterval(t);
  }, [settings, paused, reduceMotion, slides.length, width]);

  const onMomentumEnd = useCallback(
    (e: NativeSyntheticEvent<NativeScrollEvent>) => setIndex(Math.round(e.nativeEvent.contentOffset.x / width)),
    [width],
  );

  return (
    <View style={styles.wrap}>
      <FlatList
        ref={listRef}
        data={slides}
        keyExtractor={(s, i) => `${s.id}-${i}`}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onScrollBeginDrag={() => setPaused(true)}
        onMomentumScrollEnd={onMomentumEnd}
        getItemLayout={(_, i) => ({ length: width, offset: width * i, index: i })}
        style={[styles.frame, { width, height }]}
        renderItem={({ item, index: i }) => {
          const product = item.kind !== '';
          const label = product
            ? `${item.title}${item.price ? `, ${item.price_old ? `prix promo ${item.price} au lieu de ${item.price_old}` : item.price}` : ''}${item.badge ? `, ${item.badge}` : ''}`
            : item.alt || `Actualité ${i + 1} sur ${slides.length}`;
          return (
            <Pressable onPress={() => onOpen(item)} accessibilityRole="link" accessibilityLabel={label} style={{ width, height }}>
              <View style={{ width, height: product || hasProducts ? imageHeight : height, backgroundColor: product ? colors.white : undefined }}>
                <Image
                  source={{ uri: item.image }}
                  style={StyleSheet.absoluteFill}
                  contentFit={product ? 'contain' : item.fit}
                  transition={200}
                  alt={item.alt}
                />
              </View>
              {item.badge ? (
                <View style={[styles.badge, { backgroundColor: BADGE_BG[item.kind] }]}>
                  <Text variant="caption" color="white" style={styles.badgeText}>{item.badge}</Text>
                </View>
              ) : null}
              {product ? (
                <View style={styles.caption}>
                  <Text variant="bodyStrong" numberOfLines={1} style={styles.name}>{item.title}</Text>
                  {item.price ? (
                    <View style={styles.prices}>
                      {item.price_old ? (
                        <Text variant="small" color="muted" style={styles.oldPrice}>{item.price_old}</Text>
                      ) : null}
                      <Text variant="bodyStrong" color="goldText">{item.price}</Text>
                    </View>
                  ) : null}
                </View>
              ) : hasProducts ? (
                <View style={styles.caption} />
              ) : null}
            </Pressable>
          );
        }}
      />
      {slides.length > 1 ? (
        <View style={styles.dots} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
          {slides.map((s, i) => (
            <View key={`${s.id}-${i}`} style={[styles.dot, i === index && styles.dotActive]} />
          ))}
        </View>
      ) : null}
    </View>
  );
}

/**
 * Carrousel « À la une » dans la page d'accueil (réglage « accueil » du site).
 * En mode « fenêtre » (réglage par défaut), il est affiché dans la fenêtre d'ouverture à la place.
 */
export function NewsCarousel() {
  const { data } = useQuery(homeQuery());
  const { width: screen } = useWindowDimensions();
  const open = useOpenSlide();
  const slides = data?.carousel.slides ?? [];
  const settings = data?.carousel.settings;
  if (!slides.length || !settings || settings.display === 'popup') return null;
  return (
    <View style={styles.page}>
      <Text variant="title">À la une</Text>
      <SlideCarousel slides={slides} settings={settings} width={screen - GUTTER * 2} onOpen={open} />
    </View>
  );
}

const styles = StyleSheet.create({
  page: { gap: spacing.sm },
  wrap: { gap: spacing.sm },
  frame: {
    borderRadius: radius.md,
    overflow: 'hidden',
    backgroundColor: colors.champagne, // fond uni champagne, comme le réglage « uni » du site
    borderWidth: 1,
    borderColor: colors.line,
  },
  badge: {
    position: 'absolute',
    top: spacing.sm,
    left: spacing.sm,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm + 2,
    paddingVertical: 4,
  },
  badgeText: { letterSpacing: 0.6, textTransform: 'uppercase', fontWeight: '800' },
  caption: {
    height: CAPTION,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing.sm,
    paddingHorizontal: spacing.md,
    backgroundColor: '#FFFCF4',
    borderTopWidth: 1,
    borderTopColor: colors.line,
  },
  name: { flexShrink: 1 },
  prices: { flexDirection: 'row', alignItems: 'baseline', gap: spacing.sm },
  oldPrice: { textDecorationLine: 'line-through' },
  dots: { flexDirection: 'row', justifyContent: 'center', gap: 6 },
  dot: { width: 7, height: 7, borderRadius: 4, backgroundColor: colors.lineStrong },
  dotActive: { width: 20, backgroundColor: colors.gold2 },
});
