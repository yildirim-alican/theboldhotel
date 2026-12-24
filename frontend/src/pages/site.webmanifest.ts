import { settings as S } from '../lib/data';
import { textResponse } from '../lib/llms';
export const GET = () => textResponse(JSON.stringify({
  name: S.hotel_name, short_name: 'The Bold', start_url: '/tr/', display: 'browser',
  background_color: '#17130F', theme_color: '#17130F',
  icons: [{ src: '/favicon/icon-192.png', sizes: '192x192', type: 'image/png' }, { src: '/favicon/icon-512.png', sizes: '512x512', type: 'image/png' }],
}), 'application/manifest+json');
