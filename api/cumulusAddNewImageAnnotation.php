<?php
require_once '../includes/config.inc.php';
require_once '../includes/class.CardImages.php';
require_once '../includes/class.Users.php';
require_once '../includes/class.ProofSetPageAnnotations.php';
require_once '../ProofReviewCenter/class.CardPanelSide.php';

$cardImagesT = new CardImages();
$usersT = new Users();

if(!isset($_REQUEST['imageName'])) {
    echo json_encode(array('status' => 'imageName parameter not provided.'));
    exit();
}

if(!isset($_REQUEST['user'])) {
    echo json_encode(array('status' => 'user parameter not provided.'));
    exit();
}

$cardImage = $cardImagesT->fetchByImageName($_REQUEST['imageName']);
$user = $usersT->fetchByUserName($_REQUEST['user']);

if(!$cardImage) {
    echo json_encode(array('status' => 'Image not found.'));
    exit();
}

if(!$user) {
    echo json_encode(array('status' => 'User not found.'));
    exit();
}

$imageRetCatRes = mysql_query("SELECT id FROM proof_set_page_annotation_categories WHERE name='REPLACE IMAGE:'");
$imageRetCat = mysql_fetch_assoc($imageRetCatRes);

if($imageRetCat) {
    $annotationCategoryId = $imageRetCat['id'];
} else {
    $annotationCategoryId = 1;
}

$annotationText = "Image {$cardImage->image_name} rejected from TPIA. New image assigned.";

$cps = CardPanelSide::get_card_panel_side($cardImage->card_panel_id, $cardImage->card_panel_side);

if($cps->status === 'P' && !$cps->is_latest_ps_returned()) {
    $annT = new ProofSetPageAnnotations();

    $annData = array(
        'proof_set_page_id' => $cps->latest_proof_set_page['id'],
        'annotation' => $annotationText,
        'dt_updated' => new Zend_Db_Expr('NOW()'),
        'dt_added' => new Zend_Db_Expr('NOW()'),
        'updated_by' => $user->id,
        'category_id' => $annotationCategoryId
    );

    if($cardSubject = $cardImage->getCardSubjectViaSubsetImage()) {
        if($cardSubject->hasMultipleSubjectsOnPanel()) {
            $annData['card_subject_id'] = $cardSubject->id;
        }
    }

    $annT->insert($annData);

    echo json_encode(array('status' => 'Annotation created.'));
    exit();
}

echo json_encode(array('status' => 'CPS not out for proof.'));
exit();
