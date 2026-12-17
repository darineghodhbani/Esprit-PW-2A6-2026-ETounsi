<?php
// Copiez ce fichier vers config.local.php et adaptez les valeurs à votre MySQL.
// config.local.php est ignoré par Git.
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'etounsi_validation',
    'user' => 'root',
    'password' => '',
    'app_env' => 'development',
    'recaptcha_site_key' => '',
    'recaptcha_secret_key' => '',
    // Assistant Aslema : vide = désactivé. Générez la valeur avec : php -r "echo bin2hex(random_bytes(32));"
    'aslema_secret' => '',
];
