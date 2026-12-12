import { useCallback, useEffect, useState } from 'react';
import { Card, Text, TextField, Button, Scrollable, BlockStack } from '@shopify/polaris';
import { sendChat } from '@/lib/api';
import { echo } from '@/lib/echo';

// Per-order encrypted chat (D7/D19). Messages are encrypted server-side at rest.
export function ChatPanel({ orderId, messages = [] }) {
  const [body, setBody] = useState('');
  const [list, setList] = useState(messages);

  const load = useCallback(async () => {
    const response = await fetch(`/api/orders/${orderId}/chat`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });

    if (response.ok) {
      const payload = await response.json();
      setList(payload.messages ?? []);
    }
  }, [orderId]);

  useEffect(() => {
    load();
  }, [load]);

  useEffect(() => {
    if (!echo) return undefined;

    const channel = echo.private(`orders.${orderId}`);
    channel.listen('.chat.message', () => load());

    return () => echo.leave(`orders.${orderId}`);
  }, [orderId, load]);

  async function handleSend() {
    if (!body.trim()) return;
    const text = body;
    setBody('');
    setList((current) => [...current, { body: text, sender: 'You' }]);
    await sendChat(orderId, text);
    await load();
  }

  return (
    <Card>
      <BlockStack gap="300">
        <Text as="h2" variant="headingMd">
          Chat with seller
        </Text>
        <Scrollable shadow style={{ maxHeight: 200 }}>
          {list.length === 0 && <Text as="p">No messages yet.</Text>}
          {list.map((m, i) => (
            <div
              key={m.id ?? i}
              className="mp-chat-message"
              style={{ animationDelay: `${Math.min(i * 30, 180)}ms` }}
            >
              <Text as="p">
                <strong>{m.sender ?? 'You'}:</strong> {m.body}
              </Text>
            </div>
          ))}
        </Scrollable>
        <TextField
          label="Message"
          value={body}
          onChange={setBody}
          multiline={3}
          autoComplete="off"
        />
        <Button onClick={handleSend}>Send</Button>
      </BlockStack>
    </Card>
  );
}
