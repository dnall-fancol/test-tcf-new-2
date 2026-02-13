<?php

require_once('class.Projects.php');
require_once('class.Cards.php');
require_once('class.SubsetVariables.php');
require_once('class.SubsetPanels.php');
require_once('class.CardVariables.php');
require_once('class.CardPanels.php');
require_once('class.Subsets.php');
require_once('class.DataRepository.php');
require_once('class.Users.php');
require_once('class.DashCronAPI.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class DocumentParser extends TableBaseAbstract
{
	protected $_name = 'file_repository';
	protected $_projectID = NULL;
	protected $_fileName = NULL;
	protected $_variableText = NULL;
	protected $_contentFrom = NULL;
	protected $_subsetID = NULL;
	//protected $_rowClass = 'file_repository';

	private function _setProjectID($project_id)
	{
		$this->_projectID = $project_id;
	}

	private function _setSubsetID($subset_id)
	{
		$this->_subsetID = $subset_id;
	}

	private function _setVariableText($text)
	{
		$this->_variableText = $text;
	}

	private function _setContentFrom($from)
	{
		$this->_contentFrom = $from;
	}

	private function _setFileName($name)
	{
		$this->_fileName = $name;
	}

	private function moveFileToRepository()
	{
		//fecth the name and path of directory where file needs to be uploaded
		$source_path = PATH_DOCUMENT_PARSER;
		$source_path = $source_path.$this->_fileName;
		$target_path = PATH_FILE_REPOSITORY;
		$target_path = $target_path.$this->_fileName;
		//now try to upload the file
		if(copy($source_path,$target_path))
		{
			unlink($source_path);
			return TRUE;
		}
		else
		{
			return FALSE;
		}
	}

    public function send_email($project_id, $subset_array, $userDetails = null) {
        $projectsClass = new Projects();
        $usersClass = new Users();
        $subsetsClass = new Subsets();

        $message  = "<html><head></head><body>";
        $message .= "Text has been uploaded for the following<br><br>";

        $project = $projectsClass->fetchById($project_id);
        $project_name = $project->name;
        $project_code = $project->code;
        $rex_coordinator = $project->production_coordinator;
        $assoc_pm = $project->associate_project_manager;

        $coordinator_email = "";
        $coordinator_name = "";
        if($rex_coordinator)
        {
            $rex_coord_obj = $usersClass->fetchById($rex_coordinator);
            $coordinator_email = $rex_coord_obj->email;
            $coordinator_name = ucwords($rex_coord_obj->first_name)." ".ucwords($rex_coord_obj->last_name);
        }
        $assoc_pm_email = "";
        $assoc_pm_name = "";
        if($assoc_pm)
        {
            $assoc_pm_obj = $usersClass->fetchById($assoc_pm);
            if($assoc_pm_obj) {
	            $assoc_pm_email = $assoc_pm_obj->email;
	            $assoc_pm_name = ucwords($assoc_pm_obj->first_name)." ".ucwords($assoc_pm_obj->last_name);
	        }
        }
        $message .= "<b>Project Name - </b>".$project_name."<br><br>";
        foreach($subset_array as $subset_id => $vv)
        {
            $subset_ = $subsetsClass->fetchById($subset_id);
            $message .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Subset - </b><a href='http://toppscardfactory.rex3.com/Dashboard/DashSubsetDetails.php?subsetId={$subset_->id}'>{$subset_->name}</a><br>";
        }

        if($userDetails)
            $message .= "<br/><br/>Uploaded by - ".ucfirst($userDetails["first_name"])." ".ucfirst($userDetails["last_name"]);

        $message .= "</body></html>";
        $subject = "New text uploaded for ".$project_code;

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();

        if(TCF_APP_ENV == 'PROD') {
            if($userDetails && !empty($userDetails['email'])) {
                $mail->addTo($userDetails['email'], "{$userDetails['first_name']} {$userDetails['last_name']}");
                $mail->addCc('vsita@collectfanatics.com', 'Vincent Sita');
            } else {
                $mail->addTo("vsita@collectfanatics.com", "Vincent Sita");
            }

            $mail->addCc('dnall@collectfanatics.com', 'Daniel Nall');
            $mail->addCc("krio@collectfanatics.com", "Kevin Rio");
            //if($assoc_pm_email)
            	//$mail->addCc($assoc_pm_email, $assoc_pm_name); // disabled per marco
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setFrom("noreply@rex3.com", "TCF Text Uploader");
        $mail->setSubject($subject);
        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

	public function uploadFile($vals = array())
	{
		$this->_setContentFrom("file");
		if(isset($vals["projectId"]) && $vals["projectId"]!="")
		{
			$this->_setProjectID($vals["projectId"]);
		}
		else
		{
			return "<font color=\"#FF0000\">Please select project</font>";
		}
		$project_code_string = $vals["project_code_string"];	//string containing comma separetd project IDs
		$file_name = basename($_FILES['upload_file']['name']);	//name of the file that has been uploaded
		//user use has not selcted any file to upload, return error message immediately
		if($file_name=="")
		{
			$message = "<font color=\"#FF0000\">Please select file to upload</font>";
			return $message;
		}

		//now perform checks on file name
		$file_name_array = explode(".", $file_name);
		//only one dot is allowed in filename, in order to avoid uploading of any malicious file
		//so check it, and return error if condition is violated
		if(count($file_name_array)!=2)
		{
			$message = "<font color=\"#FF0000\">File name is invalid, only one dot in file name is allowed</font>";
			return $message;
		}
		//file with only txt extension is allowed
		//so check for the condition and if violated, return error
		$file_name_extension = strtolower($file_name_array[(count($file_name_array)-1)]);
		if($file_name_extension != "txt")
		{
			$message = "<font color=\"#FF0000\">You can upload only txt file</font>";
			return $message;
		}
		//fecth the name and path of directory where file needs to be uploaded
		$target_path = PATH_DOCUMENT_PARSER;
		$target_path = $target_path.$file_name;
		//now try to upload the file
		if(file_exists($target_path))
		{
			unlink($target_path);
		}
		if(move_uploaded_file($_FILES['upload_file']['tmp_name'], $target_path))
		{
			//file has been successfully uploaded, so now open the file in read mode and parse it
			$this->_setFileName($file_name);
			$file_pointer = fopen($target_path, "r");
			$this->_setVariableText(fread($file_pointer, filesize($target_path)));
			fclose($file_pointer);
		}
		else
		{
			//file uploading has been unsuccessful, so return error
			$message = "<font color=\"#FF0000\"><strong><big>File was not uploaded successfully.<br>Please upload again.</big></strong></font>";
			return $message;
		}
		return $this->parseVariableText();
	}

	public function uploadText($vals = array())
	{
		if(isset($vals["projectId_text"]) && $vals["projectId_text"]!="")
		{
			$this->_setProjectID($vals["projectId_text"]);
		}
		else
		{
			return "<font color=\"#FF0000\">Please select project</font>";
		}
		$this->_setContentFrom("text");
		$this->_setVariableText($vals["text"]);
		return $this->parseVariableText();
	}

	public function uploadVariableText($vals = array())
	{
		$this->_setContentFrom("variable_text");
		if(isset($vals["subsetId"]) && $vals["subsetId"]!="")
		{
			$this->_setSubsetID($vals["subsetId"]);
			$subsetsClass = new Subsets();
			$componentsClass = new Components();
			$projectClass = new Projects();
			$subset_details = $subsetsClass->fetchById($vals["subsetId"]);
			$component_details = $componentsClass->fetchById($subset_details["component_id"]);
			$project_details = $projectClass->fetchById($component_details["project_id"]);
			$this->_setProjectID($project_details["id"]);
		}
		else
		{
			return "<font color=\"#FF0000\">Required Parameter Missing: subsetId</font>";
		}
		$this->_setVariableText($vals["text"]);
		return $this->parseVariableText();
	}

	private function parseVariableText()
	{
		$file_data = $this->_variableText;

		//check whether file contains any data or not
		if($file_data=="")
		{
			//file does not have any data, so return error
			$message = "<font color=\"#FF0000\">File is empty</font>";
			return $message;
		}
		//normalize line breaks to unix style
		//echo "File Data before loop - ".$file_data."<br>";
		$file_data = str_replace("\r\n", "\n", $file_data);
		$file_data_array = explode("\n", $file_data);     //split into individual lines
		//echo "Total Elements of array are - ".count($file_data_array)." <br>";
		$file_data = "";  //set $file_data to empty string (will be rebuilt)
		foreach ($file_data_array as $line)
		{
			if (trim($line) == "")        //if trimmed line is empty string, then add line as empty string + newline
			{
				$file_data .= "\n";
			}
			else        //add line + newline
			{
				$file_data .= $line . "\n";
			}
		}

		//$file_data is now rebuilt with trimmed empty lines
		//echo "File Data after loop - ".$file_data."<br>";
		//file may have more that two consecutive returns, so convert all of them to two returns, so that it can be better processed
		$file_data = str_replace("\n\n\n", "\n\n", $file_data);
		//now each card details are separated by 2 returns, so convert it into array where each element with contain details of one card
		$file_data_array = explode("\n\n", $file_data);
		$subset_section_array = array();					//this array will hold details of all cards of one subset
		$subset_variables_array = array();					//this array will contain all variables of given subsets
		$subset_variables_error_array = array();			//this array will contain IDs of subsets for whom variables are not present in database
		$card_id_error = array();							//this array will hold IDs of card whose details does not exists in database
		$not_in_subset = array();
		$message = "";
		$card = new Cards();
        $subset = new Subsets();
		$subsetVariables = new SubsetVariables();
		$cardPanels = new CardPanels();
		$subsetPanelsClass = new SubsetPanels();
		$new_card_id = 0;
		$old_card_id = 0;
		//now loop though each card detail and parse them
		for($i=0, $max=count($file_data_array); $i<$max; $i++)
		{
			set_time_limit(60);
			//check for first 3 chars of each line
			//if they are ">>>", than it means it is header line and does not contain any card detail, so ignore it
			$data_line = trim($file_data_array[$i]);
			$first_three_chars = substr(trim($data_line), 0, 3);
			if($first_three_chars==">>>")
			{
				//$message .= "Ignoring line - Three signs <br>";
				continue;
			}
			//next in order to check whether current line is card details or not, check whether selected 3 chars are numeric digits
			//as card details will always start with TOPPS card ID
			//if not than ignore it
			if(!is_numeric($first_three_chars))
			{
				//$message .= "Ignoring line - Not numbers <br>";
				continue;
			}
			$card_id = trim(substr($data_line, 0, 4));								//now first 4 chars are TOPPS card ID, so fetch them
			//$message .= "Card ID is - '".trim($card_id)."' <br>";
			//$message .= "Project ID is - '".$project_id."' <br>";
			$card_details = $card->fetchByToppsCardId($this->_projectID,$card_id);		//get card details using TOPPS card ID
			//check whether card data exists in database, if not flag error and dont parse file
			if(count($card_details)==0)
			{
				$card_id_error[] = $card_id;
				$subset_variables_array[$card_id] = array();
			}
			else
			{
				//now we have to fetch card's subsets and variables defined for the subset
				//fecth all subsets once only, so check whether obtained subset ID is already processed or not
				//$message .= "Subset ID is - '".$card_details->subset_id."'";
				if($card_details->subset_id != $this->_subsetID)
				{
					array_push($not_in_subset, $card_id);
				}
				if(!array_key_exists($card_details->subset_id, $subset_variables_array))
				{
					//$card_panels_result = $cardPanels->fetchByCardId($card_details->id);
					$select = $this->getAdapter()->select()->distinct()
									 ->from('subset_variables')
									 ->join('subset_panels', 'subset_variables.subset_panel_id=subset_panels.id', array())
									 ->where("subset_variables.source_table IS NULL OR subset_variables.source_table=''")
									 ->where('subset_panels.subset_id = ?', $card_details->subset_id);
					$subset_variables_result = $this->getAdapter()->fetchAll($select);
					//obtained subset ID is not processed, so fetch all the varibles for subset
					//$subset_variables_result = $subsetVariables->fetchBySubsetAndType($card_details->subset_id, "variable");
					//check whether variables are present in database for subset or not
					if(count($subset_variables_result)==0)
					{
						//if variables are not present, put subset ID in error array
						$subset_variables_error_array[] = $card_details->subset_id;
						$subset_variables_array[$card_details->subset_id] = array();
					}
					else
					{
						//variables are present, so put them in variables array
						$subset_variables_array[$card_details->subset_id] = $subset_variables_result;
					}
				}
				//use the subset ID as key and put current card details in that subset
				//so once parsing is done, all card of same subest can be shown together.
				$subset_section_array[$card_details->subset_id][$card_id][] = $data_line;
			}
		}
		//echo "<pre>".print_r($subset_section_array)."</pre>";
		if($this->_contentFrom=="variable_text" && count($not_in_subset)>0)
		{
			$subset_details = $subset->fetchById($this->_subsetID);
			$message = "";
			$message  = "<table align=\"center\" border=\"0\" cellspacing=\"3\" cellpadding=\"3\">";
			$message .= "<tr><td><font color=\"#FF0000\"><strong><big>File can not be processed as following card ID does not belong to ".$subset_details["name"]."</big></strong></font></td></tr>";
			for($i=0, $max=count($not_in_subset);$i<$max;$i++)
			{
				$message .= "<tr><td><big>".$not_in_subset[$i]."</big></td></tr>";
			}
			$message .= "</table>";
			return $message;
		}
		//echo "<pre>".print_r($subset_section_array)."</pre>";
		//exit;
		//In order to process, card id should be present in database and variables for all subsets that card may belong to should be present in database
		//that means, after execution of previous loop, variable error array and card id error array should be empty
		//so check for that
		if(count($subset_variables_error_array)==0 && count($card_id_error)==0)
		{
			//variables for all possible subsets are present, so parse file further
			$message = "";														//variable that will hold HTML text to return
			$hidden_variables = "";
			$subset_code_string = "";											//string containing all possible subsets
			//now fetch all subsets one by one, and create variables drop down menu for them
			//attach it in front of card details and send it back to user
			foreach($subset_variables_array as $subset_id => $subset_variable)
			{
				set_time_limit(60);
				//second check, whether variables exists for subset or not
				if(count($subset_variable)>0)
				{
					//fetch details of cards belonging current subset
					$section_array = $subset_section_array[$subset_id];
					//now retieve details of each card one by one, and prefix them with menu created
					foreach($section_array as $card_id => $section_detail)
					{
						//create variables drop-down menu based on subset ID
						foreach($section_detail as $key => $text)
						{
							$sr_no = 0;
							$text_array = explode("\n", trim($text));
							$modified_text = "";
							for($j=0, $max_j=count($text_array); $j<$max_j; $j++)
							{
								if($j>0)
								{
									$select_menu  = "";
									$select_menu .= "<select name=\"subsetVariableID[".$subset_id."][".$card_id."][".$sr_no."]\" onchange=\"selectRelatedVariables(this)\">";
									$select_menu .= "<option value=\"\">Select Variable</option>";
									foreach($subset_variable as $result)
									{
										$panel_detail = $subsetPanelsClass->fetchById($result["subset_panel_id"]);
										$select_menu .= "<option value=\"".$result["id"]."\">Panel ".$panel_detail["panel_code"]." :: ".$result["name"]."</option>";
									}
									$select_menu .= "</select>";
									$modified_text .= $select_menu."&nbsp;&nbsp;".$text_array[$j]."<br>";
									$hidden_variables .= "<input type=\"hidden\" name=\"subsetVariableValue[".$subset_id."][".$card_id."][".$sr_no."]\" value=\"".htmlentities($text_array[$j])."\">";
									$sr_no = $sr_no + 1;
								}
								else
								{
									$modified_text .= $text_array[$j]."<br>";
								}
							}
							$message .= $modified_text."<br>";		//attach created string to the message to be returned
						}
					}
				}
				else
				{
					$message = "<font color=\"#FF0000\">File can not be processed as one of card's subset does not have variables defined</font>";
					return $message;
				}
				$subset_code_string .= $subset_id.",";		//attach ID of currently processed subset to subset string
			}
			$subset_code_string = substr($subset_code_string, 0, -1);		//remove last comma at the end of the string
			//$message = $subset_code_string."|".$message;					//concanate code string and return message
			$message = $message.$hidden_variables;
			return $message;												//return the created message
		}
		if (count($subset_variables_error_array)!=0)
		{
			//some possible subsets does not have variables defined in database
			//so reject further processing of file, and inform user for which susets variables are not present
			$message  = "<table align=\"center\" border=\"0\" cellspacing=\"3\" cellpadding=\"3\">";
			$message .= "<tr><td><font color=\"#FF0000\"><strong><big>File can not be processed as following subset(s) do not have variables defined</big></strong></font></td></tr>";
			for($i=0, $max=count($subset_variables_error_array);$i<$max;$i++)
			{
				$message .= "<tr><td><big>".$subset->fetchById($subset_variables_error_array[$i])->name."</big></td></tr>";
			}
			$message .= "</table>";
		}
		if(count($card_id_error)!=0)
		{
			$message .= "<br><br><table align=\"center\" border=\"0\" cellspacing=\"3\" cellpadding=\"3\">";
			$message .= "<tr><td><font color=\"#FF0000\"><strong><big>File can not be processed as following card ID(s) does not exists in database</big></strong></font></td></tr>";
			for($i=0, $max=count($card_id_error);$i<$max;$i++)
			{
				$message .= "<tr><td><big>".$card_id_error[$i]."</big></td></tr>";
			}
			$message .= "</table>";
		}
		return $message;

	}

	public function insertParsedData($vals = array(), $User = null)
	{
		$project_id = $this->_projectID;
		$cards = new Cards();
		$CardsVariables = new CardVariables();
		$cardPanels = new CardPanels();
		$final_array = array();
		$data_array = array();
		$master_id_array = $vals["subsetVariableID"];
		$master_value_array = $vals["subsetVariableValue"];
		$message = "";
        $subsets_examined = array();

		foreach($master_id_array as $subset_id =>$card_id_array)
		{
            $subsets_examined[$subset_id] = true;

			foreach($card_id_array as $card_topps_id => $variable_id_array)
			{
				for($i=0, $max=count($variable_id_array); $i<$max; $i++)
				{
					if($variable_id_array[$i]=="")
					{
						continue;
					}
					if(isset($final_array[$card_topps_id][$variable_id_array[$i]]))
					{
						$final_array[$card_topps_id][$variable_id_array[$i]] = $final_array[$card_topps_id][$variable_id_array[$i]]."\n".$master_value_array[$subset_id][$card_topps_id][$i];
					}
					else
					{
						$final_array[$card_topps_id][$variable_id_array[$i]] = $master_value_array[$subset_id][$card_topps_id][$i];
					}
				}
			}
		}

		require_once("class.DataRepositorySets.php");
		$drst = new DataRepositorySets();
		$drsr["raw_data"] = $this->_variableText;
		$setId = $drst->insert($drsr);


		foreach($final_array as $card_topps_id => $variable_array)
		{
			set_time_limit(60);
			foreach($variable_array as $variable_id => $variable_value)
			{
				$card_id = $cards->fetchByToppsCardId($project_id,$card_topps_id)->id;
				$card_panel_data = $cardPanels->fetchByCardId($card_id);
				foreach($card_panel_data as $card_panel)
				{
					$is_exists = $CardsVariables->fetchByPanelId($card_panel->id, $variable_id);
					//$is_exists = $CardsVariables->fetchBySubsetVariableId($card_id,$variable_id);
					if(count($is_exists)>0)
					{
						$data = array(
										"variable_value" => $variable_value
									 );
						$is_exists->setFromArray($data);
						$return_result = $is_exists->save();
						$card_variable_id = $is_exists["id"];
						//echo "Data Updated for ".$card_topps_id."<br>";
					}
					else
					{
						//card panel ID needs to be inserted, so find out it first and than fire insert query
						$data = array(
										"card_panel_id" 	 => $card_panel->id,
										"subset_variable_id" => $variable_id,
										"variable_value" 	 => $variable_value
									 );
						$return_result = $CardsVariables->insert($data);
						$card_variable_id = $return_result;
						//echo "Data Inserted for ".$card_topps_id."<br>";
					}
					if($return_result)
					{
						$dataRepositoryClass = new DataRepository();
						unset($data_array);
						$data_array = array(
												"data_repository_set_id"	=>	$setId,
												"project_id"			=>	$project_id,
												"topps_card_id"			=>	$card_topps_id,
												"variable_type_id"		=>	1,
												"data_format"			=>	"plain",
												"variable_value"		=>	$variable_value,
												"note"					=>	"From Document Parser",
												"card_variable_id"		=>	$card_variable_id,
												"dt_uploaded"			=>  date("Y-m-d"),
												"updated_by"			=>	$vals["userID"]
											);
						$repository_insert = $dataRepositoryClass->insert($data_array);
						if($repository_insert)
						{

						}
						else
						{
							$message  = "Error occured while entering data into data repository for card ID ".$card_topps_id;
							return $message;
						}
					}
					else
					{
						$message  = "Error occured while entering data for card ID ".$card_topps_id;
						$message .= "<br>Please upload file again";
						return $message;
					}
				}
			}
		}
		if($return_result != "")
		{
			if($this->_contentFrom=="file")
			{
				if($this->moveFileToRepository())
				{
					$message = "<font color=\"#FF0000\"><strong><big>All variables have been successfully inserted into database</big></strong></font>";
				}
				else
				{
					$message = "<font color=\"#FF0000\"><strong><big>All variables have been successfully inserted into database<br>But file have not been moved to repository</big></strong></font>";
				}
			}
			else
			{
				$message = "<font color=\"#FF0000\"><strong><big>All variables have been successfully inserted into database</big></strong></font>";
			}

            $this->send_email($project_id, $subsets_examined, $User);
		}
		else
		{
			$message = "<font color=\"#FF0000\"><strong><big>Error inserting data into file repository database</big></strong></font>";
		}

        $toppsCardIds = array_keys($final_array);
        DashCronAPI::queueRefreshesForProjectCards($project_id, $toppsCardIds, 175);

		return $message;
	}

	public function nonSourcedVariablesExists($subsetId)
	{
		$select = $this->getAdapter()->select()->distinct()
						 ->from('subset_variables')
						 ->join('subset_panels', 'subset_variables.subset_panel_id=subset_panels.id', array())
						 ->where("subset_variables.source_table IS NULL OR subset_variables.source_table=''")
						 ->where('subset_panels.subset_id = ?', $subsetId);
		$subset_variables_result = $this->getAdapter()->fetchAll($select);
		if(count($subset_variables_result)==0)
		{
			return FALSE;
		}
		else
		{
			return TRUE;
		}
	}
}
?>