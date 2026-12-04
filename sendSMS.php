<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/headers.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/fcmfunctions.php";
require_once __DIR__ . "/authfunctions.php";

function send_sms_response($statusCode, $body)
{
    http_response_code($statusCode);
    echo json_encode($body);
    exit();
}

validateRequest(REQ_CUSTOMER_USERNAME, REQ_CUSTOMER_PASSWORD);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Allow: POST");
    send_sms_response(405, array("status" => "error", "message" => "Método no permitido."));
}

$phone = isset($_POST['PHONE']) && is_string($_POST['PHONE']) ? trim($_POST['PHONE']) : "";
$message = isset($_POST['MESSAGE']) && is_string($_POST['MESSAGE']) ? $_POST['MESSAGE'] : "";
$adminId = isset($_POST['ADMIN_ID']) && is_string($_POST['ADMIN_ID']) ? trim($_POST['ADMIN_ID']) : "";
$smsCode = isset($_POST['SMS_CODE']) && is_string($_POST['SMS_CODE'])
    ? strtoupper(trim($_POST['SMS_CODE']))
    : "";
$requestedSmsNumber = isset($_POST['SMS_NUMBER']) && is_string($_POST['SMS_NUMBER'])
    ? trim($_POST['SMS_NUMBER'])
    : "";
$requestedFcmToken = isset($_POST['FCM_TOKEN']) && is_string($_POST['FCM_TOKEN'])
    ? trim($_POST['FCM_TOKEN'])
    : "";

if ($phone === "" || trim($message) === "") {
    send_sms_response(400, array(
        "status" => "error",
        "message" => "PHONE y MESSAGE son obligatorios."
    ));
}

if ($adminId !== "" && !preg_match('/\A[0-9]+\z/', $adminId)) {
    send_sms_response(400, array("status" => "error", "message" => "ADMIN_ID no es válido."));
}

if ($smsCode !== "" && strlen($smsCode) > 12) {
    send_sms_response(400, array("status" => "error", "message" => "SMS_CODE no es válido."));
}

if ($smsCode === "" && $adminId === "") {
    send_sms_response(400, array(
        "status" => "error",
        "message" => "Debe proporcionar SMS_CODE o ADMIN_ID."
    ));
}

$conn = db_connect();
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    send_sms_response(503, array(
        "status" => "error",
        "message" => "No fue posible conectar con la base de datos."
    ));
}

$device = null;
if ($smsCode !== "") {
    $stmt = $conn->prepare(
        "SELECT fcm_token, administrador_id, sms_code, phone_number
         FROM fcm_tokens
         WHERE sms_code = ? AND active = 1
         LIMIT 1"
    );
    if (!$stmt) {
        error_log("Could not prepare SMS-code device lookup: " . $conn->error);
        $conn->close();
        send_sms_response(500, array("status" => "error", "message" => "Error al buscar el dispositivo."));
    }

    $stmt->bind_param("s", $smsCode);
    if (!$stmt->execute()) {
        error_log("Could not execute SMS-code device lookup: " . $stmt->error);
        $stmt->close();
        $conn->close();
        send_sms_response(500, array("status" => "error", "message" => "Error al buscar el dispositivo."));
    }

    $result = $stmt->get_result();
    $device = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($device && $adminId !== "" && (string) $device['administrador_id'] !== $adminId) {
        $conn->close();
        send_sms_response(403, array(
            "status" => "error",
            "message" => "SMS_CODE no pertenece al ADMIN_ID indicado."
        ));
    }
}

if (!$device && $adminId !== "" && $smsCode === "") {
    $stmt = $conn->prepare(
        "SELECT fcm_token, administrador_id, sms_code, phone_number
         FROM fcm_tokens
         WHERE administrador_id = ? AND active = 1
         LIMIT 1"
    );
    if (!$stmt) {
        error_log("Could not prepare administrator device lookup: " . $conn->error);
        $conn->close();
        send_sms_response(500, array("status" => "error", "message" => "Error al buscar el dispositivo."));
    }

    $stmt->bind_param("s", $adminId);
    if (!$stmt->execute()) {
        error_log("Could not execute administrator device lookup: " . $stmt->error);
        $stmt->close();
        $conn->close();
        send_sms_response(500, array("status" => "error", "message" => "Error al buscar el dispositivo."));
    }

    $result = $stmt->get_result();
    $device = $result ? $result->fetch_assoc() : null;
    $stmt->close();
}

if (!$device) {
    $conn->close();
    send_sms_response(404, array(
        "status" => "error",
        "message" => "No hay un dispositivo vinculado a este administrador."
    ));
}

if ($requestedFcmToken !== "" && !hash_equals((string) $device['fcm_token'], $requestedFcmToken)) {
    $conn->close();
    send_sms_response(403, array(
        "status" => "error",
        "message" => "FCM_TOKEN no corresponde al dispositivo vinculado."
    ));
}

$outgoingNumber = trim((string) $device['phone_number']);
if ($outgoingNumber === "") {
    $conn->close();
    send_sms_response(400, array(
        "status" => "error",
        "message" => "No hay un número de salida configurado para este dispositivo."
    ));
}

if ($requestedSmsNumber !== "" && $requestedSmsNumber !== $outgoingNumber) {
    $conn->close();
    send_sms_response(403, array(
        "status" => "error",
        "message" => "SMS_NUMBER no corresponde al número asignado a este administrador."
    ));
}

$conn->close();

$sent = send_fcm_notification(
    $device['fcm_token'],
    $phone,
    $message,
    $outgoingNumber
);

if (!$sent) {
    send_sms_response(503, array("status" => "error", "message" => "Error al enviar la notificación."));
}

send_sms_response(200, array(
    "status" => "success",
    "data" => array(
        "token" => $device['fcm_token'],
        "administrador_id" => $device['administrador_id'],
        "sms_code" => $device['sms_code'],
        "telefono_salida" => $outgoingNumber
    )
));

?>
