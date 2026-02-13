<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

/**
 * @var ALInterfaceDefault $ALInterface
 */

$projectCode = null;
$project = null;
$projectsT = new Projects();

if (!empty($_GET['projectCode'])) {
    $projectCode = trim($_GET['projectCode']);

    if ($projectCode) {
        $project = $projectsT->fetchByCode($projectCode);
    }
}

if (!$project) {
    throw new Exception("Project code not found: {$projectCode}");
}

$activeListQ = $ALInterface->fetchQuery($project);
$activeListRes = mysql_query($activeListQ);
$oData = array();

function SFDisplayDTAsDate($dt)
{
    $d = '';

    if ($dt) {
        $time = strtotime($dt);

        if ($time) {
            $d = date('Y-m-d', $time) . 'T12:00:00-05:00';
        }
    }

    return $d;
}

while ($activeListRow = mysql_fetch_assoc($activeListRes)) {
    $cardObject = json_decode($activeListRow['Card Object'], true);
    unset($activeListRow['Card Object']);
    $activeListRow['IR Status'] = '';
    //$activeListRow['IR Status On'] = '';
    $activeListRow['Status'] = '';
    $activeListRow['Image Status'] = '';
    $activeListRow['Images Missing'] = 0;
    $activeListRow['Images'] = 0;
    $activeListRow['Pickups'] = 0;
    $activeListRow['Images Received'] = 0;
    $activeListRow['Last Retouch'] = '';
    $activeListRow['Cropster Status'] = '';
    $activeListRow['Last Image Received'] = '';
    $activeListRow['Sched R1 Est'] = '';
    $activeListRow['Sched F2P Est'] = '';
    $activeListRow['Group R1 Published'] = '';
    $activeListRow['CPS R1 Published'] = '';
    $activeListRow['Latest PS Published'] = '';
    $activeListRow['Latest PS Name'] = '';
    $activeListRow['Approved'] = 0;
    $activeListRow['Rejected'] = 0;
    $activeListRow['Never Proofed'] = 0;
    $activeListRow['Published'] = 0;
    $activeListRow['DR Text'] = '';
    $activeListRow['DR Stats'] = '';
    $activeListRow['DR Vitals'] = '';
    $activeListRow['Pickup Var'] = '';
    $activeListRow['Pickup Img TPIA'] = '';
    $activeListRow['Pickup Img SL'] = '';
    $activeListRow['Pickup Img Conflict'] = '';
    $activeListRow['Source Subset'] = '';
    $activeListRow['Subset Count'] = $activeListRow['Subset'];

    if ($cardObject) {
        if (isset($cardObject['status'])) {
            $activeListRow['Status'] = $cardObject['status'];

            if ($cardObject['status'] === 'Approved') {
                $activeListRow['Approved'] = 1;
            } else if ($cardObject['status'] === 'Pending Revised Composition') {
                $activeListRow['Rejected'] = 1;
            } else if ($cardObject['status'] === 'Pending Review') {
                $activeListRow['Published'] = 1;
            } else {
                $activeListRow['Never Proofed'] = 1;
            }
        }

        if (isset($cardObject['imageStatusInfo'])) {
            if (isset($cardObject['imageStatusInfo']['description'])) {
                $activeListRow['Image Status'] = $cardObject['imageStatusInfo']['description'];
            }

            if (isset($cardObject['imageStatusInfo']['expected'])) {
                $activeListRow['Images'] = $cardObject['imageStatusInfo']['expected'];
            }

            if (isset($cardObject['imageStatusInfo']['pickups'])) {
                $activeListRow['Pickups'] = $cardObject['imageStatusInfo']['pickups'];
            }

            if (isset($cardObject['imageStatusInfo']['received'])) {
                $activeListRow['Images Received'] = $cardObject['imageStatusInfo']['received'];
            }

            $activeListRow['Images Missing'] = $activeListRow['Images'] - $activeListRow['Pickups'] - $activeListRow['Images Received'];

            if ($activeListRow['Images Missing'] < 0) {
                $activeListRow['Images Missing'] = 0;
            }

            if (isset($cardObject['imageStatusInfo']['last_image_received_on'])) {
                $activeListRow['Last Image Received'] = SFDisplayDTAsDate($cardObject['imageStatusInfo']['last_image_received_on']);
            }

            if (isset($cardObject['imageStatusInfo']['last_retouch_on'])) {
                $activeListRow['Last Retouch'] = SFDisplayDTAsDate($cardObject['imageStatusInfo']['last_retouch_on']);
            }

            if (isset($cardObject['imageStatusInfo']['images_info'])
                && is_array($cardObject['imageStatusInfo']['images_info'])) {
                $irImageStatus = array();
                $irCropsterStatus = array();
                $irPickupSL = array();
                $irPickupTPIA = array();
                $numImagesInfo = count($cardObject['imageStatusInfo']['images_info']);

                foreach ($cardObject['imageStatusInfo']['images_info'] as $imageInfo) {
                    if (isset($imageInfo['status_description'], $imageInfo['status_date'])) {
                        if ($numImagesInfo === 1) {
                            $irImageStatus[] = $imageInfo['status_description'];
                        } else {
                            $irImageStatus[] = $imageInfo['image_name'] . ': ' . $imageInfo['status_description'];
                        }
                    }

                    if (isset($imageInfo['cropster_status'])) {
                        if ($numImagesInfo === 1) {
                            $irCropsterStatus[] = $imageInfo['cropster_status'];
                        } else {
                            $irCropsterStatus[] = $imageInfo['image_name'] . ': ' . $imageInfo['cropster_status'];
                        }
                    }

                    if (isset($imageInfo['pickup_sl'], $imageInfo['pickup_tpia'])) {
                        if ($numImagesInfo === 1) {
                            $irPickupSL[] = $imageInfo['pickup_sl'];
                            $irPickupTPIA[] = $imageInfo['pickup_tpia'];
                        } else {
                            $irPickupSL[] = $imageInfo['image_name'] . ': ' . $imageInfo['pickup_sl'];
                            $irPickupTPIA[] = $imageInfo['image_name'] . ': ' . $imageInfo['pickup_tpia'];
                        }
                    }

                    if (!empty($imageInfo['pickup_conflict'])) {
                        $activeListRow['Pickup Img Conflict'] = $imageInfo['pickup_conflict'];
                    }
                }

                $activeListRow['Cropster Status'] = implode("\n", $irCropsterStatus);
                $activeListRow['IR Status'] = implode("\n", $irImageStatus);
                $activeListRow['Pickup Img SL'] = implode("\n", $irPickupSL);
                $activeListRow['Pickup Img TPIA'] = implode("\n", $irPickupTPIA);
            }
        }

        if (isset($cardObject['latestProofPageInfo'])) {
            if (!empty($cardObject['latestProofPageInfo']['datePublished'])) {
                $activeListRow['Latest PS Published'] = SFDisplayDTAsDate($cardObject['latestProofPageInfo']['datePublished']);
            }

            if (isset($cardObject['latestProofPageInfo']['proofFileName'])) {
                $activeListRow['Latest PS Name'] = $cardObject['latestProofPageInfo']['proofFileName'];
            }
        }

        if (isset($cardObject['r1PrepressInfo'])) {
            if (isset($cardObject['r1PrepressInfo']['r1_proofs_estimated_date'])) {
                $activeListRow['Sched R1 Est'] = SFDisplayDTAsDate($cardObject['r1PrepressInfo']['r1_proofs_estimated_date']);
            }

            if (!empty($cardObject['r1PrepressInfo']['r1_proofs_actual_date'])) {
                $activeListRow['Group R1 Published'] = SFDisplayDTAsDate($cardObject['r1PrepressInfo']['r1_proofs_actual_date']);
            }
        }

        if (isset($cardObject['f2pPrepressInfo'])) {
            if (isset($cardObject['f2pPrepressInfo']['estimated_date'])) {
                $activeListRow['Sched F2P Est'] = SFDisplayDTAsDate($cardObject['f2pPrepressInfo']['estimated_date']);
            }
        }

        if (!empty($cardObject['r1Published'])) {
            $activeListRow['CPS R1 Published'] = SFDisplayDTAsDate($cardObject['r1Published']);
        }

        if (!empty($cardObject['dataRepoVarsPresent'])) {
            if (isset($cardObject['dataRepoVarsPresent']['Text'])) {
                $activeListRow['DR Text'] = $cardObject['dataRepoVarsPresent']['Text'];
            }

            if (isset($cardObject['dataRepoVarsPresent']['Stats'])) {
                $activeListRow['DR Stats'] = $cardObject['dataRepoVarsPresent']['Stats'];
            }

            if (isset($cardObject['dataRepoVarsPresent']['Vitals'])) {
                $activeListRow['DR Vitals'] = $cardObject['dataRepoVarsPresent']['Vitals'];
            }
        }

        if (!empty($cardObject['pu_info'])) {
            if (isset($cardObject['pu_info']['pu_variable'])
                && $cardObject['pu_info']['pu_variable']) {
                $activeListRow['Pickup Var'] = 'PU VAR';
            } else if (isset($cardObject['pu_info']['pu_card'])
                && $cardObject['pu_info']['pu_card']) {
                $activeListRow['Pickup Var'] = 'PU CARD';
            }
        }

        if (!empty($cardObject['pickupLocations']) && is_array($cardObject['pickupLocations'])) {
            $allSources = array();

            foreach ($cardObject['pickupLocations'] as $PULocs) {
                if (is_array($PULocs)) {
                    foreach ($PULocs as $PULocInfo) {
                        if (is_array($PULocInfo) && isset($PULocInfo['subsetName'])) {
                            $allSources[] = $PULocInfo['subsetName'];
                        }
                    }
                }
            }

            $allSources = array_unique($allSources);
            $activeListRow['Source Subset'] = implode(",", $allSources);
        }
    }

    $oData[] = $activeListRow;
}

echo json_encode($oData);
