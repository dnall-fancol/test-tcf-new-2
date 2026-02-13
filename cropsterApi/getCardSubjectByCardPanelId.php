<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');

$cardPanelId = null;
$cropsterApi = new CropsterAPI();

				//get the project id
				if (!empty($_REQUEST['cardPanelId'])){
					$cardPanelId = $_REQUEST['cardPanelId'];
				}
				
				
				
				try{
					set_time_limit(120);
					$cardPanelData = $cropsterApi->getCardSubjectByCardPanelId( $cardPanelId );
					header('Content-type: text/xml');
					header('Pragma: no-cache');
					echo $cardPanelData;
				}catch (Exception $e){
					$cropsterApi->displayError($e->getMessage());
				}


?>
