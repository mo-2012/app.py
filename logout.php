<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['supabase_access_token'])) {
    $ch = curl_init(rtrim(SUPABASE_URL, '/') . '/auth/v1/logout');
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => [
            'apikey: ' . SUPABASE_ANON_KEY,
            'Authorization: Bearer ' . $_SESSION['supabase_access_token'],
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

$_SESSION = [];
session_destroy();
header('Location: ' . SITE_URL . '/login.php');
exit;
