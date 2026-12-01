<?php
// Test yardımcısı: tek bağlantı kabul eden sahte SMTP sunucusu. Kullanım: php fake_smtp.php <port> <kayıt-dosyası>
declare(strict_types=1);
[$_, $port, $out] = $argv;
$srv = stream_socket_server("tcp://127.0.0.1:$port", $errno, $errstr);
if (!$srv) exit(1);
file_put_contents($out . '.ready', '1');
$c = stream_socket_accept($srv, 15);
if (!$c) exit(1);
$log = '';
$w = function (string $s) use ($c, &$log) { fwrite($c, $s . "\r\n"); $log .= "S: $s\n"; };
$w('220 fake ESMTP');
$data = false;
while (($line = fgets($c)) !== false) {
    $line = rtrim($line, "\r\n");
    $log .= "C: $line\n";
    if ($data) { if ($line === '.') { $data = false; $w('250 2.0.0 queued'); } continue; }
    $cmd = strtoupper(substr($line, 0, 4));
    if ($cmd === 'EHLO') { fwrite($c, "250-fake\r\n250 AUTH LOGIN\r\n"); }
    elseif ($line === 'AUTH LOGIN') $w('334 VXNlcm5hbWU6');
    elseif ($cmd === 'DATA') { $data = true; $w('354 go'); }
    elseif ($cmd === 'QUIT') { $w('221 bye'); break; }
    elseif (preg_match('/^[A-Za-z0-9+\/=]+$/', $line) && !str_contains($log, "235")) { $w(str_contains($log, 'S: 334 UGFzc3dvcmQ6') ? '235 ok' : '334 UGFzc3dvcmQ6'); }
    else $w('250 ok');
}
file_put_contents($out, $log);
