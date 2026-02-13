<?php

require_once('../includes/config.inc.php');

$imageName = '';
$image = null;
$car = null;

if (!empty($_REQUEST['imageName'])) {
    $imageName = $_REQUEST['imageName'];
}

if (!strlen($imageName)) {
    exit('Missing parameter: imageName');
}

function getCropsterImageIdCIP($imageNameCIP) {
    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring=';
    $qq = '"{af4b2e00-5f6a-11d2-8f20-0000c0e166dc}:Record Name" == "'.$imageNameCIP.'"';

    $res = quickPostCIP($q.urlencode($qq));
    $result = json_decode($res, true);

    if($result && isset($result['ids']) && is_array($result['ids'])
        && count($result['ids']) === 1 && intval($result['ids'][0]) > 0) {
        return intval($result['ids'][0]);
    } else {
        return 0;
    }
}

function getCropsterImageCIP($imageId, $columnName) {
    $image = null;
    $url = "https://dam.rex3.com/CIP/metadata/getfieldvalues/_topps_production/topps_digital_fields/{$imageId}";
    $contents = file_get_contents($url);

    if($contents) {
        $decoded = json_decode($contents, true);

        if($decoded && is_array($decoded) && !empty($decoded['id']) && isset($decoded[$columnName])) {
            $image = base64_decode($decoded[$columnName]);
        }
    }

    return $image;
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

try {
    // check pre-approved db first for TPIA
    require_once('../includes/db/db.CumulusQueuePreApproved.php');

    if (Zend_Registry::get("dbCumulusQueuePreApproved")) {
        Zend_Db_Table::setDefaultAdapter(Zend_Registry::get("dbCumulusQueuePreApproved"));
        $cars = new Zend_Db_Table('pre_approved_cropster');

        $select = $cars->select()
            ->where('NameNoExt = ?', $imageName);

        $car = $cars->fetchRow($select);

        if ($car) {
            $image = $car[$columnName];
        }
    }

    // try to get the image via CIP if not found in TPIA
    if (!$image) {
        $imageIdCIP = getCropsterImageIdCIP($imageName.".PSD");

        if($imageIdCIP) {
            $image = getCropsterImageCIP($imageIdCIP, $columnName);
        }
    }

    //check production if not in pre-approved or CIP
    if (!$image) {
        require_once('../includes/class.CumulusAssetRecords.php');
        Zend_Db_Table::setDefaultAdapter(Zend_Registry::get("dbCardFactory"));
        $cars = new CumulusAssetRecords('cumulus_mirror_topps_production');

        $select = $cars->select()
            ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
            ->where($cars->getColumnName("originals") . ' = 1');

        $car = $cars->fetchRow($select);

        if (!$car) {
            // not found in production so check the archive
            $cars = new CumulusAssetRecords('cumulus_mirror_topps_archive');

            $select = $cars->select()
                ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
                ->where($cars->getColumnName("originals") . ' = 1');

            $car = $cars->fetchRow($select);
        }

        //if found in new db then set image
        if ($car) {
            $thCol = $cars->getColumnName($columnName);
            $image = $car->$thCol;
        }
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    error_log($e->getTraceAsString());
}

// deliver the image to the user.
header('Pragma: no-cache');

if ($image) {
    header('Content-type: image/png');
} else {
    // if not found, deliver an image placeholder
    header('Content-type: image/jpg');
    $image = file_get_contents('../images/imageNotFound.jpg');
}

exit($image);