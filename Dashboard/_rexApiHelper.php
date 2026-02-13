<?php

require_once('../includes/config.inc.php');

function _rexApiCall($url, $method, $payload = null, $token = null) {

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    if ($payload != null) {
        curl_setopt( $ch, CURLOPT_POSTFIELDS, $payload );
    }

    $headers[] = 'Content-Type: application/json';
    if ($token != null) {
        $headers[] = 'Authorization: Bearer '.$token;
    }
    curl_setopt( $ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

    $response = curl_exec($ch);

    curl_close($ch);

    return json_decode($response, true);
}

function getAssetNamesReadyForRetouch() {

    //-- Getting Assets Names List
    $assetNamesResponse = _rexApiCall(
        'https://dam.rex3.com/CIP/metadata/search/_topps_production/cf_img_retouching_assignment?queryname=search_by_details_collector',
        'POST'
    );

    return $assetNamesResponse;    
}