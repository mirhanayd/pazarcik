import { Image } from 'expo-image';
import { Link } from 'expo-router';
import { FlatList, Pressable, RefreshControl, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { Centered, Text } from '@/components/ui';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { useInbox } from '@/lib/queries';
import { radius, spacing, usePalette } from '@/lib/theme';

export default function InboxScreen() {
  return (
    <AuthGate>
      <Inbox />
    </AuthGate>
  );
}

function Inbox() {
  const palette = usePalette();
  const { user } = useAuth();
  const inbox = useInbox(Boolean(user));

  return (
    <FlatList
      data={inbox.data?.data ?? []}
      keyExtractor={(item) => String(item.id)}
      refreshControl={<RefreshControl refreshing={inbox.isRefetching} onRefresh={() => {
            inbox.refetch();
          }} />}
      ListEmptyComponent={
        inbox.isLoading ? undefined : (
          <Centered>
            <Text muted>{t('inbox.empty')}</Text>
          </Centered>
        )
      }
      renderItem={({ item }) => (
        <Link href={{ pathname: '/conversation/[id]', params: { id: String(item.id) } }} asChild>
          <Pressable
            accessibilityRole="link"
            style={{
              flexDirection: 'row',
              gap: spacing.md,
              padding: spacing.md,
              borderBottomWidth: 1,
              borderBottomColor: palette.border,
              alignItems: 'center',
            }}
          >
            <View style={{ width: 56, height: 56, borderRadius: radius.sm, overflow: 'hidden', backgroundColor: palette.surface }}>
              {item.listing.image_url ? (
                <Image source={{ uri: item.listing.image_url }} style={{ flex: 1 }} contentFit="cover" />
              ) : null}
            </View>
            <View style={{ flex: 1, gap: 2 }}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                <Text style={{ fontWeight: item.unread_count > 0 ? '700' : '500' }} numberOfLines={1}>
                  {item.partner.name}
                </Text>
                <Text variant="caption" muted>
                  {item.last_message?.time ?? ''}
                </Text>
              </View>
              <Text variant="caption" muted numberOfLines={1}>
                {item.listing.title}
              </Text>
              <Text variant="caption" numberOfLines={1}>
                {item.last_message?.body ?? ''}
              </Text>
            </View>
            {item.unread_count > 0 ? (
              <View style={{ minWidth: 22, height: 22, borderRadius: 11, backgroundColor: palette.accent, alignItems: 'center', justifyContent: 'center' }}>
                <Text variant="caption" style={{ color: palette.accentText }}>
                  {item.unread_count}
                </Text>
              </View>
            ) : null}
          </Pressable>
        </Link>
      )}
    />
  );
}
