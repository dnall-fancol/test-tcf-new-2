<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Vendors.php');
require_once('./_rexApiHelper.php');

$vendorsT = new Vendors();

$response = getAssetNamesReadyForRetouch();

$itemsList = array();
$imagesNameSqlFormatted = "";
if(isset($response['items']) && count($response['items']) > 0) {
    $itemsList = $response['items'];
    foreach($itemsList as $item) {
        if ( strpos($item['DetailsCollector'], 'INACTIVE') === false ) {
            $recordNameSplit = explode('.', trim($item['RecordName']));
            $imagesNameSqlFormatted .= "'".$recordNameSplit[0]."',";
        }
    }
} else {
    $imagesNameSqlFormatted = "'NO_IMAGES_NAMES_TO_FOUND'";
}

if(strlen($imagesNameSqlFormatted) > 0 && $imagesNameSqlFormatted != "'NO_IMAGES_NAMES_TO_FOUND'") {
    $imagesNameSqlFormatted = substr_replace($imagesNameSqlFormatted,"",-1);
}

$activeListQ = "SELECT DISTINCT
                ci.image_name AS 'Image Name', 
                c.name AS 'Component',
                s.name AS 'Subset',
                pr.code AS 'Project',
                CASE 
                    WHEN ci.retouch_vendor_id IS NOT NULL THEN ci.retouch_vendor_id 
                    WHEN s.retouch_vendor IS NOT NULL THEN s.retouch_vendor 
                    ELSE pr.retouch_vendor END 
                        AS 'Retouch Vendor Id',
                sssps.card_object AS 'Card Object'
            FROM projects pr 
            INNER JOIN components c ON pr.id = c.project_id
            INNER JOIN subsets s ON c.id = s.component_id
            INNER JOIN cards ca ON s.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_images ci ON cp.id = ci.card_panel_id
            INNER JOIN subset_status_summary_panel_side sssps on cp.id = sssps.card_panel_id 
                                                                     AND ci.card_panel_side = sssps.card_panel_side
            WHERE ci.image_name IN (".$imagesNameSqlFormatted.")
            AND pr.active = 1
            AND pr.code NOT LIKE '99%'
            AND s.name NOT LIKE 'zzz%'
            AND ca.active = 1
            ORDER BY pr.code, c.name, s.name, ci.image_name";

$activeListRes = mysql_query($activeListQ);
$oData = array();
$todayDate = date('Y-m-d');

function SFDisplayDTAsDate($dt)
{
    $d = '';

    if ($dt) {
        $d = $dt . 'T12:00:00-05:00';
    }

    return $d;
}

while ($activeListRow = mysql_fetch_assoc($activeListRes)) {
    $cardObject = json_decode($activeListRow['Card Object'], true);
    $retouchVendorId = $activeListRow['Retouch Vendor Id'];
    unset($activeListRow['Retouch Vendor Id']);
    unset($activeListRow['Card Object']);
    $activeListRow['Sched Img Est'] = '';
    $activeListRow['Sched R1 Est'] = '';
    $activeListRow['Sched F2P Est'] = '';
    $activeListRow['Retouch Vendor'] = '';
    $lateDateEst = null;
    $lateDateActual = null;

    $retouchVendorName = '';
    foreach($itemsList as $item) {
        
        $recordNameSplit = explode('.', trim($item['RecordName']));
        if( trim($activeListRow['Image Name']) == $recordNameSplit[0] ) {

            $vendorName = '';
            if (strpos($item['DetailsCollector'], 'SALT') !== false) {
                $vendorName = 'SALT';
            } else if ( (strpos($item['DetailsCollector'], 'FANATICS') !== false || strpos($item['DetailsCollector'], 'FANTATICS') !== false) ) {
                $vendorName = 'FANATICS';
            } else if (strpos($item['DetailsCollector'], 'ADNET') !== false) {
                $vendorName = 'ADNET';
            } else if ( isset($item['Label']) && $item['Label']['id'] == 6) {
                $vendorName = 'REX COL';
            } else {
                $vendorName = 'REX3';
            }
            $retouchVendorName = $vendorName;

            //-- $checkoutUser = $item['CheckoutUser'];

            break;
        }
    }

    $activeListRow['Retouch Vendor'] = $retouchVendorName;
    // $activeListRow['Retouch Vendor'] = ($retouchVendorName == 'COLOMBIA') ? 'REX COL' : $retouchVendorName; //--- Fixed in the API


    // if ($retouchVendorId) {        
    //     $retouchVendor = $vendorsT->fetchById($retouchVendorId, true);

    //     if ($retouchVendor) {
    //         $activeListRow['Retouch Vendor'] = $retouchVendor->company;
    //     }
    // }

    if ($cardObject) {
        if (isset($cardObject['imgPrepressInfo'])) {
            if (isset($cardObject['imgPrepressInfo']['estimated_date'])) {
                $activeListRow['Sched Img Est'] = SFDisplayDTAsDate($cardObject['imgPrepressInfo']['estimated_date']);

                if ($cardObject['imgPrepressInfo']['estimated_date']) {
                    $lateDateEst = $cardObject['imgPrepressInfo']['estimated_date'];
                }
            }

            if (isset($cardObject['imgPrepressInfo']['actual_date']) && $cardObject['imgPrepressInfo']['actual_date']) {
                $lateDateActual = $cardObject['imgPrepressInfo']['actual_date'];
            }
        }

        if (isset($cardObject['r1PrepressInfo'])) {
            if (isset($cardObject['r1PrepressInfo']['r1_proofs_estimated_date'])) {
                $activeListRow['Sched R1 Est'] = SFDisplayDTAsDate($cardObject['r1PrepressInfo']['r1_proofs_estimated_date']);
            }
        }

        if (isset($cardObject['f2pPrepressInfo'])) {
            if (isset($cardObject['f2pPrepressInfo']['estimated_date'])) {
                $activeListRow['Sched F2P Est'] = SFDisplayDTAsDate($cardObject['f2pPrepressInfo']['estimated_date']);
            }
        }
    }

    $oData[] = $activeListRow;
}

echo json_encode($oData);
