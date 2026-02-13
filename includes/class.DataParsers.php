<?php

require_once('class.DataParsersSupport.php');
require_once('class.InDesignTaggedText.php');

class DataParsers
{
	public static function formatExcelData($text)
	{
		return DataParsersSupport::formatDateSerial($data);
	}

	public static function countTextLines($text)
	{
		$text = trim($text);
		$count = 0;
		
		if (strlen($text))
		{
			$text = str_replace("\r\n", "\n", $text);
			$lines = explode("\n", $text);
			$count = count($lines);

			if ($count < 0)
			{
				$count = 0;
			}
		}
		
		
		return $count;
	}

	public static function countStatsLines_20100629($text)
	{
		$text = trim($text);
		$count = 0;
		
		if (strlen($text))
		{
			$text = str_replace("\r\n", "\n", $text);
			$lines = explode("\n", $text);
			
			foreach ($lines as $key => $line)
			{
				if (substr(strtoupper($line), 0, 8) == 'COMPLETE'
					|| substr(strtoupper($line), 0, 6) == 'LEAGUE'
					|| substr(strtoupper($line), 0, 2) == 'YR'
					|| substr(strtoupper($line), 0, 1) == '*')
				{
					unset($lines[$key]);
				}
			}	
			
			$count = count($lines);

			if ($count < 0)
			{
				$count = 0;
			}
		}
		
		return $count;
	}

	public static function countStatsLines_1($data)
	{
		//return max(0, (count(DataParsersSupport::parseCSV2Array($data)) - 1));
		return count(DataParsersSupport::parseCSV2Array($data));
	}
	
	public static function countStatsColumns_1($data)
	{
		$tabbedStats = DataParsers::csvStatsToTabbedStats($data);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);
		
		$lines = explode("\n", trim($tabbedStats));
		
		if (!count($lines))
		{
			return 0;
		}

		$numCols = count(explode("\t", $lines[0]));
		//exclude year and team cols
		$numCols = $numCols - 2;
		
		return max($numCols, 0);
	}

	public static function getTeamCity($teamFullName)
	{
		$teamCity = '';
		
		require_once('class.Teams.php');
		
		$teams = new Teams();
		
		$team = $teams->fetchById(strtolower(preg_replace('/[^A-Za-z0-9]/', '', $teamFullName)));
		
		if ($team)
		{
			$teamCity = $team['city'];
		}

		return $teamCity;
	}


	public static function getTeamName($teamFullName)
	{
		$teamName = '';
		
		require_once('class.Teams.php');
		
		$teams = new Teams();
		
		$team = $teams->fetchById(strtolower(preg_replace('/[^A-Za-z0-9]/', '', $teamFullName)));
		
		if ($team)
		{
			$teamName = $team['name'];
		}

		return $teamName;
	}


	public static function getTeamMark($teamFullName)
	{
		//team mark is anything but letter, numbers, whitespace, and periods
		$teamFullName = str_replace(utf8_encode('é'), '', $teamFullName);
		return trim(preg_replace('/[A-Za-z0-9 \.\/\-]/', '', $teamFullName));
	}


	public static function createTaggedStatsFile_10SFGP($data, $cardVariableId)
	{
		$data = str_replace("\r\n", "\n", $data);
		$data = str_replace("\n\n", "\n", $data);
		$lines = explode("\n", $data);
		
		//echo '<pre>';print_r($lines);
		
		$type = 'pitcher';
		$titleLine = '';
		$leaderLine = '';
		$headerLine = '';
		$statLines = array();
		$totalLine = '';
		$playedLine = '';
		
		foreach ($lines as $line)
		{
			if (substr(strtoupper($line), 0, 8) == 'COMPLETE')
			{
				$titleLine = $line;
			}
			else if (substr(strtoupper($line), 0, 6) == 'LEAGUE')
			{
				$leaderLine = $line;
			}
			else if (substr(strtoupper($line), 0, 11) == 'YR	CLUB	G	W')
			{
				$headerLine = $line;
				$type = 'pitcher';
			}
			else if (substr(strtoupper($line), 0, 12) == 'YR	CLUB	G	AB')
			{
				$headerLine = $line;
				$type = 'batter';
			}
			else if (substr(strtoupper($line), 0, 4) == 'MAJ.'
				  || substr(strtoupper($line), 0, 6) == 'TOTALS')
			{
				if (substr(strtoupper($line), 0, 9) == 'MAJ. LEA.' 
					&& substr(strtoupper($line), 0, 16) != 'MAJ. LEA. TOTALS')
				{
					$line = str_replace('MAJ. LEA.', '<cTracking:-40>MAJ. LEA. TOTALS<cTracking:>', $line);
				}
				
				$totalLine = $line;
			}
			else if (substr(strtoupper($line), 0, 1) == '*')
			{
				$playedLine = $line;
			}
			else
			{
				$statLines[] = $line;
			}
		}
		
		$ts = microtime(1); //to make header style unique to accomodate colors
		$taggedBegin = '<ASCII-WIN>' . "\x0D\x0A" //MUST USE HEX CHARS INSTEAD OF \r\n
					 . '<vsn:6><fset:InDesign-Roman><ctable:='
					 . '<Paper:COLOR:CMYK:Process:0,0,0,0>'
					 . '<SAN FRANCISCO 2:COLOR:CMYK:Process:0,0,0,1>'
					 . '<Black:COLOR:CMYK:Process:0,0,0,1>'
					 . '<\_red text:COLOR:CMYK:Process:0,1,1,0>>
<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique><cf:Univers LT Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:BOSTON 2><pras:4.500000>>
<dcs:diamond in stat=<Nextstyle:diamond in stat><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.000000><cf:ITC Zapf Dingbats Std>>
<dps:stat\_batter head' . $ts . '=<Nextstyle:stat\_batter head' . $ts . '><cc:Paper><ct:47 Light Condensed><cs:5.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;146\,Right\,.\,0\,\;158\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:SAN FRANCISCO 2><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_batter years' . $ts . '=<Nextstyle:stat\_batter years' . $ts . '><ct:47 Light Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_batter total' . $ts . '=<Nextstyle:stat\_batter total' . $ts . '><ct:67 Bold Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;28\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher head' . $ts . '=<Nextstyle:stat\_pitcher head' . $ts . '><cc:Paper><ct:47 Light Condensed><cs:5.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;69\,Right\,.\,0\,\;79\,Right\,.\,0\,\;88\,Right\,.\,0\,\;98\,Right\,.\,0\,\;108\,Right\,.\,0\,\;118\,Right\,.\,0\,\;126\,Right\,.\,0\,\;136\,Right\,.\,0\,\;145\,Right\,.\,0\,\;157\,Right\,.\,0\,\;168\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:SAN FRANCISCO 2><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_pitcher years' . $ts . '=<Nextstyle:stat\_pitcher years' . $ts . '><ct:47 Light Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;69\,Char\,.\,0\,\;79\,Char\,.\,0\,\;88\,Char\,.\,0\,\;98\,Char\,.\,0\,\;108\,Char\,.\,0\,\;118\,Char\,.\,0\,\;126\,Char\,.\,0\,\;136\,Char\,.\,0\,\;145\,Char\,.\,0\,\;157\,Char\,.\,0\,\;168\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher total' . $ts . '=<Nextstyle:stat\_pitcher total' . $ts . '><ct:67 Bold Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;28\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;69\,Right\,.\,0\,\;79\,Right\,.\,0\,\;88\,Right\,.\,0\,\;98\,Right\,.\,0\,\;108\,Right\,.\,0\,\;118\,Right\,.\,0\,\;126\,Right\,.\,0\,\;136\,Right\,.\,0\,\;145\,Right\,.\,0\,\;157\,Right\,.\,0\,\;168\,Right\,.\,0\,\;><cf:Univers LT Std>>';
	
	
		$titleBegin = '<pstyle:stat title>';
		
		$subTitleBegin = '<cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:57 Condensed Oblique><cs:4.500000>';
		
		$subTitleEnd = '<cc:><ct:><cs:>';
		
		$subTitleDiamond = '<cstyle:diamond in stat><ccase:Normal>u<ccase:><cstyle:>';
	
		$headerBegin = '<pstyle:stat\_pitcher head' . $ts . '>';
		
		$statsLineBegin = '<pstyle:stat\_pitcher years' . $ts . '>';
		
		$totalsLineBegin = '<pstyle:stat\_pitcher total' . $ts . '>';
	
		
		$taggedTextContents = $taggedBegin . "\x0D\x0A";
		
		if (strlen($titleLine))
		{
			$taggedTextContents .= $titleBegin . $titleLine;
		}

		if (strlen($leaderLine))
		{
			//$taggedTextContents .= $subTitleBegin . ' ' . $leaderLine . $subTitleEnd;
			$taggedTextContents .= '<cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:57 Condensed Oblique><cs:4.500000> LEAGUE LEADER IN ITALICS, TIE <cc:><ct:><cs:><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.500000><cf:ITC Zapf Dingbats Std>u<cc:><ct:><cs:><cf:>';
		}
		
		if (strlen($titleLine) || strlen($leaderLine))
		{
			$taggedTextContents .= "\x0D\x0A";
		}

		if (strlen($headerLine))
		{
			$taggedTextContents .= str_replace('pitcher', $type, $headerBegin) . $headerLine . "\x0D\x0A";
		}
		
		foreach ($statLines as $statLine)
		{
			$taggedTextContents .= str_replace('pitcher', $type, $statsLineBegin) . $statLine . "\x0D\x0A";
		}

		if (strlen($totalLine))
		{
			$taggedTextContents .= str_replace('pitcher', $type, $totalsLineBegin) . $totalLine . "\x0D\x0A";
		}

		if (strlen($playedLine))
		{
			$taggedTextContents .= $playedLine . "\x0D\x0A";
		}
		
		//echo $taggedTextContents;
		
		require_once('class.CardVariables.php');
		
		$cardVariables = new CardVariables();
		
		$query = "SELECT cards.topps_card_id, subset_panels.panel_code 
					FROM card_variables
					INNER JOIN card_panels on card_panels.id = card_variables.card_panel_id
					INNER JOIN subset_panels on subset_panels.id = card_panels.subset_panel_id
					INNER JOIN cards on cards.id = card_panels.card_id
					WHERE card_variables.id = " . $cardVariableId;
					
		$cardInfo = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (!isset($cardInfo[0]))
		{
			throw new Exception('Error retrieving card info for card variable ID: ' . $cardVariableId);
		}
		
		$taggedAssetPath = '../Assets_TaggedText/';
		$fileName = 'Tagged_Stats_' . $cardInfo[0]['topps_card_id'] . '_' . $cardInfo[0]['panel_code'] . '_' . $cardVariableId . '.txt';
		
		file_put_contents($taggedAssetPath . $fileName, $taggedTextContents);
		
		return $fileName;
	}


	public static function replaceTabsWithTwoSpaces($text)
	{
		return str_replace("\t", "  ", $text);
	}
	
	
	public function parseVitals_Baseball_1($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,CardID,Player#,bd,FirstName,LastName,team,HT',Wt,BATS,THROWS,Drafted,Born")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,CardID,Player#,bd,FirstName,LastName,team,HT',Wt,BATS,THROWS,Signed,Born")
		{
			$headerType = 2;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,PlayerID,bd,CardID,FirstName,LastName,pos,HT',Wt,B,T,DR,AC,Born,HM,Title,isleader")
		{
			$headerType = 3;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,PlayerID,bd,CardID,FirstName,LastName,pos,TeamLong,HT',Wt,B,T,DR,Born,Title,PlayedWith")
		{
			$headerType = 4;
		}
		

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "HT: " . $csvData["HT'"] . "  "
						. "WT: " . $csvData["Wt"] . "\n"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BATS"]) . "  "
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["THROWS"]) . "  "
						. "DRAFTED: " . $csvData["Drafted"] . "\n"
						. "BORN: " . $csvData["Born"];
				break;
			case 2:
				$return = "HT: " . $csvData["HT'"] . "  "
						. "WT: " . $csvData["Wt"] . "\n"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BATS"]) . "  "
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["THROWS"]) . "  "
						. "SIGNED: " . $csvData["Signed"] . "\n"
						. "BORN: " . $csvData["Born"];
				break;
			case 3:
				$return = "HT: " . $csvData["HT'"] . "  "
						. "WT: " . $csvData["Wt"] . "\n"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["B"]) . "  "
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["T"]) . "  "
						. $csvData["DR"] . "\n"
						. $csvData["AC"] . "  "
						. "BORN: " . $csvData["Born"] . "  "
						. "HOME: " . $csvData["HM"];
				break;
			case 4:
				$return = "HT: " . $csvData["HT'"] . "  "
						. "WT: " . $csvData["Wt"] . "\n"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["B"]) . "  "
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["T"]) . "\n"
						. $csvData["DR"] . "  "
						. "BORN: " . $csvData["Born"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
		
	public function getStatsTitleFromVitals_10BPBB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["Header"]))
		{
			$return = $csvData["Header"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
	
		
	public function getStatsTitleFromVitals_10TPFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["HeaderTitle"]))
		{
			$return = $csvData["HeaderTitle"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function getStatsPlayedWithFromVitals($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["Playedwith"]))
		{
			$return = $csvData["Playedwith"];
		}
		else
		if (isset($csvData["PlayedWith"]))
		{
			$return = $csvData["PlayedWith"];
		}
		else
		if (isset($csvData["PlayedW"]))
		{
			$return = $csvData["PlayedW"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
		
	public function getMLBDEBFromVitals($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["MLBDEB"]))
		{
			$return = $csvData["MLBDEB"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
		

	public function parseVitals_10TUFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,CardID,FirstName,LastName,POS,TT,Height,Weight,Drafted,PosSort")
		{
			$headerType = 1;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Ht: " . $csvData["Height"]
						. " Wt: "  . $csvData["Weight"]
						. "\n" 
						. "Drafted: " . $csvData["Drafted"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
		

	public function parseVitals_10TPFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,Player#,CardID,FirstName,LastName,POS,TT,Height,Weight,Drafted,PosSort,HeaderTitle")
		{
			$headerType = 1;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Height: " . $csvData["Height"]
						. " Weight: "  . $csvData["Weight"]
						. "\n" 
						. "Drafted: " . $csvData["Drafted"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10BDPP($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,Player#,CardID,FirstName,LastName,TeamRTM,POS,HT',Wt,Bats,Throws,Born,Drafted,Header,PlayedWith")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,CardID,FirstName,LastName,TeamRTM,POS,HT',Wt,Throws,Bats,Born,Drafted,Header,PlayedWith")
		{
			$headerType = 2;
		}
		
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Ht: " . $csvData["HT'"] . " - "
						. "Wt: "  . $csvData["Wt"] . " - ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . " - "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . " - "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]);
				}
						
				$return .= "\n" 
						. "Born: " . $csvData["Born"]
						. "  " . $csvData["Drafted"];
				break;
			case 2:
				$return = "Ht: " . $csvData["HT'"] . " - "
						. "Wt: "  . $csvData["Wt"] . " - "
						. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . " - "
						. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"])
						. "\n" 
						. "Born: " . $csvData["Born"]
						. "  " . $csvData["Drafted"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10BSBB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,PlayerID,CardID,FirstName,LastName,TName,positionLong,DR,Acquired,PlayedWith")
		{
			$headerType = 1;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = $csvData["DR"] . "\n"
						. "Acquired: " . $csvData["Acquired"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10TMFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,pos,TEAM,HT,WT,Born,PosCat")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,Age,HT',WT,Coll")
		{
			$headerType = 2;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = 'Ht: ' . $csvData["HT"] . " "
						. 'Wt: ' . $csvData["WT"] . " "
						. "Born: " . $csvData["Born"];
				break;
			case 2:
				$return = 'Age: ' . $csvData["Age"] . " "
						. 'Ht. ' . $csvData["HT'"] . " "
						. "Wt. " . $csvData["WT"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10BSFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,CardID,Player#,FirstName,LastName,Team-City-Name,PositonLong,HT',WT,Coll,Drafted,Acquired,PosSort,PlayedWith")
		{
			$headerType = 1;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = 'Ht: ' . $csvData["HT'"] . " "
						. 'Wt: ' . $csvData["WT"] . " "
						. 'College: ' . $csvData["Coll"] . "\n"
						. 'Drafted: ' . $csvData["Drafted"] . "\n"
						. "Acquired: " . $csvData["Acquired"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function getStatsTitleFromStats_10TMFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//parse assoc array based on header type
		switch (implode(',', $csvHeaders))
		{
			case 'RexID,PlayerID,YR,TEAM,ATT,YDS,AVG,LG,TD':
				return 'College Rushing Record';
				break;
			case 'RexID,PlayerID,YR,TEAM,ATT,COM,YDS,TD,INT':
				return 'College Passing Record';
				break;
			case 'RexID,PlayerID,YR,TEAM,SACKS,TKL,SOLO,INT,TD':
				return 'College Defensive Record';
				break;
			default:	//RexID,PlayerID,YR,TEAM,REC,YDS,AVG,LG,TD
				return 'College Receiving Record';
				break;
		}
	}

	
	

	public function parseVitals_10BPBB_Line1($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "RexID,Player#,card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Born,Drafted")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,CardID,PlayerID,FN,LN,Team,Pos,Ht,Wt,Bats,Throws,Born")
		{
			$headerType = 2;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header")
		{
			$headerType = 3;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
		{
			$headerType = 4;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
		{
			$headerType = 5;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Throws,Bats,Born,Drafted")
		{
			$headerType = 6;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,CardID,PlayerID,FN,LN,Team,Pos,Ht,Wt,Throws,Bats,Born")
		{
			$headerType = 7;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Throws,Bats,Drafted,Acquired,Header")
		{
			$headerType = 8;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Throws,Bats,Drafted,Acquired,Header,MLBDEB,Playedwith")
		{
			$headerType = 9;
		}
		else
		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Throws,Bats,Drafted,Acquired,Header,MLBDEB,Playedwith")
		{
			$headerType = 10;
		}
		

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
			case 3:
			case 4:
			case 5:
				$return = "HT: " . $csvData["HT'"] . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . "\t"
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]);
				break;
			case 2:
				$return = "HT: " . $csvData["Ht"] . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . "\t"
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]);
				break;
			case 6:
			case 8:
			case 9:
			case 10:
				$return = "HT: " . $csvData["HT'"] . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . "\t"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]);
				break;
			case 7:
				$return = "HT: " . $csvData["Ht"] . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "THROWS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . "\t"
						. "BATS: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]);
				break;
			default:
				return '';
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10BPBB_Line2($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

//		//set header type
//		if (implode(',', $csvHeaders) == "RexID,Player#,card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Born,Drafted")
//		{
//			$headerType = 1;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,CardID,PlayerID,FN,LN,Team,Pos,Ht,Wt,Bats,Throws,Born")
//		{
//			$headerType = 2;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header")
//		{
//			$headerType = 3;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
//		{
//			$headerType = 4;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
//		{
//			$headerType = 5;
//		}
//
//		//parse assoc array based on header type
//		switch ($headerType)
//		{
//			case 1:
//			case 3:
//			case 4:
//			case 5:
//				$return = strtoupper($csvData["Drafted"]);
//				break;
//			default:
//				return '';
//				break;
//		}
//		
		if (isset($csvData["Drafted"]))
		{
			$return = strtoupper($csvData["Drafted"]);
		}
		else
		{
			$return = '';
		}

		//return parsed (or unparsed) data
		return $return;
	}
		

	public function parseVitals_10BPBB_Line3($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

//		//set header type
//		if (implode(',', $csvHeaders) == "RexID,Player#,card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Born,Drafted")
//		{
//			$headerType = 1;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,CardID,PlayerID,FN,LN,Team,Pos,Ht,Wt,Bats,Throws,Born")
//		{
//			$headerType = 2;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header")
//		{
//			$headerType = 3;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,cardid,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
//		{
//			$headerType = 4;
//		}
//		else
//		if (implode(',', $csvHeaders) == "RexID,Player#,Card#,FirstName,LastName,TT-with-RM,pos,HT',Wt,Bats,Throws,Drafted,Acquired,Header,MLBDEB,Playedwith")
//		{
//			$headerType = 5;
//		}
//
//		//parse assoc array based on header type
//		switch ($headerType)
//		{
//			case 3:
//			case 4:
//			case 5:
//				$return = strtoupper($csvData["Acquired"]);
//				break;
//			default:
//				return '';
//				break;
//		}
//		
		if (isset($csvData["Acquired"]))
		{
			$return = strtoupper($csvData["Acquired"]);
		}
		else
		{
			$return = '';
		}

		//return parsed (or unparsed) data
		return $return;
	}
		

	public static function createTaggedStatsFile_10PDB2($data, $cardVariableId)
	{
		$teamCharacterStyles['bostonredsox'] = 'BOSTON 2';
		$teamCharacterStyles['newyorkmets'] = 'NEW YORK METS 2';
		$teamCharacterStyles['angels'] = 'ANGELS 2';
		$teamCharacterStyles['minnesotatwins'] = 'MINNESOTA 2';
		$teamCharacterStyles['arizonadiamondbacks'] = 'ARIZONA 2';
		$teamCharacterStyles['atlantabraves'] = 'ATLANTA 2';
		$teamCharacterStyles['newyorkyankees'] = 'NEW YORK YANKEES 2';
		$teamCharacterStyles['baltimoreorioles'] = 'BATIMORE 2';
		$teamCharacterStyles['oaklandathletics'] = 'OAKLAND 2';
		$teamCharacterStyles['philadelphiaphillies'] = 'PHILADELPHIA 2';
		$teamCharacterStyles['chicagocubs'] = 'CHICAGO CUBS 2';
		$teamCharacterStyles['pittsburghpirates'] = 'PITTSBURGH 2';
		$teamCharacterStyles['cincinnatireds'] = 'CINCINNATI 2';
		$teamCharacterStyles['sanfranciscogiants'] = 'SAN FRANCISCO 2';
		$teamCharacterStyles['clevelandindians'] = 'CLEVELAND 2';
		$teamCharacterStyles['seattlemariners'] = 'SEATTLE 2';
		$teamCharacterStyles['coloradorockies'] = 'COLORADO 2';
		$teamCharacterStyles['stlouiscardinals'] = 'ST. LOUIS 2';
		$teamCharacterStyles['detroittigers'] = 'DETROIT 2';
		$teamCharacterStyles['floridamarlins'] = 'FLORIDA 2';
		$teamCharacterStyles['texasrangers'] = 'TEXAS 2';
		$teamCharacterStyles['houstonastros'] = 'HOUSTON 2';
		$teamCharacterStyles['torontobluejays'] = 'TORONTO 2';
		$teamCharacterStyles['kansascityroyals'] = 'KANSAS 2';
		$teamCharacterStyles['washingtonnationals'] = 'WASHINGTON 2';
		$teamCharacterStyles['losangelesdodgers'] = 'LOS ANGELES 2';
		$teamCharacterStyles['milwaukeebrewers'] = 'MILWAUKEE 2';
		$teamCharacterStyles['chicagowhitesox'] = 'CHICAGO WHITE SOX 2';
		$teamCharacterStyles['sandiegopadres'] = 'SAN DIEGO 2';
		$teamCharacterStyles['tampabayrays'] = 'TAMPA BAY 2';
		
		$horizontalScaling['DIAMONDBACKS'] = '<chs:0.775>DIAMONDBACKS<chs:>';
		$horizontalScaling['MYRTLE BEACH'] = '<chs:0.8>MYRTLE BEACH<chs:>';
		$horizontalScaling['WINSTON-SALEM'] = '<chs:0.8>WINSTON-SALEM<chs:>';
		$horizontalScaling['INLAND EMPIRE'] = '<chs:0.8>INLAND EMPIRE<chs:>';
		$horizontalScaling['STATEN ISLAND'] = '<chs:0.8>STATEN ISLAND<chs:>';
		$horizontalScaling['SCRANTON/WB'] = '<chs:0.8>SCRANTON/WB<chs:>';
		$horizontalScaling['AZL MARINERS'] = '<chs:0.8>AZL MARINERS<chs:>';
		$horizontalScaling['RANCHO CUCAMONGA'] = '<chs:0.65>RANCHO CUCAMONGA<chs:>';
		$horizontalScaling['CORPUS CHRISTI'] = '<chs:0.8>CORPUS CHRISTI<chs:>';
		$horizontalScaling['SOUTHWEST MICHIGAN'] = '<chs:0.9>SW MICHIGAN<chs:>';
		$horizontalScaling['WEST MICHIGAN'] = '<chs:0.775>WEST MICHIGAN<chs:>';
		$horizontalScaling['COLORADO SPRINGS'] = '<chs:0.69>COLORADO SPRINGS<chs:>';
		$horizontalScaling['NW ARKANSAS'] = '<chs:0.8>NW ARKANSAS<chs:>';
		$horizontalScaling['HUDSON VALLEY'] = '<chs:0.8>HUDSON VALLEY<chs:>';
		$horizontalScaling['LAKE ELSINOR'] = '<chs:0.8>LAKE ELSINOR<chs:>';
		$horizontalScaling['GCL CARDINALS'] = '<chs:0.8>GCL CARDINALS<chs:>';
		$horizontalScaling['SACRAMENTO'] = '<chs:0.8>SACRAMENTO<chs:>';
		$horizontalScaling['CHATTANOOGA'] = '<chs:0.8>CHATTANOOGA<chs:>';
		$horizontalScaling['BREVARD COUNTY'] = '<chs:0.775>BREVARD COUNTY<chs:>';
		$horizontalScaling['ROUND ROCK'] = '<chs:0.8>ROUND ROCK<chs:>';
		$horizontalScaling['GREENSBORO'] = '<chs:0.8>GREENSBORO<chs:>';
		$horizontalScaling['OKLAHOMA CITY'] = '<chs:0.8>OKLAHOMA CITY<chs:>';
		$horizontalScaling['CONNECTICUT'] = '<chs:0.8>CONNECTICUT<chs:>';
		$horizontalScaling['MONTGOMERY'] = '<chs:0.8>MONTGOMERY<chs:>';
		$horizontalScaling['SALEM-KEIZER'] = '<chs:0.8>SALEM-KEIZER<chs:>';
		$horizontalScaling['CHARLESTON SC'] = '<chs:0.8>CHARLESTON SC<chs:>';
	
		require_once('class.CardVariables.php');
		
		$cardVariables = new CardVariables();
		
		//get team from subject 1
		$query = "SELECT card_subjects.team 
					FROM card_variables
					INNER JOIN card_subjects on card_subjects.card_panel_id = card_variables.card_panel_id
					WHERE card_subjects.subject_number = 1
					AND card_variables.id = " . $cardVariableId;
					
		$cardInfo = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (!isset($cardInfo[0]))
		{
			throw new Exception('Error retrieving card subject 1 info for card variable ID: ' . $cardVariableId);
		}

		$teamId = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $cardInfo[0]['team']));
		
		$teamCharacterStyle = $teamCharacterStyles[$teamId];
	
		//get vitals
//		$query = "SELECT t2.variable_value 
//					FROM card_variables t2
//					INNER JOIN card_variables t1 ON t1.card_panel_id = t2.card_panel_id 
//					INNER JOIN subset_panels ON t1.subset_variable_id = subset_variables.id
//					WHERE subset_variables.name = 'Vitals' 
//					AND t1.id = " . $cardVariableId;

		$query = "SELECT card_panel_id 
					FROM card_variables 
					WHERE id = " . $cardVariableId;
					
		$cardInfo = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (!isset($cardInfo[0]))
		{
			throw new Exception('Error retrieving card panel id for card variable ID: ' . $cardVariableId);
		}
		
		$query = "SELECT card_variables.variable_value
					FROM card_variables
					INNER JOIN subset_variables ON subset_variables.id = card_variables.subset_variable_id
					WHERE card_variables.card_panel_id = " . $cardInfo[0]['card_panel_id'] . " 
					AND subset_variables.name = 'Vitals'";

		$cardInfo = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (!isset($cardInfo[0]))
		{
			throw new Exception('Error retrieving card vitals for card variable ID: ' . $cardVariableId);
		}
		
		$vitals = DataParsersSupport::parseCSV2Array($cardInfo[0]);
		//if no vitals then return since we cant get title
		if (!count($vitals))
		{
			return '';
		}
		//vitals should only have one row
		$vitals = $vitals[0];
		
		
		$statsCount = DataParsers::countStatsLines_1($data);

		$taggedBeginUnder20 = '<UNICODE-WIN>' . "\x0D\x0A" .
'<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0,1,1,0><Paper:COLOR:CMYK:Process:0,0,0,0><DETROIT 2:COLOR:CMYK:Process:0,0.6499999761581421,0.8299999833106995,0.1599999964237213>>
<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique><cf:Univers LT Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:BOSTON 2><pras:4.500000>>
<dcs:diamond in stat=<Nextstyle:diamond in stat><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.000000><cf:ITC Zapf Dingbats Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:' . $teamCharacterStyle . '><pras:4.500000>>
<dps:stat\_batter head=<Nextstyle:stat\_batter head><cc:Paper><ct:47 Light Condensed><cs:5.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;146\,Right\,.\,0\,\;158\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_batter years=<Nextstyle:stat\_batter years><ct:47 Light Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_batter total=<Nextstyle:stat\_batter total><ct:67 Bold Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher head=<Nextstyle:stat\_pitcher head><cc:Paper><ct:47 Light Condensed><cs:5.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;81\,Right\,.\,0\,\;90\,Right\,.\,0\,\;100\,Right\,.\,0\,\;110\,Right\,.\,0\,\;120\,Right\,.\,0\,\;129\,Right\,.\,0\,\;138\,Right\,.\,0\,\;146\,Right\,.\,0\,\;159\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_pitcher years=<Nextstyle:stat\_pitcher years><ct:47 Light Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher total=<Nextstyle:stat\_pitcher total><ct:67 Bold Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:footnote=<Nextstyle:footnote><ct:57 Condensed Oblique><cs:4.000000><chs:0.900000><pli:1.000000><cl:4.500000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>';

		$taggedBegin20plus = '<UNICODE-WIN>' . "\x0D\x0A" .
'<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0,1,1,0><Paper:COLOR:CMYK:Process:0,0,0,0><DETROIT 2:COLOR:CMYK:Process:0,0.6499999761581421,0.8299999833106995,0.1599999964237213>>
<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique><cf:Univers LT Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:BOSTON 2><pras:4.500000>>
<dcs:diamond in stat=<Nextstyle:diamond in stat><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.000000><cf:ITC Zapf Dingbats Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:' . $teamCharacterStyle . '><pras:4.500000>>
<dps:stat\_batter head=<Nextstyle:stat\_batter head><cc:Paper><ct:47 Light Condensed><cs:4.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;146\,Right\,.\,0\,\;158\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:4.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_batter years=<Nextstyle:stat\_batter years><ct:47 Light Condensed><cs:4.000000><chs:0.900000><pli:1.000000><cl:><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_batter total=<Nextstyle:stat\_batter total><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><pli:1.000000><cl:><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher head=<Nextstyle:stat\_pitcher head><cc:Paper><ct:47 Light Condensed><cs:5.000000><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;81\,Right\,.\,0\,\;90\,Right\,.\,0\,\;100\,Right\,.\,0\,\;110\,Right\,.\,0\,\;120\,Right\,.\,0\,\;129\,Right\,.\,0\,\;138\,Right\,.\,0\,\;146\,Right\,.\,0\,\;159\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_pitcher years=<Nextstyle:stat\_pitcher years><ct:47 Light Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher total=<Nextstyle:stat\_pitcher total><ct:67 Bold Condensed><cs:5.000000><chs:0.900000><pli:1.000000><cl:5.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:footnote=<Nextstyle:footnote><ct:57 Condensed Oblique><cs:4.000000><chs:0.900000><pli:1.000000><cl:4.500000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>';

		
		$csTag = 6.0 - ($statsCount * 0.05);

		$taggedBegin = '<UNICODE-WIN>' . "\x0D\x0A" .
'<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0,1,1,0><Paper:COLOR:CMYK:Process:0,0,0,0><DETROIT 2:COLOR:CMYK:Process:0,0.6499999761581421,0.8299999833106995,0.1599999964237213>>
<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique><cf:Univers LT Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:BOSTON 2><pras:4.500000>>
<dcs:diamond in stat=<Nextstyle:diamond in stat><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.000000><cf:ITC Zapf Dingbats Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:' . number_format($csTag, 6) . '><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:' . $teamCharacterStyle . '><pras:4.500000>>
<dps:stat\_batter head=<Nextstyle:stat\_batter head><cc:Paper><ct:47 Light Condensed><cs:' . number_format($csTag, 6) . '><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;146\,Right\,.\,0\,\;158\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:' . number_format($csTag, 6) . '><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_batter years=<Nextstyle:stat\_batter years><ct:47 Light Condensed><cs:' . number_format($csTag, 6) . '><chs:0.900000><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_batter total=<Nextstyle:stat\_batter total><ct:67 Bold Condensed><cs:' . number_format($csTag, 6) . '><chs:0.900000><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher head=<Nextstyle:stat\_pitcher head><cc:Paper><ct:47 Light Condensed><cs:' . number_format($csTag, 6) . '><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;81\,Right\,.\,0\,\;90\,Right\,.\,0\,\;100\,Right\,.\,0\,\;110\,Right\,.\,0\,\;120\,Right\,.\,0\,\;129\,Right\,.\,0\,\;138\,Right\,.\,0\,\;146\,Right\,.\,0\,\;159\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:5.500000><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_pitcher years=<Nextstyle:stat\_pitcher years><ct:47 Light Condensed><cs:' . number_format($csTag, 6) . '><chs:0.900000><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher total=<Nextstyle:stat\_pitcher total><ct:67 Bold Condensed><cs:' . number_format($csTag, 6) . '><chs:0.900000><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:footnote=<Nextstyle:footnote><ct:57 Condensed Oblique><cs:4.000000><chs:0.900000><pli:1.000000><cl:4.500000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>';


		$csTag = 5.0;
		$csTagDiamond = 4.0;
		$cLeadingTag = 5.0;
		$prasTag = 5.25;
		
		$csFactor = 0.175;
		$cLeadingFactor = 0.20;
		$prasFactor = 0.175;
		
		if ($statsCount <= 3)
		{
			$csTag -= ($statsCount * $csFactor);
			$csTagDiamond -= ($statsCount * $csFactor);
			$cLeadingTag -= ($statsCount * $cLeadingFactor);
			$prasTag -= ($statsCount * $prasFactor);
		}
		else
		if ($statsCount <= 6)
		{
			$csTag -= (($statsCount - 4) * $csFactor);
			$csTagDiamond -= (($statsCount - 4) * $csFactor);
			$cLeadingTag -= (($statsCount - 4) * $cLeadingFactor);
			$prasTag -= (($statsCount - 4) * $prasFactor);
		}
		else
		if ($statsCount <= 12)
		{
			$csTag -= (($statsCount - 7) * $csFactor);
			$csTagDiamond -= (($statsCount - 7) * $csFactor);
			$cLeadingTag -= (($statsCount - 7) * $cLeadingFactor);
			$prasTag -= (($statsCount - 7) * $prasFactor);
		}
		else
		{
			$csFactor = 0.11;
			$cLeadingFactor = 0.11;
			$prasFactor = 0.11;

			$csTag -= (($statsCount - 13) * $csFactor);
			$csTagDiamond -= (($statsCount - 13) * $csFactor);
			$cLeadingTag -= (($statsCount - 13) * $cLeadingFactor);
			$prasTag -= (($statsCount - 13) * $prasFactor);
		}

		$chsTagTotalsLabel = 0.75; //0.7 + (5.0 - $csTag);
		
		$taggedBegin = '<UNICODE-WIN>' . "\x0D\x0A" .
'<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0,1,1,0><Paper:COLOR:CMYK:Process:0,0,0,0><DETROIT 2:COLOR:CMYK:Process:0,0.6499999761581421,0.8299999833106995,0.1599999964237213>>
<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique><cf:Univers LT Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:BOSTON 2><pras:4.500000>>
<dcs:diamond in stat=<Nextstyle:diamond in stat><cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:' . number_format($csTagDiamond, 6) . '><cf:ITC Zapf Dingbats Std>>
<dps:stat title=<Nextstyle:stat title><ct:67 Bold Condensed><cs:6.000000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;146\,Right\,.\,0\,\;152\,Char\,.\,0\,\;158\,Right\,.\,0\,\;162\,Char\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><prac:' . $teamCharacterStyle . '><pras:4.500000>>
<dps:stat\_batter head=<Nextstyle:stat\_batter head><cc:Paper><ct:47 Light Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;50\,Right\,.\,0\,\;60\,Right\,.\,0\,\;69\,Right\,.\,0\,\;77\,Right\,.\,0\,\;85\,Right\,.\,0\,\;94\,Right\,.\,0\,\;105\,Right\,.\,0\,\;114\,Right\,.\,0\,\;125\,Right\,.\,0\,\;136\,Right\,.\,0\,\;146\,Right\,.\,0\,\;158\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:' . number_format($prasTag, 6) . '><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_batter years=<Nextstyle:stat\_batter years><ct:47 Light Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_batter total=<Nextstyle:stat\_batter total><ct:67 Bold Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Right\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher head=<Nextstyle:stat\_pitcher head><cc:Paper><ct:47 Light Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><ccase:Small Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Right\,.\,0\,\;49\,Right\,.\,0\,\;58\,Right\,.\,0\,\;68\,Right\,.\,0\,\;81\,Right\,.\,0\,\;90\,Right\,.\,0\,\;100\,Right\,.\,0\,\;110\,Right\,.\,0\,\;120\,Right\,.\,0\,\;129\,Right\,.\,0\,\;139\,Right\,.\,0\,\;147\,Right\,.\,0\,\;160\,Right\,.\,0\,\;169\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:' . $teamCharacterStyle . '><pras:' . number_format($prasTag, 6) . '><prao:-0.900000><praon:1><pta:JustifyLeft>>
<dps:stat\_pitcher years=<Nextstyle:stat\_pitcher years><ct:47 Light Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:stat\_pitcher total=<Nextstyle:stat\_pitcher total><ct:67 Bold Condensed><cLeading:' . number_format($cLeadingTag, 6) . '><cs:' . number_format($csTag, 6) . '><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;49\,Char\,.\,0\,\;58\,Char\,.\,0\,\;68\,Char\,.\,0\,\;81\,Char\,.\,0\,\;90\,Char\,.\,0\,\;100\,Char\,.\,0\,\;110\,Char\,.\,0\,\;120\,Char\,.\,0\,\;129\,Char\,.\,0\,\;138\,Char\,.\,0\,\;147\,Char\,.\,0\,\;154\,Char\,.\,0\,\;164\,Char\,.\,0\,\;><cf:Univers LT Std>>
<dps:footnote=<Nextstyle:footnote><ct:57 Condensed Oblique><cs:4.000000><chs:0.900000><pli:1.000000><cl:4.500000><ph:0><ptr:8\,Left\,.\,0\,\;40\,Char\,.\,0\,\;50\,Char\,.\,0\,\;60\,Char\,.\,0\,\;69\,Char\,.\,0\,\;77\,Char\,.\,0\,\;85\,Char\,.\,0\,\;94\,Char\,.\,0\,\;105\,Char\,.\,0\,\;114\,Char\,.\,0\,\;125\,Char\,.\,0\,\;136\,Char\,.\,0\,\;139\,Char\,.\,0\,\;151\,Char\,.\,0\,\;162\,Char\,.\,0\,\;><cf:Univers LT Std>>';


		//parse stats into tabbed line array
		$lines = DataParsersSupport::csvStatsToTabbedLineArray($data, $csTagDiamond);
		
		$return = '';

		$titleBegin = '<pstyle:stat title>';
		
		$subTitleBegin = '<cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:57 Condensed Oblique><cs:4.500000>';
		
		$subTitleEnd = '<cc:><ct:><cs:>';
		
		//new based on $diamondTag
		//$subTitleDiamond = '<cstyle:diamond in stat><chs:1.000000><cl:-1.000000>u<chs:><cl:><cstyle:>';
		//$subTitleDiamond = '<cstyle:diamond in stat><ccase:Normal>u<ccase:><cstyle:>';
		$subTitleDiamond = '<ccase:Normal><cc:\_red text><ct:Medium><cs:' . number_format($csTagDiamond, 6) . '><clig:0><cl:3.000000><cf:ITC Zapf Dingbats Std><cotfcalt:0>u<ccase:><cc:><ct:><cs:><clig:><cl:><cf:><cotfcalt:>';
		//original (asterisk)
		//$subTitleDiamond = '<cc:COLOR\:CMYK\:Process\:0\,1\,1\,0><ct:Medium><cs:4.500000><cf:ITC Zapf Dingbats Std>u<cc:><ct:><cs:><cf:>';
	
		if ($vitals['pos'] == 'P')
		{
			$headerBegin = '<pstyle:stat\_pitcher head>';
			
			$statsLineBegin = '<pstyle:stat\_pitcher years>';
			
			$totalsLineBegin = '<pstyle:stat\_pitcher total>';
		}
		else
		{
			$headerBegin = '<pstyle:stat\_batter head>';
			
			$statsLineBegin = '<pstyle:stat\_batter years>';
			
			$totalsLineBegin = '<pstyle:stat\_batter total>';
		}
		
//		if ($statsCount < 20)
//		{
//			$return .= $taggedBeginUnder20 . "\x0D\x0A";
//		}
//		else
//		{
//			$return .= $taggedBegin20plus . "\x0D\x0A";
//		}
		$return .= $taggedBegin . "\x0D\x0A";
		
		if (strlen($vitals['Title']))
		{
			if (isset($vitals['isleader']) && strlen($vitals['isleader']))
			{
				if (strlen($vitals['Title']) > 40)
				{
					$return .= $titleBegin . '<cs:4.50><cnb:1>' . $vitals['Title'] . '<cs:><cnb:>';
				}
				else
				{
					$return .= $titleBegin . '<cs:5.0><cnb:1>' . $vitals['Title'] . '<cs:><cnb:>';
				}
			}
			else
			{
				$return .= $titleBegin . '<cnb:1>' . $vitals['Title'] . '<cnb:>';
			}
		}
		
		if (!isset($vitals['isleader']))
		{
			$vitals['isleader'] = '';
		}

		if (strlen($vitals['isleader']))
		{
			$vitals['isleader'] = trim($vitals['isleader']);
			
			if (substr($vitals['isleader'], 0, 1) == '"')
			{
				$vitals['isleader'] = substr($vitals['isleader'], 1);
			}
			
			if (substr($vitals['isleader'], -1, 1) == '"')
			{
				$vitals['isleader'] = substr($vitals['isleader'], 0, -1);
			}
			
			
			if (substr($vitals['isleader'], -3) == '(D)')
			{
				$return .= $subTitleBegin . '<cnb:1> ' . substr($vitals['isleader'], 0, -3) . $subTitleEnd . '<cnb:><cnb:1> ' . $subTitleDiamond . '<cnb:>';
			}
			else
			{
				$return .= $subTitleBegin . '<cnb:1> ' . $vitals['isleader'] . $subTitleEnd . '<cnb:>';
			}
		}

		if (strlen($vitals['Title']) || strlen($vitals['isleader']))
		{
			$return .= "\x0D\x0A";
		}
	
		foreach ($lines as $key => $line)
		{
			//header row
			if ($key == 0)
			{
				$return .= $headerBegin . trim($line) . "\x0D\x0A";
				continue;
			}
			
			//totals row
			if ($key >= (count($lines) - 1))
			{
				//quick fix for long totals label
				if (substr($line, 0, 9) == 'MAJ. LEA.' && substr($line, 0, 16) != 'MAJ. LEA. TOTALS')
				{
					$line = str_replace("\t \t", "\t", $line);
//					$line = str_replace("MAJ. LEA.", "<cSize:4.500000>MAJ. LEA. TOTALS<cSize:>", $line);
					$line = str_replace("MAJ. LEA.", "<chs:" . number_format($chsTagTotalsLabel, 6) . ">MAJ. LEA. TOTALS<chs:>", $line);
				}
			
				if (substr($line, 0, 6) == 'TOTALS')
				{
					$line = str_replace("\t \t", "\t", $line);

					//single digit years
					if (substr($line, 10, 6) == 'YEARS)' || substr($line, 10, 5) == 'YEAR)')
					{
						$line = str_replace(substr($line, 0, 16), "<chs:0.8>" . substr($line, 0, 16) . "<chs:>", $line);
					}

					//double digit years
					if (substr($line, 11, 6) == 'YEARS)')
					{
						$line = str_replace(substr($line, 0, 16), "<chs:0.775>" . substr($line, 0, 16) . "<chs:>", $line);
					}
				}
			
				$return .= $totalsLineBegin . trim($line) . "";
				continue;
			}
			
			foreach ($horizontalScaling as $oldStr => $newStr)
			{
				if (stristr($line, $oldStr) !== false)
				{
					$line = str_ireplace($oldStr, $newStr, $line);
				}
			}
	
			//other rows
			$return .= $statsLineBegin . trim($line) . "\x0D\x0A";
		}
		
		if (isset($vitals['PlayedWith']) && strlen($vitals['PlayedWith']))
		{
			$return .= "\x0D\x0A" . '<pstyle:footnote>*Played with ' . trim($vitals['PlayedWith'], '"') . "\x0D\x0A";
		}

		
		//replace styles with a ts so as to have a unique style in case it is already in the doc somewhere
		$ts = microtime(1); //to make header style unique to accomodate colors
		$return = str_replace("_batter head", "_batter head" . $ts, $return);
		$return = str_replace("_batter years", "_batter years" . $ts, $return);
		$return = str_replace("_batter total", "_batter total" . $ts, $return);
		$return = str_replace("_pitcher head", "_pitcher head" . $ts, $return);
		$return = str_replace("_pitcher years", "_pitcher years" . $ts, $return);
		$return = str_replace("_pitcher total", "_pitcher total" . $ts, $return);
		$return = str_replace("footnote", "footnote" . $ts, $return);

		return $return;
	}
	
	public static function createTaggedStatsFile_10TUFB($data, $cardVariableId = null)
	{
		$ts = microtime(1);
	
		$return = "<UNICODE-WIN>\x0D\x0A"
				. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1>>\x0D\x0A"
				. "<dps:header_DEF" . $ts . "=<Nextstyle:header_DEF" . $ts . "><ccase:All Caps><ct:Bold Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:stat_DEF" . $ts . "=<Nextstyle:stat_DEF" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:footer_DEF" . $ts . "=<Nextstyle:footer_DEF" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:header_QB" . $ts . "=<Nextstyle:header_QB" . $ts . "><ccase:All Caps><ct:Bold Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:stat_QB" . $ts . "=<Nextstyle:stat_QB" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:footer_QB" . $ts . "=<Nextstyle:footer_QB" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:header_RB_KR" . $ts . "=<Nextstyle:header_RB_KR" . $ts . "><ccase:All Caps><ct:Bold Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:stat_RB_KR" . $ts . "=<Nextstyle:stat_RB_KR" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Char\,t\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:footer_RB_KR" . $ts . "=<Nextstyle:footer_RB_KR" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;74\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Char\,t\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:header_WR_TE" . $ts . "=<Nextstyle:header_WR_TE" . $ts . "><ccase:All Caps><ct:Bold Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;76\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Right\,.\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:stat_WR_TE" . $ts . "=<Nextstyle:stat_WR_TE" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;76\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Char\,t\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A"
				. "<dps:footer_WR_TE" . $ts . "=<Nextstyle:footer_WR_TE" . $ts . "><ccase:All Caps><ct:Condensed><cs:5.000000><chs:0.900000><cl:5.000000><cf:Eurostile LT Std><ptr:15\,Left\,.\,0\,\;56\,Right\,.\,0\,\;76\,Right\,.\,0\,\;92\,Right\,.\,0\,\;107\,Char\,t\,0\,\;123\,Right\,.\,0\,\;>>\x0D\x0A";

		//$return .= "\x0D\x0A";

		//get stats as array of tabbed lines
		$tabularStatsArray = explode("\n", str_replace("\r\n", "\n", trim(DataParsers::csvStatsToTabbedStats($data))));
		
//echo '<pre>';print_r($tabularStatsArray);

		//get type and header from first row
		switch ($tabularStatsArray[0])
		{
			case 'YR	TeamName	Sacks2	Tackles	Solo	Int	DefTD';
				$header = 'YR	TEAM	SACKS	TKL	SOLO	INT	TD';
				$type = '_DEF' . $ts;
				break;
			case 'YR	TeamName	Pass/Att	Pass/Comp	Pass/Yds	Pass/TD	Pass/Int';
				$header = 'YR	TEAM	   ATT	  COMP	  YDS	  TD	INT';
				$type = '_QB' . $ts;
				break;
			case 'YR	TeamName	Rush/Att	Rush/Yards	Rush_Avg	Rushlgt	Rush/TD';
				$header = 'YR	TEAM	ATT	YDS	AVG	LG	TD';
				$type = '_RB_KR' . $ts;
				break;
			case 'YR	TeamName	Rec/Rec	Rec/Yds	RECAVG	reclgt	Rec/TD';
				$header = 'YR	TEAM	REC	YDS	AVG	LG	TD';
				$type = '_WR_TE' . $ts;
				break;
			default:
				$header = '';
				$type = '';
				break;
		}

//echo $type . ' - ' . $header;	

		foreach ($tabularStatsArray as $key => $line)
		{
			if ($key == 0)
			{
				$return .= "<pstyle:header" . $type . ">" . $header . "\x0D\x0A";
			}
			else if ($key == (count($tabularStatsArray) - 1))
			{
				$return .= "<pstyle:footer" . $type . ">" . preg_replace("/\t\t/", "\t", $line, 1) . "\x0D\x0A";
			}
			else
			{
				$return .= "<pstyle:stat" . $type . ">" . $line . "\x0D\x0A";
			}
		}
		
//echo $return;

		//replace knwon long strings with horiz scaling tag
		$return = str_replace('Golden Gophers', '<chs:0.8>Golden Gophers<chs:>', $return);
		$return = str_replace('Yellow Jackets', '<chs:0.8>Yellow Jackets<chs:>', $return);
		$return = str_replace('Nittany Lions', '<chs:0.8>Nittany Lions<chs:>', $return);
		$return = str_replace('Demon Deacons', '<chs:0.8>Demon Deacons<chs:>', $return);

		return $return;
	}


	
	public static function createTaggedStatsFile_10TPFB($data, $cardVariableId = null)
	{
		$return = "";

		//get stats as array of tabbed lines
		$tabularStatsArray = explode("\n", str_replace("\r\n", "\n", trim(DataParsers::csvStatsToTabbedStats($data))));
		
		//get type and header from first row
		switch ($tabularStatsArray[0])
		{
			case 'YR	TeamName	Sacks2	Tackles	Solo	Int	DefTD';
				$header = 'YR	TEAM	SACKS	TKL	SOLO	INT	TD';
				$type = '_DEF';
				break;
			case 'YR	TeamName	Pass/Att	Pass/Comp	Pass/Yds	Pass/TD	Pass/Int';
				$header = 'YR	TEAM	   ATT	  COMP	  YDS	  TD	INT';
				$type = '_QB';
				break;
			case 'YR	TeamName	Rush/Att	Rush/Yards	Rush_Avg	Rushlgt	Rush/TD';
				$header = 'YR	TEAM	ATT	YDS	AVG	LG	TD';
				$type = '_RB_KR';
				break;
			case 'YR	TeamName	Rec/Rec	Rec/Yds	RECAVG	reclgt	Rec/TD';
				$header = 'YR	TEAM	REC	YDS	AVG	LG	TD';
				$type = '_WR_TE';
				break;
			default:
				$header = '';
				$type = '';
				break;
		}

		foreach ($tabularStatsArray as $key => $line)
		{
			if ($key == 0)
			{
				$return .= $header . "\n";
			}
			else if ($key == (count($tabularStatsArray) - 1))
			{
				$return .= preg_replace("/\t\t/", "\t", $line, 1) . "\n";
			}
			else
			{
				$return .= $line . "\n";
			}
		}
		
		return $return;
	}

	
	public static function csvStatsToTabbedStats($data)
	{
	
		$csvLines = DataParsersSupport::parseCSV2Array($data);
	
		$ignoreKeys[] = 'rex#';
		$ignoreKeys[] = 'Rex#';
		$ignoreKeys[] = 'rexid';
		$ignoreKeys[] = 'rex_id';
		$ignoreKeys[] = 'player#';
		$ignoreKeys[] = 'player##';
		$ignoreKeys[] = 'playerid';
		$ignoreKeys[] = 'player_id';
		$ignoreKeys[] = 'playerdid';
		
		if (!$csvLines)
		{
			return '';
		}
		
		$tabbedLines = '';
		
		//do header
		foreach ($csvLines[0] as $key => $val)
		{
			if (in_array(strtolower($key), $ignoreKeys))
			{
				continue;
			}
			
			$tabbedLines .= $key . "\t";
		}
		
		//$tabbedLines = trim($tabbedLines, "\t") ."\n";
		$tabbedLines = substr($tabbedLines, 0, (strlen($tabbedLines) - 1)) ."\n";
		
		//do rows
		foreach ($csvLines as $csvLine)
		{
			foreach ($csvLine as $key => $val)
			{
				if (in_array(strtolower($key), $ignoreKeys))
				{
					continue;
				}
				
				$tabbedLines .= $val . "\t";
			}
			
			//$tabbedLines = trim($tabbedLines, "\t") ."\n";
			$tabbedLines = substr($tabbedLines, 0, (strlen($tabbedLines) - 1)) ."\n";
		}
		
		return $tabbedLines;
	}
	
	
	public function csvStatsToTabbedStatsWithLeadingTabs($data, $cardVariableId)
	{
		$tabbedStatsWithLeadingTabs = '';
		
		$tabbedStats = DataParsers::csvStatsToTabbedStats($data, $cardVariableId);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);
		
		$tabbedStatsLines = explode("\n", $tabbedStats);
		
		foreach ($tabbedStatsLines as $line)
		{
			$tabbedStatsWithLeadingTabs .= "\t" . $line . "\n";
		}
		
		return $tabbedStatsWithLeadingTabs;
	}
	
	public static function createTabbedStatsForTeamCards_11MTSB($data)
	{
		$lines = explode("\n", str_replace("\r\n", "\n", $data));
		
		$stats["AVG:"] = '';
		$stats["HRs:"] = '';
		$stats["RBI:"] = '';
		$stats["HITS:"] = '';
		$stats["WINS:"] = '';
		$stats["Ks:"] = '';
		$stats["ERA:"] = '';
		
		foreach ($lines as $line)
		{
			$line = strtoupper($line);
			
			if (substr($line, 0, 4) == "AVG:")
			{
				$stats["AVG:"] = $line;
			}
			else
			if (substr($line, 0, 3) == "HR:")
			{
				$stats["HRs:"] = str_replace("HR:", "HRs:", $line);
			}
			else
			if (substr($line, 0, 4) == "HRs:")
			{
				$stats["HRs:"] = $line;
			}
			else
			if (substr($line, 0, 4) == "RBI:")
			{
				$stats["RBI:"] = $line;
			}
			else
			if (substr($line, 0, 5) == "HITS:")
			{
				$stats["HITS:"] = $line;
			}
			else
			if (substr($line, 0, 5) == "WINS:")
			{
				$stats["WINS:"] = $line;
			}
			else
			if (substr($line, 0, 11) == "STRIKEOUTS:")
			{
				$stats["Ks:"] = str_replace("STRIKEOUTS:", "Ks:", $line);
			}
			else
			if (substr($line, 0, 3) == "Ks:")
			{
				$stats["Ks:"] = $line;
			}
			else
			if (substr($line, 0, 4) == "ERA:")
			{
				$stats["ERA:"] = $line;
			}
		}
		
		$return = $stats["HRs:"] . "\r"
				. $stats["RBI:"] . "\r"
				. $stats["AVG:"] . "\r"
				. $stats["WINS:"] . "\r"
				. $stats["Ks:"] . "\r"
				. $stats["ERA:"];
		
		
		return $return;		
	}


	public static function createTaggedStatsFile_11TBB1($data, $cardVariableId)
	{
		//for team cards, we don't want tagged text
		if (strtoupper(substr(trim($data), 0, 4)) == 'AVG:'
			|| strtoupper(substr(trim($data), 0, 3)) == 'HR:'
			|| strtoupper(substr(trim($data), 0, 4)) == 'HRS:'
			|| strtoupper(substr(trim($data), 0, 4)) == 'RBI:'
			|| strtoupper(substr(trim($data), 0, 5)) == 'WINS:'
			|| strtoupper(substr(trim($data), 0, 3)) == 'KS:'
			|| strtoupper(substr(trim($data), 0, 11)) == 'STRIKEOUTS:'
			|| strtoupper(substr(trim($data), 0, 4)) == 'ERA:'
			)
		{
			return DataParsers::createTabbedStatsForTeamCards_11MTSB($data);
		}	
	
		$horizontalScaling["\tNEW HAMPSHIRE"] = "\t<chs:0.8>NEW HAMPSHIRE<chs:>";
		$horizontalScaling["\tWEST MICHIGAN"] = "\t<chs:0.8>WEST MICHIGAN<chs:>";
		$horizontalScaling["\tSOUTHWEST MICHIGAN"] = "\t<chs:0.8>SOUTHWEST MICHIGAN<chs:>";
		$horizontalScaling["\tMAHONING VALLEY"] = "\t<chs:0.8>MAHONING VALLEY<chs:>";
		$horizontalScaling["\tRANCHO CUCAMONGA"] = "\t<chs:0.8>RANCHO CUCAMONGA<chs:>";
		$horizontalScaling["\tOKLAHOMA CITY"] = "\t<chs:0.8>OKLAHOMA CITY<chs:>";
		$horizontalScaling["\tDIAMONDBACKS"] = "\t<chs:0.8>DIAMONDBACKS<chs:>";
		$horizontalScaling["\tCOLORADO SPRINGS"] = "\t<chs:0.8>COLORADO SPRINGS<chs:>";
		$horizontalScaling["\tCORPUS CHRISTI"] = "\t<chs:0.8>CORPUS CHRISTI<chs:>";
		$horizontalScaling["\tBREVARD COUNTY"] = "\t<chs:0.8>BREVARD COUNTY<chs:>";
		$horizontalScaling["\tWINSTON-SALEM"] = "\t<chs:0.8>WINSTON-SALEM<chs:>";

		$subsetID = 0;
		$cardVariables = new CardVariables();
		
		$query = "SELECT subset_panels.subset_id 
					FROM subset_panels 
					INNER JOIN subset_variables ON subset_variables.subset_panel_id = subset_panels.id
					INNER JOIN card_variables ON card_variables.subset_variable_id = subset_variables.id
					WHERE card_variables.id = " . $cardVariableId;
		
		$rows = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (isset($rows[0]['subset_id']))
		{
			$subsetID = $rows[0]['subset_id'];
		}
		
		$firstPtr = '8';
		
		if ($subsetID == '373' || $subsetID == '987') //short print variations
		{
			if (DataParsers::countStatsLines_1($data) > 13)
			{
				$firstPtr = '10';
			}
			else
			{
				$firstPtr = '12';
			}
		}
		
		
		//"Char" tab stops
		$taggedBegin = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><C\=0 M\=100 Y\=100 K\=5:COLOR:CMYK:Process:0,1,1,0.05><Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dcs:stat\_LL in title=<Nextstyle:stat\_LL in title><cc:\_red text><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dps:STATS-Batter\:STATS-Batter-Headers=<Nextstyle:STATS-Batter\:STATS-Batter-Headers><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><ccase:All Caps><pli:1.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;84\,Right\,.\,0\,\;95\,Right\,.\,0\,\;106\,Right\,.\,0\,\;117\,Right\,.\,0\,\;130\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;166\,Right\,.\,0\,\;179\,Right\,.\,0\,\;193\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.500000><prao:-0.720000><prbc:Paper><prbs:0.350000><prbt:30.000000><prbo:-4.032000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter\:STATS-Batter-Rows=<Nextstyle:STATS-Batter\:STATS-Batter-Rows><ct:47 Light Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter\:STATS-Batter-Totals=<Nextstyle:STATS-Batter\:STATS-Batter-Totals><ct:67 Bold Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter 25\:STATS-Batter-Headers 25=<Nextstyle:STATS-Batter 25\:STATS-Batter-Headers 25><cc:Paper><ct:67 Bold Condensed><cs:4.250000><chs:1.100000><clig:0><cbs:-0.300000><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;84\,Right\,.\,0\,\;95\,Right\,.\,0\,\;106\,Right\,.\,0\,\;117\,Right\,.\,0\,\;130\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;166\,Right\,.\,0\,\;179\,Right\,.\,0\,\;193\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.000000><prao:-0.720000><prbc:Paper><prbs:0.350000><prbt:30.000000><prbo:-4.032000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter 25\:STATS-Batter-Rows 25=<Nextstyle:STATS-Batter 25\:STATS-Batter-Rows 25><ct:47 Light Condensed><cs:4.000000><clig:0><ctk:20><ccase:All Caps><cvs:0.950000><pli:1.000000><cl:2.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:3.350000><prat:10.000000><prao:-0.360000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter 25\:STATS-Batter-Totals 25=<Nextstyle:STATS-Batter 25\:STATS-Batter-Totals 25><ct:67 Bold Condensed><cs:4.000000><clig:0><ctk:20><ccase:All Caps><pli:1.000000><cl:4.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:10.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter-Rookie\:STATS-Batter-Rookie Headers=<Nextstyle:STATS-Batter-Rookie\:STATS-Batter-Rookie Headers><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><ccase:All Caps><pli:1.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;58\,Right\,.\,0\,\;71\,Right\,.\,0\,\;84\,Right\,.\,0\,\;95\,Right\,.\,0\,\;106\,Right\,.\,0\,\;117\,Right\,.\,0\,\;130\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;166\,Right\,.\,0\,\;179\,Right\,.\,0\,\;193\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.500000><prao:-0.720000><prbc:Paper><prbs:0.350000><prbt:30.000000><prbo:-4.032000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter-Rookie\:STATS-Batter-Rookie Rows=<Nextstyle:STATS-Batter-Rookie\:STATS-Batter-Rookie Rows><ct:47 Light Condensed><cs:4.750000><chs:0.900000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:5.000000><prat:10.000000><prao:-0.792000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Batter-Rookie\:STATS-Batter-Rookie Totals=<Nextstyle:STATS-Batter-Rookie\:STATS-Batter-Rookie Totals><ct:67 Bold Condensed><cs:4.750000><chs:0.900000><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;58\,Char\,u\,0\,\;71\,Char\,u\,0\,\;84\,Char\,u\,0\,\;95\,Char\,u\,0\,\;106\,Char\,u\,0\,\;117\,Char\,u\,0\,\;130\,Char\,u\,0\,\;141\,Char\,u\,0\,\;154\,Char\,u\,0\,\;166\,Char\,u\,0\,\;179\,Char\,u\,0\,\;193\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher-Headers=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Headers><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><ccase:All Caps><pli:1.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;56\,Right\,.\,0\,\;67\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;106\,Right\,.\,0\,\;118\,Right\,.\,0\,\;130\,Right\,.\,0\,\;143\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher-Rows=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Rows><ct:47 Light Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher-Totals=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Totals><ct:67 Bold Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher 25\:STATS-Pitcher-Headers 25=<Nextstyle:STATS-Pitcher 25\:STATS-Pitcher-Headers 25><cc:Paper><ct:67 Bold Condensed><cs:4.250000><chs:1.100000><clig:0><cbs:-0.300000><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;56\,Right\,.\,0\,\;67\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;106\,Right\,.\,0\,\;118\,Right\,.\,0\,\;130\,Right\,.\,0\,\;143\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.000000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher 25\:STATS-Pitcher-Rows 25=<Nextstyle:STATS-Pitcher 25\:STATS-Pitcher-Rows 25><ct:47 Light Condensed><cs:4.000000><clig:0><ctk:20><ccase:All Caps><cvs:0.950000><pli:1.000000><cl:2.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:3.350000><prat:10.000000><prao:-0.360000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher 25\:STATS-Pitcher-Totals 25=<Nextstyle:STATS-Pitcher 25\:STATS-Pitcher-Totals 25><ct:67 Bold Condensed><cs:4.000000><clig:0><ctk:20><ccase:All Caps><pli:1.000000><cl:4.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Headers=<Nextstyle:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Headers><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><ccase:All Caps><pli:1.000000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Right\,.\,0\,\;56\,Right\,.\,0\,\;67\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;106\,Right\,.\,0\,\;118\,Right\,.\,0\,\;130\,Right\,.\,0\,\;143\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=0 M\=100 Y\=100 K\=5><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Rows=<Nextstyle:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Rows><ct:47 Light Condensed><cs:4.750000><chs:0.900000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:5.000000><prat:10.000000><prao:-0.792000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Totals=<Nextstyle:STATS-Pitcher-Rookie\:STATS-Pitcher-Rookie Totals><ct:67 Bold Condensed><cs:4.750000><chs:0.900000><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:" . $firstPtr . "\,Left\,.\,0\,\;45\,Char\,u\,0\,\;56\,Char\,u\,0\,\;67\,Char\,u\,0\,\;80\,Char\,.\,0\,\;94\,Char\,u\,0\,\;106\,Char\,u\,0\,\;118\,Char\,u\,0\,\;130\,Char\,u\,0\,\;143\,Char\,u\,0\,\;154\,Char\,u\,0\,\;167\,Char\,u\,0\,\;177\,Char\,u\,0\,\;192\,Char\,u\,0\,\;204\,Char\,u\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "";

		
		$csTagDiamond = 4.0;

		$chsTagTotalsLabel = 0.75; //0.7 + (5.0 - $csTag);

		$return = $taggedBegin;
				
		//parse stats into tabbed line array
		$lines = DataParsersSupport::csvStatsToTabbedLineArray($data, $csTagDiamond);
		
		
		//hack to swap totals line in rookie stats
		if (count($lines) == 3)
		{
			if (strtoupper(substr($lines[1], 0, 6)) == 'TOTALS')
			{
				$tmp = $lines[1];
				$lines[1] = $lines[2];
				$lines[2] = str_replace("\t\t", "\t", $tmp);
				unset($tmp);
			}
		}
		
		if (!count($lines))
		{
			return "";
		}
		
		if (strtoupper($lines[0]) == "YR	CLUB	G	W	L	IP	H	R	ER	BB	SO	CG	SHO	SV	WHIP	ERA")
		{
			if (DataParsers::countStatsLines_1($data) > 18)
			{
				$headerLineBegin = '<pstyle:STATS-Pitcher 25\:STATS-Pitcher-Headers 25>';
				$statsLineBegin = '<pstyle:STATS-Pitcher 25\:STATS-Pitcher-Rows 25>';
				$totalsLineBegin = '<pstyle:STATS-Pitcher 25\:STATS-Pitcher-Totals 25>';
			}
			else
			{
				$headerLineBegin = '<pstyle:STATS-Pitcher\:STATS-Pitcher-Headers>';
				$statsLineBegin = '<pstyle:STATS-Pitcher\:STATS-Pitcher-Rows>';
				$totalsLineBegin = '<pstyle:STATS-Pitcher\:STATS-Pitcher-Totals>';
			}
		}
		else
		{
			if (DataParsers::countStatsLines_1($data) > 18)
			{
				$headerLineBegin = '<pstyle:STATS-Batter 25\:STATS-Batter-Headers 25>';
				$statsLineBegin = '<pstyle:STATS-Batter 25\:STATS-Batter-Rows 25>';
				$totalsLineBegin = '<pstyle:STATS-Batter 25\:STATS-Batter-Totals 25>';
			}
			else
			{
				$headerLineBegin = '<pstyle:STATS-Batter\:STATS-Batter-Headers>';
				$statsLineBegin = '<pstyle:STATS-Batter\:STATS-Batter-Rows>';
				$totalsLineBegin = '<pstyle:STATS-Batter\:STATS-Batter-Totals>';
			}
		}


		foreach ($lines as $key => $line)
		{
			//header row
			if ($key == 0)
			{
				$return .= $headerLineBegin . trim($line) . "\x0D\x0A";
				continue;
			}
			
			//totals row
			if ($key >= (count($lines) - 1))
			{
				//quick fix for long totals label
				if (substr($line, 0, 9) == 'MAJ. LEA.' && substr($line, 0, 16) != 'MAJ. LEA. TOTALS')
				{
					$line = str_replace("\t \t", "\t", $line);
//					$line = str_replace("MAJ. LEA.", "<cSize:4.500000>MAJ. LEA. TOTALS<cSize:>", $line);
					$line = str_replace("MAJ. LEA.", "<chs:" . number_format($chsTagTotalsLabel, 6) . ">MAJ. LEA. TOTALS<chs:>", $line);
				}
			
				if (substr($line, 0, 6) == 'TOTALS')
				{
					$line = str_replace("\t \t", "\t", $line);

					//single digit years
					if (substr($line, 10, 6) == 'YEARS)' || substr($line, 10, 5) == 'YEAR)')
					{
						$line = str_replace(substr($line, 0, 16), "<chs:0.8>" . substr($line, 0, 16) . "<chs:>", $line);
					}

					//double digit years
					if (substr($line, 11, 6) == 'YEARS)')
					{
						$line = str_replace(substr($line, 0, 16), "<chs:0.775>" . substr($line, 0, 16) . "<chs:>", $line);
					}
				}
			
				$return .= $totalsLineBegin . trim($line) . "";
				continue;
			}
			
			foreach ($horizontalScaling as $oldStr => $newStr)
			{
				if (stristr($line, $oldStr) !== false)
				{
					$line = str_ireplace($oldStr, $newStr, $line);
				}
			}
	
			//other rows
			$return .= $statsLineBegin . trim($line) . "\x0D\x0A";
		}
		
		//replace styles with a ts so as to have a unique style in case it is already in the doc somewhere
		$ts = microtime(1); //to make header style unique to accomodate colors
		//style groups
		$return = str_replace("STATS-Batter\\", "STATS-Batter" . $ts . "\\", $return);
		$return = str_replace("STATS-Batter 25\\", "STATS-Batter 25" . $ts . "\\", $return);
		$return = str_replace("STATS-Batter-Rookie\\", "STATS-Batter-Rookie" . $ts . "\\", $return);
		$return = str_replace("STATS-Pitcher\\", "STATS-Pitcher" . $ts . "\\", $return);
		$return = str_replace("STATS-Pitcher 25\\", "STATS-Pitcher 25" . $ts . "\\", $return);
		$return = str_replace("STATS-Pitcher-Rookie\\", "STATS-Pitcher-Rookie" . $ts . "\\", $return);
		//batter
		$return = str_replace("STATS-Batter-Headers", "STATS-Batter-Headers" . $ts, $return);
		$return = str_replace("STATS-Batter-Rows", "STATS-Batter-Rows" . $ts, $return);
		$return = str_replace("STATS-Batter-Totals", "STATS-Batter-Totals" . $ts, $return);
		//batter 25
		$return = str_replace("STATS-Batter-Headers 25", "STATS-Batter-Headers 25" . $ts, $return);
		$return = str_replace("STATS-Batter-Rows 25", "STATS-Batter-Rows 25" . $ts, $return);
		$return = str_replace("STATS-Batter-Totals 25", "STATS-Batter-Totals 25" . $ts, $return);
		//batter rookie
		$return = str_replace("STATS-Batter-Rookie Headers", "STATS-Batter-Rookie Headers" . $ts, $return);
		$return = str_replace("STATS-Batter-Rookie Rows", "STATS-Batter-Rookie Rows" . $ts, $return);
		$return = str_replace("STATS-Batter-Rookie Totals", "STATS-Batter-Rookie Totals" . $ts, $return);
		//pitcher
		$return = str_replace("STATS-Pitcher-Headers", "STATS-Pitcher-Headers" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Rows", "STATS-Pitcher-Rows" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Totals", "STATS-Pitcher-Totals" . $ts, $return);
		//pitcher 25
		$return = str_replace("STATS-Pitcher-Headers 25", "STATS-Pitcher-Headers 25" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Rows 25", "STATS-Pitcher-Rows 25" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Totals 25", "STATS-Pitcher-Totals 25" . $ts, $return);
		//pitcher rookie
		$return = str_replace("STATS-Pitcher-Rookie Headers", "STATS-Pitcher-Rookie Headers" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Rookie Rows", "STATS-Pitcher-Rookie Rows" . $ts, $return);
		$return = str_replace("STATS-Pitcher-Rookie Totals", "STATS-Pitcher-Rookie Totals" . $ts, $return);
		//footnote
		$return = str_replace("footnote", "footnote" . $ts, $return);

		return $return;
	}


	public function parseVitals_11TBB1($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "REX#,PlayerID,bd,CardID,FirstName,LastName,pos,HT',Wt,Bats,Throws,DR,AC,Born,HM,Title,isleader")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,PlayerID,bd,CardID,FirstName,LastName,pos,HT',Wt,Bats,Throws,DR,team,AC,Born,HM,Title,isleader")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,PlayerID,bd,CardID,FirstName,LastName,pos,TeamLong,HT',Wt,Bats,Throws,DR,Born,Title,PlayedWith")
		{
			$headerType = 2;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,Player_id,bd,CardID,first_name,last_name,pos,ht',weight,BBats,TThrows,DR,topps_team,AC,Born,HM,Title,isleader")
		{
			$headerType = 3;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,player_id,bd,card_id,first_name,last_name,pos,HT',weight,BBats,TThrows,DR,AC,Born,HM,Title,isleader"
			|| implode(',', $csvHeaders) == "rex_id,player_id,bd,card_id,first_name,last_name,pos,HT',weight,BBats,TThrows,DR,AC,Born,HM,Title,isleader,PlayedWith"
			|| implode(',', $csvHeaders) == "rex_id,player_id,card_id,first_name,last_name,pos,HT',weight,BBats,TThrows,DR,AC,Born,HM,Title,isleader"
			|| implode(',', $csvHeaders) == "rex_id,player_id,card_id,first_name,last_name,team,pos,HT',weight,BBats,TThrows,DR,AC,Born,HM,Title,isleader"
			|| implode(',', $csvHeaders) == "rex_id,player_id,bd,card_id,first_name,last_name,pos,HT',weight,BBats,TThrows,DR,Born,PlayedWith,Header")
		{
			$headerType = 4;
		}
		else
		if (implode(',', $csvHeaders) == "REX#,Player_id,bd,CardID,first_name,last_name,pos,topps_team,ht',weight,BBats,TThrows,DR,Born,Title,PlayedW")
		{
			$headerType = 5;
		}
		
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}
		
		$projectId = NULL;
		$project = DataParsersSupport::getProjectFromCardVariable($cardVariableId);
		if ($project)
		{
			$projectId = $project->id;
		}		
		
		$statCount = 0;
		$cardVariables = new CardVariables();
		
		$query = "SELECT variable_value 
					FROM card_variables 
					INNER JOIN subset_variables ON subset_variables.id = card_variables.subset_variable_id 
					WHERE subset_variables.name = 'Stats' 
					AND card_panel_id = (
						SELECT t2.card_panel_id 
						FROM card_variables t2 
						WHERE t2.id = " . $cardVariableId . ")";

		$statsValue = $cardVariables->getAdapter()->query($query)->fetchAll();

		if (isset($statsValue[0]))
		{
			$statCount = DataParsers::countStatsLines_1($statsValue[0]);
		}
		

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Ht: " . $csvData["HT'"] . " "
						. "Wt: "  . $csvData["Wt"] . " ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . " "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . " "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]);
				}
				
				if ($statCount > 18)
				{
					$return .= " " . $csvData["DR"] . "\n"
							. $csvData["AC"] . " "
							. "Born: " . $csvData["Born"] . " "
							. "Home: " . $csvData["HM"];
				}
				else
				{	
					$return .= "\n" 
							. $csvData["DR"] . " "
							. $csvData["AC"] . "\n"
							. "Born: " . $csvData["Born"] . " "
							. "Home: " . $csvData["HM"];
				}
				break;
			case 2:
				$return = "Ht: " . $csvData["HT'"] . " "
						. "Wt: "  . $csvData["Wt"] . " ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . " - "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . " - "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]);
				}
						
				$return .= "\n" 
						. $csvData["DR"] . "\n"
						. "Born: " . $csvData["Born"];
				break;
			case 3:
				$return = "Ht: " . $csvData["ht'"] . " "
						. "Wt: "  . $csvData["weight"] . " ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]) . " "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]) . " "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]);
				}
				
				if ($statCount > 18)
				{
					$return .= " " . $csvData["DR"] . "\n"
							. $csvData["AC"] . " "
							. "Born: " . $csvData["Born"] . " "
							. "Home: " . $csvData["HM"];
				}
				else
				{	
					$return .= "\n" 
							. $csvData["DR"] . " "
							. $csvData["AC"] . "\n"
							. "Born: " . $csvData["Born"] . " "
							. "Home: " . $csvData["HM"];
				}
				break;
			case 4:
				$return = "Ht: " . $csvData["HT'"] . " "
						. "Wt: "  . $csvData["weight"] . " ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]) . " "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]) . " "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]);
				}
				
				if ($statCount > 18)
				{
					$return .= " " . $csvData["DR"] . "\n";
					if (isset($csvData["AC"]))
					{
						$return .= $csvData["AC"] . " ";
					}
					$return .= "Born: " . $csvData["Born"];
					if (isset($csvData["HM"]))
					{
						$return .= " Home: " . $csvData["HM"];
					}
				}
				else
				{	
					$return .= "\n" . $csvData["DR"] . " ";
					if (isset($csvData["AC"]))
					{
						$return .= $csvData["AC"];
					}
					$return .= "\nBorn: " . $csvData["Born"];
					if (isset($csvData["HM"]))
					{
						$return .= " Home: " . $csvData["HM"];
					}
				}
				break;
			case 5:
				$return = "Ht: " . $csvData["ht'"] . " "
						. "Wt: "  . $csvData["weight"] . " ";
						
				if ($isPitcher)
				{
					$return .= "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]) . " - "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]);
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BBats"]) . " - "
							. "Throws: "  . DataParsersSupport::expandDominantHandAbbreviation($csvData["TThrows"]);
				}
						
				$return .= "\n" 
						. $csvData["DR"] . "\n"
						. "Born: " . $csvData["Born"];
				
				break;
			default:
				break;
		}
		
		//remove dashes for 11MTSB
		if ($projectId == 45)
		{
			$return = str_replace(" - ", " ", $return);
		}
		//return parsed (or unparsed) data
		return $return;
	}

		
	public function getStatsTitleFromVitals_11TBB1_OLD($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["Title"]))
		{
			$return = $csvData["Title"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function getStatsTitleFromVitals_11TBB1($data)
	{
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dps:Stats-Title DAN=<Nextstyle:Stats-Title DAN><cc:Paper><ct:67 Bold Condensed><cs:5.250000><clig:0><ctk:25><cbs:0.000000><ccase:All Caps><pli:1.000000><ph:0><cf:Univers><prac:Black><pras:7.000000><prao:-1.620000><pta:Center>>\x0D\x0A"
			. "";

		if (isset($csvData["Title"]))
		{
			$return .= "<pstyle:Stats-Title DAN><cf:Univers LT Std>" . $csvData["Title"] . "<cf:>";
		}
		else
		if (isset($csvData["Header"]))
		{
			$return .= "<pstyle:Stats-Title DAN><cf:Univers LT Std>" . $csvData["Header"] . "<cf:>";
		}
		
		if (isset($csvData["isleader"]))
		{
			$csvData["isleader"] = str_ireplace("INLEADER", "LEAGUE LEADER IN ITALICS, TIE(D)", $csvData["isleader"]);
			
			$return .= "<cf:Univers LT Std> <cf:><cbs:0.10000><cc:\_red text><ct:57 Condensed Oblique><cs:4.000000><csw:0.100000><ctk:50><ccase:Normal><csc:\_red text><cf:Univers LT Std>"
					. $csvData["isleader"] . "<cc:><ct:><cs:><csw:><ctk:><ccase:><csc:><cf:><cbs:>";
		}
		
		$subTitleDiamond = ' <ccase:Normal><cc:\_red text><ct:Medium><cs:4.0><clig:0><cl:3.000000><cf:ITC Zapf Dingbats Std><cotfcalt:0>u<ccase:><cc:><ct:><cs:><clig:><cl:><cf:><cotfcalt:>';
		
		$return = str_replace("(D)", $subTitleDiamond, $return);
		$return = str_replace("(d)", $subTitleDiamond, $return);
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function getStatsIsLeaderFromVitals_11TBB1($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["isleader"]))
		{
			if (strtoupper($csvData["isleader"]) == "INLEADER")
			{
				$csvData["isleader"] = "LEAGUE LEADER IN ITALICS, TIE (D)";
			}
			//return the value as upper case, except for if there is a "(D)"
			//if there is a "(D)", replace that section with a lower case "u", but leave all esel upper case
			$return = str_replace("(D)", "u", strtoupper($csvData["isleader"]));
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}

	public function getStatsPlayedWithFromVitals_11TBB1($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["PlayedWith"]))
		{
			$return = $csvData["PlayedWith"];
		}
		else
		if (isset($csvData["PlayedW"]))
		{
			$return = $csvData["PlayedW"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
	
	
	public function parseCareerComparison_11TBB1($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (strlen(trim($csvData["P1_HR"])) && strlen(trim($csvData["P2_Win"])))
		{
			$return = "\tHR\t" . $csvData["P1_HR"] . "\tW\t" . $csvData["P2_Win"] . "\n"
					. "\tRBI\t" . $csvData["P1_RBI"] . "\tSO\t" . $csvData["P2_K"] . "\n"
					. "\tAVG\t" . $csvData["P1_AVG"] . "\tERA\t" . $csvData["P2_ERA"] . "\n";
		}
		else if (strlen(trim($csvData["P1_Win"])) && strlen(trim($csvData["P2_HR"])))
		{
			$return = "\tW\t" . $csvData["P1_Win"] . "\tHR\t" . $csvData["P2_HR"] . "\n"
					. "\tSO\t" . $csvData["P1_K"] . "\tRBI\t" . $csvData["P2_RBI"] . "\n"
					. "\tERA\t" . $csvData["P1_ERA"] . "\tAVG\t" . $csvData["P2_AVG"] . "\n";
		}
		else if (strlen(trim($csvData["P1HR"])))
		{
			$return = "\t" . $csvData["P1HR"] . "\tHR\t" . $csvData["P2HR"] . "\n"
					. "\t" . $csvData["P1RBI"] . "\tRBI\t" . $csvData["P2RBI"] . "\n"
					. "\t" . $csvData["P1AVG"] . "\tAVG\t" . $csvData["P2AVG"] . "\n";
		}
		else if (strlen(trim($csvData["P1W"])))
		{
			$return = "\t" . $csvData["P1W"] . "\tW\t" . $csvData["P2W"] . "\n"
					. "\t" . $csvData["P1SO"] . "\tSO\t" . $csvData["P2SO"] . "\n"
					. "\t" . $csvData["P1ERA"] . "\tERA\t" . $csvData["P2ERA"] . "\n";
		}
		else if (strlen(trim($csvData["P1_HR"])))
		{
			$return = "\t" . $csvData["P1_HR"] . "\tHR\t" . $csvData["P2_HR"] . "\n"
					. "\t" . $csvData["P1_RBI"] . "\tRBI\t" . $csvData["P2_RBI"] . "\n"
					. "\t" . $csvData["P1_AVG"] . "\tAVG\t" . $csvData["P2_AVG"] . "\n";
		}
		else if (strlen(trim($csvData["P1_Win"])))
		{
			$return = "\t" . $csvData["P1_Win"] . "\tW\t" . $csvData["P2_Win"] . "\n"
					. "\t" . $csvData["P1_K"] . "\tSO\t" . $csvData["P2_K"] . "\n"
					. "\t" . $csvData["P1_ERA"] . "\tERA\t" . $csvData["P2_ERA"] . "\n";
		}
		else
		{
			$return = $data;
		}
		
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_10TTFB($data, $cardVariableId)
	{
		//todo: quick fix for a couple cards
		if ($cardVariableId == 143766 || $cardVariableId == 143795)
		{
			return $data;
		}
	
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		
		$return = "Height: " . $csvData["HT'"] . "  "
				. "Weight: " . $csvData["WT"] . "  "
				. "College: " . $csvData["Coll"];
				
		if (isset($csvData["Drafted"]))
		{
			$return .= "\nDrafted: " . $csvData["Drafted"];
		}
		
		
		//return parsed (or unparsed) data
		return $return;
	}



	public function parseVitals_10TSFB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		
		$return = "Height: " . $csvData["HT'"] . "  "
				. "Weight: " . $csvData["WT"];
				
		if (isset($csvData["Coll"]))
		{
			$return .= "\nCollege: " . $csvData["Coll"];
		}
		
		if (isset($csvData["Drafted"]))
		{
			$return .= "\nDrafted: " . $csvData["Drafted"];
		}
		
		
		//return parsed (or unparsed) data
		return $return;
	}



	public function parseVitals_11THBB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		$headerType = 0;

		if (implode(',', $csvHeaders) == "rexid,player_id,CardID,first_name,last_name,TeamTopps,pos,HT:,weight,B,T,Born,Hometown,Headers")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,player_id,card_id,fn,ln,TeamTopps,Position,Height-WColon,weight,B,T,Born,Hometown,Header")
		{
			$headerType = 2;
		}
		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "HT: " . $csvData["HT:"] . "\t"
						. "WT: " . $csvData["weight"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["B"] . "\n"
						. "THROWS: " . $csvData["T"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . $csvData["Born"] . "\n"
						. "HOME: " . $csvData["Hometown"];
				break;
			case 2:
				$return = "HT: " . $csvData["Height-WColon"] . "\t"
						. "WT: " . $csvData["weight"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["B"] . "\n"
						. "THROWS: " . $csvData["T"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . $csvData["Born"] . "\n"
						. "HOME: " . $csvData["Hometown"];
				break;
			default:
				$return = "HT: " . $csvData["HT:"] . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["Bats"] . "\n"
						. "THROWS: " . $csvData["Throws"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . $csvData["Born"] . "\n"
						. "HOME: " . $csvData["Home-St"];
				break;
		}
				
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_11THBB_changeFormatting($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		$headerType = 0;

		if (implode(',', $csvHeaders) == "rexid,player_id,CardID,first_name,last_name,TeamTopps,pos,HT:,weight,B,T,Born,Hometown,Headers")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,card_id,bd,player_id,first_name,last_name,TeamTopps,pos,HT:,weight,B,T,Born,Hometown,Header")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,player_id,card_id,fn,ln,TeamTopps,Position,Height-WColon,weight,B,T,Born,Hometown,Header")
		{
			$headerType = 2;
		}
		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "HT: " . DataParsersSupport::formatVitalsHeight_11THBB($csvData["HT:"]) . "\t"
						. "WT: " . $csvData["weight"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["B"] . "\n"
						. "THROWS: " . $csvData["T"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . DataParsersSupport::formatVitalsBorn_11THBB($csvData["Born"]) . "\n"
						. "HOME: " . $csvData["Hometown"];
				break;
			case 2:
				$return = "HT: " . DataParsersSupport::formatVitalsHeight_11THBB($csvData["Height-WColon"]) . "\t"
						. "WT: " . $csvData["weight"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["B"] . "\n"
						. "THROWS: " . $csvData["T"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . DataParsersSupport::formatVitalsBorn_11THBB($csvData["Born"]) . "\n"
						. "HOME: " . $csvData["Hometown"];
				break;
			default:
				$return = "HT: " . DataParsersSupport::formatVitalsHeight_11THBB($csvData["HT:"]) . "\t"
						. "WT: " . $csvData["Wt"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BATS: " . $csvData["Bats"] . "\n"
						. "THROWS: " . $csvData["Throws"] . "\t"
						. "\t" //extra tab needed for tab stops
						. "BORN: " . DataParsersSupport::formatVitalsBorn_11THBB($csvData["Born"]) . "\n"
						. "HOME: " . $csvData["Home-St"];
				break;
		}
				
		//return parsed (or unparsed) data
		return $return;
	}

	
	public function parseVitals_11BWBB($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//check to see if subject is pitcher
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}
		
		$subsetId = NULL;
		$subset = DataParsersSupport::getSubsetFromCardVariable($cardVariableId);
		if ($subset)
		{
			$subsetId = $subset->id;
		}		

		//set header type
		if (implode(',', $csvHeaders) == "REX_id,player_id,Card_id,first_name,last_name,topps_team,pos,HT',weight,BT,TH,Born,DRL,Header,PlayedW")
		{
			$headerType = 1;
		}
		
		if (implode(',', $csvHeaders) == "rex_id,player_id,card_id,first_name,last_name,team,pos,HT',weight,BT,TH,Born,DRL,Header,PlayedWith")
		{
			$headerType = 1;
		}

		if ($subsetId == 476)
		{
			$headerType = 2;
		}

		if ($subsetId == 537)
		{
			$headerType = 3;
		}

		if ($subsetId == 473)
		{
			$headerType = 4;
		}

		

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Ht: " . $csvData["HT'"] . " • "
						. "Wt: " . $csvData["weight"] . " • ";
				
				//put "throws" first if pitcher
				if ($isPitcher)
				{
					$return .= "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["TH"]) . " • "
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BT"]) . " • ";
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BT"]) . " • "
							. "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["TH"]) . " • ";
				}
				
				$return .= "Born: " . $csvData["Born"] . " • "
						. $csvData["DRL"];
				break;
			case 2:
				$return = "Height: " . $csvData["HT'"] . "\t"
						. "Weight: " . $csvData["weight"] . "\t";
				
				//put "throws" first if pitcher
				if ($isPitcher)
				{
					$return .= "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["TH"]) . "\t"
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BT"]) . "\n";
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["BT"]) . "\t"
							. "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["TH"]) . "\n";
				}
				
				$return .= "Born: " . $csvData["Born"];
				break;
			case 3:
				$return = "2010\nHRs: " . $csvData["2010HR"] . "\t"
						. "CAREER HRs: " . $csvData["CareerHR"];
				break;
			case 4:
				$return = "Acquired: " . $csvData["Acquired"];
				break;
			default:
				$return = "Ht: " . $csvData["Height"] . "\n"
						. "Wt: " . $csvData["Weight"] . "\n";
				
				//put "throws" first if pitcher
				if ($isPitcher)
				{
					$return .= "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . "\n"
							. "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . "\n";
				}
				else
				{
					$return .= "Bats: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Bats"]) . "\n"
							. "Throws: " . DataParsersSupport::expandDominantHandAbbreviation($csvData["Throws"]) . "\n";
				}
				
				$return .= "Born: " . $csvData["Born"] . "\n"
						. $csvData["DR"];
				break;
		}

				
		//return parsed (or unparsed) data
		return $return;
	}

	
	public static function csvStatsToTabbedStats_11THBB_1($data)
	{
	
		$csvLines = DataParsersSupport::parseCSV2Array($data);
	
		$ignoreKeys[] = 'rex#';
		$ignoreKeys[] = 'rexid';
		$ignoreKeys[] = 'player#';
		$ignoreKeys[] = 'player##';
		$ignoreKeys[] = 'playerid';
		$ignoreKeys[] = 'playerdid';
		
		if (!$csvLines)
		{
			return '';
		}
		
		$tabbedLines = '';
		
		//remove R and ER from pitcher stats
		if (count($csvLines[0]) == 13)
		{
			$ignoreKeys[] = 'r';
			$ignoreKeys[] = 'er';
		}
		
		//do header
		foreach ($csvLines[0] as $key => $val)
		{
			if (in_array(strtolower($key), $ignoreKeys))
			{
				continue;
			}
			
			$tabbedLines .= $key . "\t";
		}
		
		//$tabbedLines = trim($tabbedLines, "\t") ."\n";
		$tabbedLines = substr($tabbedLines, 0, (strlen($tabbedLines) - 1)) ."\n";
		
		//do rows
		foreach ($csvLines as $csvLine)
		{
			foreach ($csvLine as $key => $val)
			{
				if (in_array(strtolower($key), $ignoreKeys))
				{
					continue;
				}
				
				$tabbedLines .= $val . "\t";
			}
			
			//$tabbedLines = trim($tabbedLines, "\t") ."\n";
			$tabbedLines = substr($tabbedLines, 0, (strlen($tabbedLines) - 1)) ."\n";
		}
		
		//replace column headers with headers from edr
		//batter
		$tabbedLines = str_replace("G\tAB\tR\tH\t2B\t3B\tHR\tRBI\tAVG", "Games\tAt Bat\tRuns\tHits\t2B\t3B\tHR\tRBI\tAvg.", $tabbedLines);
		$tabbedLines = str_replace("G\tIP\tW\tL\tPCT\tH\tSO\tBB\tERA", "Games\tIP\tWon\tLost\tPct\tHits\tSO\tBB\tERA", $tabbedLines);
		
		return $tabbedLines;
	}
	
	
	public function parseVitals_11UAFB($data)
	{
		//split on tabs
		$splitData = explode("\t", $data);

		$vitals = "Height: " . str_replace("-", "'", str_replace(",", "\"", $splitData[4])) . "  "
				. "Weight: " . $splitData[5] . "\n"
				. "High School: " . str_replace(" (", ", ", str_replace(")", "", $splitData[6])) . "\n"
				. "College: " . $splitData[7];
				
		return $vitals;		
		
	}
	
	public function parseStats_11THBB_NoHeaders($data, $cardVariableId)
	{
		//get tabbed data
		$data = DataParsers::csvStatsToTabbedStats($data, $cardVariableId);
		$data = str_replace("\r\n", "\n", $data);
	
		//split data into lines array
		$dataLines = explode("\n", $data);
		
		//remove header line
		unset($dataLines[0]);
		
		//put remaining lines back together
		return implode("\n", $dataLines);
	}
	

	public function parseStats_11THBB_SwapLines($data, $cardVariableId)
	{
		//get tabbed data
		$data = DataParsers::csvStatsToTabbedStatsWithLeadingTabs($data, $cardVariableId);
		$data = str_replace("\r\n", "\n", $data);
	
		//split data into lines array
		$dataLines = explode("\n", $data);
		
		//swap lines if necessary
		if (strtoupper(substr($dataLines[1], 0, 5)) == "\tLIFE")
		{
			$tmp = $dataLines[1];
			$dataLines[1] = $dataLines[2];
			$dataLines[2] = $tmp;
			unset($tmp);
		}
		
		$tabbedLines = implode("\n", $dataLines);
		
		$tabbedLines = str_replace("\tYear\tG\t", "\t\tG\t", $tabbedLines);
		$tabbedLines = str_replace("G\tAB\tR\tH\t2B\t3B\tHR\tRBI\tAVG", "Games\tAt Bat\tRuns\tHits\t2B\t3B\tHR\tRBI\tAvg.", $tabbedLines);
		$tabbedLines = str_replace("G\tIP\tW\tL\tPCT\tH\tSO\tBB\tERA", "Games\tIP\tWon\tLost\tPct\tHits\tSO\tBB\tERA", $tabbedLines);
		$tabbedLines = str_replace("G\tIP\tW\tL\tPCT\tH\tR\tER\tSO\tBB\tERA", "Games\tIP\tWon\tLost\tPct\tHits\tRuns\tER\tSO\tBB\tERA", $tabbedLines);
		$tabbedLines = str_replace("Games\tIP\tWon\tLost\tPct\tHits\tRuns\tER\tSO\tBB\tAvg.", "Games\tIP\tWon\tLost\tPct\tHits\tRuns\tER\tSO\tBB\tERA", $tabbedLines);

		
		//put remaining lines back together
		return $tabbedLines;
	}

		
	public function getStatsTitleFromVitals_11THBB($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["Header"]))
		{
			$return = $csvData["Header"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}




	public function parseStatsHeader_11TTRI_PastimePatches($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "rex_id,player_id,BestHR,BestRBI,BestSLG,BestAVG,CareerHR,CareerRBI,CareerSLG,CareerAVG")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,player_id,BestW,BestSO,BestWhip,BestERA,CareerW,CareerSO,CareerWhip,CareerERA")
		{
			$headerType = 2;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "\tHR\tRBI\tSLG\tAVG";
				break;
			case 2:
				$return = "\tW\tSO\tWhip\tERA";
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}

	public function parseStatsValues_11TTRI_PastimePatches($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "rex_id,player_id,BestHR,BestRBI,BestSLG,BestAVG,CareerHR,CareerRBI,CareerSLG,CareerAVG")
		{
			$headerType = 1;
		}
		else
		if (implode(',', $csvHeaders) == "rex_id,player_id,BestW,BestSO,BestWhip,BestERA,CareerW,CareerSO,CareerWhip,CareerERA")
		{
			$headerType = 2;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "Career Best\t" . $csvData["BestHR"] . "\t" . $csvData["BestRBI"] . "\t" . $csvData["BestSLG"] . "\t" . $csvData["BestAVG"] . "\n"
						. "Career\t" . $csvData["CareerHR"] . "\t" . $csvData["CareerRBI"] . "\t" . $csvData["CareerSLG"] . "\t" . $csvData["CareerAVG"];
				break;
			case 2:
				$return = "Career Best\t" . $csvData["BestW"] . "\t" . $csvData["BestSO"] . "\t" . $csvData["BestWhip"] . "\t" . $csvData["BestERA"] . "\n"
						. "Career\t" . $csvData["CareerW"] . "\t" . $csvData["CareerSO"] . "\t" . $csvData["CareerWhip"] . "\t" . $csvData["CareerERA"];
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}

	public function parseVitals_11WRBB($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "rex_id,player_id,card_id,first_name,last_name,FullName,pos,position-long,team,HT',weight,Eye,Hair,BT,TH,Hometown,birth_date,placeofbirth,Header")
		{
			$headerType = 1;
		}

		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = $csvData["position-long"] . ": " . $csvData["team"] . "\tHome: " . $csvData["Hometown"] . "\n"
						//. "Born: " . $csvData["birth_date"] . ", " . $csvData["placeofbirth"] . "\tEyes: " . $csvData["Eye"] . "\tHair: " . $csvData["Hair"] . "\n"
						. "Born: " . $csvData["birth_date"] . ", " . $csvData["placeofbirth"] . "\n"
						. "Ht.: " . $csvData["HT'"] . "\tWt.: " . $csvData["weight"];
				if ($isPitcher)
				{
					$return .= "\tThrows: " . $csvData["TH"] . "\tBats: " . $csvData["BT"];
				}
				else
				{
					$return .= "\tBats: " . $csvData["BT"] . "\tThrows: " . $csvData["TH"];
				}
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function csvStatsToTabbedStats_11WRBB($data, $cardVariableId)
	{
		//get tabbed data
		$data = DataParsers::csvStatsToTabbedStatsWithLeadingTabs($data, $cardVariableId);
		$data = str_replace("\r\n", "\n", $data);
	
		//split data into lines array
		$dataLines = explode("\n", $data);
		
		//remove header (static in composition template)
		unset($dataLines[0]);

		//swap lines if necessary
		if (strtoupper(substr($dataLines[1], 0, 9)) == "\tLIFETIME")
		{
			$tmp = $dataLines[1];
			$dataLines[1] = $dataLines[2];
			$dataLines[2] = $tmp;
			unset($tmp);
		}
		
		$tabbedLines = implode("\n", $dataLines);
		
		//remove first columns (static in composition template)
		$tabbedLines = str_ireplace("\tLIFETIME", "", $tabbedLines);
		$tabbedLines = str_ireplace("\tPAST YEAR", "", $tabbedLines);

		
		//put remaining lines back together
		return $tabbedLines;
	}
	
	public function getStatsTitleFromVitals_Header($data)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		if (isset($csvData["Header"]))
		{
			$return = $csvData["Header"];
		}
		else
		{
			$return = '';
		}
		
		//return parsed (or unparsed) data
		return $return;
	}
	
	
	public function parseVitals_11TUTS($data)
	{
		$data = str_replace("\r\n", "\n", $data);
		$data = str_replace("\n\n", "\n", $data);
		$lines = explode("\n", $data);
		
		$return = '';
		
		//height
		if (isset($lines[0]))
		{
			$lines[0] = str_ireplace("Ht:", "", $lines[0]);
			$lines[0] = str_replace("HT – ", "", $lines[0]);
			$lines[0] = trim($lines[0]);
			$lines[0] = str_replace("-", "'", $lines[0]);
			$lines[0] = str_replace('"', "", $lines[0]);
		
			$return .= "HT: " . $lines[0] . '"  ';
		}

		//weight
		if (isset($lines[1]))
		{
			$lines[1] = str_ireplace("Wt:", "", $lines[1]);
			$lines[1] = str_replace("WT – ", "", $lines[1]);
			$lines[1] = trim($lines[1]);
			$lines[1] = str_replace("-", "'", $lines[1]);
			$lines[1] = str_replace('"', "", $lines[1]);
		
			$return .= "WT: " . $lines[1] . " lbs.\n";
		}
		
		//hometown
		if (isset($lines[2]))
		{
			$lines[2] = str_ireplace("Hometown:", "", $lines[2]);
			$lines[2] = str_replace("Hometown – ", "", $lines[2]);
			$lines[2] = str_replace("Hometown - ", "", $lines[2]);
			$lines[2] = trim($lines[2]);
			$lines[2] = str_replace("-", "'", $lines[2]);
			$lines[2] = str_replace('"', "", $lines[2]);
			
			//special case 1032
			$lines[2] = str_ireplace("Minneapolis'St. Paul", "Minneapolis-St. Paul", $lines[2]);
		
			$return .= "Hometown: " . $lines[2] . "\n";
		}

		//birthdate
		if (isset($lines[3]))
		{
			$lines[3] = str_ireplace("Birthdate:", "", $lines[3]);
			$lines[3] = str_replace("DOB – ", "", $lines[3]);
			$lines[3] = trim($lines[3]);
			$lines[3] = str_replace("-", "'", $lines[3]);
			$lines[3] = str_replace('"', "", $lines[3]);
		
			$return .= "Birthdate: " . date("F j, Y", strtotime($lines[3]));
		}
		
		return $return;

	}
	
	

	public function parseVitals_11BPBB($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$headerType = 0; //used to determine which parse method to use
						 //different but similar headers can have the same type
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//set header type
		if (implode(',', $csvHeaders) == "rex_id,player_id,card_id,first_name,last_name,team,pos,HT',weight,BT,TH,Born,DRL,BA_ranking")
		{
			$headerType = 1;
		}

		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}

		//parse assoc array based on header type
		switch ($headerType)
		{
			case 1:
				$return = "HT: " . $csvData["HT'"] . "\tWT: " . $csvData["weight"];
				
				if ($isPitcher)
				{
					$return .= "\tTHROWS: " . $csvData["TH"] . "\tBATS: " . $csvData["BT"];
				}
				else
				{
					$return .= "\tBATS: " . $csvData["BT"] . "\tTHROWS: " . $csvData["TH"];
				}
				
				$return .= "\nBorn: " . $csvData["Born"] . " - " . $csvData["DRL"];
				
				break;
			default:
				break;
		}
		
		//return parsed (or unparsed) data
		return $return;
	}


	public function parseVitals_11BPBB_HeightWeight($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//get height val
		$valHeight = '';
		
		if (isset($csvData["HT'"]))
		{
			$valHeight = $csvData["HT'"];
		}
		if (isset($csvData["Height"]))
		{
			$valHeight = $csvData["Height"];
		}
		//get weight val
		$valWeight = '';
		
		if (isset($csvData["weight"]))
		{
			$valWeight = $csvData["weight"];
		}
		
		if (isset($csvData["Weight"]))
		{
			$valWeight = $csvData["Weight"];
		}

		//return concatenated string
		return 'Ht: ' . $valHeight . ' - Wt: ' . $valWeight;
	}


	public function parseVitals_11BPBB_BatsThrows($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//is this a pitcher
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}
		
		//get bats val
		$valBats = '';
		
		if (isset($csvData["BT"]))
		{
			$valBats = $csvData["BT"];
		}
		
		if (isset($csvData["Bat"]))
		{
			$valBats = $csvData["Bat"];
		}
		//get throws val
		$valThrows = '';
		
		if (isset($csvData["TH"]))
		{
			$valThrows = $csvData["TH"];
		}
		if (isset($csvData["Thr"]))
		{
			$valThrows = $csvData["Thr"];
		}
		//build string
		if ($isPitcher)
		{
			$return = 'Throws: ' . $valThrows . ' - Bats: ' . $valBats;
		}
		else
		{
			$return = 'Bats: ' . $valBats . ' - Throws: ' . $valThrows;
		}
		
		//return concatenated string
		return $return;
	}

	public function parseVitals_11AGBB_BornHome($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//get height val
		$valBorn = '';
		
		if (isset($csvData["BORN"]))
		{
			$valBorn = $csvData["BORN"];
		}
		
		//get weight val
		$valHome = '';
		
		if (isset($csvData["HOME"]))
		{
			$valHome = $csvData["HOME"];
		}
		
		

		//return concatenated string
		return $valBorn . ' - ' . $valHome;
	}

	public function parseVitals_11BPBB_DraftedAcquired($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//get drafted val
		$valDrafted = '';
		
		if (isset($csvData["DRL"]))
		{
			$valDrafted = $csvData["DRL"];
		}
		
		//get acquired val
		$valAcquired = '';
		
		if (isset($csvData["Acquired"]))
		{
			$valAcquired = 'Acquired: ' . $csvData["Acquired"];
		}
		
		//return concatenated string
		return $valDrafted . "\n" . $valAcquired;
	}


	public function parseVitals_11BPBB_Debut($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//get debut val
		$valDebut = '';
		
		if (isset($csvData["DEB"]))
		{
			$valDebut = $csvData["DEB"];
		}
		else if (isset($csvData["MLBdebut"]))
		{
			$valDebut = $csvData["MLBdebut"];
		}
		
		//return concatenated string
		return $valDebut;
	}


	public function parseVitals_11BPBB_Ranking($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		//get ranking val
		$valRanking = '';
		
		if (isset($csvData["BA_ranking"]))
		{
			$valRanking = $csvData["BA_ranking"];
		}
		
		//return concatenated string
		return $valRanking;
	}

	public function csvStatsToTabbedStats_11BPBB($data, $cardVariableId)
	{
		//get tabbed data
		$data = DataParsers::csvStatsToTabbedStats($data, $cardVariableId);
		$data = str_replace("\r\n", "\n", $data);
	
		//split data into lines array
		$dataLines = explode("\n", $data);
		
		//remove header (static in composition template)
		unset($dataLines[0]);

		//split into lines so that output is in correct order
		$orderedLines = array('CB' => '', 'YR' => '', 'TT' => '');
		
		foreach ($dataLines as $dataLine)
		{
			if (strlen(trim($dataLine)))
			{
				if (strtoupper(substr($dataLine, 0, 11)) == "CAREER BEST")
				{
					$orderedLines['CB'] = $dataLine;
				}
				else if (strtoupper(substr($dataLine, 0, 6)) == "TOTALS")
				{
					$orderedLines['TT'] = $dataLine;
				}
				else
				{
					$orderedLines['YR'] = $dataLine;
				}
			}
		}
		
		
		$tabbedLines = $orderedLines['CB'] . "\n" . $orderedLines['YR'] . "\n" . $orderedLines['TT'];
		
		//put remaining lines back together
		return $tabbedLines;
	}
	

	public function parseVitals_11RRFB($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return = "Height: " . $csvData["Height"] . " Weight: " . $csvData["Weight"] . " College: " . $csvData["COLLEGE"];
		
		if (isset($csvData["Drafted"]) && strlen(trim($csvData["Drafted"])))
		{
			$return .= "\n";

			if (stristr($csvData["Drafted"], "Drafted") === false)
			{
				$return .= "Drafted: ";
			}
			
			$return .= $csvData["Drafted"];
		}
		
		return $return;
	}
	
	public function parseVitals_11RRFB_shortHeightWeight($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return = "Ht: " . $csvData["Height"] . " Wt: " . $csvData["Weight"] . " College: " . $csvData["COLLEGE"];
		
		if (isset($csvData["Drafted"]) && strlen(trim($csvData["Drafted"])))
		{
			$return .= "\n" . $csvData["Drafted"];
		}
		
		return $return;
	}

	public function parseVitals_11RRFB_Drafted($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		
		
		//get Drafted val
		$valDrafted = '';
		
		if (isset($csvData["Drafted"]) && strlen(trim($csvData["Drafted"])))
		{
			$valDrafted = 'Drafted: ' . $csvData["Drafted"];
		}
		
		//return concatenated string
		return $valDrafted;
	}
	
	public function parseVitals_11RRFB_drafted_Relic($data, $cardVariableId)
	{
		//default to return unparsed data to aid in troublshooting
		$return = $data;
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		
		
		//get Drafted val
		$valDrafted = '';
		
		if (isset($csvData["Drafted"]) && strlen(trim($csvData["Drafted"])))
		{
			$split_drafted = explode(",", $csvData["Drafted"]);
			$drafted_string = "Round ".substr($split_drafted[1], -1)."\n".trim($split_drafted[2]);
			//$valDrafted = 'Drafted: ' . $csvData["Drafted"];
		}
		
		//return concatenated string
		return $drafted_string;
	}

	public function parseVitals_11AGBB_TextStats($data, $cardVariableId)
	{
		$return = '';
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		
		
		if($isPitcher)
		{
			//RunsAllowed,Strikeouts,Walks,WHIP,EarnedRunAverage
			$return .= "Games Played\t".$csvData["GamesPlayed"]."\n";
			$return .= "Wins\t".$csvData["Wins"]."\n";
			$return .= "Losses\t".$csvData["Losses"]."\n";
			$return .= "CG-or-Sv\t".$csvData["CG-or-Sv"]."\n";
			$return .= "Sho-or-OppAvg\t".$csvData["Sho-or-OppAvg"]."\n";
			$return .= "Innings Pitched\t".$csvData["InningsPitched"]."\n";
			$return .= "Hits Allowed\t".$csvData["HitsAllowed"]."\n";
			$return .= "Runs Allowed\t".$csvData["RunsAllowed"]."\n";
			$return .= "Strikeouts\t".$csvData["Strikeouts"]."\n";
			$return .= "Walks\t".$csvData["Walks"]."\n";
			$return .= "WHIP\t".$csvData["WHIP"]."\n";
			$return .= "Earned Run Average\t".$csvData["EarnedRunAverage"]."\n";
		}
		else
		{
			$return .= "Games Played\t".$csvData["GamesPlayed"]."\n";
			$return .= "Runs Batted In\t".$csvData["RunsBattedIn"]."\n";
			$return .= "Runs\t".$csvData["Runs"]."\n";
			$return .= "Stolen Bases\t".$csvData["StolenBases"]."\n";
			$return .= "Hits\t".$csvData["Hits"]."\n";
			$return .= "Walks\t".$csvData["Walks"]."\n";
			$return .= "Doubles\t".$csvData["Doubles"]."\n";
			$return .= "Strikeouts\t".$csvData["Strikeouts"]."\n";
			$return .= "Triples\t".$csvData["Triples"]."\n";
			$return .= "Slugging Percentage\t".$csvData["SluggingPercentage"]."\n";
			$return .= "Home Runs\t".$csvData["HomeRuns"]."\n";
			$return .= "Batting Average\t".$csvData["BattingAverage"]."\n";
		}
		
		//return concatenated string
		return $return;
	}

	
	public function parseVitals_11AGBB_TextVitals_HeightWeight($data, $cardVariableId)
	{
		$return = '';
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return .= $csvData["Height"] . "\n" . $csvData["Weight"] . "\n";

		//return concatenated string
		return $return;
	}


	
	public function parseVitals_11AGBB_TextVitals_BatsThrows($data, $cardVariableId)
	{
		$return = '';
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}
		
		if($isPitcher)
		{
			$return .=  $csvData["Thr"]. "\n" . $csvData["Bat"] . "\n";
		}
		else
		{
			$return .= $csvData["Bat"] . "\n" . $csvData["Thr"] . "\n";
		}

		//return concatenated string
		return $return;
	}


	public function parseVitals_11AGBB_TextVitals_Acquired($data, $cardVariableId)
	{
		$return = '';
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return .= $csvData["Acquired"] . "\n";

		//return concatenated string
		return $return;
	}

	
	public function parseVitals_11AGBB_TextVitals_BornHome($data, $cardVariableId)
	{
		$return = '';
		
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//temp file to write/read csv data for fgetcsv
		$fname = uniqid();

		//write csv data to temp file
		file_put_contents($fname, $data);
		
		//open temp file
		$handle = fopen($fname, 'r');
		
		//read headers from first line
		$csvHeaders = fgetcsv($handle);
		
		//read values from second line
		$csvValues = fgetcsv($handle);
		
		//close the temp file
		fclose($handle);
		
		//delete the temp file
		unlink($fname);
		
		//combine headers and vlaues into assoc array
		foreach ($csvHeaders as $key => $val)
		{
			if (!isset($csvValues[$key]))
			{
				$csvValues[$key] = '';
			}
				
			$csvData[$val] = $csvValues[$key];
		}		

		$return .= $csvData["BORN"] . "\n" . $csvData["HOME"] . "\n";

		//return concatenated string
		return $return;
	}


	public static function createTaggedStatsFile_11TFB1($data, $cardVariableId)
	{
		$horizontalScaling["\tCORNHUSKERS"] = "\t<chs:0.75>CORNHUSKERS<chs:>";
		$horizontalScaling["\tBOILERMAKERS"] = "\t<chs:0.75>BOILERMAKERS<chs:>";
		$horizontalScaling["\tGOLDEN BEARS"] = "\t<chs:0.75>GOLDEN BEARS<chs:>";
		$horizontalScaling["\tCRIMSON TIDE"] = "\t<chs:0.75>CRIMSON TIDE<chs:>";
		$horizontalScaling["\tFIGHTING ILLINI"] = "\t<chs:0.75>FIGHTING ILLINI<chs:>";

		$ts = time();
	
		$taggedText = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings \(TT\)>>"
			
			. "<dps:STAT HEADINGS \(5\)\:STATS FIRST " . $ts . " \(5\)=<ct:67 Bold Condensed><cs:5.500000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;72\,Right\,.\,0\,\;99\,Right\,.\,0\,\;129\,Right\,.\,0\,\;157\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8\)\:STATS FIRST " . $ts . " \(8\)=<Nextstyle:STAT HEADINGS \(8\)\:STATS FIRST " . $ts . " \(8\)><ct:67 Bold Condensed><cs:5.500000><clig:0><ctk:25><ccase:All Caps><cl:7.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;72\,Center\,.\,0\,\;75\,Char\,.\,0\,\;90\,Center\,.\,0\,\;109\,Center\,.\,0\,\;130\,Center\,.\,0\,\;148\,Char\,.\,0\,\;161\,Center\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS FIRST " . $ts . " \(8 SACKS-TD\)=<Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS FIRST " . $ts . " \(8 SACKS-TD\)><ct:67 Bold Condensed><cs:5.500000><clig:0><ctk:25><ccase:All Caps><cl:7.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;77\,Right\,.\,0\,\;98\,Right\,.\,0\,\;116\,Right\,.\,0\,\;134\,Right\,.\,0\,\;151\,Right\,.\,0\,\;168\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS FIRST " . $ts . " \(8 ATT-TD\)=<Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS FIRST " . $ts . " \(8 ATT-TD\)><ct:67 Bold Condensed><cs:5.500000><clig:0><ctk:25><ccase:All Caps><cl:7.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;98\,Right\,.\,0\,\;114\,Right\,.\,0\,\;133\,Right\,.\,0\,\;151\,Right\,.\,0\,\;170\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS FIRST " . $ts . " \(8 ATT-RAT\)=<Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS FIRST " . $ts . " \(8 ATT-RAT\)><ct:67 Bold Condensed><cs:5.500000><clig:0><ctk:25><ccase:All Caps><cl:7.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;96\,Right\,.\,0\,\;117\,Right\,.\,0\,\;135\,Right\,.\,0\,\;150\,Right\,.\,0\,\;166\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(10\)\:STATS FIRST " . $ts . " \(10\)=<BasedOn:STAT HEADINGS \(8\)\:STATS FIRST " . $ts . " \(8\)><Nextstyle:STAT HEADINGS \(10\)\:STATS FIRST " . $ts . " \(10\)><cl:6.000000><ptr:13\,Left\,.\,0\,\;56\,Right\,.\,0\,\;71\,Right\,.\,0\,\;87\,Right\,.\,0\,\;98\,Char\,.\,0\,\;112\,Right\,.\,0\,\;127\,Right\,.\,0\,\;144\,Right\,.\,0\,\;160\,Right\,.\,0\,\;172\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;>>\x0D\x0A"

//			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;72\,Right\,.\,0\,\;99\,Right\,.\,0\,\;129\,Right\,.\,0\,\;157\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;75\,Char\,.\,0\,\;90\,Char\,.\,0\,\;110\,Char\,.\,0\,\;128\,Char\,.\,0\,\;148\,Char\,.\,0\,\;162\,Char\,.\,0\,\;183\,Char\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;77\,Right\,.\,0\,\;98\,Right\,.\,0\,\;116\,Right\,.\,0\,\;134\,Right\,.\,0\,\;151\,Right\,.\,0\,\;168\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;98\,Right\,.\,0\,\;114\,Right\,.\,0\,\;133\,Right\,.\,0\,\;151\,Right\,.\,0\,\;170\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;96\,Right\,.\,0\,\;117\,Right\,.\,0\,\;135\,Right\,.\,0\,\;150\,Right\,.\,0\,\;166\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS LAST " . $ts . " \(8\)><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><ct:57 Condensed><cl:6.000000><ptr:13\,Left\,.\,0\,\;56\,Right\,.\,0\,\;71\,Right\,.\,0\,\;87\,Right\,.\,0\,\;98\,Char\,.\,0\,\;112\,Right\,.\,0\,\;127\,Right\,.\,0\,\;144\,Right\,.\,0\,\;160\,Right\,.\,0\,\;172\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><praon:0>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 7\+ YRS=<BasedOn:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><cl:5.250000>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;76\,Char\,.\,0\,\;90\,Char\,.\,0\,\;110\,Char\,.\,0\,\;128\,Char\,.\,0\,\;148\,Char\,.\,0\,\;162\,Char\,.\,0\,\;183\,Char\,.\,0\,\;200\,Right\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;77\,Right\,.\,0\,\;98\,Right\,.\,0\,\;116\,Right\,.\,0\,\;134\,Right\,.\,0\,\;151\,Right\,.\,0\,\;168\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;98\,Right\,.\,0\,\;114\,Right\,.\,0\,\;133\,Right\,.\,0\,\;151\,Right\,.\,0\,\;170\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Right\,.\,0\,\;78\,Right\,.\,0\,\;96\,Right\,.\,0\,\;117\,Right\,.\,0\,\;135\,Right\,.\,0\,\;150\,Right\,.\,0\,\;166\,Right\,.\,0\,\;184.9968\,Right\,.\,0\,\;185\,Right\,.\,0\,\;200\,Right\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS=<BasedOn:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS><cl:5.250000>>\x0D\x0A"

//			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;72\,Char\,.\,0\,\;99\,Char\,.\,0\,\;129\,Char\,.\,0\,\;157\,Char\,.\,0\,\;186\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;75\,Char\,.\,0\,\;90\,Char\,.\,0\,\;110\,Char\,.\,0\,\;128\,Char\,.\,0\,\;148\,Char\,.\,0\,\;162\,Char\,.\,0\,\;183\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;77\,Char\,.\,0\,\;98\,Char\,.\,0\,\;116\,Char\,.\,0\,\;134\,Char\,.\,0\,\;151\,Char\,.\,0\,\;168\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;78\,Char\,.\,0\,\;98\,Char\,.\,0\,\;114\,Char\,.\,0\,\;133\,Char\,.\,0\,\;151\,Char\,.\,0\,\;170\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;78\,Char\,.\,0\,\;96\,Char\,.\,0\,\;117\,Char\,.\,0\,\;135\,Char\,.\,0\,\;150\,Char\,.\,0\,\;166\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS LAST " . $ts . " \(8\)><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><ct:57 Condensed><cl:6.000000><ptr:13\,Left\,.\,0\,\;56\,Char\,.\,0\,\;71\,Char\,.\,0\,\;87\,Char\,.\,0\,\;98\,Char\,.\,0\,\;112\,Char\,.\,0\,\;127\,Char\,.\,0\,\;144\,Char\,.\,0\,\;160\,Char\,.\,0\,\;172\,Char\,.\,0\,\;186\,Char\,.\,0\,\;200\,Char\,.\,0\,\;><praon:0>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 7\+ YRS=<BasedOn:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><cl:5.250000>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;76\,Char\,.\,0\,\;90\,Char\,.\,0\,\;110\,Char\,.\,0\,\;128\,Char\,.\,0\,\;148\,Char\,.\,0\,\;162\,Char\,.\,0\,\;183\,Char\,.\,0\,\;200\,Char\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;77\,Char\,.\,0\,\;98\,Char\,.\,0\,\;116\,Char\,.\,0\,\;134\,Char\,.\,0\,\;151\,Char\,.\,0\,\;168\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;78\,Char\,.\,0\,\;98\,Char\,.\,0\,\;114\,Char\,.\,0\,\;133\,Char\,.\,0\,\;151\,Char\,.\,0\,\;170\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,.\,0\,\;78\,Char\,.\,0\,\;96\,Char\,.\,0\,\;117\,Char\,.\,0\,\;135\,Char\,.\,0\,\;150\,Char\,.\,0\,\;166\,Char\,.\,0\,\;184.9968\,Char\,.\,0\,\;185\,Char\,.\,0\,\;200\,Char\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS=<BasedOn:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS><cl:5.250000>>\x0D\x0A"

			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;72\,Char\,t\,0\,\;99\,Char\,t\,0\,\;129\,Char\,t\,0\,\;157\,Char\,t\,0\,\;186\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;75\,Char\,t\,0\,\;90\,Char\,t\,0\,\;110\,Char\,t\,0\,\;128\,Char\,t\,0\,\;148\,Char\,t\,0\,\;162\,Char\,t\,0\,\;183\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;77\,Char\,t\,0\,\;98\,Char\,t\,0\,\;116\,Char\,t\,0\,\;134\,Char\,t\,0\,\;151\,Char\,t\,0\,\;168\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;78\,Char\,t\,0\,\;98\,Char\,t\,0\,\;114\,Char\,t\,0\,\;133\,Char\,t\,0\,\;151\,Char\,t\,0\,\;170\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS=<Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><ct:57 Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:6.000000><ph:0><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;78\,Char\,t\,0\,\;96\,Char\,t\,0\,\;117\,Char\,t\,0\,\;135\,Char\,t\,0\,\;150\,Char\,t\,0\,\;166\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS LAST " . $ts . " \(8\)><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><ct:57 Condensed><cl:6.000000><ptr:13\,Left\,.\,0\,\;56\,Char\,t\,0\,\;71\,Char\,t\,0\,\;87\,Char\,t\,0\,\;98\,Char\,t\,0\,\;112\,Char\,t\,0\,\;127\,Char\,t\,0\,\;144\,Char\,t\,0\,\;160\,Char\,t\,0\,\;172\,Char\,t\,0\,\;186\,Char\,t\,0\,\;200\,Char\,t\,0\,\;><praon:0>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 7\+ YRS=<BasedOn:STAT HEADINGS \(5\)\:STATS " . $ts . " \(5\) 1-6 YRS><cl:5.250000>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;76\,Char\,t\,0\,\;90\,Char\,t\,0\,\;110\,Char\,t\,0\,\;128\,Char\,t\,0\,\;148\,Char\,t\,0\,\;162\,Char\,t\,0\,\;183\,Char\,t\,0\,\;200\,Char\,t\,0\,\;>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;77\,Char\,t\,0\,\;98\,Char\,t\,0\,\;116\,Char\,t\,0\,\;134\,Char\,t\,0\,\;151\,Char\,t\,0\,\;168\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;78\,Char\,t\,0\,\;98\,Char\,t\,0\,\;114\,Char\,t\,0\,\;133\,Char\,t\,0\,\;151\,Char\,t\,0\,\;170\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS=<BasedOn:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 7\+ YRS><cl:5.250000><ptr:13\,Left\,.\,0\,\;58\,Char\,t\,0\,\;78\,Char\,t\,0\,\;96\,Char\,t\,0\,\;117\,Char\,t\,0\,\;135\,Char\,t\,0\,\;150\,Char\,t\,0\,\;166\,Char\,t\,0\,\;184.9968\,Char\,t\,0\,\;185\,Char\,t\,0\,\;200\,Char\,t\,0\,\;>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS=<BasedOn:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 1-6 YRS><Nextstyle:STAT HEADINGS \(10\)\:STATS " . $ts . " \(10\) 7\+ YRS><cl:5.250000>>\x0D\x0A"

			. "<dps:STAT HEADINGS \(5\)\:STATS LAST " . $ts . " \(5\)=<BasedOn:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><Nextstyle:STAT HEADINGS \(5\)\:STATS LAST " . $ts . " \(5\)><ct:67 Bold Condensed><cl:7.000000><ptr:13\,Left\,.\,0\,\;72\,Right\,.\,0\,\;99\,Right\,.\,0\,\;129\,Right\,.\,0\,\;157\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><pras:0.500000><prao:4.680000><prari:8.000000><praon:1>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8\)\:STATS LAST " . $ts . " \(8\)=<BasedOn:STAT HEADINGS \(8\)\:STATS " . $ts . " \(8\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8\)\:STATS LAST " . $ts . " \(8\)><ct:67 Bold Condensed><cl:7.000000><pras:0.500000><prao:4.680000><prari:8.000000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 SACKS-TD\)\:STATS LAST " . $ts . " \(8 SACKS-TD\)=<BasedOn:STAT HEADINGS \(8 SACKS-TD\)\:STATS " . $ts . " \(8 SACKS-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 SACKS-TD\)\:STATS LAST " . $ts . " \(8 SACKS-TD\)><ct:67 Bold Condensed><cl:7.000000><pras:0.500000><prao:4.680000><prari:9.00000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-TD\)\:STATS LAST " . $ts . " \(8 ATT-TD\)=<BasedOn:STAT HEADINGS \(8 ATT-TD\)\:STATS " . $ts . " \(8 ATT-TD\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-TD\)\:STATS LAST " . $ts . " \(8 ATT-TD\)><ct:67 Bold Condensed><cl:7.000000><pras:0.500000><prao:4.680000><prari:9.0000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(8 ATT-RAT\)\:STATS LAST " . $ts . " \(8 ATT-RAT\)=<BasedOn:STAT HEADINGS \(8 ATT-RAT\)\:STATS " . $ts . " \(8 ATT-RAT\) 1-6 YRS><Nextstyle:STAT HEADINGS \(8 ATT-RAT\)\:STATS LAST " . $ts . " \(8 ATT-RAT\)><ct:67 Bold Condensed><cl:7.000000><pras:0.500000><prao:4.680000><prari:9.0000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STAT HEADINGS \(10\)\:STATS LAST " . $ts . " \(10\)=<Nextstyle:STAT HEADINGS \(10\)\:STATS LAST " . $ts . " \(10\)><ct:67 Bold Condensed><cs:5.000000><clig:0><ccase:All Caps><cl:7.000000><ph:0><ptr:13\,Left\,.\,0\,\;56\,Right\,.\,0\,\;71\,Right\,.\,0\,\;87\,Right\,.\,0\,\;98\,Char\,.\,0\,\;112\,Right\,.\,0\,\;127\,Right\,.\,0\,\;144\,Right\,.\,0\,\;160\,Right\,.\,0\,\;172\,Char\,.\,0\,\;186\,Right\,.\,0\,\;200\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><pras:0.500000><prao:4.680000><prari:8.000000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "";
			
		$tabbedStats = DataParsers::csvStatsToTabbedStats($data);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);
		
		$lines = explode("\n", trim($tabbedStats));
		
		if (!count($lines))
		{
			return "";
		}

		//$numRows = count($lines);
		$numRows = DataParsers::countStatsLines_1($data);
		
		//$numCols = count(explode("\t", $lines[0]));
		//exclude year and team cols
		//$numCols = $numCols - 2;
		$numCols = DataParsers::countStatsColumns_1($data);
		
		//only use 5, 8, or 10 to call styles
		if ($numCols <= 5)
		{
			$numCols = 5;
		}
		else if ($numCols <= 8)
		{
			$numCols = 8;
		}
		else
		{
			$numCols = 10;
		}
		
		$formatSacks = false;

		
		foreach ($lines as $key => $line)
		{
			$line = trim($line);

			if ($formatSacks && (stristr($line, "Practice Squad") !== false)) //this may be set true when processing line 1 so we dont have to worry about it affecting line 1
			{
				$split = explode("\t", $line);
				$hasChar = '';


				if (stristr($split[2], "T") !== false)
				{
					$hasChar = 'T';
				}
				if (stristr($split[2], "D") !== false)
				{
					$hasChar = 'D';
				}
				if (stristr($split[2], "L") !== false)
				{
					$hasChar = 'L';
				}
				if (strlen($hasChar) && is_numeric(str_ireplace($hasChar, "", $split[2])))
				{
					$split[2] = str_ireplace($hasChar, "", $split[2]);
				}
				
				if (is_numeric($split[2]) && strstr($split[2], ".") === false)
				{
					$split[2] = number_format($split[2], 1) . $hasChar;
				}
				else
				{
					$split[2] = $split[2] . $hasChar;
				}
				$line = implode("\t", $split);
			}
			
			if ($key == 0)
			{
				//keep these in order from 10 cols down to 5 cols
				$line = str_replace("YR\tTT\tRuATT\tRuYDS\tRuAVG\tRuLG\tRuTD\tREC\tReYDS\tReAVG\tReLG\tReTD", "YR\tTEAM\tATT\tYDS\tAVG\tLG\tTD\tREC\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD\tKRNO\tKRYds\tKRAvg\tKRLg\tKRTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD\tPRNO\tPRYds\tPRAvg\tPRLg\tPRTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tKRNO\tKRYds\tKRAvg\tKRLg\tKRTD\tPRNO\tPRYds\tPRAvg\tPRLg\tPRTD", "YR\tTEAM\tNO\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tSack\tTkl\tSolo\tINTERCEPTION\tIntYds\tFFum\tFRec\tDef-TD", "YR\tTEAM\tSACKS\tTKL\tSOLO\tINT\tYDS\tFUM\tREC\tTD", $line);
				$line = str_replace("YR\tTT\tRuAtt\tRuYds\tRuAvg\tRuTD\trec\tReYds\tRecAvg\tReTD", "YR\tTEAM\tATT\tYDS\tAVG\tTD\tREC\tYDS\tAVG\tTD", $line);
				$line = str_replace("YR\tTT\tPAtt\tPCmp\tpass_pct\tPYds\tpass_avg\tPTD\tPInt\tPRat", "YR\tTEAM\tATT\tCMP\tPCT\tYDS\tAVG\tTD\tINT\tRAT", $line);
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tRuAtt\tRuYds\tRuAvg\tRuLg\tRuTD", "YR\tTEAM\tATT\tYDS\tAVG\tLG\tTD", $line);
				
				if ($numCols == 8)
				{
					if ($line == "YR\tTEAM\tSACKS\tTKL\tSOLO\tINT\tYDS\tFUM\tREC\tTD")
					{
						$numCols = "8 SACKS-TD";
						$formatSacks = true;
					}
					else
					if ($line == "YR\tTEAM\tATT\tYDS\tAVG\tTD\tREC\tYDS\tAVG\tTD")
					{
						$numCols = "8 ATT-TD";
					}
					else
					if ($line == "YR\tTEAM\tATT\tCMP\tPCT\tYDS\tAVG\tTD\tINT\tRAT")
					{
						$numCols = "8 ATT-RAT";
					}
				}
			
				$taggedText .= "<pstyle:STAT HEADINGS \(" . $numCols 
							. "\)\:STATS FIRST " . $ts . " \(" . $numCols 
							. "\)>" . $line . "\x0D\x0A";
			}
			else if ($key == (count($lines) - 1))
			{
				$taggedText .= "<pstyle:STAT HEADINGS \(" . $numCols 
							. "\)\:STATS LAST " . $ts . " \(" . $numCols 
							. "\)>" . str_replace("\t\t", "\t", $line) . "\x0D\x0A";
			}
			else
			{
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

				//put character styles around numbers appended with L or D
				$split = explode("\t", $line);
				
				for ($i = 2; $i < count($split); $i++)
				{
					//some have Ts but they need to be Ds, so find and replace
					//***THIS IS NO LONGER THE CASE - Ts are different from Ls and Ds
					//***AND Ts don't get special formatting, but just hang
//					if (strtoupper(substr($split[$i], -1)) == 'T' 
//						&& is_numeric(substr($split[$i], 0, -1)))
//					{
//						$split[$i] = str_ireplace('T', 'D', $split[$i]);
//					}
				
//					if (strtoupper(substr($split[$i], -1)) == 'L' 
//						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					if (strtoupper(substr($split[$i], -1)) == 'L')
					{
						$split[$i] = '<cc:_red text><ct:57 Condensed Oblique>' 
								   . str_ireplace('L', '', $split[$i]) . '<cc:><ct:>';
					}
					
//					if (strtoupper(substr($split[$i], -1)) == 'D' 
//						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					if (strtoupper(substr($split[$i], -1)) == 'D')
					{
						$split[$i] = '<cc:_red text><ct:57 Condensed Oblique>' 
								   . str_ireplace('D', '', $split[$i]) . '<cc:><ct:>'
								   . '<cstyle:DIAMOND><cc:_red text><ctk:0><cl:-1.000000><cf:Wingdings>t<cc:><ctk:><cl:><cf:><cstyle:>';
					}
				}
				
				$line = implode("\t", $split);
			
				if ($numRows <= 6)
				{
					$taggedText .= "<pstyle:STAT HEADINGS \(" . $numCols 
								. "\)\:STATS " . $ts . " \(" . $numCols 
								. "\) 1-6 YRS>" . $line . "\x0D\x0A";
				}
				else
				{
					$taggedText .= "<pstyle:STAT HEADINGS \(" . $numCols 
								. "\)\:STATS " . $ts . " \(" . $numCols 
								. "\) 7\+ YRS>" . $line . "\x0D\x0A";
				}
			}
		}
		
		$taggedText = str_replace("<cc:_red text><ct:57 Condensed Oblique>Practice Squa<cc:><ct:><cstyle:DIAMOND><cc:_red text><ctk:0><cl:-1.000000><cf:Wingdings>t<cc:><ctk:><cl:><cf:><cstyle:>", "Practice Squad", $taggedText);
		//file_put_contents($cardVariableId . ".txt", $taggedText);
		
		return $taggedText;
	}


	public static function createTaggedStatsFile_11TFB1_Retail($data, $cardVariableId)
	{
		$ts = time();
	
		$taggedText = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings \(TT\)>>\x0D\x0A"
			
			. "<dps:STATS\:HEADER " . $ts . " 5=<Nextstyle:STATS\:HEADER " . $ts . " 5><ct:Bold><cs:6.000000><ccase:All Caps><cl:7.000000><ph:0><ptr:10\,Left\,.\,0\,\;43\,Right\,.\,0\,\;61\,Right\,.\,0\,\;79\,Right\,.\,0\,\;98\,Char\,.\,0\,\;113\,Right\,.\,0\,\;><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><cct:100.000000><pta:Center><cuoff:1.500000>>\x0D\x0A"
			. "<dps:STATS\:HEADER " . $ts . " 8RAT=<Nextstyle:STATS\:HEADER " . $ts . " 8RAT><ct:Bold><cs:6.000000><ccase:All Caps><cl:7.000000><ph:0><ptr:9\,Left\,.\,0\,\;39\,Right\,.\,0\,\;50\,Right\,.\,0\,\;61\,Right\,.\,0\,\;74\,Right\,.\,0\,\;85\,Right\,.\,0\,\;93\,Right\,.\,0\,\;102\,Right\,.\,0\,\;115\,Right\,.\,0\,\;><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><cct:100.000000><pta:Center><cuoff:1.500000>>\x0D\x0A"
			. "<dps:STATS\:HEADER " . $ts . " 8SACKS=<Nextstyle:STATS\:HEADER " . $ts . " 8SACKS><ct:Bold><cs:6.000000><ccase:All Caps><cl:7.000000><ph:0><ptr:10\,Left\,.\,0\,\;40\,Right\,.\,0\,\;51\,Right\,.\,0\,\;63\,Right\,.\,0\,\;73\,Right\,.\,0\,\;85\,Right\,.\,0\,\;95\,Right\,.\,0\,\;105\,Right\,.\,0\,\;115\,Right\,.\,0\,\;><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><cct:100.000000><pta:Center><cuoff:1.500000>>\x0D\x0A"

			. "<dps:STATS\:STAT LINE " . $ts . " 5=<BasedOn:STATS\:HEADER " . $ts . " 5><Nextstyle:STATS\:STAT LINE " . $ts . " 5><ct:Roman>>\x0D\x0A"
			. "<dps:STATS\:STAT LINE " . $ts . " 8RAT=<BasedOn:STATS\:HEADER " . $ts . " 8RAT><Nextstyle:STATS\:STAT LINE " . $ts . " 8RAT><ct:Roman>>\x0D\x0A"
			. "<dps:STATS\:STAT LINE " . $ts . " 8SACKS=<BasedOn:STATS\:HEADER " . $ts . " 8SACKS><Nextstyle:STATS\:STAT LINE " . $ts . " 8SACKS><ct:Roman>>\x0D\x0A"

			. "<dps:STATS\:CAREER " . $ts . " 5=<BasedOn:STATS\:HEADER " . $ts . " 5><Nextstyle:STATS\:CAREER " . $ts . " 5><cl:9.000000><cu:1><cuoff:-7.000000><cuwoff:0.500000>>\x0D\x0A"
			. "<dps:STATS\:CAREER " . $ts . " 8RAT=<BasedOn:STATS\:HEADER " . $ts . " 8RAT><Nextstyle:STATS\:CAREER " . $ts . " 8RAT><cl:9.000000><cu:1><cuoff:-7.000000><cuwoff:0.500000>>\x0D\x0A"
			. "<dps:STATS\:CAREER " . $ts . " 8SACKS=<BasedOn:STATS\:HEADER " . $ts . " 8SACKS><Nextstyle:STATS\:CAREER " . $ts . " 8SACKS><cl:9.000000><cu:1><cuoff:-7.000000><cuwoff:0.500000>>\x0D\x0A"
			. "";
			
		$tabbedStats = DataParsers::csvStatsToTabbedStats($data);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);
		
		$lines = explode("\n", trim($tabbedStats));
		
		if (!count($lines))
		{
			return "";
		}

		//$numRows = count($lines);
		$numRows = DataParsers::countStatsLines_1($data);
		
		//$numCols = count(explode("\t", $lines[0]));
		//exclude year and team cols
		//$numCols = $numCols - 2;
		$numCols = DataParsers::countStatsColumns_1($data);
		
		//only use 5, 8, or 10 to call styles
		if ($numCols <= 5)
		{
			$numCols = 5;
		}
		else
		{
			$numCols = 8;
		}
		
		$numFormatCol = null;

		
		foreach ($lines as $key => $line)
		{
			$line = trim($line);

			if (!is_null($numFormatCol)) //this may be set true when processing line 1 so we dont have to worry about it affecting line 1
			{
				$split = explode("\t", $line);
				$hasChar = '';
				if (stristr($split[$numFormatCol], "T") !== false)
				{
					$hasChar = 'T';
				}
				if (stristr($split[$numFormatCol], "D") !== false)
				{
					$hasChar = 'D';
				}
				if (stristr($split[$numFormatCol], "L") !== false)
				{
					$hasChar = 'L';
				}
				if (strlen($hasChar) && is_numeric(str_ireplace($hasChar, "", $split[$numFormatCol])))
				{
					$split[$numFormatCol] = str_ireplace($hasChar, "", $split[$numFormatCol]);
				}
				
				if (is_numeric($split[$numFormatCol]) && strstr($split[$numFormatCol], ".") === false)
				{
					$split[$numFormatCol] = number_format($split[$numFormatCol], 1) . $hasChar;
				}
				$line = implode("\t", $split);
			}
			
			if ($key == 0)
			{
				//keep these in order from 10 cols down to 5 cols
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD\tKRNO\tKRYds\tKRAvg\tKRLg\tKRTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD\tPRNO\tPRYds\tPRAvg\tPRLg\tPRTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tKRNO\tKRYds\tKRAvg\tKRLg\tKRTD\tPRNO\tPRYds\tPRAvg\tPRLg\tPRTD", "YR\tTEAM\tNO\tYDS\tAVG\tLG\tTD\tNO\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tSack\tTkl\tSolo\tINTERCEPTION\tIntYds\tFFum\tFRec\tDef-TD", "YR\tTEAM\tSACKS\tTKL\tSOLO\tINT\tYDS\tFUM\tREC\tTD", $line);
				$line = str_replace("YR\tTT\tRuAtt\tRuYds\tRuAvg\tRuTD\trec\tReYds\tRecAvg\tReTD", "YR\tTEAM\tATT\tYDS\tAVG\tTD\tREC\tYDS\tAVG\tTD", $line);
				$line = str_replace("YR\tTT\tPAtt\tPCmp\tpass_pct\tPYds\tpass_avg\tPTD\tPInt\tPRat", "YR\tTEAM\tATT\tCMP\tPCT\tYDS\tAVG\tTD\tINT\tRAT", $line);
				$line = str_replace("YR\tTT\trec\tReYds\tRecAvg\tReLg\tReTD", "YR\tTEAM\tREC\tYDS\tAVG\tLG\tTD", $line);
				$line = str_replace("YR\tTT\tRuAtt\tRuYds\tRuAvg\tRuLg\tRuTD", "YR\tTEAM\tATT\tYDS\tAVG\tLG\tTD", $line);
				
				if ($numCols == 8)
				{
					if ($line == "YR\tTEAM\tSACKS\tTKL\tSOLO\tINT\tYDS\tFUM\tREC\tTD")
					{
						$numCols = "8SACKS";
						$numFormatCol = 2;
					}
					else
					//if ($line == "YR\tTEAM\tATT\tCMP\tPCT\tYDS\tAVG\tPTD\tINT\tRAT")
					if ($line == "YR\tTEAM\tATT\tCMP\tPCT\tYDS\tAVG\tTD\tINT\tRAT")
					{
						$numCols = "8RAT";
						$numFormatCol = 9;
					}
				}
			
				$taggedText .= "<pstyle:STATS\:STAT LINE " . $ts . " " . $numCols . "><ct:Regular><cf:Agency FB>" . $line . "<ct:><cf:>\x0D\x0A";
			}
			else if ($key == (count($lines) - 1))
			{
				$taggedText .= "<pstyle:STATS\:CAREER " . $ts . " " . $numCols . "><cf:Agency FB>" 
							. str_replace("\t\t", "\t", str_ireplace("COLLEGE CAREER", "<chs:0.8>CAREER TOTALS<chs:>", $line)) . "<cf:>\x0D\x0A";
			}
			else
			{
				//put character styles around numbers appended with L or D
				$split = explode("\t", $line);
				
				for ($i = 2; $i < count($split); $i++)
				{
					if (strtoupper(substr($split[$i], -1)) == 'L' 
						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					{
						$split[$i] = '<cc:_red text><ct:57 Condensed Oblique>' 
								   . str_ireplace('L', '', $split[$i]) . '<cc:><ct:>';
					}
					
					if (strtoupper(substr($split[$i], -1)) == 'D' 
						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					{
						$split[$i] = '<cc:_red text><ct:57 Condensed Oblique>' 
								   . str_ireplace('D', '', $split[$i]) . '<cc:><ct:>'
								   . '<cstyle:DIAMOND><cc:_red text><ctk:0><cl:-1.000000><cf:Wingdings>t<cc:><ctk:><cl:><cf:><cstyle:>';
					}
				}
				
				if (trim(strtoupper($split[1])) == 'HORNED FROGS')
				{
					$split[1] = '<chs:0.75>' . $split[1] . '<chs:>';
				}
				else
				if (strlen($split[1]) >= 10)
				{
					$split[1] = '<chs:0.8>' . $split[1] . '<chs:>';
				}
				
				$line = implode("\t", $split);
			
				$taggedText .= "<pstyle:STATS\:STAT LINE " . $ts . " " . $numCols . "><ct:Regular><cf:Agency FB>" . $line . "<ct:><cf:>\x0D\x0A";
			}
		}
		
		//file_put_contents($cardVariableId . ".txt", $taggedText);
		
		return $taggedText;
	}


	public function getTaggedStatsTitleFromVitals_11TFB1($data)
	{
		$vitals = current(DataParsersSupport::parseCSV2Array($data));
		
		$return = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dcs:Stats-Title ITALIC=<Nextstyle:Stats-Title ITALIC><ct:47 Light Condensed Oblique><cs:4.000000><ctk:50><ccase:All Caps>>\x0D\x0A"
			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings \(TT\)>>\x0D\x0A"
			. "<dps:Stats-Title=<Nextstyle:Stats-Title><cc:Paper><ct:63 Bold Extended><cs:5.000000><clig:0><ctk:100><ccase:All Caps><pli:1.000000><ph:0><cf:Univers><prac:Black><pras:7.000000><prao:-1.620000><pta:Center>>\x0D\x0A";
			
		$return .= "<pstyle:Stats-Title><cf:Univers LT Std>" . $vitals["Header"] . "<cf:>";

		if (!empty($vitals["IsLeader"]))
		{
			if (stristr($vitals["IsLeader"], "*") === false)
			{
				$return .= "<cstyle:Stats-Title ITALIC><cc:\_red text><cf:Univers LT Std>"
						. $vitals["IsLeader"] . "<cc:><cf:>";
			}
			else
			{
				$return .= "<cstyle:Stats-Title ITALIC><cc:_red text><cf:Univers LT Std>"
						. str_replace("*", "<cstyle:><cc:><cf:><cstyle:DIAMOND><cc:\_red text><cf:Wingdings>t<cc:><cf:><cstyle:><cstyle:Stats-Title ITALIC><cc:\_red text><cf:Univers LT Std>", $vitals["IsLeader"]) . "<cstyle:><cc:><cf:>";
			}
		}
		
		return $return;
	}

	
	public static function createTaggedStatsFile_11TCBB_VintageChrome($data, $cardVariableId)
	{
		$ts = microtime(1);
		
		$horizontalScaling["\tHUDSON VALLEY"] = "\t<chs:0.675>HUDSON VALLEY<chs:>";
		$horizontalScaling["\tMONTGOMERY"] = "\t<chs:0.75>MONTGOMERY<chs:>";
		$horizontalScaling["\tMYRTLE BEACH"] = "\t<chs:0.75>MYRTLE BEACH<chs:>";
		$horizontalScaling["\tSCRANTON/WB"] = "\t<chs:0.75>SCRANTON/WB<chs:>";
		$horizontalScaling["\tJACKSONVILLE"] = "\t<chs:0.775>JACKSONVILLE<chs:>";
		$horizontalScaling["\tHARRISBURG"] = "\t<chs:0.8>HARRISBURG<chs:>";
		$horizontalScaling["\tCOLORADO SPRINGS"] = "\t<chs:0.625>COLORADO SPRINGS<chs:>";
		$horizontalScaling["\tSACRAMENTO"] = "\t<chs:0.8>SACRAMENTO<chs:>";
		$horizontalScaling["\tNEW HAMPSHIRE"] = "\t<chs:0.625>NEW HAMPSHIRE<chs:>";
		$horizontalScaling["\tWILLIAMSPORT"] = "\t<chs:0.75>WILLIAMSPORT<chs:>";
		$horizontalScaling["\tLEHIGH VALLEY"] = "\t<chs:0.75>LEHIGH VALLEY<chs:>";
		$horizontalScaling["\tCLEARWATER"] = "\t<chs:0.8>CLEARWATER<chs:>";
		$horizontalScaling["\tHARRISBURG"] = "\t<chs:0.8>HARRISBURG<chs:>";

		$isPitcher = false;
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$isPitcher = true;
		}

			
		if ($isPitcher)
		{
			$tName = "Pitcher";
		}
		else
		{
			$tName = "Batter";
		}

//		$taggedText = "<UNICODE-WIN>\x0D\x0A"
//			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
//			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings>>\x0D\x0A"
//			. "<dcs:Stats-League Leader Italics=<Nextstyle:Stats-League Leader Italics><cc:Black><ct:47 Light Condensed Oblique>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher-Headers1=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Headers1><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,t\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher-Rows1=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Rows1><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,t\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher Totals1=<Nextstyle:STATS-Pitcher\:STATS-Pitcher Totals1><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,t\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter-Headers1=<Nextstyle:STATS-Pitcher\:STATS-Batter-Headers1><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter-Rows1=<Nextstyle:STATS-Pitcher\:STATS-Batter-Rows1><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter Totals1=<Nextstyle:STATS-Pitcher\:STATS-Batter Totals1><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "";

//		$taggedText = "<UNICODE-WIN>\x0D\x0A"
//			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
//			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings>>\x0D\x0A"
//			. "<dcs:Stats-League Leader Italics=<Nextstyle:Stats-League Leader Italics><cc:Black><ct:47 Light Condensed Oblique>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher-Headers" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Headers" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,t\,0\,\;49\,Char\,.\,0\,\;59\,Char\,.\,0\,\;69\,Char\,.\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher-Rows" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Rows" . $ts . "><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,t\,0\,\;49\,Char\,.\,0\,\;59\,Char\,.\,0\,\;69\,Char\,.\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Pitcher Totals" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher Totals" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,t\,0\,\;49\,Char\,.\,0\,\;59\,Char\,.\,0\,\;69\,Char\,.\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter-Headers" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter-Headers" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter-Rows" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter-Rows" . $ts . "><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS-Pitcher\:STATS-Batter Totals" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter Totals" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
//			. "";

		$taggedText = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dcs:DIAMOND=<Nextstyle:DIAMOND><ct:Regular><cs:4.000000><ctk:50><ccase:Normal><cf:Wingdings>>\x0D\x0A"
			. "<dcs:Stats-League Leader Italics=<Nextstyle:Stats-League Leader Italics><cc:Black><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher-Headers" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Headers" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,.\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher-Rows" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher-Rows" . $ts . "><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,.\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Pitcher Totals" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Pitcher Totals" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;27\,Char\,.\,0\,\;36\,Char\,.\,0\,\;46\,Char\,.\,0\,\;54\,Char\,t\,0\,\;65\,Char\,t\,0\,\;75\,Char\,t\,0\,\;85\,Char\,t\,0\,\;95\,Char\,t\,0\,\;105\,Char\,t\,0\,\;114\,Char\,t\,0\,\;122\,Char\,t\,0\,\;133\,Char\,t\,0\,\;142\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Batter-Headers" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter-Headers" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:4.500000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:C\=2 M\=98 Y\=91 K\=0><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Batter-Rows" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter-Rows" . $ts . "><cc:Paper><cf:Univers LT Std><ct:47 Light Condensed><cs:4.000000><chs:0.869999><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS-Pitcher\:STATS-Batter Totals" . $ts . "=<Nextstyle:STATS-Pitcher\:STATS-Batter Totals" . $ts . "><cc:Paper><cf:Univers LT Std><ct:67 Bold Condensed><cs:4.000000><chs:0.900000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:6\,Left\,.\,0\,\;30\,Char\,t\,0\,\;40\,Char\,.\,0\,\;49\,Char\,t\,0\,\;59\,Char\,.\,0\,\;69\,Char\,t\,0\,\;78\,Char\,t\,0\,\;87\,Char\,t\,0\,\;96\,Char\,t\,0\,\;106\,Char\,t\,0\,\;117\,Char\,t\,0\,\;125\,Char\,.\,0\,\;134\,Char\,t\,0\,\;143\,Char\,t\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;177\,Right\,.\,0\,\;192\,Right\,.\,0\,\;204\,Right\,.\,0\,\;><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:10.000000><prao:-0.504000><pta:JustifyLeft>>\x0D\x0A"
			. "";


		$tabbedStats = DataParsers::csvStatsToTabbedStats($data);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);
		
		$lines = explode("\n", trim($tabbedStats));
		
		if (!count($lines))
		{
			return "";
		}

		foreach ($lines as $key => $line)
		{
			$line = trim($line);

			if ($key == 0)
			{
			
				$taggedText .= "<pstyle:STATS-Pitcher\:STATS-" . $tName . "-Headers" . $ts . ">" . $line . "\x0D\x0A";
			}
			else if ($key == (count($lines) - 1))
			{
				$line = str_replace("MAJ. LEA.\t", "<chs:0.65>MAJ. LEA. TOTALS<chs:>\t", $line);
				$line = str_replace("TOTALS (1 YEAR)\t", "<chs:0.65>TOTALS (1 YEAR)<chs:>\t", $line);
				$line = str_replace("TOTALS (8 YEARS)\t", "<chs:0.65>TOTALS (8 YEARS)<chs:>\t", $line);

				$taggedText .= "<pstyle:STATS-Pitcher\:STATS-" . $tName . " Totals" . $ts . "><cl:3.000000>" . str_replace("\t\t", "\t", $line) . "<cl:>";
			}
			else
			{
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}
				//put character styles around numbers appended with L or D
				$split = explode("\t", $line);
				
				for ($i = 2; $i < count($split); $i++)
				{
					if (strtoupper(substr($split[$i], -1)) == 'L' 
						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					{
						$split[$i] = '<cstyle:Stats-League Leader Italics><cc:\_red text>' 
								   . str_ireplace('L', '', $split[$i]) . '<cc:><cstyle:>';
					}
					
					if (strtoupper(substr($split[$i], -1)) == 'D' 
						&& is_numeric(substr(str_ireplace('T', '', $split[$i]), 0, -1)))
					{
						$split[$i] = '<cstyle:Stats-League Leader Italics><cc:\_red text>' 
								   . str_ireplace('D', '', $split[$i]) . '<cc:><cstyle:>'
								   . '<cstyle:DIAMOND><cc:_red text><ctk:0><cf:Wingdings>t<cc:><ctk:><cf:><cstyle:>';
					}
				}
				
				$line = implode("\t", $split);
			
				$taggedText .= "<pstyle:STATS-Pitcher\:STATS-" . $tName . "-Rows" . $ts . ">" . $line . "\x0D\x0A";
			}
		}
		
		return $taggedText;
	}

	public function getTaggedStatsTitleFromVitals_11TCBB_VintageChrome($data)
	{
		$vitals = current(DataParsersSupport::parseCSV2Array($data));
		
		$return = "<UNICODE-WIN>\x0D\x0A"
				. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><C\=0 M\=100 Y\=100 K\=0:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
				. "<dps:NormalParagraphStyle=<Nextstyle:NormalParagraphStyle><ct:55 Roman><cs:7.000000><clig:0><ph:0><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A";
			
		$return .= "<pstyle:NormalParagraphStyle><ct:77 Bold Condensed Oblique><cs:6.000000><ccase:All Caps><cl:6.500000>" ;
		if (isset($vitals["Header"]))
		{
			$return .= $vitals["Header"];
		}
		else
		if (isset($vitals["Title"]))
		{
			$return .= trim($vitals["Title"]) . " ";
		}
		$return .= "<ct:><cs:><ccase:><cl:>";

		if (!empty($vitals["isleader"]))
		{
			$vitals["isleader"] = str_ireplace("INLEADER", "LEAGUE LEADER IN ITALICS, TIE (D)", $vitals["isleader"]);
			
			if (stristr($vitals["isleader"], "(D)") === false)
			{
				$return .= "<cc:C\=0 M\=100 Y\=100 K\=0><ct:77 Bold Condensed Oblique><cs:6.000000><ccase:All Caps><cl:6.500000>"
						. $vitals["isleader"] . "<cc:><ct:><cs:><ccase:><cl:>";
			}
			else
			{
				$return .= "<cc:C\=0 M\=100 Y\=100 K\=0><ct:77 Bold Condensed Oblique><cs:6.000000><ccase:All Caps><cl:6.500000>"
						. str_ireplace("(D)", "<cc:><ct:><cs:><ccase:><cl:><cc:C\=0 M\=100 Y\=100 K\=0><ct:Regular><cs:6.000000><cl:6.500000><cf:Wingdings>u<cc:><ct:><cs:><cl:><cf:><cc:C\=0 M\=100 Y\=100 K\=0><ct:77 Bold Condensed Oblique><cs:6.000000><ccase:All Caps><cl:6.500000>", $vitals["isleader"]) . "<cc:><ct:><cs:><ccase:><cl:>";
			}
		}
		
		return $return;
	}

	public static function getTaggedStatsTitle_12TBB1($data, $cardVariableId)
	{
		return InDesignTaggedText::getTaggedStatsTitle_12TBB1_Base($data, $cardVariableId);
	}

	public static function getTaggedStats_12TBB1($data, $cardVariableId)
	{
		$subset = DataParsersSupport::getSubsetFromCardVariable($cardVariableId);
		
		if ($subset["name"] == "1987 TOPPS MINIS" || $subset["name"] == "1987 MINIS")
		{
			return InDesignTaggedText::getTaggedStats_12TBB1_1987($data, $cardVariableId);
		}
		else
		{
			return InDesignTaggedText::getTaggedStats_12TBB1_Base($data, $cardVariableId);
		}
	}

	public static function getTaggedStats_12THBB($data, $cardVariableId)
	{
		return InDesignTaggedText::getTaggedStats_12THBB_Base($data, $cardVariableId);
	}

	public static function getTaggedStats_12TFB1_Base($data, $cardVariableId)
	{
		return InDesignTaggedText::createTaggedStatsFile_12TFB1_Base($data, $cardVariableId);
	}
	
	public static function getTaggedStatsLeader_12TFB1_Base($data, $cardVariableId)
	{
		return InDesignTaggedText::createTaggedStatsLeaderFile_12TFB1_Base($data, $cardVariableId);
	}
	

	public static function getTaggedStatsTitle_13TBB1($data, $cardVariableId)
	{
		return InDesignTaggedText::getTaggedStatsTitle_13TBB1_Base($data, $cardVariableId);
	}

	public static function getTaggedStats_13TBB1($data, $cardVariableId)
	{
		return InDesignTaggedText::getTaggedStats_13TBB1_Base($data, $cardVariableId);
	}

	// Really, removes double line ending characters so that InDesign doesn't treat it as a new paragraph
	public static function Remove_Double_Spaces($data, $cardVariableId)
	{
		return str_replace("\r\n", "\n", $data);
	}

	// place holder for old function whose definition got lost 
	public static function SingleLineTabbedStats($data, $cardVariableId)
	{
		return $data;
	}

} //end class






?>