<?php
require_once __DIR__ . '/../core/google_config.php';
header('Location: ' . $client->createAuthUrl());
exit;
