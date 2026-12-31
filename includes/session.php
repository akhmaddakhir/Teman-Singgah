<?php
if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        $fallback = (is_dir('C:/xampp/tmp') && is_writable('C:/xampp/tmp'))
            ? 'C:/xampp/tmp'
            : sys_get_temp_dir();
        session_save_path($fallback);
    }
    session_start();
}
