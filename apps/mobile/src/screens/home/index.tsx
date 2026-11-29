import { router } from 'expo-router';
import { StyleSheet, View } from 'react-native';
import Animated, { FadeInDown, ReduceMotion } from 'react-native-reanimated';
import { SafeAreaView } from 'react-native-safe-area-context';

import { AppHeader } from '@/components/app-header';
import { CategoryTiles } from '@/components/category-tiles';
import { Hero } from '@/components/hero';
import { LatestReviews } from '@/components/latest-reviews';
import { NewsCarousel } from '@/components/news-carousel';
import { ProductGrid } from '@/components/product-grid';
import { PromoPopup } from '@/components/promo-popup';
import { Reassurance } from '@/components/reassurance';
import { Text } from '@/components/text';
import { useStyledCategories } from '@/features/catalog/use-categories';
import { colors, spacing } from '@/theme/tokens';

export function Home() {
  const goShop = (id?: number) =>
    router.navigate({ pathname: '/boutique', params: id ? { categorie: String(id) } : {} });

  const pignon = useStyledCategories().items.find((c) => c.slug === 'pignon');

  // Apparition en cascade des sections (fondu + léger glissement), coupée si « Réduire les animations ».
  const entree = (rang: number) =>
    FadeInDown.duration(520).delay(120 + rang * 90).reduceMotion(ReduceMotion.System);

  const header = (
    <View style={styles.header}>
      <Hero onShop={() => goShop()} onPignons={pignon ? () => goShop(pignon.id) : undefined} />
      <Animated.View entering={entree(0)}>
        <NewsCarousel />
      </Animated.View>
      <Animated.View entering={entree(1)} style={styles.section}>
        <Text variant="title">Nos fruits secs</Text>
        <View style={styles.underline} />
        <CategoryTiles onSelect={goShop} />
      </Animated.View>
      <Animated.View entering={entree(2)}>
        <Reassurance />
      </Animated.View>
      <Animated.View entering={entree(3)}>
        <LatestReviews />
      </Animated.View>
      <Animated.View entering={entree(4)} style={styles.section}>
        <Text variant="title">Notre sélection</Text>
        <View style={styles.underline} />
      </Animated.View>
    </View>
  );

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <AppHeader />
      <ProductGrid header={header} />
      <PromoPopup />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.cream },
  header: { gap: spacing.lg, paddingBottom: spacing.sm },
  section: { gap: spacing.xs },
  underline: { width: 48, height: 2, borderRadius: 1, backgroundColor: colors.gold, marginBottom: spacing.xs },
});
