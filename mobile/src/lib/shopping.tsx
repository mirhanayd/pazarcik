import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { loadJson, saveJson } from './storage';
import type { BasketLine, StoreType } from './types';

const BASKETS_KEY = 'pazarcik.baskets';
const PLACE_KEY = 'pazarcik.place';

export const MAX_QUANTITY = 50;

const MAX_LINES = 60;

export type Place = { id: number; name: string; city: string };

export type BasketStore = { id: number; name: string; type: StoreType };

export type Basket = BasketStore & { lines: BasketLine[] };

type ShoppingState = {
  place: Place | null;
  setPlace: (place: Place | null) => void;
  basketOf: (storeId: number) => Basket | undefined;
  latestBasket: (type: StoreType) => Basket | undefined;
  add: (store: BasketStore, line: BasketLine) => void;
  setQuantity: (store: BasketStore, index: number, quantity: number) => void;
  fill: (store: BasketStore, lines: BasketLine[]) => void;
  clear: (storeId: number) => void;
};

const ShoppingContext = createContext<ShoppingState | null>(null);

function isSameLine(first: BasketLine, second: BasketLine): boolean {
  return (
    first.product_id === second.product_id &&
    (first.note ?? '') === (second.note ?? '') &&
    [...first.choices].sort().join() === [...second.choices].sort().join()
  );
}

function addLine(lines: BasketLine[], line: BasketLine): BasketLine[] {
  if (lines.some((item) => isSameLine(item, line))) {
    return lines.map((item) => (isSameLine(item, line) ? { ...item, quantity: Math.min(MAX_QUANTITY, item.quantity + line.quantity) } : item));
  }

  return lines.length < MAX_LINES ? [...lines, line] : lines;
}

export function basketCount(basket: Basket | undefined): number {
  return basket?.lines.reduce((sum, line) => sum + line.quantity, 0) ?? 0;
}

export function ShoppingProvider({ children }: { children: ReactNode }) {
  const [baskets, setBaskets] = useState<Basket[]>([]);
  const [place, setPlace] = useState<Place | null>(null);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    Promise.all([loadJson<Basket[]>(BASKETS_KEY), loadJson<Place>(PLACE_KEY)]).then(([savedBaskets, savedPlace]) => {
      setBaskets((current) => (current.length === 0 && Array.isArray(savedBaskets) ? savedBaskets : current));
      setPlace((current) => current ?? savedPlace);
      setReady(true);
    });
  }, []);

  useEffect(() => {
    if (ready) {
      saveJson(BASKETS_KEY, baskets);
    }
  }, [baskets, ready]);

  useEffect(() => {
    if (ready) {
      saveJson(PLACE_KEY, place);
    }
  }, [place, ready]);

  const change = useCallback((store: BasketStore, update: (lines: BasketLine[]) => BasketLine[]) => {
    setBaskets((current) => {
      const lines = update(current.find((item) => item.id === store.id)?.lines ?? []);
      const others = current.filter((item) => item.id !== store.id);

      return lines.length > 0 ? [{ id: store.id, name: store.name, type: store.type, lines }, ...others] : others;
    });
  }, []);

  const value = useMemo<ShoppingState>(
    () => ({
      place,
      setPlace,
      basketOf: (storeId) => baskets.find((item) => item.id === storeId),
      latestBasket: (type) => baskets.find((item) => item.type === type),
      add: (store, line) => change(store, (lines) => addLine(lines, line)),
      setQuantity: (store, index, quantity) =>
        change(store, (lines) =>
          quantity < 1
            ? lines.filter((_, position) => position !== index)
            : lines.map((line, position) => (position === index ? { ...line, quantity: Math.min(MAX_QUANTITY, quantity) } : line)),
        ),
      fill: (store, lines) => change(store, () => lines),
      clear: (storeId) => setBaskets((current) => current.filter((item) => item.id !== storeId)),
    }),
    [baskets, place, change],
  );

  return <ShoppingContext.Provider value={value}>{children}</ShoppingContext.Provider>;
}

export function useShopping(): ShoppingState {
  const context = useContext(ShoppingContext);

  if (!context) {
    throw new Error('useShopping must be used inside ShoppingProvider');
  }

  return context;
}
