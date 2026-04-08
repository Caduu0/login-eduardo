<?php
require_once 'bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['token' => csrf_token()]);
