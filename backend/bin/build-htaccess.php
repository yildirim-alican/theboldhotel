<?php
// CI derlemesinde çalışır: DB'deki yönlendirmeleri .htaccess kurallarına çevirir.
// Kullanım: php bin/build-htaccess.php > ../ops/htaccess/redirects.generated.conf
// (CI'da DB yerine /api/export?what=redirects çıktısı kullanılır: ops/deploy/render-htaccess.mjs)
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
echo TBH\Redirects::htaccess();
