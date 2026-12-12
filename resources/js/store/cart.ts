import { create } from 'zustand';

// Client-side cart store (D1: Zustand for React state; Inertia drives routing).
export interface CartState {
  // variantId -> quantity
  items: Record<number, number>;
  add: (variantId: number, qty?: number) => void;
  remove: (variantId: number) => void;
  clear: () => void;
  totalQty: () => number;
}

export const useCart = create<CartState>((set, get) => ({
  items: {},
  add: (variantId, qty = 1) =>
    set((state) => ({
      items: { ...state.items, [variantId]: (state.items[variantId] ?? 0) + qty },
    })),
  remove: (variantId) =>
    set((state) => {
      const next = { ...state.items };
      delete next[variantId];
      return { items: next };
    }),
  clear: () => set({ items: {} }),
  totalQty: () => Object.values(get().items).reduce((sum, q) => sum + q, 0),
}));
