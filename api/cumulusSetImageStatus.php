<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardImagesCumulusData.php');

$api = new API();
$apiErrorMsg = '';
$apiBodyMsg = '';

if(isset($_REQUEST['imageName'])) {
    
    $cardImage = null;
    try {
        $cardImagesT = new CardImages();
        $cardImage = $cardImagesT->fetchByImageName($_REQUEST['imageName']);
    } catch (Exception $e) {
        $apiErrorMsg = 'Internal Server Error: '.$e->getMessage();
    }

    if ($cardImage != null && isset($cardImage)) {
        
        if(isset($_REQUEST['status'])) {
            
            if(isset($_REQUEST['modificationUser'])) {
                
                try {
                    $cumulusData = new CardImagesCumulusData($cardImage);
                    $cumulusData->setStatus($_REQUEST['status'], $_REQUEST['modificationUser']);
                    $cumulusData->save();
                    $apiBodyMsg = 'Status '.$_REQUEST['status'].' added to imageName: '.$_REQUEST['imageName'];
                    $ciHistories = new CardImageHistories();

                    $ciHistories->quickCreate(
                        'Set TPIA Status',
                        $cardImage->image_name,
                        $cardImage->id,
                        null,
                        array('status' => $_REQUEST['status'], 'user' => $_REQUEST['modificationUser'])
                    );
                } catch (Exception $setEx) {
                    $apiErrorMsg = 'Internal Server Error:'.$setEx->getMessage();
                }
            } else {
                $apiErrorMsg = 'modificationUser not provided.';
            }
        } else {
            $apiErrorMsg = 'Status not provided.';
        }
    } else {
        $apiErrorMsg = 'CardImage not found.';
    }
} else {
    $apiErrorMsg = 'ImageName not provided.';
}

if($apiErrorMsg != '') {
    $api->setError($apiErrorMsg);
}

$xml = '<imageStatus>'.$apiBodyMsg.'</imageStatus>';
$api->setBody($xml);
$api->displayResult();
