<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/headers.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/authfunctions.php";

function register_response($statusCode, $body, $conn = null)
{
    if ($conn instanceof mysqli) {
        $conn->close();
    }

    http_response_code($statusCode);
    echo json_encode($body);
    exit();
}

validateRequest(REQ_APP_USERNAME, REQ_APP_PASSWORD);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Allow: POST");
    register_response(405, array("status" => "error", "message" => "Método no permitido."));
}

$smsCode = isset($_POST['SMS_CODE']) && is_string($_POST['SMS_CODE'])
    ? strtoupper(trim($_POST['SMS_CODE']))
    : "";
$fcmToken = isset($_POST['FCM_TOKEN']) && is_string($_POST['FCM_TOKEN'])
    ? trim($_POST['FCM_TOKEN'])
    : "";

if ($smsCode === "" || $fcmToken === "") {
    register_response(400, array(
        "status" => "error",
        "message" => "SMS_CODE y FCM_TOKEN son obligatorios."
    ));
}

if (strlen($smsCode) > 12 || strlen($fcmToken) > 1000) {
    register_response(400, array(
        "status" => "error",
        "message" => "SMS_CODE o FCM_TOKEN excede la longitud permitida."
    ));
}

$adminConn = db_connect_sms_admin();
if (!$adminConn) {
    register_response(503, array(
        "status" => "error",
        "message" => "No fue posible conectar con la base de datos de administradores."
    ));
}

$stmt = $adminConn->prepare(
    "SELECT id, codigo_vinculacion_sms, numero_salida_sms
     FROM usuario
     WHERE codigo_vinculacion_sms = ?
     LIMIT 1"
);
if (!$stmt) {
    error_log("Could not prepare SMS administrator lookup: " . $adminConn->error);
    register_response(500, array("status" => "error", "message" => "Error al validar SMS_CODE."), $adminConn);
}

$stmt->bind_param("s", $smsCode);
if (!$stmt->execute()) {
    error_log("Could not execute SMS administrator lookup: " . $stmt->error);
    $stmt->close();
    register_response(500, array("status" => "error", "message" => "Error al validar SMS_CODE."), $adminConn);
}

$result = $stmt->get_result();
$administrator = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$administrator) {
    register_response(404, array(
        "status" => "error",
        "message" => "No existe un administrador con ese SMS_CODE."
    ), $adminConn);
}

$administratorId = (string) $administrator['id'];
$phoneNumber = isset($administrator['numero_salida_sms'])
    ? trim((string) $administrator['numero_salida_sms'])
    : null;
if ($phoneNumber === "") {
    $phoneNumber = null;
}

if ($phoneNumber === null) {
    register_response(400, array(
        "status" => "error",
        "message" => "El administrador no tiene un número de salida configurado."
    ), $adminConn);
}

$adminConn->close();

$conn = db_connect();
if (!$conn) {
    error_log("Gateway database connection failed: " . mysqli_connect_error());
    register_response(503, array(
        "status" => "error",
        "message" => "No fue posible conectar con la base de datos del gateway."
    ));
}

if (!$conn->begin_transaction()) {
    error_log("Could not begin device-registration transaction: " . $conn->error);
    register_response(500, array("status" => "error", "message" => "No se pudo iniciar el registro."), $conn);
}

$stmt = $conn->prepare(
    "SELECT id, administrador_id
     FROM fcm_tokens
     WHERE fcm_token = ?
     LIMIT 1
     FOR UPDATE"
);
if (!$stmt) {
    error_log("Could not prepare FCM-token lookup: " . $conn->error);
    $conn->rollback();
    register_response(500, array("status" => "error", "message" => "Error al validar FCM_TOKEN."), $conn);
}

$stmt->bind_param("s", $fcmToken);
if (!$stmt->execute()) {
    error_log("Could not execute FCM-token lookup: " . $stmt->error);
    $stmt->close();
    $conn->rollback();
    register_response(500, array("status" => "error", "message" => "Error al validar FCM_TOKEN."), $conn);
}

$result = $stmt->get_result();
$existingDevice = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($existingDevice && (string) $existingDevice['administrador_id'] !== $administratorId) {
    $conn->rollback();
    register_response(409, array(
        "status" => "error",
        "message" => "Este dispositivo ya está vinculado a otro administrador."
    ), $conn);
}

if ($existingDevice) {
    $stmt = $conn->prepare(
        "UPDATE fcm_tokens
         SET sms_code = ?, phone_number = ?, active = 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND administrador_id = ?"
    );
    if (!$stmt) {
        error_log("Could not prepare FCM-token update: " . $conn->error);
        $conn->rollback();
        register_response(500, array("status" => "error", "message" => "Error al actualizar el dispositivo."), $conn);
    }

    $deviceId = (string) $existingDevice['id'];
    $stmt->bind_param("ssss", $smsCode, $phoneNumber, $deviceId, $administratorId);
} else {
    $stmt = $conn->prepare(
        "INSERT INTO fcm_tokens
            (administrador_id, sms_code, fcm_token, phone_number, active)
         VALUES (?, ?, ?, ?, 1)"
    );
    if (!$stmt) {
        error_log("Could not prepare FCM-token insert: " . $conn->error);
        $conn->rollback();
        register_response(500, array("status" => "error", "message" => "Error al registrar el dispositivo."), $conn);
    }

    $stmt->bind_param("ssss", $administratorId, $smsCode, $fcmToken, $phoneNumber);
}

if (!$stmt->execute()) {
    $errorNumber = $stmt->errno;
    error_log("Could not save FCM device: " . $stmt->error);
    $stmt->close();
    $conn->rollback();

    if ($errorNumber === 1062) {
        register_response(409, array(
            "status" => "error",
            "message" => "Este token FCM ya está vinculado a otro registro."
        ), $conn);
    }

    register_response(500, array("status" => "error", "message" => "Error al guardar el dispositivo."), $conn);
}

$stmt->close();
$deviceId = $existingDevice ? $existingDevice['id'] : $conn->insert_id;

if (!$conn->commit()) {
    error_log("Could not commit FCM device registration: " . $conn->error);
    $conn->rollback();
    register_response(500, array("status" => "error", "message" => "No se pudo completar el registro."), $conn);
}

register_response(200, array(
    "status" => "success",
    "message" => "Dispositivo vinculado correctamente.",
    "data" => array(
        "id" => $deviceId,
        "administrador_id" => $administratorId,
        "sms_code" => $smsCode,
        "phone_number" => $phoneNumber
    )
), $conn);

?>
