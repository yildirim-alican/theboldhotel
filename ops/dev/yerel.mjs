// Yerelde site + panel, tek komutla (frontend/ klasöründe): npm run yerel
// Docker kapalıysa açar, veritabanını hazırlar, geliştirme sunucusunu başlatır. Hiçbir uzak adrese bağlanmaz.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync, spawn } from 'node:child_process';

const root = path.resolve(import.meta.dirname, '../..');
const front = path.join(root, 'frontend');
const port = process.env.WEB_PORT || 8790;
const quiet = (cmd, args) => execFileSync(cmd, args, { cwd: root, stdio: ['ignore', 'pipe', 'pipe'] }).toString();
const run = (cmd, args, opts = {}) => execFileSync(cmd, args, { cwd: root, stdio: 'inherit', ...opts });
const fail = (msg) => { console.error(`\n${msg}`); process.exit(1); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const dockerReady = () => { try { quiet('docker', ['info']); return true; } catch { return false; } };

if (!dockerReady()) {
  const desktop = path.join(process.env.ProgramFiles || '', 'Docker/Docker/Docker Desktop.exe');
  if (process.platform !== 'win32' || !fs.existsSync(desktop)) fail('Docker çalışmıyor. Docker Desktop\'ı açıp komutu yeniden çalıştırın.');
  console.log('Docker Desktop açılıyor…');
  spawn(desktop, [], { detached: true, stdio: 'ignore' }).unref();
  for (let i = 0; i < 60 && !dockerReady(); i++) await sleep(3000);
  if (!dockerReady()) fail('Docker 3 dakikada hazır olmadı. Docker Desktop penceresindeki uyarıya bakın.');
}

// Derlenmiş site yoksa üret; derleme dist klasörünü sıfırladığı için yerel .htaccess her seferinde yazılır
if (!fs.existsSync(path.join(front, 'dist/tr/index.html'))) run('npm', ['run', 'build:only'], { cwd: front, shell: true });
run(process.execPath, ['ops/deploy/render-htaccess.mjs', '-', path.join(front, 'dist/.htaccess'), '--dev']);

try { run('docker', ['compose', 'up', '-d']); } catch { fail(`Konteynerler başlatılamadı. ${port} portu doluysa WEB_PORT değişkeniyle başka bir port verin.`); }

const php = (...args) => ['compose', 'exec', '-T', 'php', 'php', ...args];
const query = (sql) => Number(quiet('docker', php('-r', `require '/app/src/bootstrap.php'; echo q('${sql}')->fetchColumn();`)).trim());
run('docker', php('bin/migrate.php'));
if (!query('SELECT COUNT(*) FROM tbh_rooms')) run('docker', php('bin/import-seed.php', '/seed'));

console.log(`
Site   : http://localhost:4321
Panel  : http://localhost:4321/admin   (yalnızca panel: http://localhost:${port}/admin)
E-posta: http://localhost:8025`);
if (!query('SELECT COUNT(*) FROM tbh_users')) console.log('İlk açılışta yönetici oluşturma ekranı gelir; kurulum anahtarı: yerel-kurulum-anahtari-0000');

if (process.argv.includes('--sunucusuz')) process.exit(0);
// Açık bir geliştirme sunucusu varsa ikincisi başlatılmaz
const busy = await fetch('http://localhost:4321/', { signal: AbortSignal.timeout(2000) }).then(() => true, () => false);
if (busy) console.log('\n4321 portunda geliştirme sunucusu zaten açık; ayar değiştiyse onu kapatıp yeniden başlatın.');
else spawn('npm', ['run', 'dev'], { cwd: front, stdio: 'inherit', shell: true });
