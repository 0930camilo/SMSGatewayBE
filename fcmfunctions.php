<?php

require_once __DIR__ . "/config.php";

function firebase_base64url_encode($value) {
    return rtrim(strtr(base64_encode($value), "+/", "-_"), "=");
}

function firebase_post($url, $headers, $body) {
    $curl = curl_init($url);
    if ($curl === false) {
        return array("success" => false, "error" => "Could not initialize cURL.");
    }

    curl_setopt_array($curl, array(
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ));

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        return array("success" => false, "error" => "cURL request failed: " . $curlError);
    }

    if ($statusCode < 200 || $statusCode >= 300) {
        return array(
            "success" => false,
            "error" => "Google API returned HTTP " . $statusCode . ".",
            "response" => $response,
        );
    }

    return array("success" => true, "response" => $response);
}

function send_fcm_notification($token, $phone, $message, $smsNumber) {
    $credentialsJson = FIREBASE_SERVICE_ACCOUNT_JSON;
    if ($credentialsJson === "") {
        if (!is_readable(FIREBASE_SERVICE_ACCOUNT_PATH)) {
            error_log("Firebase service account is not configured.");
            return false;
        }
        $credentialsJson = file_get_contents(FIREBASE_SERVICE_ACCOUNT_PATH);
    }
    if ($credentialsJson === false) {
        error_log("Could not read Firebase service account configuration.");
        return false;
    }

    $credentials = json_decode($credentialsJson, true);
    if (!is_array($credentials)
        || empty($credentials["project_id"])
        || empty($credentials["client_email"])
        || empty($credentials["private_key"])
        || empty($credentials["token_uri"])
        || $credentials["token_uri"] !== "https://oauth2.googleapis.com/token"
        || !preg_match('/\A[a-zA-Z0-9-]+\z/', $credentials["project_id"])) {
        error_log("Firebase service account file is invalid or has unsupported values.");
        return false;
    }

    $now = time();
    $jwtHeader = firebase_base64url_encode(json_encode(array("alg" => "RS256", "typ" => "JWT")));
    $jwtClaims = firebase_base64url_encode(json_encode(array(
        "iss" => $credentials["client_email"],
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => $credentials["token_uri"],
        "iat" => $now,
        "exp" => $now + 3600,
    )));
    $unsignedJwt = $jwtHeader . "." . $jwtClaims;

    $privateKey = openssl_pkey_get_private($credentials["private_key"]);
    if ($privateKey === false || !openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
        error_log("Could not sign Firebase service account assertion.");
        return false;
    }

    $assertion = $unsignedJwt . "." . firebase_base64url_encode($signature);
    $oauthResult = firebase_post(
        $credentials["token_uri"],
        array("Content-Type: application/x-www-form-urlencoded"),
        http_build_query(array(
            "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
            "assertion" => $assertion,
        ))
    );

    if (!$oauthResult["success"]) {
        error_log("Firebase OAuth token request failed: " . $oauthResult["error"]);
        return false;
    }

    $oauthResponse = json_decode($oauthResult["response"], true);
    if (!is_array($oauthResponse) || empty($oauthResponse["access_token"])) {
        error_log("Firebase OAuth response did not contain an access token.");
        return false;
    }

    $fcmPayload = json_encode(array(
        "message" => array(
            "token" => $token,
            "data" => array(
                "phone" => (string) $phone,
                "message" => (string) $message,
                "sms_number" => (string) $smsNumber,
            ),
            "android" => array(
                "priority" => "HIGH",
            ),
        ),
    ));
    if ($fcmPayload === false) {
        error_log("Could not encode Firebase message payload: " . json_last_error_msg());
        return false;
    }

    $fcmUrl = "https://fcm.googleapis.com/v1/projects/"
        . $credentials["project_id"] . "/messages:send";
    $fcmResult = firebase_post(
        $fcmUrl,
        array(
            "Authorization: Bearer " . $oauthResponse["access_token"],
            "Content-Type: application/json",
        ),
        $fcmPayload
    );

    if (!$fcmResult["success"]) {
        error_log("Firebase Cloud Messaging request failed: " . $fcmResult["error"]);
        return false;
    }

    return true;
}

?>
