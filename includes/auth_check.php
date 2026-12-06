<?php

if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function require_role(array $allowed_roles) : void {
    if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles, true)) {
        //here i wanna build a custom access denied page
        http_response_code(403);
        exit('Access denied');
    }
}