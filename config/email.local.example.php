<?php

return [
    // Gmail: gunakan App Password, bukan password login biasa.
    // Buat di Google Account > Security > 2-Step Verification > App passwords.
    'TS_SMTP_HOST' => 'smtp.gmail.com',
    'TS_SMTP_PORT' => '465',
    'TS_SMTP_SECURE' => 'ssl',
    'TS_SMTP_USER' => 'emailkamu@gmail.com',
    'TS_SMTP_PASS' => 'app_password_16_karakter',
    'TS_MAIL_FROM' => 'emailkamu@gmail.com',
    'TS_MAIL_FROM_NAME' => 'Teman Singgah',
];
