<?php
return new PDO(
    'mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';dbname=filmiarhiiv;charset=utf8mb4',
    'app',
    getenv('DB_PASSWORD'),
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
