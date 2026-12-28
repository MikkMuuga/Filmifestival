<?php
$db = require __DIR__ . '/db.php';
$db->exec("CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20) NOT NULL DEFAULT 'admin'
) DEFAULT CHARSET = utf8mb4");

echo 'E-post: ';
$email = strtolower(trim((string) fgets(STDIN)));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("See ei ole e-posti aadress.\n");
}

echo 'Parool (vähemalt 12 märki, kirjutamist ei näidata): ';
if (stream_isatty(STDIN)) {
    shell_exec('stty -echo');
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (stream_isatty(STDIN)) {
    shell_exec('stty echo');
}
echo "\n";
if (mb_strlen($password) < 12) {
    exit("Parool on liiga lühike.\n");
}

$db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)
              ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)')
   ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Valmis. Logi sisse: http://localhost:8080/login.php\n";
