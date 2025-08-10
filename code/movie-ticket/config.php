<?php
$apphost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
$base_url = $protocol . '://' . $apphost;
$generalConfigs = require "general.config.php";
return array_merge([
    'database' => [
        'name' => getenv('DB_NAME') ?: 'cinema',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'host' => getenv('DB_HOST') ?: 'localhost:3306',
    ],
    'momo' => [
        "partner-code" => "MOMOBKUN20180529",
        "access-key" => "klm05TvNBzhg7h7j",
        "secret-key" => "at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa",
        "callback-url" => $base_url . "/pay/callback/momo",
        "ipn-url" => $base_url . "/pay/callback/momo/ipn"
    ],
    "zalopay" => [
        "app_id" => "2553",
        "key1" => "PcY4iZIKFCIdgZvA6ueMcMHHUbRLYjPL",
        "key2" => "kLtgPl8HHhfvMuDHPwKfgfsY4Ydm9eIz",
        "app_user" => "demo",
        "return_url" => $base_url . "/pay/callback/zalopay",
        "ipn_url" => $base_url . "/pay/callback/zalopay/ipn"
    ],
    "env" => "dev",
], $generalConfigs);