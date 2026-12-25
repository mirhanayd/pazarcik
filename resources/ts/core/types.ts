export interface LocationOption {
    readonly id: number;
    readonly name: string;
}

export interface FavoriteToggleResponse {
    readonly favorited: boolean;
}

export interface InboxMessage {
    readonly id: number;
    readonly body: string;
    readonly time: string;
    readonly is_mine: boolean;
}

export interface InboxMessageEvent {
    readonly conversation: { readonly id: number };
    readonly message: InboxMessage;
}

export interface InboxCountsEvent {
    readonly counts: { readonly unread_messages_total: number };
}

export interface CartResponse {
    readonly count: number;
    readonly html: string;
}

export interface LiveResponse {
    readonly html: string;
    readonly done?: boolean;
    readonly waiting?: number;
}

export interface OrderEvent {
    readonly code: string;
    readonly status: string;
}

export function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

export function isLocationOptionList(value: unknown): value is LocationOption[] {
    return (
        Array.isArray(value) &&
        value.every((item: unknown) => isRecord(item) && typeof item['id'] === 'number' && typeof item['name'] === 'string')
    );
}

export function isFavoriteToggleResponse(value: unknown): value is FavoriteToggleResponse {
    return isRecord(value) && typeof value['favorited'] === 'boolean';
}

export function isInboxMessage(value: unknown): value is InboxMessage {
    return (
        isRecord(value) &&
        typeof value['id'] === 'number' &&
        typeof value['body'] === 'string' &&
        typeof value['time'] === 'string' &&
        typeof value['is_mine'] === 'boolean'
    );
}

export function isInboxMessageEvent(value: unknown): value is InboxMessageEvent {
    return (
        isRecord(value) &&
        isRecord(value['conversation']) &&
        typeof value['conversation']['id'] === 'number' &&
        isInboxMessage(value['message'])
    );
}

export function isInboxCountsEvent(value: unknown): value is InboxCountsEvent {
    return isRecord(value) && isRecord(value['counts']) && typeof value['counts']['unread_messages_total'] === 'number';
}

export function isCartResponse(value: unknown): value is CartResponse {
    return isRecord(value) && typeof value['count'] === 'number' && typeof value['html'] === 'string';
}

export function isLiveResponse(value: unknown): value is LiveResponse {
    return isRecord(value) && typeof value['html'] === 'string';
}

export function isOrderEvent(value: unknown): value is OrderEvent {
    return isRecord(value) && typeof value['code'] === 'string' && typeof value['status'] === 'string';
}
