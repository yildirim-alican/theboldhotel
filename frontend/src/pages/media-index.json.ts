// Yönetim panelinin görsel önizlemeleri için: görsel kimliği → dosya kökü.
import index from '../data/media-index.json';

export const GET = () =>
  new Response(JSON.stringify(Object.fromEntries(Object.entries(index).map(([id, m]) => [id, (m as { base: string }).base]))), {
    headers: { 'Content-Type': 'application/json; charset=utf-8' },
  });
