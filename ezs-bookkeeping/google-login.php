<?php
// google-login.php
session_start();
require_once __DIR__ . '/vendor/autoload.php';

$client = new Google_Client();
$client->setClientId('124776346833-06sbv0sdcen63i6grhbvbavf1939evug.apps.googleusercontent.com');
$client->setClientSecret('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');
$client->setRedirectUri('https://ezsbookkeeping.unaux.com/google-callback.php');
$client->addScope('email');
$client->addScope('profile');

$login_url = $client->createAuthUrl();
header('Location: ' . filter_var($login_url, FILTER_SANITIZE_URL));
exit;
