<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/headers.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/authfunctions.php";

validateRequest(REQ_APP_USERNAME, REQ_APP_PASSWORD);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar TOKEN e ID de forma segura
    $token = isset($_POST['TOKEN']) ? trim($_POST['TOKEN']) : null;
    $id = (isset($_POST['ID']) && !empty($_POST['ID'])) ? intval($_POST['ID']) : null;

    if (empty($token)) {
        http_response_code(400);
        echo json_encode(array("status" => "error", "message" => "Token requerido"));
        exit();
    }

    $conn = db_connect();

    if (!$conn) {
        http_response_code(500);
        error_log("Database connection failed: " . mysqli_connect_error());
        echo json_encode(array("status" => "error", "message" => "No fue posible conectar con la base de datos."));
        exit();
    }

    if ($id !== null && $id > 0) {
        // Actualización de token existente
        $sql = "INSERT INTO fcm_tokens (ID, TOKEN, ACTIVO) VALUES (?, ?, 'S') 
                ON DUPLICATE KEY UPDATE TOKEN=?, ACTIVO='S'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iss", $id, $token, $token);
        $id_returned = $id;
    } else {
        // Nuevo registro (primera vez desde la app)
        $sql = "INSERT INTO fcm_tokens (TOKEN, ACTIVO) VALUES (?, 'S') 
                ON DUPLICATE KEY UPDATE TOKEN=?, ACTIVO='S'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $token, $token);
    }

    if (mysqli_stmt_execute($stmt)) {
        if ($id === null || $id == 0) {
            $id_returned = mysqli_insert_id($conn);
        }
        
        http_response_code(200);
        echo json_encode(array(
            "status" => "success",
            "ID" => intval($id_returned)
        ));
    } else {
        http_response_code(500);
        echo json_encode(array(
            "status" => "error",
            "message" => mysqli_error($conn)
        ));
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>
