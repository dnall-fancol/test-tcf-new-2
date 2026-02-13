<?php

require_once('../includes/config.inc.php');
require_once('../includes/CumulusCIPFuncs.php');

$images = array();
if (isset($_POST['images'])) {
    $images = $_POST['images'];
}

$imageNames = array();
$imageNames = explode(',',$images);

$gatherer = new CumulusCIPImageInfoGatherer($imageNames);
$gatherer->search();

/**
 * Or use the result array directly
 */
$results = $gatherer->getResults();
$version_hist = '';
$imageResult = array();
foreach($results as $item){
    $uniform_change = 0;
    $version_hist = '';
    $versions = (array)$item->versions;
    $preserved = array_reverse($versions, true);
    foreach($preserved as $version){
        $name = $version->getCumulusCIPSearchInfo()->getSearchedName();
        if (!( strpos($version->getComment(), 'NEW:') === false || strpos($version->getComment(), 'REP:') === false)) {     
            continue;
        }else if(!(strpos($version->getComment(), 'PU:') === false)){
            $pos = strpos($version->getComment(), 'from', 1);
            $imageResult[$name]['pu'] = trim(substr($version->getComment(), ($pos+5)));
        }else if(!(strpos($version->getComment(), 'Uniform Change') === false)){
            $imageResult[$name]['uc'] = 'Yes';
        }
    }
}

$result = array(
    'images' => $imageResult
);

echo json_encode($result);
