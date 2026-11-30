<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/headers.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/fcmfunctions.php";
require_once __DIR__ . "/authfunctions.php";

validateRequest(REQ_CUSTOMER_USERNAME, REQ_CUSTOMER_PASSWORD);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['PHONE'];
    $message = $_POST['MESSAGE'];


    if (!empty($phone) && !empty($message)) {
        
        $conn = db_connect();
        
        if (!$conn) {
            http_response_code(503);
            error_log("Database connection failed: " . mysqli_connect_error());
            echo json_encode(array("status" => "error", "message" => "No fue posible conectar con la base de datos."));
            exit();
        }

        $sql = "SELECT TOKEN FROM fcm_tokens WHERE ACTIVO='S' LIMIT 1";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $token = $row['TOKEN'];
        } else {
            http_response_code(503);
            echo json_encode(array("status" => "error", "message" => "No hay celular de envio disponible."));
            exit();
        }

        $conn->close();


        if ($token !== NULL) {
            $result = send_fcm_notification($token, $phone, $message);
            
            // Retornamos un JSON con el resultado
            if ($result) {
                http_response_code(200);
                echo json_encode(array("status" => "success", "message" => "Notificación enviada con éxito."));
            } else {
                http_response_code(503);
                echo json_encode(array("status" => "error", "message" => "Error al enviar la notificación."));
            }
        }
    } else {
        http_response_code(400);
        echo json_encode(array("status" => "error","message" => "Parámetros requeridos faltantes."));
    }
 
}
?>
