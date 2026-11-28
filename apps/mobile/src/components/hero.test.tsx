import { fireEvent, render, screen } from '@testing-library/react-native';

import { GoldLoader } from '@/components/gold-loader';
import { Hero } from '@/components/hero';
import { LoadingState } from '@/components/screen-state';
import { HERO_ATOUTS, SCENE_TITRE } from '@/theme/brand';

jest.mock('expo-router', () => ({ useIsFocused: () => true }));

describe('Bandeau d’accueil', () => {
  it('affiche le titre général fruits secs, la scène et sa légende, et les atouts vérifiés', async () => {
    await render(<Hero onShop={jest.fn()} />);
    expect(screen.getByRole('header')).toHaveTextContent(/Fruits secs premium,\s*l’exigence du goût/);
    expect(screen.getByLabelText(/Pignons de pin versés dans un verre de thé/)).toBeTruthy();
    expect(screen.getByText(SCENE_TITRE)).toBeTruthy();
    for (const a of HERO_ATOUTS) expect(screen.getByText(a)).toBeTruthy();
  });

  it('ouvre la boutique et la catégorie pignons', async () => {
    const onShop = jest.fn();
    const onPignons = jest.fn();
    await render(<Hero onShop={onShop} onPignons={onPignons} />);
    await fireEvent.press(screen.getByRole('button', { name: 'Découvrir la boutique' }));
    await fireEvent.press(screen.getByRole('link', { name: /Nos pignons de pin/ }));
    expect(onShop).toHaveBeenCalledTimes(1);
    expect(onPignons).toHaveBeenCalledTimes(1);
  });

  it('masque le lien pignons tant que la catégorie n’est pas connue', async () => {
    await render(<Hero onShop={jest.fn()} />);
    expect(screen.queryByRole('link', { name: /Nos pignons de pin/ })).toBeNull();
  });
});

describe('Indicateur de chargement doré', () => {
  it('est annoncé comme une progression aux lecteurs d’écran', async () => {
    await render(<GoldLoader label="Chargement des produits" />);
    expect(screen.getByRole('progressbar', { name: 'Chargement des produits' })).toBeTruthy();
  });

  it('remplace la roue système dans les états de chargement', async () => {
    await render(<LoadingState />);
    expect(screen.getByRole('progressbar', { name: 'Chargement' })).toBeTruthy();
  });
});
