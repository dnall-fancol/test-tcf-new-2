<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.RemoveNotesFromCropsterData.php');
require_once('../includes/class.CardImages.php');

$cardImageId = (int)$_GET['cardImageId'];

if (!$cardImageId) {
    die('No card image id provided.');
}

$cardImagesT = new CardImages();
$cardImage = $cardImagesT->fetchById($cardImageId);

$removeNotes = new RemoveNotesFromCropsterData($cardImage);
$removeNotes->remove();
$removeNotes->saveIfChanged();
