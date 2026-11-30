<?php

function validateRequest($validuser, $validpass){
    if ($validuser === "" || $validpass === "") {
        error_log("Request authentication credentials are not configured.");
        http_response_code(503);
        exit();
    }

    // obtener todos los headers enviados por el cliente
    $headers = function_exists("getallheaders") ? getallheaders() : array();
    $authorization = null;
    foreach ($headers as $name => $value) {
        if (strtolower($name) === "authorization") {
            $authorization = $value;
            break;
        }
    }

    // verificar si existe el header de autenticación
    if ($authorization === null) {
    // el header de autenticación no está presente
    header('HTTP/1.1 401 Unauthorized');
    exit();
    }

    // obtener la cadena de autenticación
    $auth = $authorization;

    // verificar si la cadena de autenticación empieza con "Basic"
    if (strpos($auth, 'Basic') !== 0) {
    // la cadena de autenticación no es válida
    header('HTTP/1.1 401 Unauthorized');
    exit();
    }

    // obtener la cadena codificada en base64
    $auth = substr($auth, 6);

    // decodificar la cadena codificada en base64
    $auth = base64_decode($auth, true);
    if ($auth === false || strpos($auth, ":") === false) {
        http_response_code(401);
        exit();
    }

    // separar la cadena en nombre de usuario y contraseña
    list($username, $password) = explode(':', $auth, 2);

    // verificar si el nombre de usuario y contraseña son válidos
    if ($username !== $validuser || $password !== $validpass) {
    // el nombre de usuario o contraseña son inválidos
    header('HTTP/1.1 401 Unauthorized');
    exit();
    }
}


?>
