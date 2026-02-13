<?php

require_once('../includes/config.inc.php');
require_once('../includes/CumulusCIPFuncs.php');

echo "<pre>";

$imageNames = array();
$imageNames[] = '24TTTB_2302AF1';
$imageNames[] = '23AGBB_9001AF1';
$imageNames[] = '23AGBB_7509AF1';
$imageNames[] = '11AGBB_9006AF1';
$imageNames[] = '11AGBB_1001AF1';
$imageNames[] = '22SWMW_1755AF1';
$imageNames[] = '21TENC_3001AF1';
$imageNames[] = '22AGBC_1001AF1';
$imageNames[] = '22AGBB_1001AF1**';
$imageNames[] = '99ZZZZ_5001LB1';
$imageNames[] = '99ZZZZ_5004AB1';
$imageNames[] = '99ZZZZ_5005AB1';
$imageNames[] = '20BTBB_7004AF1';
$imageNames[] = '20USAO_1325AF1';
$imageNames[] = '20UCLG_2097AF1';
$imageNames[] = '20FULL_1314AF2';
$imageNames[] = '21FULC_1275AF1';
$imageNames[] = '21BBBB_1134AF1';
$imageNames[] = '19BBBB_9002AF1';
$imageNames[] = '19BBBB_1123AF1';
$imageNames[] = '19TBUS_8046AF1';
$imageNames[] = '19TBUS_2404AF1';
$imageNames[] = '23THBB_2034AF1**';
$imageNames[] = '23AGBB_3448AF1';
$imageNames[] = '23HBHN_4707AF1';
$imageNames[] = '23AGBB_3448AF1';
$imageNames[] = '11FUFC_1007AF1';

$gatherer = new CumulusCIPImageInfoGatherer($imageNames);
$gatherer->search();

/**
 * Use these old helpers
 */
/*$cumulusSearchInfo = CumulusCIPFuncs::searchInfoFromName('22AGBC_1001AF1');

if ($cumulusSearchInfo) {
    $versions = CumulusCIPFuncs::searchVersions($cumulusSearchInfo);

    foreach ($versions as $version) {
        echo "{$version->getCumulusCIPSearchInfo()->getSearchedName()} - {$version->getDate()} - Version: {$version->getVersionNumber()} - User: {$version->getUser()} - Type: {$version->getType()} - Comment: {$version->getComment()} <br/>" . PHP_EOL;
    }
}*/

/**
 * Or use the result array directly
 */
$results = $gatherer->getResults();

foreach ($results as $imageName => $result) {
    echo "<br/><br/>{$imageName} versions<br/>" . PHP_EOL;

    foreach ($result->versions as $version) {
        echo $version->getComment();
        echo "<br/>" . PHP_EOL;
        echo "{$version->getCumulusCIPSearchInfo()->getSearchedName()} - {$version->getDate()} - Version: {$version->getVersionNumber()} - User: {$version->getUser()} - Type: {$version->getType()} - Comment: {$version->getComment()} <br/>" . PHP_EOL;
    }

    print_r($result->versions);
}

//print_r($gatherer->getResults());
