import { router } from '@inertiajs/react';

// JSON API helper for the endpoints that return JSON (cart, chat, disputes,
// admin actions). Inertia's router is reserved for routes that return an
// Inertia response, such as the checkout page redirect.
async function api(path: string, options: RequestInit = {}) {
  const response = await fetch(path, {
    credentials: 'same-origin',
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(options.headers ?? {}),
    },
  });

  if (!response.ok) {
    const error = await response.json().catch(() => ({ message: response.statusText }));
    throw new Error(error.message ?? error.error ?? 'Request failed');
  }

  return response.json();
}

// Thin client wrappers around the API routes (D15/D16/D18/D19/D20/D21).
export function addToCart(variantId: number, quantity = 1) {
  return api('/api/cart/items', {
    method: 'POST',
    body: JSON.stringify({ product_variant_id: variantId, quantity }),
  });
}

export function updateCartItem(itemId: number, quantity: number) {
  return api(`/api/cart/items/${itemId}`, {
    method: 'PATCH',
    body: JSON.stringify({ quantity }),
  });
}

export function removeCartItem(itemId: number) {
  return api(`/api/cart/items/${itemId}`, { method: 'DELETE' });
}

export function checkout(payload: {
  address_id?: number;
  line1?: string;
  city?: string;
  country?: string;
  guest_email?: string;
  guest_name?: string;
}) {
  return router.post('/checkout', payload);
}

export function sendChat(orderId: number, body: string) {
  return api(`/api/orders/${orderId}/chat`, {
    method: 'POST',
    body: JSON.stringify({ body }),
  });
}

export function openDispute(orderId: number, reason: string, note?: string) {
  return api(`/api/orders/${orderId}/disputes`, {
    method: 'POST',
    body: JSON.stringify({ reason, note }),
  });
}

export function markOrderPaid(orderId: number) {
  return api(`/api/admin/orders/${orderId}/paid`, { method: 'POST', body: '{}' });
}

export function fulfillOrder(orderId: number) {
  return api(`/api/admin/orders/${orderId}/fulfill`, { method: 'POST', body: '{}' });
}

export function updateDelivery(orderId: number, payload: { status?: string; reference?: string }) {
  return api(`/api/admin/orders/${orderId}/delivery`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
}

export function resolveDispute(
  disputeId: number,
  payload: {
    status: 'review' | 'resolved';
    resolution?: 'refund' | 'partial' | 'reject';
    refund_amount?: number;
    note?: string;
  },
) {
  return api(`/api/disputes/${disputeId}`, {
    method: 'PATCH',
    body: JSON.stringify(payload),
  });
}
