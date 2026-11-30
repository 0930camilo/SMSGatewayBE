<?php

require_once dirname(__DIR__) . "/config.php";
require_once dirname(__DIR__) . "/headers.php";

$path = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
$path = rtrim($path, "/") ?: "/";

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "OPTIONS") {
    http_response_code(204);
    exit();
}

if ($path === "/health") {
    echo json_encode(array("status" => "ok"));
    exit();
}

$endpoints = array(
    "/sendSMS" => dirname(__DIR__) . "/sendSMS.php",
    "/sendSMS.php" => dirname(__DIR__) . "/sendSMS.php",
    "/register" => dirname(__DIR__) . "/register.php",
    "/register.php" => dirname(__DIR__) . "/register.php",
);

if (isset($endpoints[$path])) {
    require $endpoints[$path];
    exit();
}

http_response_code(404);
echo json_encode(array("status" => "error", "message" => "Ruta no encontrada."));

?>
