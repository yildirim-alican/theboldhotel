<?php
// Kullanım: php bin/create-user.php <email> <ad> <rol> [çevirmen-dili]
// Parola terminalden gizli sorulur; ilk girişte TOTP kurulumu zorunludur.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

[$_, $email, $name, $role] = array_pad($argv, 4, null);
$roles = array_keys(TBH\Auth::roles());
if (!$email || !$name || !in_array($role, $roles, true)) { fwrite(STDERR, "Kullanım: php bin/create-user.php <email> <ad> <" . implode('|', $roles) . "> [dil]\n"); exit(1); }
$pass = getenv('TBH_NEW_PASSWORD');
if (!$pass) {
    fwrite(STDOUT, 'Parola (en az 12 karakter): ');
    if (PHP_OS_FAMILY !== 'Windows') system('stty -echo');
    $pass = trim((string)fgets(STDIN));
    if (PHP_OS_FAMILY !== 'Windows') system('stty echo');
    fwrite(STDOUT, "\n");
}
if ($err = TBH\Auth::validatePassword($pass, $email)) { fwrite(STDERR, $err . "\n"); exit(1); }
q('INSERT INTO tbh_users (email, name, password_hash, password_changed_at, role, translator_lang) VALUES (?,?,?,NOW(),?,?) ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), password_changed_at = NOW(), must_change_password = 0, role = VALUES(role), totp_secret = NULL',
    [mb_strtolower($email), $name, password_hash($pass, PASSWORD_ARGON2ID), $role, $argv[4] ?? null]);
echo "Kullanıcı hazır: $email ($role). İlk girişte 2FA kurulumu istenecek.\n";
