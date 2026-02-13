<?php
require_once('class.Cards.php');
require_once('class.CardPanels.php');
require_once('class.CardImages.php');
require_once('class.CardSubjects.php');
require_once('class.Projects.php');
require_once('class.Components.php');
require_once('class.Subsets.php');
require_once('class.CardPanels.php');
require_once('class.SubsetPanels.php');
require_once('class.CardImageLockedException.php');
require_once('class.CumulusAssetRecords.php');
require_once('class.CropsterImageRecords.php');
require_once('class.SubsetPanelOptions.php');
require_once("class.UserRoles.php");
require_once("class.RolePermissions.php");
require_once("class.Resources.php");

require_once('../ProofReviewCenter/class.CardPanelSide.php');

class CropsterAPI
{
	public static function xmlencode($value)
	{
		$value = str_replace('&', '&amp;', $value);
		$value = str_replace('<', '&lt;', $value);
		$value = str_replace('>', '&gt;', $value);
		$value = str_replace('"', '&quot;', $value);
		$value = str_replace("'", '&apos;', $value);

		return $value;
	}


	public static function displayError($error)
	{
		header('Content-type: text/xml');
		header('Pragma: no-cache');

		echo CropsterAPI::getErrorXML($error);

		exit;
	}


	public static function getErrorXML($error)
	{
		return '<?xml version="1.0" encoding="UTF-8" ?>
		<project>
			<error>1</error>
			<message>' . CropsterAPI::xmlencode($error) . '</message>
		</project>
		';
	}


	public function getProjectsForCropster(){
		$projectsTable = new Projects();
		$projects = $projectsTable->fetchActiveAndNotShipped();

		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');
		$xml->startElement('projects');

		if ($projects)
		{
			foreach ($projects as $project)
			{
				$projectIds[$project->code] = $project->id;
				$projectNames[$project->code] = $project->name;
			}

			ksort($projectIds);

			foreach ($projectIds as $projectCode => $projectId)
			{
				$xml->startElement('project');
				$xml->writeAttribute('id', utf8_encode($projectId));
				$xml->writeAttribute('projectcode', utf8_encode($projectCode));
				$xml->writeCData(utf8_encode($projectCode . ' - ' . $projectNames[$projectCode]));
				$xml->endElement(); //project
			}
		}

		$xml->endElement(); //projects
		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //root

		return $xml->outputMemory();
	}

	public function getProjects()	{
		$projectsTable = new Projects();
		$projects = $projectsTable->fetchActive();

		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('projects');

			if ($projects){
				foreach ($projects as $project){
					$xml->startElement('project');
						$xml->writeAttribute('id', utf8_encode($project->id));
	 					$xml->writeCData(utf8_encode($project->name));
					$xml->endElement(); //project
				}
			}
	        $xml->writeElement('error', '0');
			$xml->writeElement('message', '');
        $xml->endElement(); //result

		return $xml->outputMemory();
	}

    public function getComponents($projectId) {
		if (!$projectId){
			throw new Exception('Missing parameter: projectId');
		}
        $componentsTable = new Components();
		$components = $componentsTable->fetchByProject($projectId);
        $xml = new xmlWriter();
		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('components');
			if ($components){
				foreach ($components as $component){
					$xml->startElement('component');
						$xml->writeAttribute('id', utf8_encode($component->id));
						$xml->writeCData(utf8_encode($component->name));
					$xml->endElement();
				}
			}
	        $xml->writeElement('error', '0');
			$xml->writeElement('message', '');
		$xml->endElement(); //components
		return $xml->outputMemory();
    }

    public function getSubsets($componentId) {
		if (!$componentId){
			throw new Exception('Missing parameter: componentId');
		}

        $subsetsTable = new Subsets();
		$subsets = $subsetsTable->fetchByComponent($componentId);

        $xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
       // $xml->startElement('root');
		$xml->startElement('subsets');

		if ($subsets){
			foreach ($subsets as $subset){
				$xml->startElement('subset');
				$xml->writeAttribute('id', utf8_encode($subset->id));
                        $xml->writeCData(utf8_encode($subset->name));
				$xml->endElement();
			}
		}

        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //subsets
      //  $xml->endElement(); //root

		return $xml->outputMemory();
    }

    public function getCards($subsetId) {
		if (!$subsetId){
			throw new Exception('Missing parameter: subsetId');
		}

        $cardsTable = new Cards();
		$cards = $cardsTable->fetchBySubset($subsetId);

        $xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('cards');

		if ($cards){
			foreach ($cards as $card){
				$xml->startElement('card');
				$xml->writeAttribute('id', utf8_encode($card->id));
                    $xml->startElement('subset_id');
                        $xml->writeCData(utf8_encode($card->subset_id));
                    $xml->endElement();

    				$xml->startElement('topps_card_id');
                        $xml->writeCData(utf8_encode($card->topps_card_id));
                    $xml->endElement();

                    $xml->startElement('active');
                        $xml->writeCData(utf8_encode($card->active));
                    $xml->endElement();
				$xml->endElement();
			}
		}

		$xml->endElement(); //cards
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //root

		return $xml->outputMemory();
    }






    public function getCardSubjectByCardPanelId( $cardPanelId){
		//error if no card panel id
		if (!$cardPanelId){
			throw new Exception('Missing parameter: cardPanelId');
		}
					    	$cardSubjectsTable = new CardSubjects();
					    	$cardSubjects = $cardSubjectsTable->fetchByCardPanelId( $cardPanelId );

							$xml = new xmlWriter();
							$xml->openMemory();
							$xml->startDocument('1.0', 'UTF-8');
							$xml->startElement('root');
								$xml->startElement('subjects');
									foreach ( $cardSubjects as $row ){
										$xml->startElement('subject');
											$xml->startElement('id');
		                      					$xml->writeCData(utf8_encode( $row->id ));
											$xml->endElement(); //id
											$xml->startElement('first_name');
		                      					$xml->writeCData(utf8_encode( $row->first_name ));
											$xml->endElement(); //first_name
											$xml->startElement('last_name');
		                      					$xml->writeCData(utf8_encode( $row->last_name ));
											$xml->endElement(); //last_name
											$xml->startElement('team');
		                      					$xml->writeCData(utf8_encode( $row->team ));
											$xml->endElement(); //team
										$xml->endElement(); //subject
									}
								$xml->endElement(); //subjects
							//dt_updated
							//card_panel_id
							//subject_number
							//plate_number
							//card_number
							//position
							//card_title
							//form
							//orientation
							//board
							//inactive
							//legal
							//rex_var_1
							//rex_var_2
							//rex_var_3
							//rex_var_4
							//rex_var_5
							//rex_var_6
							//rex_var_7
							//rex_var_8
							//rex_var_9
							//rex_var_10
							//pickup_image_front
							//pickup_image_back
							//pickup_variable_front
							//pickup_variable_back
							//pickup_card_front
							//pickup_card_back
							//updated_by
							//date_added


			//				$projectCode = $projectsTable->getProjectIdBySubsetid( $cardPanelId, 'code'  );
			//
			//				$cards = $cardsTable->fetchBySubset($subsetId, true);
			//				if( $cards ){
			//								$xml->writeAttribute( 'topps_card_id', utf8_encode( $card->topps_card_id ) );
			//								$xml->writeAttribute( 'projectCode', utf8_encode( $projectCode ) );
			//
			//
			//				}
							$xml->writeElement('error', '0');
							$xml->writeElement('message', '');
							$xml->endElement(); //root
							return $xml->outputMemory();
    }




    public function getCardImageDataByCardPanelId( $cardPanelId ){
		if ( !is_numeric( $cardPanelId ) ){
			throw new Exception('Missing parameter: cardPanelId');
		}

    	$projectsTable = new Projects();
		$subsetTable = new Subsets();
		$subsetPanelTable = new SubsetPanels();
		$subsetPanelOptions = new SubsetPanelOptions();
		$componentTable = new Components();
		$cardPanelsTable = new CardPanels();
		$cardImagesTable = new CardImages();
		$cardSubjectsTable = new CardSubjects();
		$cardSubjectsTable = new CardSubjects();
		$cardsTable = new Cards();
		$xml = new xmlWriter();
		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');

		$cardPanel = $cardPanelsTable->fetchById($cardPanelId);
		$subsetPanel = $subsetPanelTable->fetchById( $cardPanel->subset_panel_id );
		$subset = $subsetTable->fetchById( $subsetPanel->subset_id );
		$component = $componentTable->fetchById( $subset->component_id );
		$projectCode = $projectsTable->getProjectIdBySubsetid( $subsetPanel->subset_id, 'code'  );
		$cardImages = $cardImagesTable->fetchByPanelId( $cardPanel->id );

			$xml->startElement('subset_panel_id');
				$xml->writeCData(utf8_encode(trim($cardPanel->subset_panel_id)));
			$xml->endElement(); //subset_panel_id




			$xml->startElement('subset_id');
				$xml->writeCData(utf8_encode(trim($subsetPanel->subset_id)));; // might not ened this node
			$xml->endElement(); //subset_id



			$xml->startElement('subset_name');
				$xml->writeCData(utf8_encode(trim($subset->name)));
			$xml->endElement(); //subset_name

			//id dt_updated subset_id panel_code panel_name updated_by




			$xml->startElement('component_id');
				$xml->writeCData(utf8_encode(trim($component->id))); // might not ened this node
			$xml->endElement(); //component_id

			$xml->startElement('component_name');
				$xml->writeCData(utf8_encode(trim($component->name)));
			$xml->endElement(); //component_name

			// subset id --- 541
			// subset panel id ---669
			// card panel id ---- 24184
			// card id ---------22119


			$xml->startElement('cropster_lock_front');
				$xml->writeCData(utf8_encode(trim(  $cardPanel->cropster_lock_front  )));
			$xml->endElement(); //cropster_lock_front

			$xml->startElement('cropster_lock_back');
				$xml->writeCData(utf8_encode(trim(  $cardPanel->cropster_lock_back  )));
			$xml->endElement(); //cropster_lock_back

			$xml->startElement('cropster_hide_front');
				$xml->writeCData(utf8_encode(trim(  $cardPanel->cropster_hide_front  )));
			$xml->endElement(); //cropster_hide_front

			$xml->startElement('cropster_hide_back');
				$xml->writeCData(utf8_encode(trim(  $cardPanel->cropster_hide_back  )));
			$xml->endElement(); //cropster_hide_back

			$xml->startElement('orientation');
				$xml->writeCData(utf8_encode(trim(  $cardPanel->orientation  )));
			$xml->endElement(); //orientation

			$xml->startElement('default_frame_front_vertical');
				$xml->writeCData(utf8_encode(trim(  $subsetPanel->default_frame_front_vertical  )));
			$xml->endElement(); //default_frame_front_vertical

			$xml->startElement('default_frame_front_horizontal');
				$xml->writeCData(utf8_encode(trim($subsetPanel->default_frame_front_horizontal)));
			$xml->endElement(); //default_frame_front_horizontal

			$xml->startElement('default_frame_back_vertical');
				$xml->writeCData(utf8_encode(trim($subsetPanel->default_frame_back_vertical)));
			$xml->endElement(); //default_frame_back_vertical

			$xml->startElement('default_frame_back_horizontal');
				$xml->writeCData(utf8_encode(trim($subsetPanel->default_frame_back_horizontal)));
			$xml->endElement(); //default_frame_back_horizontal



			$xml->startElement('projectCode');
				$xml->writeCData(utf8_encode(trim($projectCode)));
			$xml->endElement(); //projectCode

			$xml->startElement('num_images_front');
				$xml->writeCData(utf8_encode(trim($subsetPanel->num_images_front)));
			$xml->endElement(); //num_images_front

			$xml->startElement('num_images_back');
				$xml->writeCData(utf8_encode(trim($subsetPanel->num_images_back)));
			$xml->endElement(); //num_images_back



			$xml->startElement('logo_position_front');
				$xml->writeCData(utf8_encode(trim($cardPanel->logo_position_front)));
			$xml->endElement(); //logo_position_front

			$xml->startElement('logo_position_back');
				$xml->writeCData(utf8_encode(trim($cardPanel->logo_position_back)));
			$xml->endElement(); //logo_position_back




			$xml->startElement('cropped_by_front');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropped_by_front)));
			$xml->endElement(); //cropped_by_front

			$xml->startElement('cropped_by_back');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropped_by_back)));
			$xml->endElement(); //cropped_by_back

			$xml->startElement('cropster_note_front');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropster_note_front)));
			$xml->endElement(); //cropster_note_front

			$xml->startElement('cropster_note_back');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropster_note_back)));
			$xml->endElement(); //cropster_note_back

			$xml->startElement('cropped_date_front');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropped_date_front)));
			$xml->endElement(); //cropped_date_front

			$xml->startElement('cropped_date_back');
				$xml->writeCData(utf8_encode(trim($cardPanel->cropped_date_back)));
			$xml->endElement(); //cropped_date_back

						$xml->startElement('frame_override_front');
							$xml->writeCData(utf8_encode(trim($cardPanel->frame_override_front)));
						$xml->endElement(); //frame_override_front

						$xml->startElement('frame_override_back');
							$xml->writeCData(utf8_encode(trim($cardPanel->frame_override_back)));
						$xml->endElement(); //frame_override_back

			$xml->startElement('subset_panel_options');
			//	$subsetPanelOption = $subsetPanelOptions->fetchXMLBySubsetPanelId( $cardPanel['subset_panel_id'] );
				$xml->writeRaw( $subsetPanelOptions->fetchXMLByCardPanel( $cardPanel  ) );
			$xml->endElement(); //subset_panel_options


			$xml->startElement('images');

//			$xml->startElement('cardPanelsId');
//				$xml->writeCData(utf8_encode(trim($cardPanels->id)));
//			$xml->endElement(); //cardPanelsId

				foreach ( $cardImages as $cardImage ){

					$xml->startElement('image');



						$projectCode = $projectsTable->getProjectIdBySubsetid( $subsetPanel->subset_id, 'code'  );
						$xml->startElement('projectCode');
							$xml->writeCData(utf8_encode(trim($projectCode)));
						$xml->endElement(); //projectCode

						$card = $cardsTable->fetchById($cardPanel->card_id, true);
						$xml->startElement('topps_card_id');
							$xml->writeCData(utf8_encode(trim($card->topps_card_id)));
						$xml->endElement(); //topps_card_id

						$xml->startElement('panel_code');
							$xml->writeCData(utf8_encode(trim($subsetPanel->panel_code)));
						$xml->endElement(); //panel_code


						$xml->startElement('card_panel_side');
							$xml->writeCData(utf8_encode(trim($cardImage->card_panel_side)));
						$xml->endElement(); //card_panel_side

						$xml->startElement('cardImage_id');
							$xml->writeCData(utf8_encode(trim($cardImage->id)));
						$xml->endElement(); //cardImage_id



						$xml->startElement('card_panel_id');
							$xml->writeCData(utf8_encode(trim($cardImage->card_panel_id)));
						$xml->endElement(); //card_panel_id

						$xml->startElement('card_subject_id');
							$xml->writeCData(utf8_encode(trim($cardImage->card_subject_id)));
						$xml->endElement(); //card_subject_id

						$xml->startElement('image_received');
							$xml->writeCData(utf8_encode(trim($cardImage->image_received)));
						$xml->endElement(); //image_received

						$xml->startElement('pickup_image');
							$xml->writeCData(utf8_encode(trim($cardImage->pickup_image)));
						$xml->endElement(); //pickup_image

						$xml->startElement('locked_for_retouching');
							$xml->writeCData(utf8_encode(trim($cardImage->locked_for_retouching)));
						$xml->endElement(); //locked_for_retouching

						$xml->startElement('hide_from_cropster');
							$xml->writeCData(utf8_encode(trim($cardImage->hide_from_cropster)));
						$xml->endElement(); //hide_from_cropster

						$xml->startElement('override_frame_name');
							$xml->writeCData(utf8_encode(trim($cardImage->override_frame_name)));
						$xml->endElement(); //override_frame_name

						$xml->startElement('dt_updated');
							$xml->writeCData(utf8_encode(trim($cardImage->dt_updated)));
						$xml->endElement(); //dt_updated

						$xml->startElement('image_position');
							$xml->writeCData(utf8_encode(trim($cardImage->image_position)));
						$xml->endElement(); //image_position


						//add associated card subject node if one exist
						$cardSubjectSelect = $cardSubjectsTable->select()
															   ->where('card_panel_id = ?', $cardImage->card_panel_id)
															   ->where('subject_number = ?', $cardImage->card_subject_number)
															   ->order('plate_number')
															   ->limit(1);
						$cardSubject = $cardSubjectsTable->fetchRow($cardSubjectSelect);
						if ($cardSubject)
						{
							$xml->startElement('subject');

							$subjectArray = $cardSubject->toArray();

							foreach ($subjectArray as $col => $val)
							{
								$xml->startElement(utf8_encode(trim($col)));
									$xml->writeCData(utf8_encode(trim($val)));
								$xml->endElement(); //image_position
							}

							$xml->endElement(); //imageURL
						}



					$xml->startElement('cropster');

						$cropsterData = @simplexml_load_string(trim($cardImage->cropster_data));

						if ($cropsterData)
						{
							$xml->writeElement('zoom', utf8_encode($cropsterData->zoom));
							$xml->writeElement('rotate', utf8_encode($cropsterData->rotate));
							$xml->startElement('crop');
								$xml->writeElement('left_x', utf8_encode($cropsterData->crop->left_x));
								$xml->writeElement('left_y', utf8_encode($cropsterData->crop->left_y));
								$xml->writeElement('right_x', utf8_encode($cropsterData->crop->right_x));
								$xml->writeElement('right_y', utf8_encode($cropsterData->crop->right_y));
							$xml->endElement(); //crop
							//$xml->writeElement('notes', utf8_encode($cropsterData->notes));
							$xml->writeElement('notes', utf8_encode($cardImage->cropster_notes));

							$xml->startElement('cropsterImageWidth');
								$xml->writeCData(utf8_encode($cropsterData->cropsterImage->width));
							$xml->endElement(); //cropsterImageWidth
							$xml->startElement('cropsterImageHeight');
								$xml->writeCData(utf8_encode($cropsterData->cropsterImage->height));
							$xml->endElement(); //cropsterImageHeight


							$xml->startElement('updated_by');
								$xml->writeCData(utf8_encode(trim($cardImage->updated_by)));
							$xml->endElement(); //updated_by
						}
					$xml->endElement(); //cropster

					$xml->endElement(); //subjects

				}
			$xml->endElement(); //subjects


        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //root
		return $xml->outputMemory();
    }


    public function getCardPanelSideData( $cardPanelId, $cardPanelSide = null ){
		if ( !is_numeric( $cardPanelId ) ){
			throw new Exception('Missing parameter: cardPanelId');
		}
		if ( !is_null($cardPanelSide)) {
			$cardPanelSide = strtoupper($cardPanelSide);
		}

		$output = array();

    	$projectsTable = new Projects();
		$subsetTable = new Subsets();
		$subsetPanelTable = new SubsetPanels();
		$subsetPanelOptions = new SubsetPanelOptions();
		$componentTable = new Components();
		$cardPanelsTable = new CardPanels();
		$cardImagesTable = new CardImages();
		$cardSubjectsTable = new CardSubjects();
		$cardSubjectsTable = new CardSubjects();
		$cardsTable = new Cards();

		$cardPanel = $cardPanelsTable->fetchById($cardPanelId);
		$subsetPanel = $subsetPanelTable->fetchById( $cardPanel->subset_panel_id );
		$subset = $subsetTable->fetchById( $subsetPanel->subset_id );
		$component = $componentTable->fetchById( $subset->component_id );
		$projectCode = $projectsTable->getProjectIdBySubsetid( $subsetPanel->subset_id, 'code'  );
		$cardImages = $cardImagesTable->fetchByPanelId( $cardPanel->id );
		$card = $cardsTable->fetchById($cardPanel->card_id, true);

		$output['subset_panel_id']=(utf8_encode(trim($cardPanel->subset_panel_id)));
		$output['subset_id']=(utf8_encode(trim($subsetPanel->subset_id)));
		$output['subset_name']=(utf8_encode(trim($subset->name)));
		$output['component_id']=(utf8_encode(trim($component->id)));
		$output['component_name']=(utf8_encode(trim($component->name)));
		$output['orientation']=(utf8_encode(trim(  $cardPanel->orientation  )));
		$output['projectCode']=(utf8_encode(trim($projectCode)));
		$output['project_code']=(utf8_encode(trim($projectCode)));
		$output['card_panel_code']=(utf8_encode(trim($subsetPanel->panel_code)));
		$output['topps_card_id']=(utf8_encode(trim($card->topps_card_id)));
		if ($cardPanelSide == 'F') {
			$output['card_panel_side']='F';
			$output['cropster_lock']=(utf8_encode(trim(  $cardPanel->cropster_lock_front  )));
			$output['cropster_hide']=(utf8_encode(trim(  $cardPanel->cropster_hide_front  )));
			$output['default_frame_vertical']=(utf8_encode(trim(  $subsetPanel->default_frame_front_vertical  )));
			$output['default_frame_horizontal']=(utf8_encode(trim($subsetPanel->default_frame_front_horizontal)));
			$output['num_images']=(utf8_encode(trim($subsetPanel->num_images_front)));
			$output['logo_position']=(utf8_encode(trim($cardPanel->logo_position_front)));
			$output['cropped_by']=(utf8_encode(trim($cardPanel->cropped_by_front)));
			$output['cropster_note']=(utf8_encode(trim($cardPanel->cropster_note_front)));
			$output['cropped_date']=(utf8_encode(trim($cardPanel->cropped_date_front)));
			$output['frame_override']=(utf8_encode(trim($cardPanel->frame_override_front)));
		} else if ($cardPanelSide == 'B') {
			$output['card_panel_side']='B';
			$output['cropster_lock']=(utf8_encode(trim(  $cardPanel->cropster_lock_back  )));
			$output['cropster_hide']=(utf8_encode(trim(  $cardPanel->cropster_hide_back  )));
			$output['default_frame_vertical']=(utf8_encode(trim($subsetPanel->default_frame_back_vertical)));
			$output['default_frame_horizontal']=(utf8_encode(trim($subsetPanel->default_frame_back_horizontal)));
			$output['num_images']=(utf8_encode(trim($subsetPanel->num_images_back)));
			$output['logo_position']=(utf8_encode(trim($cardPanel->logo_position_back)));
			$output['cropped_by']=(utf8_encode(trim($cardPanel->cropped_by_back)));
			$output['cropster_note']=(utf8_encode(trim($cardPanel->cropster_note_back)));
			$output['cropped_date']=(utf8_encode(trim($cardPanel->cropped_date_back)));
			$output['frame_override']=(utf8_encode(trim($cardPanel->frame_override_back)));
		} else {
			$output['cropster_lock_front']=(utf8_encode(trim(  $cardPanel->cropster_lock_front  )));
			$output['cropster_lock_back']=(utf8_encode(trim(  $cardPanel->cropster_lock_back  )));
			$output['cropster_hide_front']=(utf8_encode(trim(  $cardPanel->cropster_hide_front  )));
			$output['cropster_hide_back']=(utf8_encode(trim(  $cardPanel->cropster_hide_back  )));
			$output['default_frame_front_vertical']=(utf8_encode(trim(  $subsetPanel->default_frame_front_vertical  )));
			$output['default_frame_front_horizontal']=(utf8_encode(trim($subsetPanel->default_frame_front_horizontal)));
			$output['default_frame_back_vertical']=(utf8_encode(trim($subsetPanel->default_frame_back_vertical)));
			$output['default_frame_back_horizontal']=(utf8_encode(trim($subsetPanel->default_frame_back_horizontal)));
			$output['num_images_front']=(utf8_encode(trim($subsetPanel->num_images_front)));
			$output['num_images_back']=(utf8_encode(trim($subsetPanel->num_images_back)));
			$output['logo_position_front']=(utf8_encode(trim($cardPanel->logo_position_front)));
			$output['logo_position_back']=(utf8_encode(trim($cardPanel->logo_position_back)));
			$output['cropped_by_front']=(utf8_encode(trim($cardPanel->cropped_by_front)));
			$output['cropped_by_back']=(utf8_encode(trim($cardPanel->cropped_by_back)));
			$output['cropster_note_front']=(utf8_encode(trim($cardPanel->cropster_note_front)));
			$output['cropster_note_back']=(utf8_encode(trim($cardPanel->cropster_note_back)));
			$output['cropped_date_front']=(utf8_encode(trim($cardPanel->cropped_date_front)));
			$output['cropped_date_back']=(utf8_encode(trim($cardPanel->cropped_date_back)));
			$output['frame_override_front']=(utf8_encode(trim($cardPanel->frame_override_front)));
			$output['frame_override_back']=(utf8_encode(trim($cardPanel->frame_override_back)));
		}

		$panelOptions = @simplexml_load_string('<root>' . trim($subsetPanelOptions->fetchXMLByCardPanel($cardPanel)) . '</root>');

		$output['subset_panel_options_front'] = array();
		$output['subset_panel_options_back'] = array();

		if ($panelOptions) {
			foreach ($panelOptions->subset_panel_option as $panelOption) {
				foreach ($panelOption->attributes() as $key => $val) {
					$optionAttrbutes[$key] = (string) $val;
				}

				$frontOptions = array();
				foreach ($panelOption->front->options->option as $option) {
					foreach ($option->attributes() as $key => $val) {
						$frontOption[$key] = (string) $val;
					}
					$frontOptions[] = $frontOption;
				}

				$backOptions = array();
				foreach ($panelOption->back->options->option as $option) {
					foreach ($option->attributes() as $key => $val) {
						$backOption[$key] = (string) $val;
					}
					$backOptions[] = $backOption;
				}

				if ($frontOptions) {
					$tmp = $optionAttrbutes;
					$tmp['options'] = $frontOptions;
					$output['subset_panel_options_front'][] = $tmp;
				}

				if ($backOptions) {
					$tmp = $optionAttrbutes;
					$tmp['options'] = $backOptions;
					$output['subset_panel_options_back'][] = $tmp;
				}
			}

		}

		if ($cardPanelSide == 'F') {
			$output['subset_panel_options'] = $output['subset_panel_options_front'];
			unset($output['subset_panel_options_front']);
			unset($output['subset_panel_options_back']);
		} else if ($cardPanelSide == 'B') {
			$output['subset_panel_options'] = $output['subset_panel_options_back'];
			unset($output['subset_panel_options_front']);
			unset($output['subset_panel_options_back']);
		}

		$output['images_front'] = array();
		$output['images_back'] = array();
		foreach ( $cardImages as $cardImageKey => $cardImage ){
			$imageArrayName = 'images_front';
			if (strtoupper(trim($cardImage->card_panel_side)) == 'B') {
				$imageArrayName = 'images_back';
			}
			$projectCode = $projectsTable->getProjectIdBySubsetid( $subsetPanel->subset_id, 'code'  );
			$output[$imageArrayName][$cardImageKey]['projectCode']=(utf8_encode(trim($projectCode)));
			$output[$imageArrayName][$cardImageKey]['topps_card_id']=(utf8_encode(trim($card->topps_card_id)));
			$output[$imageArrayName][$cardImageKey]['panel_code']=(utf8_encode(trim($subsetPanel->panel_code)));
			$output[$imageArrayName][$cardImageKey]['card_panel_side']=(utf8_encode(trim($cardImage->card_panel_side)));
			$output[$imageArrayName][$cardImageKey]['cardImage_id']=(utf8_encode(trim($cardImage->id)));
			$output[$imageArrayName][$cardImageKey]['card_panel_id']=(utf8_encode(trim($cardImage->card_panel_id)));
			$output[$imageArrayName][$cardImageKey]['card_subject_id']=(utf8_encode(trim($cardImage->card_subject_id)));
			$output[$imageArrayName][$cardImageKey]['image_received']=(utf8_encode(trim($cardImage->image_received)));
			$output[$imageArrayName][$cardImageKey]['pickup_image']=(utf8_encode(trim($cardImage->pickup_image)));
			$output[$imageArrayName][$cardImageKey]['locked_for_retouching']=(utf8_encode(trim($cardImage->locked_for_retouching)));
			$output[$imageArrayName][$cardImageKey]['hide_from_cropster']=(utf8_encode(trim($cardImage->hide_from_cropster)));
			$output[$imageArrayName][$cardImageKey]['override_frame_name']=(utf8_encode(trim($cardImage->override_frame_name)));
			$output[$imageArrayName][$cardImageKey]['dt_updated']=(utf8_encode(trim($cardImage->dt_updated)));
			$output[$imageArrayName][$cardImageKey]['image_position']=(utf8_encode(trim($cardImage->image_position)));
			$output[$imageArrayName][$cardImageKey]['card_subject_number']=(utf8_encode(trim($cardImage->card_subject_number)));
			//add associated card subject node if one exist
			$cardSubjectSelect = $cardSubjectsTable->select()
												   ->where('card_panel_id = ?', $cardImage->card_panel_id)
												   ->where('subject_number = ?', $cardImage->card_subject_number)
												   ->order('plate_number')
												   ->limit(1);
			$cardSubject = $cardSubjectsTable->fetchRow($cardSubjectSelect);
			if ($cardSubject)
			{
				foreach ($cardSubject->toArray() as $col => $val)
				{
					$output[$imageArrayName][$cardImageKey]['subject'][utf8_encode(trim($col))]=(utf8_encode(trim($val)));
				}
			}
			$cropsterData = @simplexml_load_string(trim($cardImage->cropster_data));
			if ($cropsterData)
			{
				if ($cropsterData->rotate > 180) {
					$cropsterData->rotate = (float) $cropsterData->rotate - 360.0;
				}
				$output[$imageArrayName][$cardImageKey]['cropster']['zoom']= (utf8_encode($cropsterData->zoom));
				$output[$imageArrayName][$cardImageKey]['cropster']['rotate']= (utf8_encode($cropsterData->rotate));
					$output[$imageArrayName][$cardImageKey]['cropster']['crop']['left_x']= (utf8_encode($cropsterData->crop->left_x));
					$output[$imageArrayName][$cardImageKey]['cropster']['crop']['left_y']= (utf8_encode($cropsterData->crop->left_y));
					$output[$imageArrayName][$cardImageKey]['cropster']['crop']['right_x']= (utf8_encode($cropsterData->crop->right_x));
					$output[$imageArrayName][$cardImageKey]['cropster']['crop']['right_y']= (utf8_encode($cropsterData->crop->right_y));
				$output[$imageArrayName][$cardImageKey]['cropster']['notes']= (utf8_encode($cardImage->cropster_notes));
				$output[$imageArrayName][$cardImageKey]['cropster']['cropsterImageWidth']=(utf8_encode($cropsterData->cropsterImage->width));
				$output[$imageArrayName][$cardImageKey]['cropster']['cropsterImageHeight']=(utf8_encode($cropsterData->cropsterImage->height));
				$output[$imageArrayName][$cardImageKey]['cropster']['updated_by']=(utf8_encode(trim($cardImage->updated_by)));
			} else {
				$output[$imageArrayName][$cardImageKey]['cropster'] = null;
			}
		}

		// reindex keys so all arrays start at zero
		$output['images_front'] = array_values($output['images_front']);
		$output['images_back'] = array_values($output['images_back']);

		if ($cardPanelSide == 'F') {
			$output['images'] = $output['images_front'];
			unset($output['images_front']);
			unset($output['images_back']);
		} else if ($cardPanelSide == 'B') {
			$output['images'] = $output['images_back'];
			unset($output['images_front']);
			unset($output['images_back']);
		}

		return $output;
    }



    public function getCardPanels($cardId) {
		if (!$cardId)
		{
			throw new Exception('Missing parameter: cardId');
		}

        $cardPanelsTable = new CardPanels();
		$cardPanels = $cardPanelsTable->fetchByCardId($cardId);

        $xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('panels');

		if ($cardPanels)
		{
			foreach ($cardPanels as $cardPanel)
			{
				$xml->startElement('panel');
				$xml->writeAttribute('id', utf8_encode($cardPanel->id));
                    $xml->startElement('card_id');
                        $xml->writeCData(utf8_encode($cardPanel->card_id));
                    $xml->endElement();

    				$xml->startElement('subset_panel_id');
                        $xml->writeCData(utf8_encode($cardPanel->subset_panel_id));
                    $xml->endElement();

                    $xml->startElement('orientation');
                        $xml->writeCData(utf8_encode($cardPanel->orientation));
                    $xml->endElement();
				$xml->endElement();
			}
		}

		$xml->endElement(); //card panels
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //root

		return $xml->outputMemory();
    }

    public function getCardImages($cardId) {
		if (!$cardId)
		{
			throw new Exception('Missing parameter: cardId');
		}

        $cardImagesTable = new CardImages();
		$cardImages = $cardImagesTable->fetchByCard($cardId);

        $xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('images');

		if ($cardImages)
		{
			foreach ($cardImages as $cardImage)
			{
				$xml->startElement('image');
				$xml->writeAttribute('id', utf8_encode($cardImage->id));
                    $xml->startElement('card_panel_id');
                        $xml->writeCData(utf8_encode($cardImage->card_panel_id));
                    $xml->endElement();

    				$xml->startElement('card_panel_side');
                        $xml->writeCData(utf8_encode($cardImage->card_panel_side));
                    $xml->endElement();

                    $xml->startElement('image_position');
                        $xml->writeCData(utf8_encode($cardImage->image_position));
                    $xml->endElement();

             //       $xml->startElement('card_subject_id');
             //           $xml->writeCData(utf8_encode($cardImage->card_subject_id));
             //       $xml->endElement();

                    $xml->startElement('cropster_data');
                        $xml->writeCData(utf8_encode($cardImage->cropster_data));
                    $xml->endElement();

                    $xml->startElement('cropster_notes');
                        $xml->writeCData(utf8_encode($cardImage->cropster_notes));
                    $xml->endElement();

                    $xml->startElement('image_received');
                        $xml->writeCData(utf8_encode($cardImage->image_received));
                    $xml->endElement();

                    $xml->startElement('pickup_image');
                        $xml->writeCData(utf8_encode($cardImage->pickup_image));
                    $xml->endElement();

                    $xml->startElement('locked_for_retouching');
                        $xml->writeCData(utf8_encode($cardImage->locked_for_retouching));
                    $xml->endElement();

                    $xml->startElement('needs_recropping');
                        $xml->writeCData(utf8_encode($cardImage->needs_recropping));
                    $xml->endElement();

                    $xml->startElement('needs_retouching');
                        $xml->writeCData(utf8_encode($cardImage->needs_retouching));
                    $xml->endElement();

                    $xml->startElement('override_frame_name');
                        $xml->writeCData(utf8_encode($cardImage->override_frame_name));
                    $xml->endElement();

                    $xml->startElement('hide_from_cropster');
                        $xml->writeCData(utf8_encode($cardImage->hide_from_cropster));
                    $xml->endElement();

                    $xml->startElement('dt_updated');
                        $xml->writeCData(utf8_encode($cardImage->dt_updated));
                    $xml->endElement();

				$xml->endElement();
			}
		}

		$xml->endElement(); //card images
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //root

		return $xml->outputMemory();
    }

	public function getCardImageData($cardImageId)
	{
	// V2 version
		if (!$cardImageId)
		{
			throw new Exception('Missing parameter: cardImageId');
		}

		//get card image record
		$ciTable = new CardImages();
		$ciSelect = $ciTable->select()->where('id = ?', $cardImageId);
		$cardImage = $ciTable->fetchRow($ciSelect);

		if (!$cardImage)
		{
			throw new Exception('Card Image not found with ID: ' . $cardImageId);
		}

		//get card panel record
		$cardPanelsTable = new CardPanels();
		$cardPanelSelect = $cardPanelsTable->select()->where('id = ?', $cardImage->card_panel_id);
		$cardPanel = $cardPanelsTable->fetchRow($cardPanelSelect);

		if (!$cardPanel)
		{
			throw new Exception('Card Panel not found with ID: ' . $cardImage->card_panel_id);
		}

		//get subset panel record
		$subsetPanelsTable = new SubsetPanels();
		$subsetPanelSelect = $subsetPanelsTable->select()->where('id = ?', $cardPanel->subset_panel_id);
		$subsetPanel = $subsetPanelsTable->fetchRow($subsetPanelSelect);

		if (!$subsetPanel)
		{
			throw new Exception('Subset Panel not found with ID: ' . $cardPanel->subset_panel_id);
		}

		//get card record
		$cardTable = new Cards();
		$cardSelect = $cardTable->select()->where('id = ?', $cardPanel->card_id);
		$card = $cardTable->fetchRow($cardSelect);

		if (!$card)
		{
			throw new Exception('Card not found with ID: ' . $cardPanel->card_id);
		}

		//get card subject record
		$cardSubjectsTable = new CardSubjects();


		//		if (strlen($cardImage->card_subject_id)){
		//			$cardSubjectSelect = $cardSubjectsTable->select()->where('id = ?', $cardImage->card_subject_id);
		//			$cardSubject = $cardSubjectsTable->fetchRow($cardSubjectSelect);
		//
		//			if (!$cardSubject){
		//				throw new Exception('Card Subject not found with ID: ' . $cardImage->card_subject_id);
		//			}
		//		}else{
		//			$cardSubject = $cardSubjectsTable->createRow();
		//		}


		//build the xml
		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('cardImage');
		$xml->writeAttribute('id', utf8_encode($cardImage->id));

			$xml->startElement('player');
			$xml->writeCData(utf8_encode(trim($cardSubject->first_name . ' ' . $cardSubject->last_name)));
			$xml->endElement(); //player

			$xml->startElement('team');
			$xml->writeCData(utf8_encode($cardSubject->team));
			$xml->endElement(); //team

			$imageURL = URL_GET_CROPSTER_IMAGE . '?imageName=' . urlencode($card->getProject()->code . '_' . $card->topps_card_id . $subsetPanel->panel_code . $cardImage->card_panel_side . $cardImage->image_position) . '&ts=' . time();

			$xml->startElement('imageURL');
			$xml->writeCData(utf8_encode($imageURL));
			$xml->endElement(); //imageURL

			$xml->startElement('thumbnailURL');
			$xml->writeCData(utf8_encode($imageURL));
			$xml->endElement(); //thumbnailURL

			$xml->startElement('cardBorderURL');
			$xml->writeCData(utf8_encode(URL_CROPSTER_FRAMES . '/' . $card->getProject()->code . '/' . $cardImage->getCardFrameName() . '?ts=' . time()));
			$xml->endElement(); //cardBorderURL

			$xml->startElement('cropster');

				$cropsterData = @simplexml_load_string(trim($cardImage->cropster_data));

				if ($cropsterData)
				{
					$xml->writeElement('zoom', utf8_encode($cropsterData->zoom));
					$xml->writeElement('rotate', utf8_encode($cropsterData->rotate));
					$xml->startElement('crop');
						$xml->writeElement('left_x', utf8_encode($cropsterData->crop->left_x));
						$xml->writeElement('left_y', utf8_encode($cropsterData->crop->left_y));
						$xml->writeElement('right_x', utf8_encode($cropsterData->crop->right_x));
						$xml->writeElement('right_y', utf8_encode($cropsterData->crop->right_y));
					$xml->endElement(); //crop
					$xml->writeElement('notes', utf8_encode($cropsterData->notes));

					$xml->startElement('cropsterImageWidth');
					$xml->writeCData(utf8_encode($cropsterData->cropsterImage->width));
					$xml->endElement(); //cropsterImageWidth
					$xml->startElement('cropsterImageHeight');
					$xml->writeCData(utf8_encode($cropsterData->cropsterImage->height));
					$xml->endElement(); //cropsterImageHeight
				}
			$xml->endElement(); //cropster

		$xml->startElement('locked');
		$xml->writeCData(utf8_encode($cardImage['locked_for_retouching']));
		$xml->endElement(); //locked

		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //cardImage

		return $xml->outputMemory();
	}


	public function getCropsterProjectData($projectId)
	{
		$components = array();
		$subsets = array();
		$cardImages = array();

		//error if no project id
		if (!$projectId)
		{
			throw new Exception('Missing parameter: projectId');
		}

		//get the project object
		$projects = new Projects();
		$project = $projects->fetchById($projectId);

		//error if no project
		if (!$project)
		{
			throw new Exception('Could not read project with ID: ' . $projectId);
		}

		//get the project data
		$components = $project->getComponents();
		$cardImages = $project->getCropsterImages();

		//build the xml
		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('project');
		$xml->writeAttribute('id', $project->id);
			$xml->startElement('name');
			$xml->writeCData($project->name);
			$xml->endElement(); //name

			//write components
			$xml->startElement('components');
			foreach ($components as $component)
			{
				$xml->startElement('component');
				$xml->writeAttribute('id', $component->id);
				$xml->writeAttribute('selected', '0');
				$xml->writeCData($component->name);
				$xml->endElement(); //component
			}
			$xml->endElement(); //components

			//write subsets
			$xml->startElement('subsets');
			foreach ($components as $component)
			{
				foreach ($component->getSubsets() as $subset)
				{
					$xml->startElement('subset');
					$xml->writeAttribute('id', $subset->id);
					$xml->writeAttribute('componentId', $subset->component_id);
					$xml->writeAttribute('selected', '0');
					$xml->writeCData($subset->name);
					$xml->endElement(); //subset
				}
			}
			$xml->endElement(); //subsets

			//write card images
			$xml->startElement('cardImages');
			foreach ($cardImages as $cardImage)
			{
				$xml->startElement('cardImage');
				$xml->writeAttribute('id', $cardImage['id']);

				$xml->startElement('cardId');
				$xml->writeCData($cardImage['card_id']);
				$xml->endElement(); //cardId

				$xml->startElement('toppsCardId');
				$xml->writeCData($cardImage['topps_card_id']);
				$xml->endElement(); //cardId

				$xml->startElement('cardNumber');
				$xml->writeCData($cardImage['card_number']);
				$xml->endElement(); //cardNumber

				$xml->startElement('panelCode');
				$xml->writeCData($cardImage['panel_code']);
				$xml->endElement(); //panelCode

				$xml->startElement('componentId');
				$xml->writeCData($cardImage['component_id']);
				$xml->endElement(); //componentId

				$xml->startElement('componentName');
				$xml->writeCData($cardImage['component_name']);
				$xml->endElement(); //componentId

				$xml->startElement('subsetId');
				$xml->writeCData($cardImage['subset_id']);
				$xml->endElement(); //subsetId

				$xml->startElement('subsetName');
				$xml->writeCData($cardImage['subset_name']);
				$xml->endElement(); //subsetId

				$xml->startElement('player');
				$xml->writeCData(trim($cardImage['first_name'] . ' ' . $cardImage['last_name']));
				$xml->endElement(); //player

				$xml->startElement('team');
				$xml->writeCData($cardImage['team']);
				$xml->endElement(); //team

				$xml->startElement('position');
				$xml->writeCData($cardImage['position']);
				$xml->endElement(); //team

				$xml->startElement('cardSide');
				$xml->writeCData($cardImage['card_panel_side']);
				$xml->endElement(); //cardSide

				$xml->startElement('imagePosition');
				$xml->writeCData($cardImage['image_position']);
				$xml->endElement(); //imagePosition

				$xml->startElement('thumbnailURL');

				$xml->writeCData(URL_GET_CROPSTER_IMAGE . '?imageName=' . urlencode($cardImage['image_name']));

				$xml->endElement(); //thumbnailURL

				$xml->startElement('reviewed');
					//if there is cropster data, then the image has been reviewed
					//if (strlen(trim($cardImage['cropster_data']))
					if ($cardImage['has_cropster_data']
						&& !$cardImage['needs_recropping'])
					{
						$xml->writeCData(1);
					}
					else
					{
						$xml->writeCData(0);
					}
				$xml->endElement(); //reviewed

				$xml->startElement('locked');
				$xml->writeCData($cardImage['locked_for_retouching']);
				$xml->endElement(); //locked

				$xml->endElement(); //cardImage
			}
			$xml->endElement(); //cardImages


		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //project

		return $xml->outputMemory();
	}

	public function getCardImagesByPanel( $subsetPanelId ){
		if (!$subsetPanelId){
			throw new Exception('Missing parameter: subsetPanelId');
		}
		$cardPanels = new CardPanels();
		$cPanels = $cardPanels->fetchBySubsetPanelId( $subsetPanelId );
		//build the xml
		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');
			$xml->startElement('cardPanels');
			$xml->writeAttribute('subset_panel_id', $subsetPanelId);
			foreach ($cPanels as $cPanel){
				$xml->startElement('cardPanel');
					$xml->writeAttribute('id', $cPanel->id);
					$xml->writeAttribute('card_id', $cPanel->card_id);
					$xml->writeAttribute('lock_variables', $cPanel->lock_variables);
					$xml->writeAttribute('orientation', $cPanel->orientation);
					$xml->writeAttribute('updated_by', $cPanel->updated_by);

					$xml->startElement('rampage_status');
						$xml->writeCData($cPanel->rampage_status);
					$xml->endElement(); //rampage_status
					$xml->startElement('board');
						$xml->writeCData($cPanel->board);
					$xml->endElement(); //board
					$xml->startElement('dt_updated');
						$xml->writeCData($cPanel->dt_updated);
					$xml->endElement(); //dt_updated


					$cardImages = new CardImages();
					$cImages = $cardImages->fetchByPanelId( $cPanel->id );
					$xml->startElement('cardImages');
						foreach ($cImages as $cImage){

							$xml->startElement('cardImage');
								$xml->writeAttribute('id', $cImage->id);
								//$xml->writeAttribute('card_panel_id', $cImage->card_panel_id);
								$xml->writeAttribute('card_panel_side', $cImage->card_panel_side);
								$xml->writeAttribute('image_position', $cImage->image_position);
								$xml->writeAttribute('hide_from_cropster', $cImage->hide_from_cropster);
								$xml->writeAttribute('locked_for_retouching', $cImage->locked_for_retouching);
								$xml->writeAttribute('needs_recropping', $cImage->needs_recropping);
								$xml->writeAttribute('needs_retouching', $cImage->needs_retouching);
								$xml->writeAttribute('updated_by', $cImage->updated_by);

								$xml->startElement('cropster_data');
									$xml->writeCData($cImage->cropster_data);
								$xml->endElement(); //cropster_data
								$xml->startElement('cropster_notes');
									$xml->writeCData($cImage->cropster_notes);
								$xml->endElement(); //cropster_notes
								$xml->startElement('image_received');
									$xml->writeCData($cImage->image_received);
								$xml->endElement(); //image_received
								$xml->startElement('pickup_image');
									$xml->writeCData($cImage->pickup_image);
								$xml->endElement(); //pickup_image
								$xml->startElement('override_frame_name');
									$xml->writeCData($cImage->override_frame_name);
								$xml->endElement(); //override_frame_name

						//		$xml->startElement('card_subject_id');
						//			$xml->writeCData($cImage->card_subject_id);
						//		$xml->endElement(); //card_subject_id

								$xml->startElement('dt_updated');
									$xml->writeCData($cImage->dt_updated);
								$xml->endElement(); //dt_updated
							$xml->endElement(); //cardImage
						}
					$xml->endElement(); //cardImages
				$xml->endElement(); //cardPanel
			}
			$xml->endElement(); //cardPanels
			//$query = "SELECT * FROM card_images WHERE card_panel_id=$cImage->card_id ORDER by id DESC LIMIT 1";
			//$result = mysql_query( $query );
			//$row = mysql_fetch_object($result);
			$xml->writeElement('error', '0');
			$xml->writeElement('message', '');

		$xml->endElement(); //root
		return $xml->outputMemory();
	}

	public function getCropster2ProjectData($projectId){
		$components = array();
		$subsets = array();
		$cardImages = array();

		//error if no project id
		if (!$projectId){
			throw new Exception('Missing parameter: projectId');
		}

		//get the project object
		$projects = new Projects();
		$project = $projects->fetchById($projectId);
		//error if no project
		if (!$project){
			throw new Exception('Could not read project with ID: ' . $projectId);
		}







		//get the project data
		$components = $project->getComponents();

		//build the xml
		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('project');
		$xml->writeAttribute('id', $project->id);
			$xml->startElement('name');
			$xml->writeCData($project->name);
			$xml->endElement(); //name

			//write components
			$xml->startElement('components');
			foreach ($components as $component){
				$xml->startElement('component');
				$xml->writeAttribute('id', $component->id);
				$xml->startElement('name');
					$xml->writeCData($component->name);
				$xml->endElement(); //name
				$xml->endElement(); //component
			}
			$xml->endElement(); //components

			//write subsets
			$xml->startElement('subsets');
			foreach ($components as $component){
				foreach ($component->getSubsets() as $subset){
					$xml->startElement('subset');
						$xml->writeAttribute('id', $subset->id);
						$xml->writeAttribute('componentId', $subset->component_id);
							$xml->startElement('name');
							$xml->writeCData($subset->name);
							$xml->endElement(); //name
							$xml->startElement('panels');
								$panels = $subset->getPanels();
								foreach ( $panels as $panel){
									$xml->startElement('panel');

										$xml->writeAttribute('id', $panel->id);
										$xml->writeAttribute('subset_id', $panel->subset_id);
										$xml->writeAttribute('panel_code', $panel->panel_code);
										$xml->writeAttribute('num_images_front', $panel->num_images_front);
										$xml->writeAttribute('num_images_back', $panel->num_images_back);
							$xml->startElement('default_frame_front_vertical');
							$xml->writeCData($panel->default_frame_front_vertical);
							$xml->endElement(); //default_frame_front_vertical

							$xml->startElement('default_frame_front_horizontal');
							$xml->writeCData($panel->default_frame_front_horizontal);
							$xml->endElement(); //default_frame_front_horizontal

							$xml->startElement('default_frame_back_vertical');
							$xml->writeCData($panel->default_frame_back_vertical);
							$xml->endElement(); //default_frame_back_vertical

							$xml->startElement('default_frame_back_horizontal');
							$xml->writeCData($panel->default_frame_back_horizontal);
							$xml->endElement(); //default_frame_back_horizontal
									$xml->endElement(); //panel
								}
							$xml->endElement(); //panels
					$xml->endElement(); //subset
				}
			}
			$xml->endElement(); //subsets



		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //project

		return $xml->outputMemory();
		//echo '<pre>' . print_r ( var_dump($components)) .'</pre>';
	}

	public function saveCroptserData($data,$userId)
	{
		//make sure we have data
		if (!strlen($data))
		{
			throw new Exception('Missing XML.');
		}

		//use @ to supress warnings if error handling is on
		//because we want all errors to go into the xml
		$xml = @simplexml_load_string($data);

		//make sure the data is valid xml
		if ($xml === false)
		{
			throw new Exception('Bad XML.');
		}

		//validate
		$this->validateCropsterXML($xml);

		//get card image
		$cardImages = new CardImages();
		$cardImage = $cardImages->fetchById($xml->cropster->id);

		if (!$cardImage)
		{
			throw new Exception('Card Image not found with ID: ' . $xml->cropster->id);
		}

/*	DO NOT DO THIS HERE - THEY CAN STILL SAVE IF THE IMAGE IS LOADED INTO THE IMAGE WORKSPACE

		//check if locked
		if ($cardImage->locked_for_retouching)
		{
			throw new CardImageLockedException('Card Image has been locked for retouching (ID: ' . $xml->cropster->id . ')');
		}
*/
		if (!$userId)
		{
			throw new Exception('User Id not found: ' . $userId);
		}
		//get cropster notes
		$cropster_notes = $this->extractCropsterNotes($xml);
		//add timestamp to cropster notes when saving to card image record
		if (strlen(trim($cropster_notes)))
		{
			$cropster_notes .= ' (' . date('m/d/Y g:i A') . ')';
		}
		//perform update and save
		$cardImage->cropster_data    = $xml->cropster->asXML();
		$cardImage->cropster_notes = $cropster_notes;
		//$cardImage->updated_by       = $userId;
		$cardImage->needs_recropping = 0;
		$cardImage->cropster_user_id = $userId;
	//	echo time( ) . "\r\n";
		$cardImage->cropster_dt = date ("Y-m-d H:i:s", time() );
		$save = $cardImage->save();
        $cardImage->copyCropsterDataToCardImageAsset();
        return $save;
	}


	private function extractCropsterNotes(SimpleXMLElement $rootNode)
	{
		if (!isset($rootNode->cropster->notes))
		{
			throw new Exception('Missing node: cropster/notes');
		}

		return (string) $rootNode->cropster->notes;
	}


	private function validateCropsterXML(SimpleXMLElement $rootNode)
	{
		//validate the data (as xml)
		//the root node can be named anything for all we care
		if (!isset($rootNode->cropster))
		{
			throw new Exception('Missing node: cropster');
		}

		//validate id
		if (!isset($rootNode->cropster->id))
		{
			throw new Exception('Missing node: cropster/id');
		}
		else if (!is_numeric((string) $rootNode->cropster->id))
		{
			throw new Exception('Value must be numeric: cropster/id');
		}
		else if (!strlen((string) $rootNode->cropster->id))
		{
			throw new Exception('Value must be a positive integer: cropster/id');
		}

		//validate zoom
		if (!isset($rootNode->cropster->zoom))
		{
			throw new Exception('Missing node: cropster/zoom');
		}
		else if (!is_numeric((string) $rootNode->cropster->zoom))
		{
			throw new Exception('Value must be numeric: cropster/zoom');
		}
		else if ((float) $rootNode->cropster->zoom < 0)
		{
			throw new Exception('Value must be a positive number: cropster/zoom');
		}

		//validate rotate
		if (!isset($rootNode->cropster->rotate))
		{
			throw new Exception('Missing node: cropster/rotate');
		}
		else if (!is_numeric((string) $rootNode->cropster->rotate))
		{
			throw new Exception('Value must be numeric: cropster/rotate');
		}
		else {
			if ((float) $rootNode->cropster->rotate < 0) {
				$rootNode->cropster->rotate = 360 + (float) $rootNode->cropster->rotate;
			}
			if ((float) $rootNode->cropster->rotate < 0 || (float) $rootNode->cropster->rotate > 360)
			{
				throw new Exception('Value must be a number between 0 and 359: cropster/rotate');
			}
		}
		//validate left_x
		if (!isset($rootNode->cropster->crop->left_x))
		{
			throw new Exception('Missing node: cropster/crop/left_x');
		}
		else if (!is_numeric((string) $rootNode->cropster->crop->left_x))
		{
			throw new Exception('Value must be numeric: cropster/crop/left_x');
		}

		//validate left_y
		if (!isset($rootNode->cropster->crop->left_y))
		{
			throw new Exception('Missing node: cropster/crop/left_y');
		}
		else if (!is_numeric((string) $rootNode->cropster->crop->left_y))
		{
			throw new Exception('Value must be numeric: cropster/crop/left_y');
		}

		//validate right_x
		if (!isset($rootNode->cropster->crop->right_x))
		{
			throw new Exception('Missing node: cropster/crop/right_x');
		}
		else if (!is_numeric((string) $rootNode->cropster->crop->right_x))
		{
			throw new Exception('Value must be numeric: cropster/crop/right_x');
		}

		//validate right_y
		if (!isset($rootNode->cropster->crop->right_y))
		{
			throw new Exception('Missing node: cropster/crop/right_y');
		}
		else if (!is_numeric((string) $rootNode->cropster->crop->right_y))
		{
			throw new Exception('Value must be numeric: cropster/crop/right_y');
		}

		//validate notes
		if (!isset($rootNode->cropster->notes))
		{
			throw new Exception('Missing node: cropster/notes');
		}

		//validate annotations
		if (!isset($rootNode->cropster->annotations))
		{
			throw new Exception('Missing node: cropster/annotations');
		}

		foreach ($rootNode->cropster->annotations->children() as $annotation)
		{
			//validate node name
			if ($annotation->getName() != 'annotation')
			{
				throw new Exception('Invalid node: ' . $annotation->getName());
			}

			//validate coordinate_x
			if (!isset($annotation->coordinate_x))
			{
				throw new Exception('Missing node: cropster/annotations/annotation/coordinate_x');
			}
			else if (!is_numeric((string) $annotation->coordinate_x))
			{
				throw new Exception('Value must be numeric: cropster/annotations/annotation/coordinate_x');
			}

			//validate coordinate_y
			if (!isset($annotation->coordinate_y))
			{
				throw new Exception('Missing node: cropster/annotations/annotation/coordinate_y');
			}
			else if (!is_numeric((string) $annotation->coordinate_y))
			{
				throw new Exception('Value must be numeric: cropster/annotations/annotation/coordinate_y');
			}

			//validate note
			if (!isset($annotation->note))
			{
				throw new Exception('Missing node: cropster/annotations/annotation/note');
			}
		}

		return true;
	}


	public function lockCardImageForRetouching($cardImageId)
	{
		if (!$cardImageId)
		{
			throw new Exception('Missing parameter: cardImageId');
		}

		//get card image record
		$ciTable = new CardImages();
		$cardImage = $ciTable->fetchById($cardImageId);

		if (!$cardImage)
		{
			throw new Exception('Card Image not found with ID: ' . $cardImageId);
		}

		$cardImage->setLockedForRetouching(1);
	}


	public function getCardImageRetoucherData($cardImageId)
	{
		$cardImageData = $this->getCardImageData($cardImageId);

		//todo: transform data based on dpi of original
		$cars = new CumulusAssetRecords();
		$car = $cars->fetchByImageName('0087B1');

		if (!$car)
		{
			throw new Exception('Image not found in Cumulus database.');
		}

		$column = $cars->getColumnName('HorizontalResolution');

		if (!is_numeric($car->$column))
		{
			throw new Exception('HorizontalResolution is not numeric. (' . $car->$column . ')');
		}

		if (!($car->$column > 0))
		{
			throw new Exception('HorizontalResolution must be greater than zero. (' . $car->$column . ')');
		}

		$factor = $car->$column / NORMALIZED_IMAGE_RESOLUTION;

		$cardImageXML = @simplexml_load_string(trim($cardImageData));

		//make sure the data is valid xml
		if ($cardImageXML === false)
		{
			throw new Exception('Bad XML.');
		}

		if (isset($cardImageXML->cropster->crop->left_x))
		{
			$cardImageXML->cropster->crop->left_x *= (float) $cardImageXML->cropster->zoom;
			$cardImageXML->cropster->crop->left_x *= $factor;
			$cardImageXML->cropster->crop->left_x = round($cardImageXML->cropster->crop->left_x);
		}

		if (isset($cardImageXML->cropster->crop->left_y))
		{
			$cardImageXML->cropster->crop->left_y *= (float) $cardImageXML->cropster->zoom;
			$cardImageXML->cropster->crop->left_y *= $factor;
			$cardImageXML->cropster->crop->left_y = round($cardImageXML->cropster->crop->left_y);
		}

		if (isset($cardImageXML->cropster->crop->right_x))
		{
			$cardImageXML->cropster->crop->right_x *= (float) $cardImageXML->cropster->zoom;
			$cardImageXML->cropster->crop->right_x *= $factor;
			$cardImageXML->cropster->crop->right_x = round($cardImageXML->cropster->crop->right_x);
		}

		if (isset($cardImageXML->cropster->crop->right_y))
		{
			$cardImageXML->cropster->crop->right_y *= (float) $cardImageXML->cropster->zoom;
			$cardImageXML->cropster->crop->right_y *= $factor;
			$cardImageXML->cropster->crop->right_y = round($cardImageXML->cropster->crop->right_y);
		}

		return $cardImageXML->asXML();

	}


	function getCardImagePIPData($cardImageName)
	{
		$tCardImages = new CardImages();

		$cardImage = $tCardImages->fetchByName($cardImageName);

		if (!$cardImage)
		{
			throw new Exception('Card Image not found with name: ' . $cardImageName);
		}

		if (!strlen($cardImage->cropster_data))
		{
			throw new Exception('Cropster data not found for Card Image ID: ' . $cardImage->id);
		}

		$cropsterXML = @simplexml_load_string(trim($cardImage->cropster_data));

		//make sure the data is valid xml
		if ($cropsterXML === false)
		{
			throw new Exception('Bad Cropster XML.');
		}

		if (!isset($cropsterXML->zoom))
		{
			throw new Exception('Missing Cropster node: zoom');
		}

		if (!isset($cropsterXML->rotate))
		{
			throw new Exception('Missing Cropster node: rotate');
		}

		if (!isset($cropsterXML->crop->left_x))
		{
			throw new Exception('Missing Cropster node: left_x');
		}

		if (!isset($cropsterXML->crop->left_y))
		{
			throw new Exception('Missing Cropster node: left_y');
		}

		if (!isset($cropsterXML->crop->right_x))
		{
			throw new Exception('Missing Cropster node: right_x');
		}

		if (!isset($cropsterXML->crop->right_y))
		{
			throw new Exception('Missing Cropster node: right_y');
		}

//		$cars = new CumulusAssetRecords();
//		$car = $cars->fetchActiveImageByName($cardImageName);
//
//		if (!$car)
//		{
//			throw new Exception('Image not found in Cumulus database.');
//		}
//
//		$caColHP = $cars->getColumnName('HorizontalPixels');
//		$caColCP = $cars->getColumnName('Cropster Processed');
//		$caColHR = $cars->getColumnName('HorizontalResolution');
//
//		if ($car->$caColCP)
//		{
//			throw new Exception('Cumulus Asset is marked as "Cropster Processed".');
//		}
//
//		if (!is_numeric($car->$caColHP))
//		{
//			throw new Exception('Cumulus Asset HorizontalPixels is not numeric. (' . $car->$caColHP . ')');
//		}
//
//		if (!($car->$caColHP > 0))
//		{
//			throw new Exception('Cumulus Asset HorizontalPixels must be greater than zero. (' . $car->$caColHP . ')');
//		}
//
//		if (!is_numeric($car->$caColHR))
//		{
//			throw new Exception('Cumulus Asset HorizontalResolution is not numeric. (' . $car->$caColHR . ')');
//		}
//
//		if (!($car->$caColHR > 0))
//		{
//			throw new Exception('Cumulus Asset HorizontalResolution must be greater than zero. (' . $car->$caColHR . ')');
//		}

		$cirs = new CropsterImageRecords();
		$cir = $cirs->fetchByImageName($cardImageName);

		if (!$cir)
		{
			throw new Exception('Cropster Image not found in Cropster Image database.');
		}

		$ciColHP = $cirs->getColumnName('HorizontalPixels');

		if (!is_numeric($cir->$ciColHP))
		{
			throw new Exception('Cropster Image HorizontalPixels is not numeric. (' . $cir->$ciColHP . ')');
		}

		if (!($cir->$ciColHP > 0))
		{
			throw new Exception('Cropster Image HorizontalPixels must be greater than zero. (' . $cir->$ciColHP . ')');
		}

		$xml = new xmlWriter();
		$xml->openMemory();

		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('cardImage');
		$xml->writeAttribute('id', utf8_encode($cardImage->id));
			$xml->startElement('zoom');
			$xml->writeCData(utf8_encode($cropsterXML->zoom));
			$xml->endElement(); //zoom
			$xml->startElement('rotate');
			$xml->writeCData(utf8_encode($cropsterXML->rotate));
			$xml->endElement(); //rotate
			$xml->startElement('left_x');
			$xml->writeCData(utf8_encode($cropsterXML->crop->left_x));
			$xml->endElement(); //left_x
			$xml->startElement('left_y');
			$xml->writeCData(utf8_encode($cropsterXML->crop->left_y));
			$xml->endElement(); //left_y
			$xml->startElement('right_x');
			$xml->writeCData(utf8_encode($cropsterXML->crop->right_x));
			$xml->endElement(); //right_x
			$xml->startElement('right_y');
			$xml->writeCData(utf8_encode($cropsterXML->crop->right_y));
			$xml->endElement(); //right_y
//todo: take node out when done testing with cropsterImageWidth & cropsterImageHeight below
			$xml->startElement('cropsterImagePixelWidth');
			$xml->writeCData(utf8_encode($cir->$ciColHP));
			$xml->endElement(); //cropsterImagePixelWidth

			if (isset($cropsterXML->cropsterImage))
			{
				$xml->startElement('cropsterImageWidth');
				$xml->writeCData(utf8_encode($cropsterXML->cropsterImage->width));
				$xml->endElement(); //cropsterImageWidth
				$xml->startElement('cropsterImageHeight');
				$xml->writeCData(utf8_encode($cropsterXML->cropsterImage->height));
				$xml->endElement(); //cropsterImageHeight
			}
		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //project

		return $xml->outputMemory();
	}

    public function getCardImagesBySubsetId( $subsetId ){
		if (!$subsetId)
		{
			throw new Exception('Missing parameter: subsetId');
		}
    	$projectsTable = new Projects();
		$subsetPanelTable = new SubsetPanels();
		$cardPanelsTable = new CardPanels();
		$cardImagesTable = new CardImages();
		$cardsTable = new Cards();

		$xml = new xmlWriter();
		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');

		$projectCode = $projectsTable->getProjectIdBySubsetid( $subsetId, 'code'  );



		//	$xml->writeAttribute('default_frame_front_vertical',   utf8_encode($subsetPanel->default_frame_front_vertical));
		//	$xml->writeAttribute('default_frame_front_horizontal', utf8_encode($subsetPanel->default_frame_front_horizontal));
		//	$xml->writeAttribute('default_frame_back_vertical',    utf8_encode($subsetPanel->default_frame_back_vertical));
		//	$xml->writeAttribute('default_frame_back_horizontal',  utf8_encode($subsetPanel->default_frame_back_horizontal));









		$cards = $cardsTable->fetchBySubset($subsetId, true, false);
		if( $cards ){
			$xml->startElement('cards');
				//$xml->writeAttribute( 'projectCode', utf8_encode( $projectCode ) );
				foreach ($cards as $card){
					$xml->startElement('card');
						$xml->writeAttribute( 'topps_card_id', utf8_encode( $card->topps_card_id ) );
						$xml->writeAttribute( 'projectCode', utf8_encode( $projectCode ) );
						$xml->writeAttribute( 'card_id', utf8_encode( $card->id ) );
						$cardPanels = $cardPanelsTable->fetchByCardId( $card->id );
						if( $cardPanels ){
							$xml->startElement('cardpanels');


						//			$xml->writeAttribute('default_frame_front_vertical',   utf8_encode($subsetPanel->default_frame_front_vertical));
						//			$xml->writeAttribute('default_frame_front_horizontal', utf8_encode($subsetPanel->default_frame_front_horizontal));
						//			$xml->writeAttribute('default_frame_back_vertical',    utf8_encode($subsetPanel->default_frame_back_vertical));
						//			$xml->writeAttribute('default_frame_back_horizontal',  utf8_encode($subsetPanel->default_frame_back_horizontal));


							foreach ( $cardPanels as $cardPanel ){
								$subsetPanel = $subsetPanelTable->fetchById( $cardPanel->subset_panel_id );
								$xml->startElement('cardpanel');
									$xml->writeAttribute('cardpanel_id', utf8_encode($cardPanel->id));
									$xml->writeAttribute('panel_code', utf8_encode($subsetPanel->panel_code));
									//$xml->writeAttribute('topps_card_id', utf8_encode($card->topps_card_id));
									//$xml->writeAttribute('project_code', utf8_encode($projectCode));



									$xml->startElement('panelsides');

										$xml->startElement('panelfront');


											// frame testing has to be done at panel level
											$haveDefaultFrame = 0;
											if( strlen(trim($subsetPanel->default_frame_front_vertical) ) ){
												if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $subsetPanel->default_frame_front_vertical)){
													$haveDefaultFrame = 1;
												}
											}
											$haveAltFrame = 0;
											if( strlen(trim($subsetPanel->default_frame_front_horizontal)) ){
												if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $subsetPanel->default_frame_front_horizontal)){
													$haveAltFrame = 1;
												}
											}


											// test if the frame exists for the card panel
											if ($cardPanel->orientation == "V" ){
												if( $haveDefaultFrame == 1) {
													$xml->writeAttribute('haveFrame', 1);
												}else{
													$xml->writeAttribute('haveFrame', 0);
												}
											}else{
												if( $haveAltFrame == 1) {
													$xml->writeAttribute('haveFrame', 1);
												}else{
													$xml->writeAttribute('haveFrame', 0);
												}
											}






											$xml->writeAttribute('locked', $cardPanel->cropster_lock_front);
											$xml->writeAttribute('cropped_by', $cardPanel->cropped_by_front);
											$xml->writeAttribute('cropped_date', $cardPanel->cropped_date_front);
											$xml->writeAttribute('cropster_hide',        $cardPanel->cropster_hide_front);
											$xml->startElement('cropster_note');
	                      						$xml->writeCData(utf8_encode($cardPanel->cropster_note_front));
											$xml->endElement(); //cropster_note

											$cardImages = $cardImagesTable->fetchByPanelIdAndSide( $cardPanel->id, "F" );
											foreach ( $cardImages as $cardImage ){
												$xml->startElement('cardimage');
													//$xml->writeAttribute('cardpanel_id', utf8_encode($cardPanel->id));
													$xml->writeAttribute('cardimage_id', utf8_encode($cardImage['id']));
													//$xml->writeAttribute('project_code', utf8_encode($projectCode));
													//$xml->writeAttribute('topps_card_id', utf8_encode($card->topps_card_id));
													//$xml->writeAttribute('panel_code', utf8_encode($subsetPanel->panel_code));
													//$xml->writeAttribute('card_panel_side', utf8_encode($cardImage->card_panel_side));
													$xml->writeAttribute('image_position', utf8_encode($cardImage['image_position']));

													$imageName = $projectCode . '_' . $card->topps_card_id . $subsetPanel->panel_code . 'F' . $cardImage['image_position'];
													$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');
													$select = $cars->select()
																   ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
																   ->where($cars->getColumnName("originals") . ' = 1');
													$car = $cars->fetchRow($select);
													if ($car){
														$xml->writeAttribute('haveImage', 1);
													}else{
														$xml->writeAttribute('haveImage', 0);
													}

												$xml->endElement(); //cardimage
											}
										$xml->endElement(); //panelfront

										$xml->startElement('panelback');

											// frame testing has to be done at panel level
											$haveDefaultFrame = 0;
											if( strlen(trim($subsetPanel->default_frame_back_vertical) ) ){
												if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $subsetPanel->default_frame_back_vertical)){
													$haveDefaultFrame = 1;
												}
											}
											$haveAltFrame = 0;
											if( strlen(trim($subsetPanel->default_frame_back_horizontal)) ){
												if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $subsetPanel->default_frame_back_horizontal)){
													$haveAltFrame = 1;
												}
											}

											// test if the frame exists for the card panel
											if ($cardPanel->orientation == "V" ){
												if( $haveDefaultFrame == 1) {
													$xml->writeAttribute('haveFrame', 1);
												}else{
													$xml->writeAttribute('haveFrame', 0);
												}
											}else{
												if( $haveAltFrame == 1) {
													$xml->writeAttribute('haveFrame', 1);
												}else{
													$xml->writeAttribute('haveFrame', 0);
												}
											}


										$xml->writeAttribute('locked', $cardPanel->cropster_lock_back);
										$xml->writeAttribute('cropped_by', $cardPanel->cropped_by_back);
										$xml->writeAttribute('cropped_date', $cardPanel->cropped_date_back);
										$xml->writeAttribute('cropster_hide',        $cardPanel->cropster_hide_back);


										$xml->startElement('cropster_note');
                      						$xml->writeCData(utf8_encode($cardPanel->cropster_note_back));
										$xml->endElement(); //cropster_note

											$cardImages = $cardImagesTable->fetchByPanelIdAndSide( $cardPanel->id, "B" );
											foreach ( $cardImages as $cardImage ){
												$xml->startElement('cardimage');
													//$xml->writeAttribute('cardpanel_id', utf8_encode($cardPanel->id));
													$xml->writeAttribute('cardimage_id', utf8_encode($cardImage['id']));
													//$xml->writeAttribute('project_code', utf8_encode($projectCode));
													//$xml->writeAttribute('topps_card_id', utf8_encode($card->topps_card_id));
													//$xml->writeAttribute('panel_code', utf8_encode($subsetPanel->panel_code));
													//$xml->writeAttribute('card_panel_side', utf8_encode($cardImage->card_panel_side));
													$xml->writeAttribute('image_position', utf8_encode($cardImage['image_position']));

													$imageName = $projectCode . '_' . $card->topps_card_id . $subsetPanel->panel_code . 'B' . $cardImage['image_position'];
													$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');
													$select = $cars->select()
																   ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
																   ->where($cars->getColumnName("originals") . ' = 1');
													$car = $cars->fetchRow($select);
													if ($car){
														$xml->writeAttribute('haveImage', 1);
													}else{
														$xml->writeAttribute('haveImage', 0);
													}
												$xml->endElement(); //cardimage
											}
										$xml->endElement(); //panelback

									$xml->endElement(); //panelsides
								$xml->endElement(); //cardpanel
							}
							$xml->endElement(); //cardpanels
						}
					$xml->endElement(); //card
				}
			$xml->endElement(); //cards
		}
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //root

		return $xml->outputMemory();
    }



	private function getFrameListForProject( $project ){
		$aFrames = array();
    	$projectsTable = new Projects();
		$subsetPanelsTable = new SubsetPanels();
		$subsetsTable = new Subsets();
		$subsets = $subsetsTable->fetchByProject($project->id,'', null  );
		foreach ($subsets as $subset){
			$subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId( $subset->id );
			foreach( $subsetPanels as $subsetPanel){
				if( $this->haveFrame( $project->code, $subsetPanel->default_frame_front_vertical) ){
					if( !in_array( $subsetPanel->default_frame_front_vertical, $aFrames ) ){
						$aFrames[] = $subsetPanel->default_frame_front_vertical;
					}
				}
				if( $this->haveFrame( $project->code, $subsetPanel->default_frame_front_horizontal) ){
					if( !in_array($subsetPanel->default_frame_front_horizontal, $aFrames ) ){
						$aFrames[] = $subsetPanel->default_frame_front_horizontal;
					}
				}
				if( $this->haveFrame( $project->code, $subsetPanel->default_frame_back_vertical) ){
					if( !in_array($subsetPanel->default_frame_back_vertical, $aFrames ) ){
						$aFrames[] = $subsetPanel->default_frame_back_vertical;
					}
				}
				if( $this->haveFrame( $project->code, $subsetPanel->default_frame_back_horizontal) ){
					if( !in_array($subsetPanel->default_frame_back_horizontal, $aFrames ) ){
						$aFrames[] = $subsetPanel->default_frame_back_horizontal;
					}
				}
			}
		}
		return $aFrames;
	}

	private function haveFrame( $projectCode, $frameName ){
		if( strlen(trim($frameName)) ){
			if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $frameName )){
				return 1;
			}
		}
		return 0;
	}

	public function getUserPermissions( $user_id ){
		if (!$user_id ){
			throw new Exception('Missing parameter: user_id');
		}
		$tableUserRoles 		= new UserRoles();
		$tableRolePermissions 	= new RolePermissions();
		$tableResources 		= new Resources();
		$tableRoles 			= new Roles();
		$xml 					= new xmlWriter();

		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');

		$xml->startElement('root');
			$xml->startElement('roles');
				//$xml->writeAttribute( 'user_id',$user_id );
				$userRoles = $tableUserRoles->getUserRolesByUserId( $user_id );
				//$userRoles = $tableUserRoles->getUserRolesByUserId( 22 );

				foreach ( $userRoles as $userRole ){
					$xml->startElement('role');
						$xml->writeAttribute( 'id',   utf8_encode( $userRole->id ) );
						$xml->writeAttribute( 'role_id',   utf8_encode( $userRole->role_id ) );

						$role = $tableRoles->fetchById( $userRole->role_id );
						$xml->startElement('name');
							$xml->writeCData( utf8_encode( $role->role_name ) );
						$xml->endElement(); //name

						$xml->startElement('role_permissions');
							$rolePermissions = $tableRolePermissions->getPemissionsByRoleId($userRole->role_id);
							foreach ( $rolePermissions as $rolePermission ){
								$xml->startElement('role_permission');
									$xml->writeAttribute( 'id',				$rolePermission->id );
									$xml->writeAttribute( 'create',			$rolePermission->create );
									$xml->writeAttribute( 'read',			$rolePermission->read );
									$xml->writeAttribute( 'update',			$rolePermission->update );
									$xml->writeAttribute( 'delete',			$rolePermission->delete );
								//	$xml->writeAttribute( 'updated_by',		$rolePermission->updated_by );
								//	$xml->writeAttribute( 'dt_updated',		$rolePermission->dt_updated );

									//$xml->writeAttribute( 'resource_id',	$rolePermission->resource_id );
									//$xml->writeAttribute( 'role_id',		$rolePermission->role_id );

									$resource = $tableResources->fetchById( $rolePermission->resource_id );
									$xml->startElement('resource');
										$xml->writeAttribute( 'id',			$resource->id );
									//	$xml->writeAttribute( 'updated_by',	$resource->updated_by );
									//	$xml->writeAttribute( 'dt_updated',	$resource->dt_updated );
										$xml->startElement('name');
											$xml->writeCData( utf8_encode( $resource->resource_name ) );
										$xml->endElement(); //name
									$xml->endElement(); //resource
								$xml->endElement(); //role_permission
							}
						$xml->endElement(); //role_permissions
					$xml->endElement(); //role
				}
			$xml->endElement(); //roles
			$xml->writeElement('error', '0');
			$xml->writeElement('message', '');
		$xml->endElement(); //root
		return $xml->outputMemory();



	}

    public function getCardPanelsByProjectId( $projectId, $filter = "Cropster Ready" ){
		if (!$projectId) throw new Exception('Missing parameter: projectId');

    	$projectsTable     = new Projects();
		$subsetPanelsTable = new SubsetPanels();
		$subsetsTable      = new Subsets();
		$components        = new Components();
		$cardPanelsTable   = new CardPanels();
		$cardsTable        = new Cards();
		$cars              = new CumulusAssetRecords('cumulus_mirror_topps_production');
		$nameNoExt = $cars->getColumnName("NameNoExt");

		$xml = new xmlWriter();
		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');

		$project = $projectsTable->fetchById($projectId);
		$subsets = $subsetsTable->fetchByProject($projectId,'', null  );

		$aFrames = $this->getFrameListForProject($project);

		$xml = new xmlWriter();
		$xml->openMemory();
		$xml->startDocument('1.0', 'UTF-8');
		$xml->startElement('root');

		$xml->startElement('project');
			$xml->writeAttribute( 'id',   utf8_encode( $project->id ) );
			$xml->writeAttribute( 'code', utf8_encode( $project->code ) );
		$xml->endElement(); //project

		$xml->startElement('cardPanels');

			foreach( $subsets as $subset){
				$subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId($subset->id );
				foreach( $subsetPanels as $subsetPanel ){

					$xmlSubsetFront = new xmlWriter();
					$xmlSubsetFront->openMemory();
					$xmlSubsetFront->startElement('subset');
						$xmlSubsetFront->writeAttribute( 'id', utf8_encode( $subset->id ) );
						$xmlSubsetFront->startElement('name');
							$xmlSubsetFront->writeCData( utf8_encode( $subset->name ) );
						$xmlSubsetFront->endElement(); //name
						$xmlSubsetFront->startElement('frames');
							$xmlSubsetFront->startElement('vertical');
								if( in_array($subsetPanel->default_frame_front_vertical, $aFrames ) ){
									$xmlSubsetFront->writeAttribute( 'haveframe',1 );
								}else{
									$xmlSubsetFront->writeAttribute( 'haveframe',0 );
								}
								$xmlSubsetFront->writeCData( utf8_encode( $subsetPanel->default_frame_front_vertical  ) );
							$xmlSubsetFront->endElement(); //vertical
							$xmlSubsetFront->startElement('horizontal');
								if( in_array($subsetPanel->default_frame_front_horizontal, $aFrames ) ){
									$xmlSubsetFront->writeAttribute( 'haveframe',1 );
								}else{
									$xmlSubsetFront->writeAttribute( 'haveframe',0 );
								}
								$xmlSubsetFront->writeCData( utf8_encode( $subsetPanel->default_frame_front_horizontal  ) );
							$xmlSubsetFront->endElement(); //horizontal
						$xmlSubsetFront->endElement(); //frames
					$xmlSubsetFront->endElement(); //subset

					$xmlSubsetBack = new xmlWriter();
					$xmlSubsetBack->openMemory();
					$xmlSubsetBack->startElement('subset');
						$xmlSubsetBack->writeAttribute( 'id', utf8_encode( $subset->id ) );
						$xmlSubsetBack->startElement('name');
							$xmlSubsetBack->writeCData( utf8_encode( $subset->name ) );
						$xmlSubsetBack->endElement(); //name
						$xmlSubsetBack->startElement('frames');
							$xmlSubsetBack->startElement('vertical');
								if( in_array($subsetPanel->default_frame_back_vertical, $aFrames ) ){
									$xmlSubsetBack->writeAttribute( 'haveframe',1 );
								}else{
									$xmlSubsetBack->writeAttribute( 'haveframe',0 );
								}
								$xmlSubsetBack->writeCData( utf8_encode( $subsetPanel->default_frame_back_vertical  ) );
							$xmlSubsetBack->endElement(); //vertical
							$xmlSubsetBack->startElement('horizontal');
								if( in_array($subsetPanel->default_frame_back_horizontal, $aFrames ) ){
									$xmlSubsetBack->writeAttribute( 'haveframe',1 );
								}else{
									$xmlSubsetBack->writeAttribute( 'haveframe',0 );
								}
								$xmlSubsetBack->writeCData( utf8_encode( $subsetPanel->default_frame_back_horizontal  ) );
							$xmlSubsetBack->endElement(); //horizontal
						$xmlSubsetBack->endElement(); //frames
					$xmlSubsetBack->endElement(); //subset

					$cardPanels = $cardPanelsTable->fetchBySubsetPanelId($subsetPanel->id);

					foreach( $cardPanels as $cardPanel){
						$card = $cardsTable->fetchById( $cardPanel['card_id'] );

							$query = "SELECT card_images.*, cumulus_mirror_topps_production.cudbm_assetrecords.record_id AS cum_rec_id, cards.active, cards.do_not_compose
										FROM card_images
										INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
										INNER JOIN cards ON cards.id = card_panels.card_id
										LEFT JOIN cumulus_mirror_topps_production.cudbm_assetrecords ON cumulus_mirror_topps_production.cudbm_assetrecords.{$nameNoExt} = card_images.image_name
										WHERE
										card_panels.id={$cardPanel['id']}
										AND cards.active
										AND cards.do_not_compose=''
										order by cards.topps_card_id";

// todo: use previous query when Cumulus mirror has been rebuilt
										
							$query = "SELECT card_images.*, 1 AS cum_rec_id, cards.active, cards.do_not_compose
										FROM card_images
										INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
										INNER JOIN cards ON cards.id = card_panels.card_id
										WHERE
										card_panels.id={$cardPanel['id']}
										AND cards.active
										AND cards.do_not_compose=''
										order by cards.topps_card_id";							$rows = mysql_query($query) or die(mysql_error());

						if( mysql_num_rows($rows) ){
							$xmlCardImagesFront = new xmlWriter();
							$xmlCardImagesFront->openMemory();
							$xmlCardImagesBack = new xmlWriter();
							$xmlCardImagesBack->openMemory();
							while( $cardImage = mysql_fetch_array($rows)){
								if( $cardImage['card_panel_side'] == 'F' ){
									$xmlCardImagesFront->startElement('cardimage');
										$xmlCardImagesFront->writeAttribute( 'id',                 utf8_encode( $cardImage['id'] ) );
										$xmlCardImagesFront->writeAttribute( 'position',           utf8_encode( $cardImage['image_position'] ) );
										$xmlCardImagesFront->writeAttribute( 'hide',               utf8_encode( $cardImage['hide_from_cropster'] ) );
										if ($cardImage['cum_rec_id']){
											$xmlCardImagesFront->writeAttribute('haveImage', $cardImage['cum_rec_id']);
										}else{
											$xmlCardImagesFront->writeAttribute('haveImage', 0);
										}
										$xmlCardImagesFront->startElement('note');
											$xmlCardImagesFront->writeCData( utf8_encode( $cardImage['cropster_notes'] ) );
										$xmlCardImagesFront->endElement(); //panel_note
									$xmlCardImagesFront->endElement(); //cardimage
								}
								if( $cardImage['card_panel_side'] == 'B' ){
									$xmlCardImagesBack->startElement('cardimage');
										$xmlCardImagesBack->writeAttribute( 'id',                 utf8_encode( $cardImage['id'] ) );
										$xmlCardImagesBack->writeAttribute( 'position',           utf8_encode( $cardImage['image_position'] ) );
										$xmlCardImagesBack->writeAttribute( 'hide',               utf8_encode( $cardImage['hide_from_cropster'] ) );
										if ($cardImage['cum_rec_id']){
											$xmlCardImagesBack->writeAttribute('haveImage', $cardImage['cum_rec_id']);
										}else{
											$xmlCardImagesBack->writeAttribute('haveImage', 0);
										}
										$xmlCardImagesBack->startElement('note');
											$xmlCardImagesBack->writeCData( utf8_encode( $cardImage['cropster_notes'] ) );
										$xmlCardImagesBack->endElement(); //panel_note
									$xmlCardImagesBack->endElement(); //cardimage
								}
							}

							// fronts
							if( $subsetPanel->num_images_front ){
								$xml->startElement('cardpanel');
									$xml->writeAttribute( 'num_images',               utf8_encode( $subsetPanel->num_images_front ) );
									$xml->writeAttribute( 'subset_panel_code',        utf8_encode( $subsetPanel->panel_code ) );
									$xml->writeAttribute( 'card_panel_Side',          utf8_encode( 'F' ) );
									$xml->writeAttribute( 'card_panel_id',            utf8_encode( $cardPanel['id'] ) );
									$xml->writeAttribute( 'dt_updated',               utf8_encode( $cardPanel['dt_updated'] ) );
									$xml->writeAttribute( 'card_id',                  utf8_encode( $cardPanel['card_id'] ) );
									$xml->writeAttribute( 'subset_panel_id',          utf8_encode( $cardPanel['subset_panel_id'] ) );
									$xml->writeAttribute( 'orientation',              utf8_encode( $cardPanel['orientation'] ) );
									$xml->writeAttribute( 'updated_by',               utf8_encode( $cardPanel['updated_by'] ) );
									$xml->writeAttribute( 'topps_card_id',            utf8_encode( $card->topps_card_id ) );
									$xml->writeAttribute( 'hide',                     utf8_encode( $cardPanel['cropster_hide_front'] ) );
									$xml->writeAttribute( 'locked',                   utf8_encode( $cardPanel['cropster_lock_front'] ) );
									$xml->writeAttribute( 'cropped_date',             utf8_encode( $cardPanel['cropped_date_front'] ) );
									$xml->writeAttribute( 'cropped_by',               utf8_encode( $cardPanel['cropped_by_front'] ) );

									$xml->writeRaw( $xmlSubsetFront->outputMemory( false) );

									$xml->startElement('proof_status');
										$cps = CardPanelSide::get_card_panel_side($cardPanel['id'], "F"); // $cps will be a CardPanelSide object
										$xml->writeCData( utf8_encode( $cps->status ) );
									$xml->endElement(); //proof_status

									$xml->startElement('component');
										$component = $components->fetchById($subset->component_id);
										$xml->writeAttribute( 'id', utf8_encode( $component->id ) );
										$xml->startElement('name');
											$xml->writeCData( utf8_encode( $component->name ) );
										$xml->endElement(); //name
									$xml->endElement(); //subset

									$xml->startElement('note');
										$xml->writeCData( utf8_encode( $cardPanel['cropster_note_front'] ) );
									$xml->endElement(); //note

									$xml->startElement('cardimages');
										$xml->writeRaw( $xmlCardImagesFront->outputMemory() );
									$xml->endElement(); //cardimages
								$xml->endElement(); //cardpanel
							}

							// backs
							if( $subsetPanel->num_images_back ){
								$xml->startElement('cardpanel');
									$xml->writeAttribute( 'num_images',               utf8_encode( $subsetPanel->num_images_back ) );
									$xml->writeAttribute( 'subset_panel_code',        utf8_encode( $subsetPanel->panel_code ) );
									$xml->writeAttribute( 'card_panel_Side',          utf8_encode( 'B' ) );
									$xml->writeAttribute( 'card_panel_id',            utf8_encode( $cardPanel['id'] ) );
									$xml->writeAttribute( 'dt_updated',               utf8_encode( $cardPanel['dt_updated'] ) );
									$xml->writeAttribute( 'card_id',                  utf8_encode( $cardPanel['card_id'] ) );
									$xml->writeAttribute( 'subset_panel_id',          utf8_encode( $cardPanel['subset_panel_id'] ) );
									$xml->writeAttribute( 'orientation',              utf8_encode( $cardPanel['orientation'] ) );
									$xml->writeAttribute( 'updated_by',               utf8_encode( $cardPanel['updated_by'] ) );
									$xml->writeAttribute( 'topps_card_id',            utf8_encode( $card->topps_card_id ) );
									$xml->writeAttribute( 'hide',                     utf8_encode( $cardPanel['cropster_hide_back'] ) );
									$xml->writeAttribute( 'locked',                   utf8_encode( $cardPanel['cropster_lock_back'] ) );
									$xml->writeAttribute( 'cropped_date',             utf8_encode( $cardPanel['cropped_date_back'] ) );
									$xml->writeAttribute( 'cropped_by',               utf8_encode( $cardPanel['cropped_by_back'] ) );

									$xml->writeRaw( $xmlSubsetBack->outputMemory( false) );

									$xml->startElement('proof_status');
										$cps = CardPanelSide::get_card_panel_side($cardPanel['id'], "B"); // $cps will be a CardPanelSide object
										$xml->writeCData( utf8_encode( $cps->status ) );
									$xml->endElement(); //proof_status

									$xml->startElement('component');
										$component = $components->fetchById($subset->component_id);
										$xml->writeAttribute( 'id', utf8_encode( $component->id ) );
										$xml->startElement('name');
											$xml->writeCData( utf8_encode( $component->name ) );
										$xml->endElement(); //name
									$xml->endElement(); //subset

									$xml->startElement('note');
										$xml->writeCData( utf8_encode( $cardPanel['cropster_note_back'] ) );
									$xml->endElement(); //note

									$xml->startElement('cardimages');
										$xml->writeRaw( $xmlCardImagesBack->outputMemory() );
									$xml->endElement(); //cardimages
								$xml->endElement(); //cardpanel
							}
						}
					}
			}
		}
		$xml->endElement(); //cardPanels
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //root

		return $xml->outputMemory();
	}

    private function getCardImageDataXML( $project, $cardImages, $cardsTable, $cardPanel, $subsetPanel, $side ){
		//$xml->writeAttribute( 'count',     utf8_encode( count($cardImages) ) );
		$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');
		$xml = new xmlWriter();
		$xml->openMemory();

		$test = $cars->getColumnName("NameNoExt");

		foreach( $cardImages as $cardImage ){
			$xml->startElement('cardimages');
				//$xml->writeAttribute( 'cardImage_side', utf8_encode( $cardImage['card_panel_side'] ) );
				$xml->writeAttribute( 'id', utf8_encode( $cardImage['id'] ) );
				$xml->writeAttribute( 'position', utf8_encode( $cardImage['image_position'] ) );
				$xml->writeAttribute( 'locked', utf8_encode( $cardImage['locked_for_retouching'] ) );
				$card = $cardsTable->fetchById( $cardPanel['card_id'] );
				$imageName = $project->code . '_' . $card->topps_card_id . $subsetPanel->panel_code . $side . $cardImage['image_position'];
				$xml->writeAttribute( 'toppsCardId', utf8_encode( $imageName ) );


				$select = $cars->select()
							   ->where($test . ' = ?', $cardImage['image_name']);
							   //->where($cars->getColumnName("originals") . ' = 1');
				$car = $cars->fetchRow($select);


				if ($car){
					$xml->writeAttribute('haveImage', 1);
				}else{
					$xml->writeAttribute('haveImage', 0);
				}


			$xml->endElement(); //cardimages
		}
		return $xml->outputMemory();;
    }




	 // might not need this
	private function getSubSetPanelData( $projectCode, $subsetPanel, $aFrames ){
		$xml = new xmlWriter();
		$xml->openMemory();


		$xml->startElement('subset_panel');
		$xml->writeAttribute( 'id', utf8_encode( $subsetPanel->id ) );
		$xml->writeAttribute( 'panel_code', utf8_encode( $subsetPanel->panel_code ) );
						//	$xml->writeRaw ($retVal);
		$cnt = 0;
		if( array_search($subsetPanel->default_frame_front_vertical, $aFrames ) ){
			$xml->startElement('default_frame_front_vertical');
			$xml->writeCData(utf8_encode($subsetPanel->default_frame_front_vertical));
				//	$xml->writeAttribute( 'id', utf8_encode( $subsetPanel->id ) );
				//	$xml->writeAttribute( 'panel_code', utf8_encode( $subsetPanel->panel_code ) );
			$xml->endElement(); //default_frame_front_vertical
		}
		if( array_search($subsetPanel->default_frame_front_horizontal, $aFrames ) ){
			$xml->startElement('default_frame_front_horizontal');
			$xml->writeCData(utf8_encode($subsetPanel->default_frame_front_horizontal));
				//	$xml->writeAttribute( 'id', utf8_encode( $subsetPanel->id ) );
				//	$xml->writeAttribute( 'panel_code', utf8_encode( $subsetPanel->panel_code ) );
			$xml->endElement(); //default_frame_front_horizontal
		}
		if( array_search($subsetPanel->default_frame_back_vertical, $aFrames ) ){
			$xml->startElement('default_frame_back_vertical');
			$xml->writeCData(utf8_encode($subsetPanel->default_frame_back_vertical));
				//	$xml->writeAttribute( 'id', utf8_encode( $subsetPanel->id ) );
				//	$xml->writeAttribute( 'panel_code', utf8_encode( $subsetPanel->panel_code ) );
			$xml->endElement(); //default_frame_back_vertical
		}
		if( array_search($subsetPanel->default_frame_back_horizontal, $aFrames ) ){
			$xml->startElement('default_frame_back_horizontal');
			$xml->writeCData(utf8_encode($subsetPanel->default_frame_back_horizontal));
				//	$xml->writeAttribute( 'id', utf8_encode( $subsetPanel->id ) );
				//	$xml->writeAttribute( 'panel_code', utf8_encode( $subsetPanel->panel_code ) );
			$xml->endElement(); //default_frame_back_horizontal
		}
		$xml->endElement(); //subset_panel

		//if( $cnt ){
			return $xml->outputMemory();
		//}
		return 0;
	}
}
