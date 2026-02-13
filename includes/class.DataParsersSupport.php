<?php


class DataParsersSupport
{
	public static function csvStatsToTabbedLineArray($csvData, $csTagDiamond = '')
	{
		$tabbedLines = array();
		
		$ignoreKeys[] = 'rex#';
		$ignoreKeys[] = 'rexid';
		$ignoreKeys[] = 'rex_id';
		$ignoreKeys[] = 'player#';
		$ignoreKeys[] = 'player##';
		$ignoreKeys[] = 'playerid';
		$ignoreKeys[] = 'player_id';
		$ignoreKeys[] = 'playerdid';
		
		//$csvData = strtoupper($csvData);

		$italicTagBegin = '<cstyle:stat\_LL in title>';
		
		$italicTagEnd = '<cstyle:>';
		
		//$diamondTag = '<cstyle:diamond in stat><chs:1.000000><cl:-1.000000>u<chs:><cl:><cstyle:>';
		$diamondTag = '<cc:\_red text><ct:Medium><cs:' . number_format($csTagDiamond, 6) . '><clig:0><cl:3.000000><cf:ITC Zapf Dingbats Std><cotfcalt:0><ccase:Normal>u<ccase:><cc:><ct:><cs:><clig:><cl:><cf:><cotfcalt:>';
						
		$csvLines = DataParsersSupport::parseCSV2Array($csvData);
		
		$tabbedLine = '';
		
		//if csv data is empty
		if (!count($csvLines) || !count($csvLines[0]))
		{
			return $tabbedLines; //empty array
		}
		
		//do header
		foreach (array_keys($csvLines[0]) as $key)
		{
			if (in_array(strtolower($key), $ignoreKeys))
			{
				continue;
			}
			
			$tabbedLine .= strtoupper($key) . "\t";
		
		}

		$tabbedLines[] = trim($tabbedLine);

		//do rest
		foreach ($csvLines as $csvLine)		
		{
			$tabbedLine = '';
			
			foreach ($csvLine as $key => $val)
			{
				if (in_array(strtolower($key), $ignoreKeys))
				{
					continue;
				}
				
				if (!strlen($val))
				{
					$val = ' ';
				}
				
				if ($val == 'Did Not Play - Injured')
				{
					$val = "\t" . $val;
				}
				
				//check for lls or ties
				if (strtoupper(substr($val, -1)) == 'D'
					&& is_numeric(substr($val, 0, -1)))
				{
					$val = $italicTagBegin . substr($val, 0, -1) . $italicTagEnd
								   . $diamondTag;
				}
				
				if (strtoupper(substr($val, -1)) == 'L'
					&& is_numeric(substr($val, 0, -1)))
				{
					$val = $italicTagBegin
								   . substr($val, 0, -1) 
								   . $italicTagEnd;
				}
				
				$tabbedLine .= $val . "\t";
			
			}

			$tabbedLines[] = trim($tabbedLine);

		}

		return $tabbedLines;
		
	}

	public static function parseCSV2Array($data)
	{
		//echo "Data - ".$data."<hr>";
		$csvData = array();	//to store the csv data
		
		//temp file to write/read csv data for fgetcsv
		$fname = PATH_APPLICATION_BASE . 'UploadedFiles\\TempDataParser\\' . uniqid();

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


	public static function expandDominantHandAbbreviation($value)
	{
		switch (strtoupper(trim($value)))
		{
			case 'L':
				return 'Left';
				break;
			case 'R':
				return 'Right';
				break;
			case 'B':
				return 'Both';
				break;
			case 'S': //switch
				return 'Both';
				break;
			default:
				return $value;
				break;
		}
	}
	
	public static function getCardSubjectFromCardVariable($cardVariableId)
	{
		$cardVariables = new CardVariables();

		$cardVariable = $cardVariables->fetchById($cardVariableId);
		
		$query = "SELECT card_subjects.id 
					FROM card_subjects 
					INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
					INNER JOIN subset_variables ON subset_variables.id = '" . $cardVariable['subset_variable_id'] . "'
					WHERE card_panels.id = '" . $cardVariable['card_panel_id'] . "'
					AND card_subjects.subject_number = subset_variables.source_position
					AND card_subjects.plate_number = subset_variables.plate_number";

		$subjectInfo = $cardVariables->getAdapter()->query($query)->fetch();
		
		$cardSubjects = new CardSubjects();
		
		return $cardSubjects->fetchById($subjectInfo['id']);
	
	}
	
	public static function getProjectFromCardVariable($cardVariableId)
	{
		$projects = new Projects();

		$query = "SELECT components.project_id AS id
					FROM card_variables
					INNER JOIN subset_variables ON subset_variables.id = card_variables.subset_variable_id
					INNER JOIN subset_panels ON subset_panels.id = subset_variables.subset_panel_id
					INNER JOIN subsets ON subsets.id = subset_panels.subset_id
					INNER JOIN components ON components.id = subsets.component_id
					WHERE card_variables.id = '" . $cardVariableId . "'";

		$projectInfo = $projects->getAdapter()->query($query)->fetch();
		
		return $projects->fetchById($projectInfo['id']);
	
	}
	
	
	public static function getSubsetFromCardVariable($cardVariableId)
	{
		$subsets = new Subsets();

		$query = "SELECT subset_panels.subset_id AS id 
					FROM subset_panels
					INNER JOIN subset_variables ON subset_variables.subset_panel_id = subset_panels.id
					INNER JOIN card_variables ON card_variables.subset_variable_id = subset_variables.id
					WHERE card_variables.id = '" . $cardVariableId . "'";

		$subsetInfo = $subsets->getAdapter()->query($query)->fetch();
		
		return $subsets->fetchById($subsetInfo['id']);
	
	}
	
	public static function getCardFromCardVariable($cardVariableId)
	{
		$cards = new Cards();

		$query = "SELECT card_panels.subset_id AS id 
					FROM card_panels
					INNER JOIN card_variables ON card_variables.card_panel_id = card_panels.id
					WHERE card_variables.id = '" . $cardVariableId . "'";

		$cardInfo = $cards->getAdapter()->query($query)->fetch();
		
		return $cards->fetchById($cardInfo['id']);
	
	}
	
	
	public static function formatVitalsHeight_11THBB($data)
	{
		$data = trim($data);

		if (strlen($data) == 3)
		{
			$data = substr($data,0,2) . "0" . substr($data,2,1);
		}
		
		return $data;
	}
	
	public static function formatVitalsBorn_11THBB($data)
	{
		$data = trim($data);

		if (strstr($data, "-") !== false)
		{
			$data = date("F j, Y", strtotime(str_replace("-", "/", $data)));
		}
		
		$data = str_replace("January", "Jan.", $data);
		$data = str_replace("February", "Feb.", $data);
		$data = str_replace("September", "Sept.", $data);
		$data = str_replace("November", "Nov.", $data);
		$data = str_replace("December", "Dec.", $data);
		
		return $data;
	}
	
	public static function formatExcelDate($excelDate, $dateFormat = "m/d/Y")
	{
		return date($dateFormat, strtotime("01/01/1900 + $excelDate days - 2 days"));
	}
	
	public static function getVarValueFromCardVariable($cardVariableId,$varName)
	{
		$cardVariables = new CardVariables();
		$cardVariable = $cardVariables->fetchById($cardVariableId);

		$query = "SELECT	card_variables.variable_value
					FROM card_variables 
					INNER JOIN subset_variables ON subset_variables.id = card_variables.subset_variable_id
					WHERE card_variables.card_panel_id = ".$cardVariable['card_panel_id']."
					AND subset_variables.name = '$varName'";
		
		$varValue = $cardVariables->getAdapter()->query($query)->fetch();
		return $varValue['variable_value'];
	}
	
	public static function formatDateSerial($data, $dateFormat = "F d, Y")
	{
		$UNIX_DATE = ($data - 25569) * 86400;
		return gmdate($dateFormat, $UNIX_DATE);
	}
	
}

?>