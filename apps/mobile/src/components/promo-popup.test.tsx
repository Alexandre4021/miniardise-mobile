import { act, fireEvent, screen, waitFor } from '@testing-library/react-native';

import type { HomeContent } from '@/api/mobile/home';
import { homeSchema } from '@/api/mobile/home';
import { POPUP_INTERVAL_MS, PromoPopup, resetPromoPopupForTests } from '@/components/promo-popup';
import { renderWithQuery } from '@/test/render';

const mockPush = jest.fn();
const mockNavigate = jest.fn();
jest.mock('expo-router', () => ({
  useIsFocused: () => true,
  router: { push: (...a: unknown[]) => mockPush(...a), navigate: (...a: unknown[]) => mockNavigate(...a) },
}));
jest.mock('@/features/catalog/queries', () => ({
  categoriesQuery: () => ({ queryKey: ['categories'], queryFn: async () => [] }),
}));
const mockStore = new Map<string, string>();
jest.mock('@/lib/secure-storage', () => ({
  secureStore: {
    get: async (k: string) => mockStore.get(k) ?? null,
    set: async (k: string, v: string) => void mockStore.set(k, v),
    remove: async (k: string) => void mockStore.delete(k),
  },
}));

/** Réponse de l'API telle que l'envoie le site (carrousel 1.4, mode fenêtre). */
const home = (display: 'popup' | 'accueil'): HomeContent =>
  homeSchema.parse({
    carousel: {
      slides: [
        {
          id: 11, image: 'https://recette.epiceriefineminiardise.fr/p.webp', width: 600, height: 600, alt: 'Pistaches',
          badge: 'Promo −20 %', link: 'https://recette.epiceriefineminiardise.fr/produit/pistaches-alep/', fit: 'contain',
          kind: 'promo', title: 'Pistaches d’Alep', price: '3,92 €', price_old: '4,90 €',
        },
        // Ancienne API (sans champs produit) : valeurs vides par défaut
        { id: 12, image: 'https://recette.epiceriefineminiardise.fr/a.webp', width: 600, height: 400, alt: 'Amandes', badge: '', link: '', fit: 'cover' },
      ],
      settings: { autoplay: false, speed_ms: 5000, frame_ratio: 1.2, background: 'uni', display, popup_title: 'Nos promotions et derniers arrivages' },
    },
  });

async function renderPopup(display: 'popup' | 'accueil') {
  const r = await renderWithQuery(<PromoPopup />);
  r.client.setQueryData(['home'], home(display));
  return r;
}

describe('Fenêtre « promotions et arrivages » à l’ouverture', () => {
  beforeEach(() => {
    resetPromoPopupForTests();
    mockStore.clear();
    mockPush.mockClear();
    mockNavigate.mockClear();
  });

  it('s’ouvre en mode fenêtre avec le badge, le nom, le prix promo et l’ancien prix', async () => {
    await renderPopup('popup');
    expect(await screen.findByRole('header', {}, { timeout: 4000 })).toHaveTextContent('Nos promotions et derniers arrivages');
    expect(screen.getByText('EPICERIE FINE MINIARDISE')).toBeTruthy();
    expect(screen.getByText('Promo −20 %')).toBeTruthy();
    expect(screen.getByText('Pistaches d’Alep')).toBeTruthy();
    expect(screen.getByText('3,92 €')).toBeTruthy();
    expect(screen.getByText('4,90 €')).toBeTruthy();
    expect(screen.getByRole('link', { name: /Pistaches d’Alep, prix promo 3,92 € au lieu de 4,90 €/ })).toBeTruthy();
  });

  it('ouvre la fiche produit et se ferme', async () => {
    await renderPopup('popup');
    await fireEvent.press(await screen.findByRole('link', { name: /Pistaches d’Alep/ }, { timeout: 4000 }));
    expect(mockPush).toHaveBeenCalledWith({ pathname: '/produit/[id]', params: { id: 'pistaches-alep' } });
    await waitFor(() => expect(screen.queryByText('Pistaches d’Alep')).toBeNull());
  });

  it('se ferme avec « Continuer ma visite » et ne revient pas pendant le même lancement', async () => {
    const r = await renderPopup('popup');
    await fireEvent.press(await screen.findByRole('button', { name: 'Continuer ma visite' }, { timeout: 4000 }));
    await waitFor(() => expect(screen.queryByRole('header')).toBeNull());
    await r.unmount();
    await renderPopup('popup');
    await act(() => new Promise((res) => setTimeout(res, 2000)));
    expect(screen.queryByRole('header')).toBeNull();
  });

  it('ne s’ouvre pas si elle a été vue il y a moins de 12 h', async () => {
    mockStore.set('mocar_vu', String(Date.now() - POPUP_INTERVAL_MS / 2));
    await renderPopup('popup');
    await act(() => new Promise((res) => setTimeout(res, 2000)));
    expect(screen.queryByRole('header')).toBeNull();
  });

  it('ne s’ouvre pas quand le site affiche le carrousel dans la page', async () => {
    await renderPopup('accueil');
    await act(() => new Promise((res) => setTimeout(res, 2000)));
    expect(screen.queryByRole('header')).toBeNull();
  });
});
