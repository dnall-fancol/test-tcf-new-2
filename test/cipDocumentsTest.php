<?php

require_once('../includes/config.inc.php');
require_once('../includes/CumulusCIPFuncs.php');

echo "<pre>";

$assetInfo = new CumulusCIPSearchInfo(
    78482,
    //'_topps_production_documents',
    'Topps_Production_Documents',
    null
);

searchCatalogs();
searchAssetPropertiesCIPx($assetInfo);

function searchAssetPropertiesCIPx(CumulusCIPSearchInfo $cumulusCIPSearchInfo)
{
    $url = "http://dam.rex3.com/CIP/metadata/getfieldvalues/{$cumulusCIPSearchInfo->getCatalog()}/topps_digital_fields_details/{$cumulusCIPSearchInfo->getId()}";

    $contents = file_get_contents($url, false, stream_context_create(
        array('http' =>
            array(
                'timeout' => 30,
            ),
        )
    ));

    print_r(array($url, $contents));

    $cumulusCIPAssetProperties = null;

    if ($contents) {
        $decoded = json_decode($contents, true);

        if ($decoded
            && is_array($decoded)
            && count($decoded)) {
            $cumulusCIPAssetProperties = new CumulusCIPAssetProperties($decoded, $cumulusCIPSearchInfo);
        }
    }

    return $cumulusCIPAssetProperties;
}

function searchCatalogs()
{
    $url = "http://dam.rex3.com/CIP/metadata/getcatalogs";

    $contents = file_get_contents($url, false, stream_context_create(
        array('http' =>
            array(
                'timeout' => 30,
            ),
        )
    ));

    print_r(array($url, $contents));
}
