<?php
/**
 * Sample config — installer copies this to config.php
 * Do not edit config.php by hand after install unless needed.
 */
return [
    'installed'   => false,
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => '8889',
        'name'     => 'areeba',
        'user'     => 'root',
        'pass'     => 'root',
        'charset'  => 'utf8mb4',
        'prefix'   => 'af_',
    ],
    'app' => [
        'url'      => 'http://localhost:8888/areeba',
        'name'     => 'Areeba Fashion',
        'timezone' => 'Asia/Kolkata',
        'currency' => 'INR',
        'currency_symbol' => '₹',
        'theme'    => 'luxury',
        'debug'    => true,
    ],
    'security' => [
        'auth_key' => 'CHANGE_ME_TO_RANDOM_STRING',
    ],
];
