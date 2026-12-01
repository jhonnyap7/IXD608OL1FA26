<?php

require_once __DIR__ . '/../../php/auth.php';

sopheaStartSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$token = (string) ($_POST['csrf_token'] ?? '');

if (!sopheaVerifyCsrf($token)) {
    http_response_code(403);
    exit('Invalid request.');
}

sopheaLogout();

header('Location: login.php');
exit;