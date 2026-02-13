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

class API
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
		
		echo API::getErrorXML($error);
		
		exit;
	}

	
	public static function getErrorXML($error)
	{
		return '<?xml version="1.0" encoding="UTF-8" ?>
		<project>
			<error>1</error>
			<message>' . API::xmlencode($error) . '</message>
		</project>
		';
	}
	
	
	public function getProjectsForCropster()
	{
		$projectsTable = new Projects();
		$projects = $projectsTable->fetchActive();

		$xml = new xmlWriter();
		$xml->openMemory();
		
		$xml->startDocument('1.0', 'UTF-8');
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
		
		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
		$xml->endElement(); //projects
	
		return $xml->outputMemory();
	}
    
	public function getProjects()
	{
		$projectsTable = new Projects();
		$projects = $projectsTable->fetchActive();

		$xml = new xmlWriter();
		$xml->openMemory();
		
		$xml->startDocument('1.0', 'UTF-8');
//todo: uncomment below after cropster update
//        $xml->startElement('result');
		$xml->startElement('projects');

		if ($projects)
		{
			foreach ($projects as $project)
			{
				$xml->startElement('project');
				$xml->writeAttribute('id', utf8_encode($project->id));
//todo: remove this after cropster update
 				$xml->writeCData(utf8_encode($project->name));
//todo: uncomment below after cropster update
//                   $xml->startElement('code');
//                        $xml->writeCData(utf8_encode($project->code));
//                    $xml->endElement(); 
//                    
//    				$xml->startElement('name');
//                        $xml->writeCData(utf8_encode($project->name));
//                    $xml->endElement(); 
				$xml->endElement(); //project
			}
		}
		
//todo: uncomment below after cropster update
//		$xml->endElement(); //projects
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //result
	
		return $xml->outputMemory();
	}
    
    public function getComponents($projectId) {
        
        $componentsTable = new Components();
		$components = $componentsTable->fetchByProject($projectId);
                
        $xml = new xmlWriter();
		$xml->openMemory();
		
		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('components');

		if ($components)
		{
			foreach ($components as $component)
			{
				$xml->startElement('component');
				$xml->writeAttribute('id', utf8_encode($component->id));
                    $xml->startElement('project_id');
                        $xml->writeCData(utf8_encode($component->project_id));
                    $xml->endElement(); 
                    
    				$xml->startElement('name');
                        $xml->writeCData(utf8_encode($component->name));
                    $xml->endElement(); 
				$xml->endElement(); 
			}
		}
				
		$xml->endElement(); //components
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //root
	
		return $xml->outputMemory();        
    }
    
    public function getSubsets($componentId) {
        
        $subsetsTable = new Subsets();
		$subsets = $subsetsTable->fetchByComponent($componentId);
                
        $xml = new xmlWriter();
		$xml->openMemory();
		
		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('subsets');

		if ($subsets)
		{
			foreach ($subsets as $subset)
			{
				$xml->startElement('subset');
				$xml->writeAttribute('id', utf8_encode($subset->id));
                
                    $xml->startElement('component_id');
                        $xml->writeCData(utf8_encode($subset->component_id));
                    $xml->endElement(); 
                    
    				$xml->startElement('name');
                        $xml->writeCData(utf8_encode($subset->name));
                    $xml->endElement(); 
                    
                    /* $xml->startElement('num_card_images_front');
                        $xml->writeCData(utf8_encode($subset->num_card_images_front));
                    $xml->endElement(); 
                    
                    $xml->startElement('num_card_images_back');
                        $xml->writeCData(utf8_encode($subset->num_card_images_back));
                    $xml->endElement(); 
                    
                    $xml->startElement('default_card_frame_front_vertical');
                        $xml->writeCData(utf8_encode($subset->default_card_frame_front_vertical));
                    $xml->endElement(); 
                    
                    $xml->startElement('default_card_frame_back_vertical');
                        $xml->writeCData(utf8_encode($subset->default_card_frame_back_vertical));
                    $xml->endElement(); 
                    
                    $xml->startElement('default_card_frame_front_horizontal');
                        $xml->writeCData(utf8_encode($subset->default_card_frame_front_horizontal));
                    $xml->endElement(); 
                    
                    $xml->startElement('default_card_frame_back_horizontal');
                        $xml->writeCData(utf8_encode($subset->default_card_frame_back_horizontal));
                    $xml->endElement();
                    
                    $xml->startElement('default_card_image_hide_from_cropster');
                        $xml->writeCData(utf8_encode($subset->default_card_image_hide_from_cropster));
                    $xml->endElement();
                    
                    $xml->startElement('design_master_front');
                        $xml->writeCData(utf8_encode($subset->design_master_front));
                    $xml->endElement();
                    
                    $xml->startElement('design_master_back');
                        $xml->writeCData(utf8_encode($subset->design_master_back));
                    $xml->endElement();
                    
                    $xml->startElement('rampage_filename_code');
                        $xml->writeCData(utf8_encode($subset->rampage_filename_code));
                    $xml->endElement(); */
                    
				$xml->endElement(); 
			}
		}
				
		$xml->endElement(); //subsets
        $xml->writeElement('error', '0');
		$xml->writeElement('message', '');
        $xml->endElement(); //root
	
		return $xml->outputMemory();        
    }
    
    public function getCards($subsetId) {
        
        $cardsTable = new Cards();
		$cards = $cardsTable->fetchBySubset($subsetId);
                
        $xml = new xmlWriter();
		$xml->openMemory();
		
		$xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('root');
		$xml->startElement('cards');

		if ($cards)
		{
			foreach ($cards as $card)
			{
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
    
    public function getCardPanels($cardId) {
        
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
                    
                    //this has been depricated, superceded by card_subject_number
					$xml->startElement('card_subject_id');
                        $xml->writeCData("");
                    $xml->endElement();
                    
                    $xml->startElement('card_subject_number');
                        $xml->writeCData(utf8_encode($cardImage->card_subject_number));
                    $xml->endElement();
                    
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
		
		if (strlen($cardImage->card_subject_number))
		{
			$cardSubjectSelect = $cardSubjectsTable->select()->where('card_panel_id = ?', $cardImage->card_panel_id)
															 ->where('subject_number = ?', $cardImage->card_subject_number);
			$cardSubject = $cardSubjectsTable->fetchRow($cardSubjectSelect);
			
			if (!$cardSubject)
			{
				//throw new Exception('Card Subject not found with subject number: ' . $cardImage->card_subject_number);
				//dont halt for subject not found -- just dont show info and then assign valid subject
				$cardSubject = $cardSubjectsTable->createRow();
			}
		}
		else
		{
			$cardSubject = $cardSubjectsTable->createRow();
		}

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
	
	
	public function saveCroptserData($data)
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
        //get cropster notes
        $cropster_notes = $this->extractCropsterNotes($xml);
        //add timestamp to cropster notes when saving to card image record
        if (strlen(trim($cropster_notes)))
        {
            $cropster_notes .= ' (' . date('m/d/Y g:i A') . ')';
        }

        $dbCardFactory = Zend_Registry::get('dbCardFactory');
        $dbCardFactory->beginTransaction();

		try {
            //perform update and save
            $cardImage->cropster_data = $xml->cropster->asXML();
            $cardImage->cropster_notes = $cropster_notes;
            $cardImage->needs_recropping = 0;

            $saved = $cardImage->save();

            $cardImage->copyCropsterDataToCardImageAsset();

            $dbCardFactory->commit();

            return $saved;
        } catch(Exception $e) {
            $dbCardFactory->rollback();

		    error_log($e->getMessage());
		    error_log($e->getTraceAsString());

		    throw $e;
        }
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
		else if ((float) $rootNode->cropster->rotate < 0 || (float) $rootNode->cropster->rotate > 360)
		{
			throw new Exception('Value must be a number between 0 and 359: cropster/rotate');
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
	
}




?>