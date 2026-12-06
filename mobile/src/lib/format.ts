import { locale, t } from './i18n';

const symbols: Record<string, string> = { TRY: '₺', GBP: '£', EUR: '€', USD: '$' };

export function formatPrice(price: number | null, currency: string): string {
  if (price === null || price === 0) {
    return t('listing.free');
  }

  const amount = new Intl.NumberFormat(locale === 'en' ? 'en-GB' : 'tr-TR', { maximumFractionDigits: 0 }).format(price);

  return currency === 'TRY' ? `${amount} ${symbols.TRY}` : `${symbols[currency] ?? ''}${amount}`;
}

export function formatPlace(location: { city: string | null; district: string | null; neighborhood: string | null }): string {
  return [location.neighborhood, location.district, location.city]
    .filter((part, index, all): part is string => Boolean(part) && all.indexOf(part) === index)
    .join(', ');
}

export function formatDate(iso: string | null): string {
  if (!iso) {
    return '';
  }

  return new Intl.DateTimeFormat(locale === 'en' ? 'en-GB' : 'tr-TR', { month: 'long', year: 'numeric' }).format(new Date(iso));
}
