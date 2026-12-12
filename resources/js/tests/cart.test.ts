import { renderHook, act } from '@testing-library/react';
import { useCart } from '@/store/cart';

beforeEach(() => {
  useCart.setState({ items: {} });
});

test('cart adds items and computes total quantity', () => {
  const { result } = renderHook(() => useCart());

  act(() => result.current.add(1, 2));
  act(() => result.current.add(1, 3));
  act(() => result.current.add(2, 1));

  expect(result.current.items[1]).toBe(5);
  expect(result.current.totalQty()).toBe(6);
});

test('cart removes items and clears', () => {
  const { result } = renderHook(() => useCart());

  act(() => result.current.add(1, 2));
  act(() => result.current.remove(1));
  expect(result.current.items[1]).toBeUndefined();

  act(() => result.current.add(3, 1));
  act(() => result.current.clear());
  expect(result.current.totalQty()).toBe(0);
});
