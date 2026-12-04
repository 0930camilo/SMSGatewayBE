<?php

include_once __DIR__ . "/config.php";

/** Open a MySQL/TiDB connection, enabling verified TLS when a CA is configured. */
function db_connect_to($serverName, $username, $password, $databaseName, $port, $caPath)
{
    mysqli_report(MYSQLI_REPORT_OFF);

    if ($caPath === "") {
        $conn = mysqli_connect($serverName, $username, $password, $databaseName, $port);
    } else {
        if (!is_file($caPath) || !is_readable($caPath)) {
            error_log("Database CA certificate is missing or unreadable: " . $caPath);
            return false;
        }

        $conn = mysqli_init();
        if ($conn === false) {
            return false;
        }

        if (!@mysqli_ssl_set($conn, null, null, $caPath, null, null)) {
            error_log("Could not configure the database CA certificate.");
            return false;
        }

        $connected = @mysqli_real_connect(
            $conn,
            $serverName,
            $username,
            $password,
            $databaseName,
            $port,
            null,
            MYSQLI_CLIENT_SSL
        );

        if (!$connected) {
            error_log("Secure database connection failed: " . mysqli_connect_error());
            return false;
        }
    }

    if ($conn && !mysqli_set_charset($conn, "utf8mb4")) {
        error_log("Could not set database connection character set: " . mysqli_error($conn));
        mysqli_close($conn);
        return false;
    }

    return $conn;
}

function db_connect()
{
    return db_connect_to(
        DB_SERVER_NAME,
        DB_USERNAME,
        DB_PASSWORD,
        DB_NAME,
        DB_PORT,
        DB_SSL_CA
    );
}

function db_connect_sms_admin()
{
    if (SMS_ADMIN_DB_SERVER_NAME === ""
        || SMS_ADMIN_DB_NAME === ""
        || SMS_ADMIN_DB_USERNAME === ""
        || SMS_ADMIN_DB_PASSWORD === "") {
        error_log("SMS administrator database connection settings are incomplete.");
        return false;
    }

    return db_connect_to(
        SMS_ADMIN_DB_SERVER_NAME,
        SMS_ADMIN_DB_USERNAME,
        SMS_ADMIN_DB_PASSWORD,
        SMS_ADMIN_DB_NAME,
        SMS_ADMIN_DB_PORT,
        SMS_ADMIN_DB_SSL_CA
    );
}

?>
