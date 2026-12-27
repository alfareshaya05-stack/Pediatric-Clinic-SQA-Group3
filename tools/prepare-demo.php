<?php
declare(strict_types=1);

// Make independent demo credentials outside the checkout. Never log values.
if (PHP_SAPI !== 'cli' || $argc !== 2) {
    exit(1);
}
$base = realpath(dirname($argv[1]));
$root = realpath(dirname(__DIR__));
$name = basename($argv[1]);
if (!$base || !$root || !preg_match('/^[A-Za-z0-9_-]+$/D', $name)
    || str_starts_with(strtolower($base . DIRECTORY_SEPARATOR), strtolower($root . DIRECTORY_SEPARATOR))
    || preg_match('/[\r\n$#]/', $base)) {
    exit(2);
}
$dir = $base . DIRECTORY_SEPARATOR . $name;
umask(0077);
if (!@mkdir($dir, 0700)) {
    exit(3);
}
function savePrivate(string $path, string $data): void {
    $fp = fopen($path, 'xb');
    if (!$fp || fwrite($fp, $data) !== strlen($data)) {
        exit(4);
    }
    fclose($fp);
}

$login = [];
$sql = "USE pediatric_clinic;\n";
$accounts = [
    'parents' => ['guardian1', 'guardian2'],
    'admins' => ['administrator', 'reception'],
    'doctors' => array_map(fn ($i) => "clinician$i", range(1, 6)),
];
foreach ($accounts as $table => $users) {
    foreach ($users as $id) {
        $email = $id . '@example.invalid';
        $password = bin2hex(random_bytes(18));
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        if (!password_verify($password, $hash)) {
            exit(5);
        }
        $login[$email] = $password;
        $sql .= "UPDATE $table SET password = '$hash' WHERE email = '$email' AND password = '!';\n";
    }
}
$env = '';
foreach (['MYSQL_PASSWORD', 'MYSQL_ROOT_PASSWORD', 'POSTGRES_PASSWORD'] as $name) {
    $env .= $name . '=' . bin2hex(random_bytes(24)) . "\n";
}
$env .= 'CLINIC_DEMO_SQL="' . str_replace('\\', '/', $dir) . "/20-demo.sql\"\n";
savePrivate($dir . '/demo-access.json', json_encode($login, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
savePrivate($dir . '/20-demo.sql', $sql);
savePrivate($dir . '/demo.env', $env);
echo "Created private training data. No values printed.\n";
