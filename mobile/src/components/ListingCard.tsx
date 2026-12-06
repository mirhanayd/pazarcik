import { Image } from 'expo-image';
import { Link } from 'expo-router';
import { Pressable, View } from 'react-native';
import { formatPlace, formatPrice } from '@/lib/format';
import { t } from '@/lib/i18n';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { Listing } from '@/lib/types';
import { Text } from './ui';

export function ListingCard({ listing }: { listing: Listing }) {
  const palette = usePalette();
  const badge = listing.status === 'sold' ? t('listing.sold') : listing.status === 'pending' ? t('listing.pending') : null;

  return (
    <Link href={{ pathname: '/listing/[id]', params: { id: String(listing.id) } }} asChild>
      <Pressable accessibilityRole="link" style={{ flex: 1, gap: spacing.xs }}>
        <View style={{ aspectRatio: 1, borderRadius: radius.md, overflow: 'hidden', backgroundColor: palette.surface }}>
          {listing.cover_url ? (
            <Image source={{ uri: listing.cover_url }} style={{ flex: 1 }} contentFit="cover" transition={0} />
          ) : null}
          {badge ? (
            <View
              style={{
                position: 'absolute',
                top: spacing.sm,
                left: spacing.sm,
                backgroundColor: palette.background,
                borderRadius: radius.sm,
                paddingHorizontal: spacing.sm,
                paddingVertical: 2,
              }}
            >
              <Text variant="caption">{badge}</Text>
            </View>
          ) : null}
        </View>
        <Text style={{ fontWeight: '600' }}>{formatPrice(listing.price, listing.currency)}</Text>
        <Text numberOfLines={1}>{listing.title}</Text>
        <Text variant="caption" muted numberOfLines={1}>
          {formatPlace(listing.location)}
        </Text>
      </Pressable>
    </Link>
  );
}
