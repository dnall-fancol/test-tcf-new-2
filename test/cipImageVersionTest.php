<?php

require_once('../includes/config.inc.php');
require_once('../includes/CumulusCIPFuncs.php');

echo "<pre>";

$imageName = trim($_GET['in']);
//$imageName = '11AGBB_9006AF1';
//$imageName = '11AGBB_1001AF1';

$assetInfo = CumulusCIPFuncs::searchInfoFromName($imageName);

var_dump($assetInfo);

if ($assetInfo) {
    $assetProperties = CumulusCIPFuncs::searchAssetProperties($assetInfo);

    if ($assetProperties) {
        var_dump($assetProperties);
        $versions = $assetProperties->getVersions();
        var_dump($versions);
    }
}

echo getCumulusImageIdCIP($imageName);

function getCumulusImageIdCIP($imageNameCIP) {
    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring=';
    $qq = '"Record Name" == "'.$imageNameCIP.'"';

    $res = quickPostCIP($q.urlencode($qq));
    echo $res; exit;
    $result = json_decode($res, true);

    if($result && isset($result['ids']) && is_array($result['ids'])
        && count($result['ids']) === 1 && intval($result['ids'][0]) > 0) {
        return intval($result['ids'][0]);
    } else {
        return 0;
    }
}

function quickPostCIP($url, $fields = array()) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    $server_output = curl_exec($ch);
    curl_close($ch);
    return $server_output;
}