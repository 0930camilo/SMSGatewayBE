<?php

// Supply these values as environment variables in Vercel. The defaults are
// intended only for a local MySQL development setup.
define("DB_SERVER_NAME", getenv("DB_SERVER_NAME") ?: "localhost");
define("DB_NAME", getenv("DB_NAME") ?: "db_proysmsgateway");
define("DB_USERNAME", getenv("DB_USERNAME") ?: "root");
define("DB_PASSWORD", getenv("DB_PASSWORD") !== false ? getenv("DB_PASSWORD") : "");
define("DB_PORT", (int)(getenv("DB_PORT") ?: 3306));

$defaultCaPath = PHP_OS_FAMILY === "Windows"
    ? __DIR__ . DIRECTORY_SEPARATOR . "isrgrootx1.pem"
    : "/etc/ssl/certs/ca-certificates.crt";
define("DB_SSL_CA", getenv("DB_SSL_CA") ?: $defaultCaPath);

define("SMS_ADMIN_DB_SERVER_NAME", getenv("SMS_ADMIN_DB_SERVER_NAME") ?: "");
define("SMS_ADMIN_DB_NAME", getenv("SMS_ADMIN_DB_NAME") ?: "");
define("SMS_ADMIN_DB_USERNAME", getenv("SMS_ADMIN_DB_USERNAME") ?: "");
define(
    "SMS_ADMIN_DB_PASSWORD",
    getenv("SMS_ADMIN_DB_PASSWORD") !== false ? getenv("SMS_ADMIN_DB_PASSWORD") : ""
);
define("SMS_ADMIN_DB_PORT", (int)(getenv("SMS_ADMIN_DB_PORT") ?: 4000));
define("SMS_ADMIN_DB_SSL_CA", getenv("SMS_ADMIN_DB_SSL_CA") ?: DB_SSL_CA);

define("REQ_APP_USERNAME", getenv("REQ_APP_USERNAME") ?: "");
define("REQ_APP_PASSWORD", getenv("REQ_APP_PASSWORD") ?: "");
define("REQ_CUSTOMER_USERNAME", getenv("REQ_CUSTOMER_USERNAME") ?: "");
define("REQ_CUSTOMER_PASSWORD", getenv("REQ_CUSTOMER_PASSWORD") ?: "");
define("CORS_ALLOWED_ORIGIN", getenv("CORS_ALLOWED_ORIGIN") ?: "*");

define("FIREBASE_SERVICE_ACCOUNT_JSON", getenv("FIREBASE_SERVICE_ACCOUNT_JSON") ?: "");

// Local development fallback only. The service-account JSON is excluded from
// the Docker image; configure FIREBASE_SERVICE_ACCOUNT_JSON in Vercel.
define(
    "FIREBASE_SERVICE_ACCOUNT_PATH",
    getenv("FIREBASE_SERVICE_ACCOUNT_PATH")
        ?: __DIR__ . DIRECTORY_SEPARATOR . "electomap-6700e-firebase-adminsdk-fbsvc-5e5fd7356e.json"
);

?>
