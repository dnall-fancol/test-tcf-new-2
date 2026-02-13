<?php
	require_once('class.CardPanels.php');
	require_once('class.CardPanelOptions.php');
	require_once('class.CardPanelOptionLists.php');
	require_once('../api/setOrientationFromCropsterToOsle.php');

	class CardPanelOptionSetters {

		public function setOptions( $cropsterData ){
			$subsetPanelOptionsTable = new SubsetPanelOptions();
			$cardPanelOptionsTable 		= new CardPanelOptions();



		//		var_dump( $cropsterData);
		//		return $response;



			foreach( $cropsterData->cardPanelOptions as $key => $value  ){
				$cpo = $cropsterData->cardPanelOptions[$key];
				if( $cpo['label'] == "" ) {
					continue;
				}
				$subsetPanelOption = $subsetPanelOptionsTable->fetchById($cpo['subsetPanelOptionId']);
				$cardPanelOption = $cardPanelOptionsTable->fetchById( $subsetPanelOption['card_panel_option_id'] );


			//	echo $this->$cardPanelOption['setter_method'];

				$this->$cardPanelOption['setter_method']( $cpo, $subsetPanelOption, $cropsterData );
			}
		}

		public function setOrientation( $cpo, $subsetPanelOption, $cropsterData ){
			$cardPanelsTable = new CardPanels();
			$new_orientation = $cpo['value'];
			$cardPanel = $cardPanelsTable->fetchById( $cropsterData->card_panel_id );
			$old_orientation = $cardPanel->orientation;

			setOrientationFromCropsterToOSLE($cardPanel->id, $new_orientation, $old_orientation, $cropsterData->userId);
			return;
		}

		public function setLogoPosition( $cpo, $subsetPanelOption, $cropsterData ){
            $cardPanelId = $cropsterData->card_panel_id;

			$cardPanelsTable = new CardPanels();
			$cardPanel = $cardPanelsTable->fetchById($cropsterData->card_panel_id);

			$userId = $cropsterData->userId;

			if( $subsetPanelOption['card_panel_side'] == "F" ){
				$cardPanel->logo_position_front = $cpo['value'];
			}else{
				$cardPanel->logo_position_back = $cpo['value'];
			}

			try{
				$cardPanel->save();
			}catch( Exception  $e){
				print_r($e);
			}
			return;

		}
		public function setFrameOverride( $cpo, $subsetPanelOption, $cropsterData ){
			$cardPanelsTable = new CardPanels();
			$cardPanel = $cardPanelsTable->fetchById($cropsterData->card_panel_id);
			if( $subsetPanelOption['card_panel_side'] == "F" ){
				$cardPanel->frame_override_front = $cpo['value'];
			}else{
				$cardPanel->frame_override_back = $cpo['value'];
			}
			try{
				$cardPanel->save();
			}catch( Exception  $e){
				print_r($e);
			}
			return;
		}

//		public function setFrameOverrideFront( $cpo, $cropsterData ){
//			$cardPanelsTable = new CardPanels();
//			$cardPanel = $cardPanelsTable->fetchById($cropsterData->card_panel_id);
//			$cardPanel->frame_override_front = $cpo['value'];
//			try{
//				$cardPanel->save();
//			}catch( Exception  $e){
//				print_r($e);
//			}
//			return;
//		}
//
//		public function setFrameOverrideBack( $cpo, $cropsterData ){
//			$cardPanelsTable = new CardPanels();
//			$cardPanel = $cardPanelsTable->fetchById($cropsterData->card_panel_id);
//			$cardPanel->frame_override_back = $cpo['value'];
//			try{
//				$cardPanel->save();
//			}catch( Exception  $e){
//				print_r($e);
//			}
//		}

	}
?>