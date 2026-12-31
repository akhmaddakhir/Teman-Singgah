<?php
require_once __DIR__ . '/../vendor/autoload.php';

function create_google_client(): Google_Client
{
    $client = new Google_Client();
    $client->setClientId(getenv('GOOGLE_CLIENT_ID') ?: '1054682497849-9d6o6r8967b2s67rfqjmgk3ldurhpda4.apps.googleusercontent.com');
    $client->setClientSecret(getenv('GOOGLE_CLIENT_SECRET') ?: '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');
    $client->setRedirectUri('http://localhost/teman_singgah/auth/google_callback.php');
    $client->addScope('email');
    $client->addScope('profile');
    $client->setAccessType('online');
    $client->setPrompt('select_account');

    return $client;
}

$client = create_google_client();
