// release/ klasöründe yalnızca en son paket kalır. paket.mjs her başarılı paketin sonunda çağırır.
// Yalnızca paketleyicinin ürettiği adlara (<tarih>-ilk-kurulum | -canli | -onizleme) dokunur.
import fs from 'node:fs';
import path from 'node:path';

const NAME = /^\d{4}(-\d{2}){4}-(ilk-kurulum|canli|onizleme)$/;

/** @returns {{silinen: string[], korunan: string[]}} korunan: .env dosyasına elle parola yazılmış eski paketler */
export function eskiPaketleriSil(release, keep) {
  const silinen = [], korunan = [];
  if (!NAME.test(keep) || !fs.existsSync(path.join(release, `${keep}.zip`))) throw new Error(`son paket eksik, eskiler silinmedi: ${keep}`);
  const names = new Set(fs.readdirSync(release).map((f) => f.replace(/\.zip$/, '')).filter((n) => NAME.test(n) && n !== keep));
  for (const n of [...names].sort()) {
    const env = path.join(release, n, 'tbh-backend/.env');
    if (fs.existsSync(env) && /^(DB_PASS|SMTP_PASS)=[^\s]/m.test(fs.readFileSync(env, 'utf8'))) { korunan.push(n); continue; }
    fs.rmSync(path.join(release, n), { recursive: true, force: true, maxRetries: 5, retryDelay: 300 });
    fs.rmSync(path.join(release, `${n}.zip`), { force: true, maxRetries: 5, retryDelay: 300 });
    silinen.push(n);
  }
  return { silinen, korunan };
}
