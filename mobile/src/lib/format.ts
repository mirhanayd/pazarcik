import { locale, t } from './i18n';

const symbols: Record<string, string> = { TRY: '₺', GBP: '£', EUR: '€', USD: '$' };

const region = locale === 'en' ? 'en-GB' : 'tr-TR';

function amountLabel(amount: number, currency: string, decimals: number): string {
  const value = new Intl.NumberFormat(region, { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(amount);

  return currency === 'TRY' ? `${value} ${symbols.TRY}` : `${symbols[currency] ?? ''}${value}`;
}

export function formatPrice(price: number | null, currency: string): string {
  return price === null || price === 0 ? t('listing.free') : amountLabel(price, currency, 0);
}

export function formatMoney(amount: number, currency: string): string {
  const rounded = Math.round(amount * 100) / 100;

  return amountLabel(rounded, currency, Number.isInteger(rounded) ? 0 : 2);
}

export function parseAmount(text: string): string {
  const [, whole = '', fraction] = /^(.*?)(?:[.,](\d{1,2}))?$/.exec(text.replace(/\s/g, '')) ?? [];
  const digits = whole.replace(/[.,]/g, '');

  return fraction ? `${digits}.${fraction}` : digits;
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

  return new Intl.DateTimeFormat(region, { month: 'long', year: 'numeric' }).format(new Date(iso));
}

export function formatAverage(rating: number): string {
  return new Intl.NumberFormat(region, { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(rating);
}

export function formatRating(rating: number, count: number): string {
  return `★ ${formatAverage(rating)} (${count})`;
}

export function formatDay(iso: string): string {
  return new Intl.DateTimeFormat(region, { day: 'numeric', month: 'short' }).format(new Date(iso));
}

export function formatTime(iso: string): string {
  return new Intl.DateTimeFormat(region, { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));
}

export function formatMoment(iso: string): string {
  return new Intl.DateTimeFormat(region, { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));
}

export function phoneLink(phone: string): string {
  return `tel:${phone.replace(/[^+0-9]/g, '')}`;
}

export function searchable(text: string): string {
  return text
    .toLocaleLowerCase('tr-TR')
    .replace(/ı/g, 'i')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');
}
