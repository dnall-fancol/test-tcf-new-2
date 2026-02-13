<?php

//todo: move this to config
if (!defined('PATH_TEMP'))
{
	define('PATH_TEMP', '../UploadedFiles/TempDataParser/');	
}

class DataUploadParser
{
	private $_project;
	private $_rawData;
	private $_format;
	private $_type;
	private $_note;
	private $_parsedData = array();
	private $_groupNames = array();
	private $_skipped = array();
	private $_warnings = array();
	private $_subsets = array();
	
	//constructor with defaults
	public function __construct($projectId, $rawData, $format, $type, $note = "")
	{
		$this->_setProject($projectId);
		$this->_setRawData($rawData);
		$this->_setFormat($format);
		$this->_setType($type);
		$this->_setNote($note);
		$this->_setParsedData();
		$this->_setSubsets();
	}

	//setters
	private function _setProject($projectId)
	{
		require_once("class.Projects.php");
		$projects = new Projects();
		
		//fetch the project record
		$this->_project = $projects->fetchById($projectId);
		
		//assert project found by id
		if (!$this->_project)
		{
			throw new Exception('Project not found with ID: ' . $projectId);	
		}
	}
	
	private function _setRawData($rawData)
	{
		$this->_rawData = $rawData;	
	}
	
	private function _setFormat($format)
	{
		$format = strtolower($format);
		
		if ($format != "plain"
			&& $format != "csv")
		{
			throw new Exception("Invalid format: " . $format);	
		}

		$this->_format = $format;	
	}
	
	private function _setType($type)
	{
		$this->_type = $type;	
	}
	
	private function _setNote($note)
	{
		$this->_note = $note;	
	}
	
	//getters
	public function getProject()
	{
		return $this->_project;	
	}

	public function getRawData()
	{
		return $this->_rawData;	
	}

	public function getFormat()
	{
		return $this->_format;	
	}

	public function getType()
	{
		return $this->_type;	
	}

	public function getNote()
	{
		return $this->_note;	
	}
	
	public function getParsedData()
	{
		return $this->_parsedData;	
	}
	
	public function getSubsets()
	{
		return $this->_subsets;	
	}
	
	public function getGroupNames()
	{
		return $this->_groupNames;	
	}
	
	public function getGroupName($cardId, $groupKey)
	{
		return $this->_groupNames[$cardId][$groupKey];	
	}
	
	public function getSkipped()
	{
		return $this->_skipped;	
	}
	
	public function getWarnings()
	{
		return $this->_warnings;	
	}
	
	private function _setParsedData()
	{
		if ($this->_format == "plain")
		{
			$this->_parsedData = $this->_getParsedData_Plain();
		}
		else if ($this->_format == "csv")
		{
			$this->_parsedData = $this->_getParsedData_CSV();
		}
	}
	
	private function _setSubsets()
	{
		if (!count($this->_parsedData))
		{
			return;	
		}
		
		$db = Zend_Registry::get("dbCardFactory");

		$subsetsQuery = "SELECT DISTINCT subsets.id, subsets.name
					FROM subsets
					INNER JOIN cards ON cards.subset_id = subsets.id 
					INNER JOIN components ON components.id = subsets.component_id 
					WHERE components.project_id = " . $db->quoteInto("?", $this->_project["id"]) . "
					AND cards.topps_card_id IN (" . $db->quoteInto("?", array_keys($this->_parsedData)) . ")
					AND cards.active";

		foreach ($db->query($subsetsQuery)->fetchAll() as $row)
		{
			$this->_subsets[$row["id"]] = $row["name"];
		}
	}
	
	private function _getParsedData_Plain()
	{
		//clean up data
		$data = str_replace("\r\n", "\n", $this->_rawData);

		
		/****************************************************
		*													*	
		* 	Additions to refine data clean up process.		*
		*													*
		*				-Marco								*
		*													*
		*****************************************************/
		
		//$data = str_replace("\r", "\n", $data);			//Single CR
		//$data = str_replace("•", "", $data);			//Bullets
		//$data = str_replace("&#9679;", "", $data);		//**
		$data = str_replace("&#8722;", "-", $data);			//Em dash
// todo: use unicode characters on the following, like the line above, to prevent charset conversion
//		$data = str_replace("\x95", "\xE2\x80\xA2", $data); //Bullets
//		$data = str_replace("\x91", "'", $data);			//Quotation marks
//		$data = str_replace("\x92", "'", $data);			//**
//		$data = str_replace("\x93", '"', $data);			//**
//		$data = str_replace("\x94", '"', $data);			//**
		$data = str_replace("&#x0095;", "•", $data); //Bullets
		$data = str_replace("‘", "'", $data);			//Quotation marks
		$data = str_replace("’", "'", $data);			//**
		$data = str_replace("“", '"', $data);			//**
		$data = str_replace("”", '"', $data);			//**

		//three player uploads
		$data = preg_replace("/(?<=\n)(\d{4}[\t ].+\n)(\d{4}[\t ].+\n)(\d{4}[\t ].+\n)/", "$1", $data);
		
		//two player uploads
		$data = preg_replace("/(?<=\n)(\d{4}[\t ].+\n)(\d{4}[\t ].+\n)/", "$1", $data);
		
		//missing space between two differnt players data
		$data = preg_replace("/([\.?!]\n)(\d{4}[\t ].+\n)/", "$1\n$2", $data);

// echo '<pre>';var_dump($data);die();
		
		//Continue with original code.....................
	
		
		$data = trim($data);
		$data = explode("\n", $data);
		
		
		
		
		
//echo '<pre>';
//var_dump($data);
//die('</pre>');
		//init to true to consider the start of data as a blank line
		$previousLineBlank = true;
		$previousLineIsCardId = false;
		$currentCardId = NULL;
		$cards = array();
		$lines = array();
		for ($i = 0; $i < count($data); $i++)
		{
			$line = $data[$i];
//var_dump(substr($line, 4, 1));die();			
			//if the previous line is blank 
			//and the first four chars are numbers
			//and the fifth char is whitespace or eol
			//then we have a card id
			if ($previousLineBlank
				&& is_numeric(substr($line, 0, 1))
				&& is_numeric(substr($line, 1, 1))
				&& is_numeric(substr($line, 2, 1))
				&& is_numeric(substr($line, 3, 1))
				&& (substr($line, 4, 1) === false
					|| substr($line, 4, 1) == " "
					|| substr($line, 4, 1) == "\t"))
			{
				$currentCardId = substr($line, 0, 4);
//echo $currentCardId;die();
				$currentGroupName = trim($line);
				$previousLineIsCardId = true;
				//skip further processing of lines that start with card ids
				$previousLineBlank = false;
				continue;
			}
			
			//skip further processing of lines until the first card id is found
			if (!$currentCardId)
			{
				continue;	
			}
			
			if ($previousLineIsCardId 		//if we found a card id on the previous line
				&& trim($line) == "")		//and this line is blank
			{
				continue;					//then skip to next line
			}
			else
			{
				//otherwise, this line is not a card id unless one was found above
				//in which case we would not have made it this far
				$previousLineIsCardId = false;	
			}
			
			if ($i >= (count($data) - 1)	//if we are at the end of our data
				&& trim($line) != "")		//and the line is not blank
			{
				$lines[] = $line;			//then add it to the lines array
			}
			
			if ($i >= (count($data) - 1)	//if we are at the end of our data
				|| trim($line) == "")		//or the line is blank
			{
				if (count($lines))
				{
					$cards[$currentCardId][] = $lines;	//then add the current block to the card id array
				}
				end($cards[$currentCardId]);	//move the pointer to the end of the current group array for the card id
				$groupKey = key($cards[$currentCardId]);	//get the key of the current group
				$this->_groupNames[$currentCardId][$groupKey] = $currentGroupName;	//add the group name to the group names array
				$lines = array();			//and reset the lines array
				
				$previousLineBlank = true;
			}
			else if (trim($line) != "")
			{
				$lines[] = $line;
				
				$previousLineBlank = false;
			}
			
		}
		return $cards;
		
	}
	
	private function _getParsedData_CSV()
	{
		$trimData = trim($this->_rawData);
		$dataArr = array();
		$returnArr = array();
		
		//assert data
		if (!strlen($trimData))
		{
			throw new Exception("CSV Parsing Error: data is empty.");
		}
		
		//set unique file name for temp file
		$tempFileName = PATH_TEMP . uniqid();

		//create temp file
		if (file_put_contents($tempFileName, $trimData) === false)
		{
			throw new Exception("CSV Parsing Error: could not write temp file.");
		}
		
		//open temp file
		if (($handle = fopen($tempFileName, 'r')) === false)
		{
			throw new Exception("CSV Parsing Error: could not read temp file.");
		}
		
		//get headers with first call to fgetcsv
		if (($headers = fgetcsv($handle)) === false)
		{
			throw new Exception("CSV Parsing Error: could not get headers.");
		}
		
		$rowNum = 2; //set to 2 as header is row 1
		
		//read rest of temp file
		while (($row = fgetcsv($handle)) !== false)
		{
			//warn on blank line - skip row if blank line
			if (count($row) == 1 && trim($row[0]) == "")
			{
				$this->_warnings[] = "Skipping line at row " . $rowNum . ", because it is empty";
			}
			//check for valid card id at index 0 - skip row if not valid
			else if (!$this->_isValidCardId($row[0]))
			{
				$this->_warnings[] = "Skipping line at row " . $rowNum . ", because card ID is not valid: " . $row[0];
			}
			else
			{
				//compare row length to header row - warn but dont skip
				if (count($row) > count($headers))
				{
					$this->_warnings[] = "Column count for row " . $rowNum . " is greater than header column count. Data has been truncated.";
				}
				
				$dataArr[$row[0]][] = $row; 
			}
			
			$rowNum++;
		}
		
		//close temp file
		if (fclose($handle) === false)
		{
			throw new Exception("CSV Parsing Error: could not close temp file.");
		}
		
		//delete the temp file
		unlink($tempFileName);

		
		foreach ($dataArr as $cardId => $lines)
		{
			//escape values thet require it
			$this->_escapeArray_CSV($headers);
			$value = implode(',', $headers);	
			
			foreach ($lines as $line)
			{
				//escape values thet require it
				$this->_escapeArray_CSV($line);
				$value .= "\n" . implode(',', $line);
			}
			
			$returnArr[$cardId][][] = $value;
			end($returnArr[$cardId]);	//move the pointer to the end of the current group array for the card id
			$groupKey = key($returnArr[$cardId]);	//get the key of the current group
			$this->_groupNames[$cardId][$groupKey] = $cardId;	//add the card id as the group name to the group names array
			//TODO: need option to use second csv value on line as group name (typically player id)
		}
		
		return $returnArr;
	}
	
	private function _isValidCardId($cardId)
	{
		$isValid = false;
		
		if (strlen(trim($cardId)) == 4
			&& is_numeric(substr($cardId, 0, 1))
			&& is_numeric(substr($cardId, 1, 1))
			&& is_numeric(substr($cardId, 2, 1))
			&& is_numeric(substr($cardId, 3, 1)))
		{
			$isValid = true;	
		}

		return $isValid;
	}
	
	private function _escapeArray_CSV(Array & $dataArr)
	{
		foreach ($dataArr as $key => $field)
		{
			if (strstr($field, ",") !== false
				|| strstr($field, "\r") !== false
				|| strstr($field, "\n") !== false
				|| strstr($field, "\"") !== false)
			{
				$dataArr[$key] = "\"" . str_replace("\"", "\"\"", $field) . "\"";
			}
		}
	}
	
	public function insertData($userId)
	{
		$db = Zend_Registry::get("dbCardFactory");
		$insertRecords = array();
		$setId = NULL;
		
		$insertRecordsQuery = "INSERT INTO data_repository
					(data_repository_set_id, project_id, topps_card_id, variable_type_id, data_format, 
					 group_number, group_name, variable_value, note, dt_uploaded, updated_by)
					VALUES ";
					
		
		$db->beginTransaction();

		try
		{
			require_once("class.DataRepositorySets.php");
			$drst = new DataRepositorySets();
			$drsr["raw_data"] = $this->_rawData;
			$setId = $drst->insert($drsr);
            $toppsCardIds = array();
			
			foreach ($this->getParsedData() as $cardId => $groups)
			{
				foreach ($groups as $groupKey => $variableValues)
				{
					foreach ($variableValues as $variableValue)
					{
                        if (strlen($this->_groupNames[$cardId][$groupKey]) > 255) {
                            throw new Exception("Group name exceed 255 character limit: {$this->_groupNames[$cardId][$groupKey]}");
                        }

						$row["data_repository_set_id"] = $db->quoteInto('?', $setId);
						$row["project_id"] = $db->quoteInto('?', $this->_project["id"]);
						$row["topps_card_id"] = $db->quoteInto('?', $cardId);
						$row["variable_type_id"] = $db->quoteInto('?', $this->_type);
						$row["data_format"] = $db->quoteInto('?', $this->_format);
						$row["group_number"] = $db->quoteInto('?', ($groupKey + 1));
						$row["group_name"] = $db->quoteInto('?', $this->_groupNames[$cardId][$groupKey]);
						$row["variable_value"] = $db->quoteInto('?', $variableValue);
						$row["note"] = $db->quoteInto('?', $this->_note);
						$row["dt_uploaded"] =  $db->quoteInto('?',date("Y-m-d H:i:s"));
						$row["updated_by"] = $userId; 
						
						$insertRecords[] = "(" . implode(",", $row) . ")";
					}
				}

                $toppsCardIds[] = $cardId;
			}
		
			$insertRecordsQuery .= implode(",", $insertRecords);

			$db->query($insertRecordsQuery);
			
			$db->commit();
		}
		catch (Exception $e)
		{
			$db->rollback();
			throw $e;
		}

        DashCronAPI::queueRefreshesForProjectCards($this->_project["code"], $toppsCardIds, 230);

		return $setId;
	}
	
	public static function csv2array($data)
	{
		//echo "Data - ".$data."<hr>";
		$csvData = array();	//to store the csv data
		
		//temp file to write/read csv data for fgetcsv
		$fname = PATH_TEMP . uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		//echo "CSV Header - ".print_r($csvHeaders, 1)."<hr>";
		//read values from subsequent lines
		while (($csvValues = fgetcsv($handle)) !== false)
		{
			$tmp = array();
			
			//combine headers and vlaues into assoc array
			foreach ($csvHeaders as $key => $val)
			{
				if (!isset($csvValues[$key]))
				{
					$csvValues[$key] = '';
				}
				
				$tmp[$val] = $csvValues[$key];
			}		
			
			$csvData[] = $tmp;
		}
				
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);

		return $csvData;		
	}
	

}

?>