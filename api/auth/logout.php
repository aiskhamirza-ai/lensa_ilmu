<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';

setCorsHeaders();
requireMethod('POST');
startSession();

$_SESSION = [];
session_destroy();

ok(null, 'Logout berhasil.');