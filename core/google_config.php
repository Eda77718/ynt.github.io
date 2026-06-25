<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

// Google API Bilgileri
$clientID = '1013072424228-n3epi85fgoe5scgaq3ddt5tl5pfmfeif.apps.googleusercontent.com';
$clientSecret = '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';
$redirectUri = (env('APP_URL', 'http://127.0.0.1/yntech')) . '/actions/google_login.php';

// Google Client Nesnesi Oluşturma
$client = new Google\Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope("email");
$client->addScope("profile");
