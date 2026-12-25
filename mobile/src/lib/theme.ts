import { useColorScheme } from 'react-native';

const light = {
  background: '#FFFFFF',
  surface: '#F5F5F7',
  raised: '#FFFFFF',
  text: '#1D1D1F',
  textSecondary: '#6E6E73',
  border: '#D2D2D7',
  accent: '#B4531F',
  accentText: '#FFFFFF',
  accentSoft: '#FBEFE8',
  chart: '#B4531F',
  danger: '#D70015',
  warningBackground: '#FFF4E5',
  warningText: '#8A4B00',
};

const dark: typeof light = {
  background: '#000000',
  surface: '#1C1C1E',
  raised: '#48484A',
  text: '#F5F5F7',
  textSecondary: '#98989D',
  border: '#38383A',
  accent: '#E8875A',
  accentText: '#111111',
  accentSoft: '#2D1A10',
  chart: '#D06C3A',
  danger: '#FF453A',
  warningBackground: '#3A2A10',
  warningText: '#FFD08A',
};

export type Palette = typeof light;

export const spacing = { xs: 4, sm: 8, md: 16, lg: 24, xl: 32 };

export const radius = { sm: 8, md: 12, lg: 16 };

export const type = {
  title: { fontSize: 28, fontWeight: '700' as const, letterSpacing: -0.4 },
  heading: { fontSize: 20, fontWeight: '600' as const },
  body: { fontSize: 16 },
  caption: { fontSize: 13 },
};

export function usePalette(): Palette {
  return useColorScheme() === 'dark' ? dark : light;
}
