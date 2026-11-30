<?php

// TiDB Cloud connection settings for local development.
define("DB_SERVER_NAME", "gateway01.ap-northeast-1.prod.aws.tidbcloud.com");
define("DB_NAME", "db_proysmsgateway");
define("DB_USERNAME", "4LBuGGKngonpkN9.root");
define("DB_PASSWORD", "gzggoB5E0x41fLQd");
define("DB_PORT", 4000);

//#define("DB_SERVER_NAME", "localhost");
//define("DB_NAME", "db_proysmsgateway");
//define("DB_USERNAME", "root");
//define("DB_PASSWORD", "Allweneedislo.12");

// Download the ISRG Root X1 CA certificate and save it beside this file, or
// set DB_SSL_CA in the PHP server environment to its full path.
define("DB_SSL_CA", getenv("DB_SSL_CA") ?: __DIR__ . DIRECTORY_SEPARATOR . "isrgrootx1.pem");

define("REQ_APP_USERNAME", "usuario");
define("REQ_APP_PASSWORD", "password");

define("REQ_CUSTOMER_USERNAME", "usuario");
define("REQ_CUSTOMER_PASSWORD", "password");

$firebaseServiceAccountPath = getenv("FIREBASE_SERVICE_ACCOUNT_PATH");
if ($firebaseServiceAccountPath === false || $firebaseServiceAccountPath === "") {
    $firebaseServiceAccountPath = __DIR__ . DIRECTORY_SEPARATOR . "electomap-6700e-firebase-adminsdk-fbsvc-5e5fd7356e.json";
}
define("FIREBASE_SERVICE_ACCOUNT_PATH", $firebaseServiceAccountPath);

?>
