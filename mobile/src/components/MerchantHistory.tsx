import { useState } from 'react';
import { ActivityIndicator, FlatList } from 'react-native';
import { t } from '@/lib/i18n';
import { useStoreHistory } from '@/lib/queries';
import { spacing } from '@/lib/theme';
import type { OwnedStore } from '@/lib/types';
import { MerchantOrder } from './MerchantOrder';
import { Centered, Failed, Loading, Refresh, SearchInput, Text } from './ui';

export function MerchantHistory({ store }: { store: OwnedStore }) {
  const [text, setText] = useState('');
  const [term, setTerm] = useState('');
  const history = useStoreHistory(store.id, term);

  if (history.isLoading) {
    return <Loading />;
  }

  if (!history.data) {
    return <Failed onRetry={() => history.refetch()} />;
  }

  const changeText = (value: string) => {
    setText(value);

    if (value === '') {
      setTerm('');
    }
  };

  const [{ minutes, reasons }] = history.data.pages;

  return (
    <FlatList
      data={history.data.pages.flatMap((page) => page.data)}
      keyExtractor={(order) => order.code}
      renderItem={({ item }) => <MerchantOrder store={store} order={item} minutes={minutes} reasons={reasons} />}
      contentContainerStyle={{ padding: spacing.md, gap: spacing.md }}
      keyboardShouldPersistTaps="handled"
      ListHeaderComponent={
        <SearchInput
          value={text}
          onChangeText={changeText}
          onSubmitEditing={() => setTerm(text.trim())}
          placeholder={t('merchant.searchHistory')}
        />
      }
      ListEmptyComponent={
        <Centered>
          <Text muted>{t(term === '' ? 'merchant.noHistory' : 'merchant.noMatch')}</Text>
        </Centered>
      }
      ListFooterComponent={history.isFetchingNextPage ? <ActivityIndicator /> : undefined}
      refreshControl={<Refresh refreshing={history.isRefetching && !history.isFetchingNextPage} onRefresh={history.refetch} />}
      onEndReached={() => {
        if (history.hasNextPage && !history.isFetchingNextPage) {
          history.fetchNextPage();
        }
      }}
      onEndReachedThreshold={0.5}
    />
  );
}
