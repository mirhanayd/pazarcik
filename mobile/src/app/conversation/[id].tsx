import { useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { Link, Stack, useLocalSearchParams } from 'expo-router';
import { useRef, useState } from 'react';
import { FlatList, KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Loading, Notice, Text } from '@/components/ui';
import { api, ApiError } from '@/lib/api';
import { t } from '@/lib/i18n';
import { useThread } from '@/lib/queries';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { ChatMessage } from '@/lib/types';

export default function ConversationScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const conversationId = Number(id);
  const palette = usePalette();
  const queryClient = useQueryClient();
  const thread = useThread(conversationId);
  const [text, setText] = useState('');
  const [sending, setSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [warning, setWarning] = useState<string | null>(null);
  const list = useRef<FlatList<ChatMessage>>(null);

  if (!thread.data) {
    return <Loading />;
  }

  const { conversation, messages } = thread.data;

  const send = async () => {
    const body = text.trim();

    if (!body) {
      return;
    }

    setSending(true);
    setError(null);

    try {
      const response = await api<{ message: ChatMessage; warning: string | null }>('POST', `/conversations/${conversationId}/messages`, {
        json: { message: body },
      });
      setText('');
      setWarning(response.warning);
      await queryClient.invalidateQueries({ queryKey: ['thread', conversationId] });
      await queryClient.invalidateQueries({ queryKey: ['inbox'] });
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.firstError() : t('common.error'));
    } finally {
      setSending(false);
    }
  };

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <Stack.Screen options={{ title: conversation.partner.name }} />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={90} style={{ flex: 1 }}>
        <Link href={{ pathname: '/listing/[id]', params: { id: String(conversation.listing.id) } }} asChild>
          <Pressable
            accessibilityRole="link"
            style={{
              flexDirection: 'row',
              gap: spacing.md,
              alignItems: 'center',
              padding: spacing.md,
              borderBottomWidth: 1,
              borderBottomColor: palette.border,
            }}
          >
            <View style={{ width: 44, height: 44, borderRadius: radius.sm, overflow: 'hidden', backgroundColor: palette.surface }}>
              {conversation.listing.image_url ? (
                <Image source={{ uri: conversation.listing.image_url }} style={{ flex: 1 }} contentFit="cover" />
              ) : null}
            </View>
            <Text numberOfLines={1} style={{ fontWeight: '600', flex: 1 }}>
              {conversation.listing.title}
            </Text>
            <Text muted>›</Text>
          </Pressable>
        </Link>

        {thread.data.warning || warning ? (
          <View style={{ padding: spacing.md }}>
            <Notice tone="warning">{warning ?? thread.data.warning}</Notice>
          </View>
        ) : null}

        <FlatList
          ref={list}
          data={messages}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={{ padding: spacing.md, gap: spacing.sm }}
          onContentSizeChange={() => list.current?.scrollToEnd({ animated: false })}
          renderItem={({ item }) => (
            <View
              style={{
                alignSelf: item.is_mine ? 'flex-end' : 'flex-start',
                maxWidth: '80%',
                backgroundColor: item.is_mine ? palette.accent : palette.surface,
                borderRadius: radius.lg,
                paddingHorizontal: spacing.md,
                paddingVertical: spacing.sm,
              }}
            >
              <Text style={{ color: item.is_mine ? palette.accentText : palette.text }}>{item.body}</Text>
              <Text variant="caption" style={{ color: item.is_mine ? palette.accentText : palette.textSecondary, opacity: 0.8 }}>
                {item.time}
              </Text>
            </View>
          )}
        />

        {error ? (
          <Text variant="caption" style={{ color: palette.danger, paddingHorizontal: spacing.md }}>
            {error}
          </Text>
        ) : null}

        <View style={{ flexDirection: 'row', gap: spacing.sm, padding: spacing.md, borderTopWidth: 1, borderTopColor: palette.border }}>
          <TextInput
            value={text}
            onChangeText={setText}
            placeholder={t('chat.placeholder')}
            placeholderTextColor={palette.textSecondary}
            multiline
            maxLength={2000}
            style={{
              flex: 1,
              backgroundColor: palette.surface,
              borderRadius: radius.md,
              paddingHorizontal: spacing.md,
              paddingVertical: 10,
              fontSize: 16,
              color: palette.text,
              maxHeight: 120,
            }}
          />
          <Pressable accessibilityRole="button" onPress={send} disabled={sending || !text.trim()} style={{ justifyContent: 'center' }}>
            <Text style={{ color: palette.accent, fontWeight: '600', opacity: sending || !text.trim() ? 0.4 : 1 }}>{t('chat.send')}</Text>
          </Pressable>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
