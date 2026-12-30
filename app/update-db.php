<?php
$db = require __DIR__ . '/db.php';
$db->exec('ALTER TABLE films
    ADD COLUMN IF NOT EXISTS contact_name  VARCHAR(255),
    ADD COLUMN IF NOT EXISTS contact_email VARCHAR(255),
    ADD COLUMN IF NOT EXISTS source_link   VARCHAR(500),
    ADD COLUMN IF NOT EXISTS token_hash    CHAR(64) UNIQUE');
echo "Andmebaas on uuendatud.\n";
