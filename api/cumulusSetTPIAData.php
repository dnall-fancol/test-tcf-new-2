<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../Dashboard/class.OSLEFuncs.php');
require_once('../includes/class.DashCronAPI.php');

if(!isset($_REQUEST['imageName'])) {
    throw new Exception('imageName not provided.');
}

$cardImagesT = new CardImages();
$cardImage = $cardImagesT->fetchByImageName($_REQUEST['imageName']);

if(!$cardImage) {
    throw new Exception('CardImage not found for imageName '.$_REQUEST['imageName']);
}

if(!isset($_REQUEST['TPIANode'])) {
    throw new Exception('TPIANode not provided.');
}

$ciHistories = new CardImageHistories();
$cumulusData = new CardImagesCumulusData($cardImage);

// check for updated pickup message before setting new node value
$hasSamePUMessage = $cumulusData->hasSamePUMessage($_REQUEST['TPIANode']);
$cumulusData->setTPIANode($_REQUEST['TPIANode']);
$cumulusData->setIsTPIA();

$ciHistories->quickCreate(
    'Set TPIA Node',
    $cardImage->image_name,
    $cardImage->id,
    null,
    array('TPIANode' => $_REQUEST['TPIANode'])
);

// only write to modification log if PU message has changed
if (!$hasSamePUMessage) {
    $cumulusData->addModificationFromLastSetTPIANode();
    DashCronAPI::queueRefreshesForCumulusDataUpdates(array($cardImage->image_name));
}

$cumulusData->save();

if($cumulusData->getIsTPIA() === 1 && $cumulusData->isImageTypeIn(array('NEW', 'REP')) && !empty($cardImage->pickup_image)) {
    $cardImage->pickup_image_changed = 0;
    $cardImage->pickup_image_changed_dt = new Zend_Db_Expr('NULL');
    $cardImage->save();

    OSLEFuncs::set_pu_image($cardImage->id, '', 68, 'cumulusSetTPIAData.php '.date('m/d/Y'), false);
}

// @file_put_contents($_REQUEST['imageName'] . '_' . date('Y-m-d His') . '_' . microtime() . '_log.xml', $_REQUEST['TPIANode']);