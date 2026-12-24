// cPanel paylaşımlı hostinge yüklenecek tek zip paketi. Çalıştırma (frontend/ klasöründe):
//   npm run paket                    canlı site güncellemesi
//   npm run paket -- --ilk-kurulum   ilk kurulum: rastgele sırlı .env, yazılabilir klasörler, .user.ini; Docker açıksa veritabanı dökümü ve yüklenen fotoğraflar
//   ... -- --kok                   alan adının köküne tek başına kurulum (kökteki mevcut sitenin YERİNE geçer)
//                                    Verilmezse paket yan yana kurulur: kökteki mevcut siteye dokunmaz (bkz. yan-yana.mjs)
//   İlk yönetici: --ilk-kurulum ile TBH_ADMIN_USER ve TBH_ADMIN_PASS ortam değişkenleri verilirse hesap veritabani.sql içine özetiyle yazılır
//   npm run paket -- --onizleme      deneme alan adına yüklenecek, aramaya kapalı statik önizleme
//   npm run paket -- --yerel         canlı güncellemeyi yerel panel içeriğiyle hazırla
// İçerik kaynağı: depo kökündeki .env.paket (PANEL_URL, EXPORT_TOKEN) varsa o panel, yoksa yereldeki Docker paneli.
// İlk kurulumda Docker kapalıysa depodaki seed içeriği kullanılır; veritabanını sunucuda /admin/kurulum ekranı kurar.
// .env.paket > PHP_HANDLER (ör. ea-php83): cPanel MultiPHP sürüm satırı her pakette .htaccess'e yazılır.
// İlk kurulum paketi FTP ile de yüklenebilir: release/<ad>/ klasörünün içi olduğu gibi ev dizinine gider.
// Zip'in kökü cPanel ev dizinidir (~): public_html/ ve web kökü dışındaki tbh-backend/ yan yana açılır.
// Ayrıntılı rehber: docs/cpanel-kurulum.md
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { eskiPaketleriSil } from './eski-paketler.mjs';
import { OWN, yanYana } from './yan-yana.mjs';

const root = path.resolve(import.meta.dirname, '../..');
const front = path.join(root, 'frontend');
const preview = process.argv.includes('--onizleme');
const useLocal = process.argv.includes('--yerel');
const setup = process.argv.includes('--ilk-kurulum');
const side = !preview && !process.argv.includes('--kok');
const adminUser = setup ? (process.env.TBH_ADMIN_USER || '').trim().toLowerCase() : '';
const fail = (msg) => { console.error(`\nPaket hazırlanamadı: ${msg}`); process.exit(1); };
if (preview && setup) fail('--onizleme ile --ilk-kurulum birlikte kullanılmaz.');

const run = (cmd, args, opts = {}) => execFileSync(cmd, args, { cwd: root, stdio: 'inherit', ...opts });
const node = (args, opts) => run(process.execPath, args, opts);
const copy = (from, to) => fs.cpSync(from, to, { recursive: true });

// 1) İçerik kaynağı
const conf = path.join(root, '.env.paket');
const vars = fs.existsSync(conf)
  ? Object.fromEntries(fs.readFileSync(conf, 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => [l.slice(0, l.indexOf('=')), l.slice(l.indexOf('=') + 1).trim()]))
  : {};
const local = useLocal || setup || !vars.PANEL_URL; // ilk kurulumda sunucuda henüz panel yoktur
// Canlı güncellemede kaynağın bilinçli seçilmesi gerekir: yoksa canlı panelde yapılan değişiklikler ezilir
if (!preview && !setup && !useLocal && !vars.PANEL_URL) fail('.env.paket dosyasında PANEL_URL ve EXPORT_TOKEN yok. Canlı panel henüz yoksa --ilk-kurulum, yerel içerikle paket istiyorsanız --yerel kullanın.');
if (!local && !vars.EXPORT_TOKEN) fail('.env.paket dosyasında EXPORT_TOKEN boş.');
let panel = local ? `http://localhost:${process.env.WEB_PORT || 8790}` : vars.PANEL_URL;
const token = local ? 'dev-export-token-0123456789abcdef0123456789' : vars.EXPORT_TOKEN;
const phpHandler = (process.argv.find((a) => a.startsWith('--php=')) || '').slice(6) || vars.PHP_HANDLER || '';
console.log(`İçerik kaynağı: ${panel}`);
const generated = path.join(front, 'src/data/generated');
for (const f of ['site.json', 'redirects.json', 'posts.json', 'posts.en.json']) fs.rmSync(path.join(generated, f), { force: true });
let fromSeed = false;
// Yerel panel derlenmiş siteyi sunan Apache'dedir: kuralları (dist/.htaccess) eksikse /api 404 döner. Çekimden önce yenilenir.
let dockerUp = false;
if (local) {
  try { dockerUp = execFileSync('docker', ['compose', 'ps', '--status', 'running', '--services'], { cwd: root, stdio: ['ignore', 'pipe', 'ignore'] }).toString().split(/\s+/).includes('php'); } catch { /* Docker yok ya da kapalı */ }
  if (dockerUp) {
    fs.mkdirSync(path.join(front, 'dist'), { recursive: true });
    node(['ops/deploy/render-htaccess.mjs', '-', path.join(front, 'dist/.htaccess'), '--dev']);
    // Döküm ve içerik bekleyen migration'larla birlikte güncel olsun
    run('docker', ['compose', 'exec', '-T', 'php', 'php', 'bin/migrate.php']);
  }
}
try {
  node(['scripts/fetch-content.mjs'], { cwd: front, env: { ...process.env, PANEL_URL: panel, EXPORT_TOKEN: token } });
} catch {
  if (setup && dockerUp) fail('Yerel panel açık ama içerik alınamadı (hata yukarıda). Mevcut veriler pakete girmeyeceği için durduruldu.');
  if (setup) {
    // Docker yoksa da ilk kurulum yapılabilir: site seed içeriğiyle derlenir, veritabanını sunucudaki kurulum ekranı kurar
    for (const f of ['site.json', 'redirects.json', 'posts.json', 'posts.en.json']) fs.rmSync(path.join(generated, f), { force: true });
    fromSeed = true;
    panel = 'depodaki seed içeriği (frontend/src/data/seed)';
    console.warn(`\nYerel panele ulaşılamadı; ilk kurulum seed içeriğiyle hazırlanıyor. Veritabanı sunucuda /admin/kurulum ekranından kurulacak.`);
  } else {
    fail(local ? `Yerel panele ulaşılamadı. Docker'ı başlatın (docker compose up -d); port farklıysa WEB_PORT değişkenini verin.` : `${panel} panelinden içerik alınamadı; .env.paket değerlerini kontrol edin.`);
  }
}

// 2) Derle ve denetle (npm run build ile aynı kapılar)
const build = JSON.parse(fs.readFileSync(path.join(front, 'package.json'), 'utf8')).scripts.build;
run(build.replace(/^astro /, 'npx astro '), [], { cwd: front, shell: true });

// 3) Paketi diz
const now = new Date();
const stamp = new Date(now - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16).replace(/[:T]/g, '-');
const name = `${stamp}-${preview ? 'onizleme' : setup ? 'ilk-kurulum' : 'canli'}`;
const out = path.join(root, 'release', name);
fs.rmSync(out, { recursive: true, force: true });
const web = path.join(out, 'public_html');
copy(path.join(front, 'dist'), web);
fs.rmSync(path.join(web, '.htaccess'), { force: true });
node(['ops/deploy/render-htaccess.mjs', path.join(generated, 'redirects.json'), path.join(web, '.htaccess'), ...(preview ? ['--dev'] : []), ...(phpHandler ? [`--php=${phpHandler}`] : [])]);
// Docker aynı dist klasörünü sunar: yerel kurallar geri yazılır
node(['ops/deploy/render-htaccess.mjs', '-', path.join(front, 'dist/.htaccess'), '--dev']);

if (preview) {
  fs.writeFileSync(path.join(web, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
  fs.appendFileSync(path.join(web, '.htaccess'), '\nHeader always set X-Robots-Tag "noindex, nofollow"\n');
} else {
  fs.mkdirSync(path.join(web, '_app'), { recursive: true });
  // Kaynak kod web kökünün DIŞINDA: public_html ile tbh-backend yan yana durur
  // Eklenti alan adında belge kökü farklıysa TBH_APP_DIR (.htaccess > SetEnv) ya da bu dosyadaki yol düzenlenir
  // Sunucunun PHP sürümü ya da uzantıları uygun değilse boş sayfa yerine neyin eksik olduğu yazılır (eski PHP'de de çalışan söz dizimi)
  fs.writeFileSync(path.join(web, '_app/index.php'), `<?php
// Panel ve API ön denetleyicisi: kaynak kod web kökü dışındaki tbh-backend klasöründedir.
$eksik = array();
if (PHP_VERSION_ID < 80200) $eksik[] = 'PHP 8.2 ya da üstü';
foreach (array('pdo_mysql', 'mbstring', 'openssl', 'curl') as $u) if (!extension_loaded($u)) $eksik[] = $u;
if (!defined('PASSWORD_ARGON2ID')) $eksik[] = 'argon2id';
if ($eksik) { http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); exit('Sunucuda eksik: ' . implode(', ', $eksik) . '. Ayrıntı: OKU.txt'); }
$kok = getenv('TBH_APP_DIR');
require ($kok ? $kok : dirname(dirname(__DIR__)) . '/tbh-backend') . '/public/index.php';
`);
  const app = path.join(out, 'tbh-backend');
  for (const d of ['bin', 'cron', 'data', 'migrations', 'public', 'src', 'templates']) copy(path.join(root, 'backend', d), path.join(app, d));
  // Tarayıcıdaki kurulum boş veritabanına bu içeriği yükler (veritabanında içerik varsa dokunulmaz)
  const seedSrc = path.join(front, 'src/data/seed');
  fs.mkdirSync(path.join(app, 'data/seed'), { recursive: true });
  for (const f of fs.readdirSync(seedSrc).filter((f) => f.endsWith('.json'))) fs.copyFileSync(path.join(seedSrc, f), path.join(app, 'data/seed', f));
  fs.copyFileSync(path.join(root, 'backend/.env.example'), path.join(app, '.env.example'));
  // Apache 2.4 ve 2.2 uyumlu: klasör yanlışlıkla web köküne yüklense bile dışarıya kapalıdır
  fs.writeFileSync(path.join(app, '.htaccess'), '<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n');
}

if (setup) {
  const app = path.join(out, 'tbh-backend');
  const hex = (n) => crypto.randomBytes(n).toString('hex');
  let env = fs.readFileSync(path.join(app, '.env.example'), 'utf8');
  for (const [k, v] of Object.entries({ APP_ENV: 'production', APP_SALT: hex(32), APP_KEY: crypto.randomBytes(32).toString('base64'), EXPORT_TOKEN: hex(32), INDEXNOW_KEY: hex(16), SETUP_KEY: adminUser ? '' : hex(16), SHARED_ROOT: side ? '1' : '0', BEHIND_CLOUDFLARE: '0' })) {
    env = env.replace(new RegExp(`^${k}=.*$`, 'm'), `${k}=${v}`);
  }
  fs.writeFileSync(path.join(app, '.env'), env, { mode: 0o600 });
  // IndexNow anahtar dosyası: arama motorları bildirimi bu dosyayla doğrular
  const inKey = env.match(/^INDEXNOW_KEY=(\w+)/m)[1];
  fs.writeFileSync(path.join(web, `${inKey}.txt`), inKey);
  // Yazılabilir klasörler (yükleme, kilit, önbellek, cron izleri); yedekler web kökü dışında
  for (const d of ['storage/uploads', 'storage/cron', 'storage/cache']) fs.mkdirSync(path.join(app, d), { recursive: true });
  fs.mkdirSync(path.join(out, 'tbh-backups'), { recursive: true });
  if (fs.existsSync(path.join(root, 'backend/storage/uploads'))) copy(path.join(root, 'backend/storage/uploads'), path.join(app, 'storage/uploads'));
  // PHP-FPM / LSAPI bu dosyayı okur; yalnızca ilk kurulumda gelir (MultiPHP INI Editor ile yapılan değişiklikler ezilmesin)
  fs.writeFileSync(path.join(web, '.user.ini'), [
    '; The Bold Hotel — PHP ayarları (cPanel PHP-FPM / LSAPI). cPanel > MultiPHP INI Editor ile de değiştirilebilir.',
    'display_errors = Off', 'log_errors = On', 'memory_limit = 256M', 'max_execution_time = 60',
    'upload_max_filesize = 12M', 'post_max_size = 16M', 'max_file_uploads = 20',
    'date.timezone = Europe/Istanbul', 'default_charset = "UTF-8"',
    'session.use_strict_mode = 1', 'session.cookie_httponly = 1', 'session.use_only_cookies = 1', '',
  ].join('\n'));

  // Yerel veritabanı: tüm tabloların yapısı, kişisel ve günlük kayıtlar hariç veriler
  const skip = ['users', 'user_sessions', 'login_attempts', 'audit_log', 'leads', 'rate_limits', 'not_found_log', 'build_jobs', 'availability_log', 'route_log', 'sync_jobs', 'webhook_events', 'integrations', 'gsc_metrics', 'ari_inventory'];
  const dump = (extra) => execFileSync('docker', ['compose', 'exec', '-T', 'db', 'mysqldump', '-uroot', '-ptbh_dev_root', '--default-character-set=utf8mb4', '--single-transaction', '--set-gtid-purged=OFF', '--no-tablespaces', '--skip-comments', '--skip-triggers',
    // phpMyAdmin: DROP TABLE yok (canlı veritabanına yanlışlıkla ikinci kez aktarılırsa kayıtlar silinmez, hata verir);
    // satırlar 64 KB'a bölünür (küçük max_allowed_packet ve süre sınırı olan hostinglerde de içe aktarılır)
    '--skip-add-drop-table', '--net-buffer-length=65536', ...extra], { cwd: root, maxBuffer: 256e6, stdio: ['ignore', 'pipe', 'pipe'] });
  // cPanel sunucularının çoğu MariaDB'dir: MySQL 8'e özgü harmanlama ve DEFINER (SUPER yetkisi ister) temizlenir
  const portable = (sql) => sql
    .replace(/utf8mb4_0900_ai_ci/g, 'utf8mb4_unicode_ci')
    .replace(/\/\*!50013 DEFINER=[^*]*\*\/ ?/g, '')
    .replace(/ DEFINER=`[^`]*`@`[^`]*`/g, '')
    .replace(/\/\*!80016 DEFAULT ENCRYPTION='N' \*\/ ?/g, '');
  // İlk yönetici: parola yalnızca özet (argon2id) olarak yazılır; ilk girişte değiştirilmesi ve 2FA kurulumu zorunludur
  let adminSql = '';
  if (adminUser) {
    if (fromSeed) fail('ilk yönetici yalnızca veritabanı dökümüne yazılabilir; Docker panelini başlatın.');
    if (!/^[a-z0-9._@-]{3,190}$/.test(adminUser)) fail('TBH_ADMIN_USER geçersiz.');
    const hash = execFileSync('docker', ['compose', 'exec', '-T', '-e', 'TBH_ADMIN_USER', '-e', 'TBH_ADMIN_PASS', 'php', 'php', '-r',
      'require "src/bootstrap.php"; $p = (string)getenv("TBH_ADMIN_PASS"); if ($e = TBH\\Auth::validatePassword($p, (string)getenv("TBH_ADMIN_USER"))) { fwrite(STDERR, $e); exit(1); } echo password_hash($p, PASSWORD_ARGON2ID);'],
    { cwd: root, env: { ...process.env, TBH_ADMIN_USER: adminUser } }).toString().trim();
    if (!/^\$argon2id\$[\w$=,+/.-]+$/.test(hash)) fail('yönetici parolasının özeti üretilemedi.');
    adminSql = `\nINSERT INTO \`tbh_users\` (\`email\`, \`name\`, \`password_hash\`, \`must_change_password\`, \`role\`) VALUES ('${adminUser}', 'Yönetici', '${hash}', 1, 'admin');\n`;
  }
  if (!fromSeed) {
    try {
      fs.writeFileSync(path.join(out, 'veritabani.sql'), portable(
        // Yerel sayaçlar taşınmaz: canlıda ilk talep 1 numaradan başlar (veri aktarımı sayacı kendisi ilerletir)
        dump(['--no-data', 'theboldhotel']).toString('utf8').replace(/ AUTO_INCREMENT=\d+/g, '')
        + dump(['--no-create-info', ...skip.map((t) => `--ignore-table=theboldhotel.tbh_${t}`), 'theboldhotel']).toString('utf8')
        // Taşınmayan yerel kullanıcılara ve yerel APP_KEY ile şifrelenmiş anahtarlara bağlı alanlar boşaltılır
        + "\nUPDATE `tbh_page_translations` SET `updated_by` = NULL;\nUPDATE `tbh_channels` SET `webhook_secret_enc` = NULL, `breaker_state` = 'closed', `breaker_failures` = 0, `breaker_opened_at` = NULL, `last_ok_at` = NULL, `last_error` = NULL;\n" + adminSql,
      ));
    } catch (e) {
      fail(`veritabanı dökümü alınamadı (${String(e.stderr || e.message).slice(0, 200).trim()}).`);
    }
  }
}
if (side) yanYana(web, fs.readFileSync(path.join(root, 'ops/htaccess/root.htaccess.tpl'), 'utf8'), phpHandler);
const hasDump = fs.existsSync(path.join(out, 'veritabani.sql'));

// cPanel cron'u komut satırı PHP'sini kullanır; alan adının sürümüyle aynı olsun (EasyApache 4: /usr/local/bin/ea-php83)
const phpBin = /^ea-php\d+$/.test(phpHandler) ? `/usr/local/bin/${phpHandler}` : '/usr/local/bin/php';
const hidden = side ? 'tr, en, admin, api, _app, _astro, media, favicon klasörlerindeki .htaccess' : '.htaccess';
const steps = preview
  ? ['public_html klasörünün İÇİNDEKİLERİ deneme alan adının (ör. onizleme.theboldhotel.com) klasörüne yükleyin.', 'Önizleme statiktir: formlar ve panel çalışmaz.']
  : [
    ...(setup ? [
      `cPanel > Backup ile sunucunun tam yedeğini alın. ${side ? 'Mevcut site olduğu gibi kalır: hiçbir dosyasını taşımayın ya da silmeyin.' : 'public_html içinde eski siteden kalan dosyaları (index.php ve .htaccess dahil) ev dizininde açacağınız eski-site klasörüne taşıyın; .well-known klasörüne dokunmayın.'}`,
      `cPanel > MySQL Databases: yeni ve boş bir veritabanı ile kullanıcı açın (adlar hesap_ önekiyle başlar), kullanıcıya yalnızca bu veritabanında ALL PRIVILEGES verin. Parola en az 20 karakter olsun.${side ? ' Mevcut sitenin veritabanını KULLANMAYIN.' : ''}`,
      ...(hasDump ? ['cPanel > phpMyAdmin: soldan bu boş veritabanını seçin > İçe Aktar (Import) > bilgisayarınızdan veritabani.sql > karakter kümesi utf-8, biçim SQL > Git. Tablolar ve mevcut içeriğiniz gelir. Dosya yalnızca boş veritabanı içindir: dolu veritabanında "tablo zaten var" hatası verir ve kayıtlarınıza dokunmaz. Yarıda kalırsa tüm tabloları seçip Kaldır (Drop) deyin ve yeniden içe aktarın.'] : []),
    ] : []),
    `Dosyaları iki yoldan biriyle yükleyin.
   a) FTP: FTPS (şifreli bağlantı) ile ana cPanel hesabınızla bağlanın; açılan klasör ev dizinidir (içinde public_html görünür). Bu klasördeki public_html/, tbh-backend/${setup ? ' ve tbh-backups/' : ''} klasörlerini oraya sürükleyin (public_html mevcut klasörle birleşir${side ? '; paket mevcut sitenin hiçbir dosyasını içermez' : ''}). Aktarım türü "İkili/Binary" ya da "Otomatik", gizli dosyaları göster AÇIK olmalı: ${hidden}${setup ? ' ile tbh-backend/.env' : ''} dosyalarının gittiğini kontrol edin. OKU.txt${hasDump ? ' ve veritabani.sql' : ''} sunucuya yüklenmez.
   b) Zip (daha hızlı): zip dosyasını cPanel > Dosya Yöneticisi ile EV DİZİNİNE (~, public_html'in bir üstü) yükleyip orada "Extract" edin${setup ? '' : '; sunucudaki .env ve storage/ korunur'}. Sonra zip ve veritabani.sql dosyalarını sunucudan silin.`,
    ...(side ? [setup ? 'PHP sürümü: https://www.theboldhotel.com/api/health adresini açın. "Sunucuda eksik: PHP 8.2" yazarsa MultiPHP Manager\'a DOKUNMAYIN (mevcut siteyi etkiler); public_html/_app/.htaccess içindeki üç AddHandler satırının başındaki # işaretini silin. Bu yalnızca panelin sürümünü değiştirir.' : '']
      : setup || !phpHandler ? [`cPanel > MultiPHP Manager: dosyalar yüklendikten SONRA alan adı için PHP 8.3 (en az 8.2) seçip Apply deyin (seçili görünse de).${phpHandler ? '' : ' Bu paket sürüm satırı içermez; ayarı her yüklemeden sonra yineleyin ya da işleyiciyi (ör. ea-php83) .env.paket dosyasına PHP_HANDLER olarak yazın.'}`] : []).filter(Boolean),
    ...(setup ? [
      'Dosya Yöneticisi > tbh-backend/.env: DB_NAME, DB_USER, DB_PASS (önekli tam adlar), SMTP_PASS ve SECURITY_ALERT_TO alanlarını doldurun. APP_KEY değerini güvenli bir yere de kaydedin. Dosya iznini 600 yapın.',
      adminUser
        ? `HEMEN https://www.theboldhotel.com/admin/ adresine girin: kullanıcı adı ${adminUser}, parola size bildirilen varsayılan parola. Doğrulayıcı uygulamayı (Google Authenticator vb.) bağlayın ve istenen yeni parolayı belirleyin. Bunu ilk yapan kişi hesabın sahibi olur; bu yüzden ertelemeyin.`
        : `https://www.theboldhotel.com/admin/kurulum adresini açın, .env içindeki SETUP_KEY ile ${hasDump ? '' : 'tabloları ve başlangıç içeriğini kurup '}ilk yöneticiyi oluşturun. Sonra SETUP_KEY satırını boşaltın.`,
      `cPanel > Cron Jobs:  15 4 * * *  ${phpBin} $HOME/tbh-backend/cron/daily.php >> $HOME/tbh-backend/storage/cron.log 2>&1`,
      ...(side ? ['Kontrol: https://www.theboldhotel.com/ (mevcut site), /tr/, /en/ ve /admin/ açılmalı. Mevcut sitenin yönetimi /wp-admin/ adresindedir; /admin/ artık yeni paneldir. Yönlendirmeleri /tr/ ve /en/ adreslerine verin. Geri almak için public_html içinden yalnızca paketle gelen klasör ve dosyaları silin.'] : []),
    ] : [
      'Panele girin; veritabanı güncellemesi istenirse "Veritabanını güncelle" düğmesine basın.',
      'Kaldırılan sayfaların klasörlerini public_html/tr ve public_html/en içinden elle silin.',
    ]),
  ];
if (!preview && !side && !phpHandler) console.warn('\nUyarı: .env.paket içinde PHP_HANDLER (ör. ea-php83) yok; .htaccess cPanel PHP sürüm satırı içermiyor, sunucu varsayılan PHP sürümü kullanılır.');
fs.writeFileSync(path.join(out, 'OKU.txt'), `The Bold Hotel — yayın paketi ${name}\nİçerik kaynağı: ${panel}\nPHP işleyicisi: ${phpHandler || '(tanımsız: sunucu varsayılanı)'}\nAyrıntılı rehber: docs/cpanel-kurulum.md\n\n${steps.map((s, i) => `${i + 1}. ${s}`).join('\n')}\n`);

// 4) Paketi denetle: yanlışlıkla giren bir sır ya da betik yüklemeden önce yakalanır
const files = fs.readdirSync(out, { recursive: true, withFileTypes: true }).filter((f) => f.isFile()).map((f) => path.relative(out, path.join(f.parentPath, f.name)).replaceAll('\\', '/'));
const problems = files.filter((f) => f.startsWith('public_html/') && f !== 'public_html/_app/index.php' && /\.(php\d?|phtml|phar|cgi|sql|gz|zip|bak|map|log)$|\/\.env/i.test(f)).map((f) => `web kökünde olmamalı: ${f}`);
if (side) {
  // Kökteki siteyi ezebilecek hiçbir dosya pakette olamaz
  const top = fs.readdirSync(web).filter((f) => !OWN.includes(f) && !/^(site\.webmanifest|media-index\.json|llms(-full)?\.txt|sitemap-(index|pages|images)\.xml|[0-9a-f]{32}\.txt)$/.test(f));
  problems.push(...top.map((f) => `kökteki siteyle çakışabilir: public_html/${f}`));
}
for (const f of ['public_html/tr/index.html', 'public_html/en/index.html', ...(side ? ['public_html/tr/.htaccess', 'public_html/en/.htaccess', 'public_html/admin/.htaccess', 'public_html/api/.htaccess', 'public_html/_app/.htaccess', 'public_html/_app/404.html'] : ['public_html/index.html', 'public_html/404.html', 'public_html/.htaccess']), ...(preview ? [] : ['public_html/_app/index.php', 'tbh-backend/src/bootstrap.php', 'tbh-backend/.htaccess'])]) if (!files.includes(f)) problems.push(`eksik: ${f}`);
if (!setup && files.includes('tbh-backend/.env')) problems.push('güncelleme paketinde .env olmamalı (sunucudakini ezer)');
for (const f of files.filter((f) => /^(public_html\/(?!_astro|media).*\.(html|txt|json|xml)|public_html\/\.htaccess|veritabani\.sql|tbh-backend\/\.env)$/.test(f))) {
  const text = fs.readFileSync(path.join(out, f), 'utf8');
  const hashes = (text.match(/\$argon2id\$/g) || []).length;
  if (/localhost:\d|tbh_dev_|dev-export-token/.test(text) || hashes !== (adminUser && f === 'veritabani.sql' ? 1 : 0)) problems.push(`yerel geliştirme değeri ya da parola özeti içeriyor: ${f}`);
}
if (problems.length) fail(`paket denetimi geçmedi:\n  - ${problems.slice(0, 20).join('\n  - ')}`);
console.log(`Paket denetimi: ${files.length} dosya, sorun yok`);

// 5) Sıkıştır (cPanel Dosya Yöneticisi'nde tek dosya yükleyip açmak FTP'den hızlıdır)
const zip = `${out}.zip`;
fs.rmSync(zip, { force: true });
// Girdiler "./" öneki olmadan, doğrudan public_html/ ve tbh-backend/ olarak yazılır (cPanel Extract ev dizinine açar)
const entries = fs.readdirSync(out);
if (process.platform === 'win32') run(path.join(process.env.SystemRoot, 'System32/tar.exe'), ['-a', '-cf', zip, '-C', out, ...entries]);
else run('zip', ['-qr', zip, ...entries], { cwd: out });
// 6) release/ klasöründe yalnızca bu paket kalsın: yanlışlıkla eski paket yüklenmesin
try {
  const { silinen, korunan } = eskiPaketleriSil(path.join(root, 'release'), name);
  if (silinen.length) console.log(`Eski paketler silindi: ${silinen.join(', ')}`);
  if (korunan.length) console.warn(`Uyarı: .env dosyasına parola yazılmış eski paket korundu, gerekmiyorsa elle silin: ${korunan.join(', ')}`);
} catch (e) {
  console.warn(`Uyarı: eski paketler silinemedi (${e.message}); release klasörünü elle kontrol edin.`);
}
console.log(`\nPaket hazır:\n  klasör: release/${name}\n  zip:    release/${name}.zip\n  adımlar: release/${name}/OKU.txt`);
