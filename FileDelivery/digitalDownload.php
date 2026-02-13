<?php

require_once('../login/loginChecker.php');

if (empty($_GET['erqId'])) {
    throw new Exception("erqId not set.");
}

$erqId = (int)$_GET['erqId'];

if (!$erqId) {
    throw new Exception("erqId not formatted.");
}

$resPendingRequests = mysql_query("SELECT external_requests.data_response
    FROM external_requests 
    WHERE 
        external_requests.id = {$erqId}
    ");

$rowPendingRequests = mysql_fetch_assoc($resPendingRequests);

if (!$rowPendingRequests) {
    throw new Exception("No pending requests found.");
}

$resData = json_decode($rowPendingRequests['data_response'], true);

if ($resData && is_array($resData)) {
    if (empty($resData['zip_path'])) {
        throw new Exception("No zip file path provided.");
    } else {
        if (file_exists($resData['zip_path'])) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($resData['zip_path']) . '"');
            header('Content-Length: ' . filesize($resData['zip_path']));
            readfile($resData['zip_path']);
            exit;
        } else {
            throw new Exception("Zip file not found: {$resData['zip_path']}");
        }
    }
} else {
    throw new Exception("Invalid data response.");
}
