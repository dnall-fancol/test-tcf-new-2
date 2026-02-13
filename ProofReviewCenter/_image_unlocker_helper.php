<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.CardPanels.php');

if(isset($_GET['get_data'])) {
	$cardImagesT = new CardImages();
	$cardPanelsT = new CardPanels();

	$card_panel = $cardPanelsT->fetchById($_GET['card_panel_id']);
	$card = $card_panel->getCard();
	$subset_panel = $card_panel->getSubsetPanel();

	$images = array();
	$images_req = $cardImagesT->fetchByPanelId($card_panel->id, $_GET['card_panel_side']);
	foreach($images_req as $card_image_req) {
		$cardSubjectId = '';
		if($cardSubject = $card_image_req->getCardSubjectViaSubsetImage()) {
			if($cardSubject->hasMultipleSubjectsOnPanel()) {
				$cardSubjectId = $cardSubject->id;
			}
		}

		$image = array(
			'id' => $card_image_req->id,
			'image_name' => $card_image_req->image_name,
			'locked_for_retouching' => $card_image_req->locked_for_retouching,
			'card_subject_name' => '',
			'card_subject_id' => $cardSubjectId,
			'image_src' => 'http://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName='.$card_image_req->image_name
		);
		if($cardSubject = $card_image_req->getCardSubject()) {
			$image['card_subject_name'] = $cardSubject->first_name . ' ' . $cardSubject->last_name;
		}
		$images[] = $image;
	}

	$data = array(
		'topps_card_id' => $card->topps_card_id,
		'card_panel_code' => $subset_panel->panel_code,
		'card_panel_side' => $_GET['card_panel_side'],
		'images' => $images
	);

	echo json_encode($data);
	exit();
} else if(isset($_POST['unlock_images'])) {
	$cardImagesT = new CardImages();
	foreach($_POST['unlock_images'] as $image_id) {
		if($card_image = $cardImagesT->fetchById($image_id)) {
			$card_image->locked_for_retouching = 0;
			$card_image->save();

			if(TCF_APP_ENV === 'PROD') {
				unlock_image_cumulus($card_image->image_name);
			}
		}
	}
} else if(isset($_GET['test_unlock_image'])) {
	unlock_image_cumulus('99ZZZZ_1001AF1');
}

function unlock_image_cumulus($image_name) {
	$url = 'https://dam.rex3.com/CIP/metadata/search/_topps_production/cropster_unlock?quicksearchstring='.$image_name;
	$data = array();
	$options = array(
		'http' => array(
			'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
			'method'  => 'POST',
			'content' => http_build_query($data),
		),
	);
	$context  = stream_context_create($options);
	$result = json_decode(file_get_contents($url, false, $context), true);
	$item = $result;
	unset($item['totalcount']);
	unset($item['items'][0]['NameNoExt']);
	unset($item['items'][0]['name']);
	$item['items'][0]['{c5718728-cc3e-4545-a768-3ab4305eb485}'] = null;

	$has_stage_id_3 = false;

	foreach($item['items'][0]['Stages'] as $stage_i => $stage) {
		unset($item['items'][0]['Stages'][$stage_i]['displaystring']);

		if($stage['id'] == 4 || $stage['id'] == 5 || $stage['id'] == 10) {
			unset($item['items'][0]['Stages'][$stage_i]);
		}

		if($stage['id'] == 3) {
			$has_stage_id_3 = true;
		}
	}

	if(!$has_stage_id_3) {
		$item['items'][0]['Stages'][] = array(
			'id' => 3
		);
	}

	$item['items'][0]['Stages'] = array_values($item['items'][0]['Stages']);

	$ch = curl_init('https://dam.rex3.com/CIP/metadata/setfieldvalues/_topps_production?field={faf58d22-15ab-40ad-8df5-8cbd586b77c2}');
	curl_setopt_array($ch, array(
		CURLOPT_POST => TRUE,
		CURLOPT_RETURNTRANSFER => TRUE,
		CURLOPT_HTTPHEADER => array(
			'Content-Type: application/json'
		),
		CURLOPT_POSTFIELDS => json_encode($item),
        CURLOPT_SSL_VERIFYPEER => 0,
	));

	$response = curl_exec($ch);

	if($response === FALSE){
		error_log(curl_error($ch));
	}

	/*
	echo "<pre>";
	print_r($item);
	print_r(json_decode($response, TRUE));
	*/
}
