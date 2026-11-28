<?php
// Kullanım: php bin/create-user.php <email> <ad> <rol> [çevirmen-dili]
// Parola terminalden gizli sorulur; ilk girişte TOTP kurulumu zorunludur.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

[$_, $email, $name, $role] = array_pad($argv, 4, null);
$roles = array_keys(TBH\Auth::ROLES);
if (!$email || !$name || !in_array($role, $roles, true)) { fwrite(STDERR, "Kullanım: php bin/create-user.php <email> <ad> <" . implode('|', $roles) . "> [dil]\n"); exit(1); }
$pass = getenv('TBH_NEW_PASSWORD');
if (!$pass) {
    fwrite(STDOUT, 'Parola (en az 12 karakter): ');
    if (PHP_OS_FAMILY !== 'Windows') system('stty -echo');
    $pass = trim((string)fgets(STDIN));
    if (PHP_OS_FAMILY !== 'Windows') system('stty echo');
    fwrite(STDOUT, "\n");
}
if (mb_strlen($pass) < 12) { fwrite(STDERR, "Parola en az 12 karakter olmalı.\n"); exit(1); }
q('INSERT INTO tbh_users (email, name, password_hash, role, translator_lang) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), role = VALUES(role), totp_secret = NULL',
    [mb_strtolower($email), $name, password_hash($pass, PASSWORD_ARGON2ID), $role, $argv[4] ?? null]);
echo "Kullanıcı hazır: $email ($role). İlk girişte 2FA kurulumu istenecek.\n";
