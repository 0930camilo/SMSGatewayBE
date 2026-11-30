<?php

include_once __DIR__ . "/config.php";

/** Open a MySQL/TiDB connection, enabling verified TLS when a CA is configured. */
function db_connect()
{
    mysqli_report(MYSQLI_REPORT_OFF);

    if (DB_SSL_CA === "") {
        $conn = mysqli_connect(DB_SERVER_NAME, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
    } else {
        if (!is_file(DB_SSL_CA) || !is_readable(DB_SSL_CA)) {
            error_log("Database CA certificate is missing or unreadable: " . DB_SSL_CA);
            return false;
        }

        $conn = mysqli_init();
        if ($conn === false) {
            return false;
        }

        if (!@mysqli_ssl_set($conn, null, null, DB_SSL_CA, null, null)) {
            error_log("Could not configure the database CA certificate.");
            return false;
        }

        $connected = @mysqli_real_connect(
            $conn,
            DB_SERVER_NAME,
            DB_USERNAME,
            DB_PASSWORD,
            DB_NAME,
            DB_PORT,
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

?>
