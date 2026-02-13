<?php

require_once('class.DataParsers.php');
require_once('class.DataParsersSupport.php');

class InDesignTaggedText
{
	public static function getTaggedStats_12TBB1_Base($data, $cardVariableId)
	{
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);
		
		$horizontalScaling['RANCHO CUCAMONGA'] = '<chs:0.85>RANCHO CUCAMONGA<chs:>';
		$horizontalScaling['MAHONING VALLEY'] = '<chs:0.85>MAHONING VALLEY<chs:>';
		$horizontalScaling['SOUTHWEST MICHIGAN'] = '<chs:0.75>SOUTHWEST MICHIGAN<chs:>';
		$horizontalScaling['COLORADO SPRINGS'] = '<chs:0.85>COLORADO SPRINGS<chs:>';
		$horizontalScaling['SCRANTON/WILKESBARRE'] = '<chs:0.75>SCRANTON/WILKESBARRE<chs:>';

		$teamCharacterStyles['angels'] = 'ANGELS 1';
		$teamCharacterStyles['arizonadiamondbacks'] = 'ARIZONA 1';
		$teamCharacterStyles['atlantabraves'] = 'ATLANTA 1';
		$teamCharacterStyles['baltimoreorioles'] = 'BATIMORE 1';
		$teamCharacterStyles['bostonredsox'] = 'BOSTON 1';
		$teamCharacterStyles['chicagocubs'] = 'CHICAGO CUBS 1';
		$teamCharacterStyles['chicagowhitesox'] = 'CHICAGO WHITE SOX 2';
		$teamCharacterStyles['cincinnatireds'] = 'CINCINNATI 1';
		$teamCharacterStyles['clevelandindians'] = 'CLEVELAND 1';
		$teamCharacterStyles['coloradorockies'] = 'COLORADO 1';
		$teamCharacterStyles['detroittigers'] = 'DETROIT 2';
		$teamCharacterStyles['floridamarlins'] = 'FLORIDA 1';
		$teamCharacterStyles['miamimarlins'] = 'FLORIDA 1';
		$teamCharacterStyles['houstonastros'] = 'HOUSTON 1';
		$teamCharacterStyles['kansascityroyals'] = 'KANSAS 1';
		$teamCharacterStyles['losangelesdodgers'] = 'LOS ANGELES 1';
		$teamCharacterStyles['milwaukeebrewers'] = 'MILWAUKEE 2';
		$teamCharacterStyles['minnesotatwins'] = 'MINNESOTA 1';
		$teamCharacterStyles['newyorkmets'] = 'NEW YORK METS 2';
		$teamCharacterStyles['newyorkyankees'] = 'NEW YORK YANKEES 1';
		$teamCharacterStyles['newyorkgiants'] = 'GIANTS 1';
		$teamCharacterStyles['oaklandathletics'] = 'OAKLAND 1';
		$teamCharacterStyles['philadelphiaphillies'] = 'PHILADELPHIA 1';
		$teamCharacterStyles['pittsburghpirates'] = 'PITTSBURGH 1';
		$teamCharacterStyles['sandiegopadres'] = 'SAN DIEGO 1';
		$teamCharacterStyles['sanfranciscogiants'] = 'SAN FRANCISCO 1';
		$teamCharacterStyles['seattlemariners'] = 'SEATTLE 2';
		$teamCharacterStyles['stlouiscardinals'] = 'ST. LOUIS 1';
		$teamCharacterStyles['tampabayrays'] = 'TAMPA BAY 1';
		$teamCharacterStyles['texasrangers'] = 'TEXAS 1';
		$teamCharacterStyles['torontobluejays'] = 'TORONTO 1';
		$teamCharacterStyles['washingtonnationals'] = 'NATIONALS';
		
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		$teamId = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $cardSubject['team']));
		
		$teamCharacterStyle = $teamCharacterStyles[$teamId];
		
		
		//get the position of the player so that we know which styles to use (PITCHER or BATTER)
		$stylePlayerPos = "BATTER";
		$playerLegal = "";
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$stylePlayerPos = "PITCHER";
		}
		$playerLegal = strtoupper($cardSubject['legal']);

		//convert csv stats to tabbed stats line array
		$statsLines = explode("\n", trim(DataParsers::csvStatsToTabbedStats($data)));

		//get the stats count so we know which styles to use (1-18 or 18plus)
		$styleLineCount = "1-18";
		if (count($statsLines) > 18)
		{
			$styleLineCount = "18plus";
		}
		
		$isRookieStats = false;
		//if ($playerLegal == "ROOKIE" || count($statsLines) == 3)
		if ($playerLegal == "ROOKIE" && count($statsLines) <= 3)
		{
			$isRookieStats = true;	
		}
		

		//the stats header
		$taggedStats = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><BOSTON 1:COLOR:CMYK:Process:0,1,1,0.1><Black:COLOR:CMYK:Process:0,0,0,1><C\=0 M\=100 Y\=100 K\=0:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 1-18=<Nextstyle:LL ITALIC RED 1-18><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 18plus=<Nextstyle:LL ITALIC RED 18plus><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:DIAMOND" . $ts . "=<Nextstyle:DIAMOND" . $ts . "><cc:C\=0 M\=100 Y\=100 K\=0><ct:Regular><cs:4.000000><ctk:0><ccase:Normal><cf:Wingdings>>\x0D\x0A"
//			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><cbs:-0.150000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:BOSTON 1><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><praov:1><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18><cc:Paper><ct:67 Bold Condensed><cs:4.500000><chs:1.100000><clig:0><cbs:-0.150000><ccase:All Caps><pli:1.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;95\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:" . $teamCharacterStyle . "><pras:4.500000><prao:-0.720000><prbc:Black><prbs:0.250000><prbt:30.000000><prbo:1.260000><praov:1><praon:1><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18><ct:57 Condensed><cs:4.750000><chs:1.150000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:20.000000><prao:-0.504000><praon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18><ct:57 Condensed><cs:4.750000><chs:1.150000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Char\,t\,0\,\;71\,Char\,t\,0\,\;82\,Char\,t\,0\,\;95\,Char\,.\,0\,\;111\,Char\,t\,0\,\;123\,Char\,t\,0\,\;135\,Char\,t\,0\,\;148\,Char\,t\,0\,\;162\,Char\,t\,0\,\;174\,Char\,t\,0\,\;187\,Char\,t\,0\,\;197\,Char\,t\,0\,\;212\,Char\,t\,0\,\;225\,Char\,t\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:4.500000><prat:20.000000><prao:-0.504000><praon:1><pta:JustifyLeft>>\x0D\x0A"
//			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18><ct:67 Bold Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18=<Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18><ct:67 Bold Condensed><cs:4.750000><clig:0><ctk:10><ccase:All Caps><pli:1.000000><cl:4.750000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;95\,Char\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Univers LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 18plus=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18><Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 18plus><cs:4.000000><cbs:0.100000><cl:4.000000>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 18plus=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18><Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 18plus><cs:4.000000><cl:4.000000>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 18plus=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18><Nextstyle:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 18plus><cs:4.000000><cl:4.000000>>\x0D\x0A"
//			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 1-18><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;73\,Right\,.\,0\,\;86\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;149\,Right\,.\,0\,\;160\,Right\,.\,0\,\;173\,Right\,.\,0\,\;185\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_HEADER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 1-18><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;73\,Right\,.\,0\,\;86\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;149\,Right\,.\,0\,\;160\,Right\,.\,0\,\;173\,Right\,.\,0\,\;185\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;>>\x0D\x0A"
//			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_STATS 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_STATS 1-18><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;73\,Right\,.\,0\,\;86\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;149\,Right\,.\,0\,\;160\,Right\,.\,0\,\;173\,Right\,.\,0\,\;185\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_STATS 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_STATS 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_STATS 1-18><ptr:8\,Left\,.\,0\,\;60\,Char\,t\,0\,\;73\,Char\,t\,0\,\;86\,Char\,t\,0\,\;99\,Char\,t\,0\,\;111\,Char\,t\,0\,\;123\,Char\,t\,0\,\;135\,Char\,t\,0\,\;149\,Char\,t\,0\,\;160\,Char\,t\,0\,\;173\,Char\,t\,0\,\;185\,Char\,t\,0\,\;197\,Char\,t\,0\,\;212\,Char\,t\,0\,\;225\,Char\,t\,0\,\;>>\x0D\x0A"
//			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 1-18><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;73\,Right\,.\,0\,\;86\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;149\,Right\,.\,0\,\;160\,Right\,.\,0\,\;173\,Right\,.\,0\,\;185\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 1-18=<BasedOn:STATS\_PITCHER\:PITCHER" . $ts . "\_CAREER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 1-18><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;73\,Right\,.\,0\,\;86\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;149\,Right\,.\,0\,\;160\,Right\,.\,0\,\;173\,Right\,.\,0\,\;185\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 18plus=<BasedOn:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_HEADER 18plus><cs:4.000000>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_STATS 18plus=<BasedOn:STATS\_BATTER\:BATTER" . $ts . "\_STATS 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_STATS 18plus><cs:4.000000><cl:4.000000>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 18plus=<BasedOn:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 1-18><Nextstyle:STATS\_BATTER\:BATTER" . $ts . "\_CAREER 18plus><cs:4.000000>>\x0D\x0A";
			
		foreach ($statsLines as $key => $line)
		{
			$styleType = "STATS";
			
			if ($key == 0)
			{
				//if first line
				$styleType = "HEADER";
				
				if ($isRookieStats)
				{
					$line = str_ireplace("YR\t", "YR\tCLUB\t", $line);
					$line = str_ireplace("Year\t", "YR\tCLUB\t", $line);
				}
				
				//replace vet pitcher stat headers with abbreviations
				$line = str_ireplace("Year	TTNAME	games	wins	losses	InnP	hits	runs	earnedruns	walks	strikeouts	compgames	shutouts	saves	whipC	ERAC",
									 "YR	CLUB	G	W	L	IP	H	R	ER	BB	SO	CG	SHO	SV	WHIP	ERA",
									 $line);

				//replace vet batter stat headers with abbreviations
				$line = str_ireplace("Year	TTNAME	games	atbats	runs	hits	dooubles	triples	homerun	Runsbattedin	stolenbases	walks	strikeouts	SlgPct	OPSPct	BatAvg",
									 "YR	CLUB	G	AB	R	H	2B	3B	HR	RBI	SB	BB	SO	SLG	OPS	AVG",
									 $line);

				//replace rook pitcher stat headers with abbreviations
				$line = str_ireplace("YR	CLUB	gp	W	l	ipp	Hp	Rp	ER	BBp	SOp	CG	Sho	sv	whip	ERA",
									 "YR	CLUB	G	W	L	IP	H	R	ER	BB	SO	CG	SHO	SV	WHIP	ERA",
									 $line);

				//replace rook batter stat headers with abbreviations
				$line = str_ireplace("YR	CLUB	G	ab	R	h	b2b	b3b	hr	rbi	SB	BB	SO	slg	ops	AVG",
									 "YR	CLUB	G	AB	R	H	2B	3B	HR	RBI	SB	BB	SO	SLG	OPS	AVG",
									 $line);


			}
			else if ($key == (count($statsLines) - 1))
			{
				//if last line
				$styleType = "CAREER";
				$line = str_replace("\t\t", "\t", $line);
			}
			else
			{
				if ($isRookieStats)
				{
					$line = substr($line, 0, strpos($line, "\t")) . "\t*" . substr($line, strpos($line, "\t"));
				}
			
				//any other line
				$searchStrDNP = 'Did Not Play - Injured';
				if (stristr($line, $searchStrDNP) !== false)
				{
					//if did not play
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				{
					//otherwise process as normal
					$line = InDesignTaggedText::addTagsToStatsLine($line, "<cstyle:LL ITALIC RED " . $styleLineCount . ">", "<cstyle:DIAMOND" . $ts . ">t<cstyle:>");
				}
				
				//shorten  long names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

			}

			$taggedStats .= "<pstyle:STATS\_" . $stylePlayerPos . "\:" . $stylePlayerPos . $ts . "\_" . $styleType . " " . $styleLineCount . ">";
			$taggedStats .= $line;
			$taggedStats .= "\x0D\x0A";
		}

		return $taggedStats;

	}
	
	
	public static function addTagsToStatsLine($tabbedLine, $cstyleLeagueLeader, $cstyleTie)
	{
		$lineArray = explode("\t", $tabbedLine);
		
		foreach ($lineArray as $key => $val)
		{
			//check for numbers ending with L and/or D
			$pureVal = str_ireplace('L', '', str_ireplace('D', '', $val));
			
			if (strlen($pureVal) && is_numeric($pureVal))
			{
				//we have a valid stat number
				if (strlen($val) != strlen($pureVal))
				{
					//set this to pure # in case we are not using LL but are using diamond
					$lineArray[$key] = $pureVal;
					
					//we have an L and/or D
					if (strlen($cstyleLeagueLeader) && stristr($val, 'L') !== false)
					{
						//we have an L, so wrap the val in the character style
						$lineArray[$key] = $cstyleLeagueLeader . $lineArray[$key] . "<cstyle:>";
					}
					
					//check for D after L as we will want to append the diamond to a pre-wrapped val with LL style
					if (strlen($cstyleTie) && stristr($val, 'D') !== false)
					{
						//we have an D, so append the diamond if necessary
						$lineArray[$key] .= $cstyleTie;
					}
				}
			}
		}
		
		return implode("\t", $lineArray);
	}



	public function getTaggedStatsTitle_12TBB1_Base($data)
	{
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);

		$vitals = current(DataParsersSupport::parseCSV2Array($data));

		$return = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><\_red text:COLOR:CMYK:Process:0.01,1,1,0.01>>\x0D\x0A"
			. "<dps:Stats-Title DAN=<Nextstyle:Stats-Title DAN><cc:Paper><ct:67 Bold Condensed><cs:5.250000><clig:0><ctk:25><cbs:0.000000><ccase:All Caps><pli:1.000000><ph:0><cf:Univers><prac:Black><pras:7.000000><prao:-1.620000><pta:Center>>\x0D\x0A"
			. "";
			
		$return = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Paper:COLOR:CMYK:Process:0,0,0,0><C\=0 M\=100 Y\=100 K\=0:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
			. "<dcs:DIAMOND" . $ts . "=<Nextstyle:DIAMOND" . $ts . "><cc:C\=0 M\=100 Y\=100 K\=0><ct:Regular><cs:4.000000><ctk:0><ccase:Normal><cf:Wingdings>>\x0D\x0A"
			. "<dps:COMPLETE RECORD=<Nextstyle:COMPLETE RECORD><cc:Paper><ct:Bold Extended><cs:5.250000><clig:0><ccase:All Caps><pli:1.000000><ph:0><cf:Trade Gothic LH \(T1\)><prac:Black><pras:7.000000><prao:-1.620000><pta:Center>>\x0D\x0A";

		if (isset($vitals["Title"]))
		{
			$return .= "<pstyle:COMPLETE RECORD><ct:BoldExtended><cf:Trade Gothic LH>" . $vitals["Title"] . "<ct:><cf:>";
		}
		else
		if (isset($vitals["Header"]))
		{
			$return .= "<pstyle:COMPLETE RECORD><ct:BoldExtended><cf:Trade Gothic LH>" . $vitals["Header"] . "<ct:><cf:>";
		}
		
		$hasDiamond = false;
		if (isset($vitals["isleader"]))
		{
			$vitals["isleader"] = str_ireplace("INLEADER", "LEAGUE LEADER IN ITALICS, TIE(D)", $vitals["isleader"]);

			if (stristr($vitals["isleader"], '(D)') !== false)
			{
				$vitals["isleader"] = str_ireplace('(D)', '', $vitals["isleader"]);
				$hasDiamond = true;
			}
			
			$return .= " <cc:C\=0 M\=100 Y\=100 K\=0><ct:57 Condensed Oblique><cs:4.000000><clig:0><csw:0.100000><ctk:50><cbs:0.000000><ccase:All Caps><cnb:0><cu:0><cf:Univers LT Std><cstrike:0><co:0>"
					. $vitals["isleader"] . "<cc:><ct:><cs:><clig:><csw:><ctk:><cbs:><ccase:><cnb:><cu:><cf:><cstrike:><co:>";
		}
		
		if ($hasDiamond)
		{
			$return .= "<cstyle:DIAMOND" . $ts . ">t<cstyle:>";
		}
		
		return $return;
	}


	public static function getTaggedStats_12THBB_Base($data, $cardVariableId)
	{
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);
		
		$horizontalScaling = array();
		
		//get the position of the player so that we know which styles to use (PITCHER or BATTER)
		$stylePlayerPos = "BATTER";
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$stylePlayerPos = "PITCHER";
		}

		//convert csv stats to tabbed stats line array
		$statsLines = explode("\n", trim(DataParsers::csvStatsToTabbedStats($data)));

		//the stats header
		$taggedStats = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1>>\x0D\x0A"
			. "<dps:PITCHER HEADER" . $ts . "=<Nextstyle:PITCHER HEADER" . $ts . "><ct:Bold><cs:5.500000><chs:1.100000><clig:0><csw:0.979795><ctk:10><ptc:HL Single><cbs:-0.000000><ccase:All Caps><phll:0><palp:1.199996><cl:8.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:17\,Right\,.\,0\,\;31\,Left\,.\,0\,\;77\,Left\,.\,0\,\;101\,Left\,.\,0\,\;117\,Left\,.\,0\,\;133\,Left\,.\,0\,\;149\,Left\,.\,0\,\;164\,Left\,.\,0\,\;184\,Left\,.\,0\,\;201\,Left\,.\,0\,\;228\,Right\,.\,0\,\;><cf:Trade Gothic><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.960000><prat:100.000000><prbc:Black><prbs:0.960000><prbt:100.000000>>\x0D\x0A"
			. "<dps:PITCHER STATS" . $ts . "=<Nextstyle:PITCHER STATS" . $ts . "><ct:67 Medium Condensed><cs:5.000000><chs:1.150000><clig:0><csw:0.979795><ctk:10><ptc:HL Single><cbs:-0.000000><phll:0><cvs:0.900000><pli:2.000000><palp:1.199996><cl:4.400000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:23\,Left\,.\,0\,\;87\,Right\,.\,0\,\;105\,Right\,.\,0\,\;123\,Right\,.\,0\,\;138\,Right\,.\,0\,\;153\,Right\,.\,0\,\;163\,Char\,.\,0\,\;191\,Right\,.\,0\,\;208\,Right\,.\,0\,\;222\,Char\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.960000><prat:100.000000><prbc:Black><prbs:0.960000><prbt:100.000000>>\x0D\x0A"
			. "<dps:BATTER HEADER" . $ts . "=<Nextstyle:BATTER HEADER" . $ts . "><ct:Bold><cs:5.500000><chs:1.100000><clig:0><csw:0.979795><ctk:10><ptc:HL Single><cbs:-0.000000><ccase:All Caps><phll:0><palp:1.199996><cl:8.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:17\,Right\,.\,0\,\;28\,Left\,.\,0\,\;71\,Left\,.\,0\,\;95\,Left\,.\,0\,\;111\,Left\,.\,0\,\;128\,Left\,.\,0\,\;146\,Left\,.\,0\,\;159\,Left\,.\,0\,\;172\,Left\,.\,0\,\;184\,Left\,.\,0\,\;200\,Left\,.\,0\,\;228\,Right\,.\,0\,\;><cf:Trade Gothic><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.960000><prat:100.000000><prbc:Black><prbs:0.960000><prbt:100.000000>>\x0D\x0A"
			. "<dps:BATTER STATS" . $ts . "=<Nextstyle:BATTER STATS" . $ts . "><ct:67 Medium Condensed><cs:5.000000><chs:1.150000><clig:0><csw:0.979795><ctk:10><ptc:HL Single><cbs:-0.000000><phll:0><cvs:0.900000><pli:2.000000><palp:1.199996><cl:4.400000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:23\,Left\,.\,0\,\;83\,Right\,.\,0\,\;101\,Right\,.\,0\,\;119\,Right\,.\,0\,\;133\,Right\,.\,0\,\;151\,Right\,.\,0\,\;167\,Right\,.\,0\,\;179\,Right\,.\,0\,\;191\,Right\,.\,0\,\;208\,Right\,.\,0\,\;218\,Char\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.960000><prat:100.000000><prbc:Black><prbs:0.960000><prbt:100.000000>>\x0D\x0A";


		foreach ($statsLines as $key => $line)
		{
			$styleType = "STATS";
			
			if ($key == 0)
			{
				//if first line
				$styleType = "HEADER";
			}
			else if ($key == (count($statsLines) - 1))
			{
				//if last line
				$styleType = "STATS";
				$line = str_replace("\t\t", "\t", $line);
			}
			else
			{
				//otherwise process as normal
				
				//shorten  long names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

			}

			$taggedStats .= "<pstyle:" . $stylePlayerPos . " " . $styleType . $ts . ">";
			$taggedStats .= $line;
			$taggedStats .= "\x0D\x0A";
		}

		return $taggedStats;

	}


	public static function getTaggedStats_12TBB1_1987($data, $cardVariableId)
	{
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);
		
		$horizontalScaling = array();
		
		$horizontalScaling['HAGERSTOWN/HARRISBURG'] = '<chs:0.55>HAGERSTOWN/HARRISBURG<chs:>';
		$horizontalScaling['DIAMONDBACKS'] = '<chs:0.70>DIAMONDBACKS<chs:>';

		//get the position of the player so that we know which styles to use (PITCHER or BATTER)
		$stylePlayerPos = "batter";
		$chsMlt = "0.800000";
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$stylePlayerPos = "pitcher";
			$chsMlt = "0.750000";
		}

		//convert csv stats to tabbed stats line array
		$statsLines = explode("\n", trim(DataParsers::csvStatsToTabbedStats($data)));

		//the stats header
		$taggedStats = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:6><fset:InDesign-Roman><ctable:=<PANTONE 300 C:COLOR:CMYK:Spot:1,0.44,0,0>>\x0D\x0A"
			. "<dcs:LL\_italic=<Nextstyle:LL\_italic><ct:77 Bold Condensed Oblique>>\x0D\x0A"
			. "<dcs:MAJ. LEA. TOTALS" . $ts . "=<Nextstyle:MAJ. LEA. TOTALS" . $ts . "><chs:" . $chsMlt . ">>\x0D\x0A"
			//. "<dps:STAT HEADER\_pitcher=<Nextstyle:STAT HEADER\_pitcher><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Right\,.\,0\,\;76\,Right\,.\,0\,\;89\,Right\,.\,0\,\;102\,Right\,.\,0\,\;115\,Right\,.\,0\,\;128\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;178\,Right\,.\,0\,\;191\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			//. "<dps:STAT\_pitcher=<Nextstyle:STAT\_pitcher><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Right\,.\,0\,\;76\,Right\,.\,0\,\;89\,Right\,.\,0\,\;102\,Right\,.\,0\,\;115\,Right\,.\,0\,\;128\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;178\,Right\,.\,0\,\;191\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			//. "<dps:CAREER\_pitcher=<Nextstyle:CAREER\_pitcher><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Right\,.\,0\,\;76\,Right\,.\,0\,\;89\,Right\,.\,0\,\;102\,Right\,.\,0\,\;115\,Right\,.\,0\,\;128\,Right\,.\,0\,\;141\,Right\,.\,0\,\;154\,Right\,.\,0\,\;167\,Right\,.\,0\,\;178\,Right\,.\,0\,\;191\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbc:Black><prbt:100.000000>>\x0D\x0A"
			. "<dps:STAT HEADER\_pitcher" . $ts . "=<Nextstyle:STAT HEADER\_pitcher" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Char\,t\,0\,\;76\,Char\,t\,0\,\;89\,Char\,t\,0\,\;102\,Char\,t\,0\,\;115\,Char\,t\,0\,\;128\,Char\,t\,0\,\;141\,Char\,t\,0\,\;154\,Char\,t\,0\,\;167\,Char\,t\,0\,\;178\,Char\,t\,0\,\;191\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			. "<dps:STAT\_pitcher" . $ts . "=<Nextstyle:STAT\_pitcher" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Char\,t\,0\,\;76\,Char\,t\,0\,\;89\,Char\,t\,0\,\;102\,Char\,t\,0\,\;115\,Char\,t\,0\,\;128\,Char\,t\,0\,\;141\,Char\,t\,0\,\;154\,Char\,t\,0\,\;167\,Char\,t\,0\,\;178\,Char\,t\,0\,\;191\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			. "<dps:CAREER\_pitcher" . $ts . "=<Nextstyle:CAREER\_pitcher" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:9\,Left\,.\,0\,\;37\,Right\,.\,0\,\;50\,Char\,.\,0\,\;63\,Char\,t\,0\,\;76\,Char\,t\,0\,\;89\,Char\,t\,0\,\;102\,Char\,t\,0\,\;115\,Char\,t\,0\,\;128\,Char\,t\,0\,\;141\,Char\,t\,0\,\;154\,Char\,t\,0\,\;167\,Char\,t\,0\,\;178\,Char\,t\,0\,\;191\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbc:Black><prbt:100.000000>>\x0D\x0A"
			//. "<dps:STAT HEADER\_batter=<Nextstyle:STAT HEADER\_batter><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Right\,.\,0\,\;69\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;104\,Right\,.\,0\,\;116\,Right\,.\,0\,\;128\,Right\,.\,0\,\;140\,Right\,.\,0\,\;152\,Right\,.\,0\,\;164\,Right\,.\,0\,\;176\,Right\,.\,0\,\;188\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			//. "<dps:STAT\_batter=<Nextstyle:STAT\_batter><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Right\,.\,0\,\;69\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;104\,Right\,.\,0\,\;116\,Right\,.\,0\,\;128\,Right\,.\,0\,\;140\,Right\,.\,0\,\;152\,Right\,.\,0\,\;164\,Right\,.\,0\,\;176\,Right\,.\,0\,\;188\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbc:Black><prbt:100.000000>>\x0D\x0A"
			//. "<dps:CAREER\_batter=<Nextstyle:CAREER\_batter><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Right\,.\,0\,\;69\,Right\,.\,0\,\;82\,Right\,.\,0\,\;94\,Right\,.\,0\,\;104\,Right\,.\,0\,\;116\,Right\,.\,0\,\;128\,Right\,.\,0\,\;140\,Right\,.\,0\,\;152\,Right\,.\,0\,\;164\,Right\,.\,0\,\;176\,Right\,.\,0\,\;188\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><pras:0.500000><prat:100.000000><prao:4.104000><prbc:Black><prbt:100.000000><praon:1>>\x0D\x0A";
			. "<dps:STAT HEADER\_batter" . $ts . "=<Nextstyle:STAT HEADER\_batter" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Char\,t\,0\,\;69\,Char\,t\,0\,\;82\,Char\,t\,0\,\;94\,Char\,t\,0\,\;104\,Char\,t\,0\,\;116\,Char\,t\,0\,\;128\,Char\,t\,0\,\;140\,Char\,t\,0\,\;152\,Char\,t\,0\,\;164\,Char\,t\,0\,\;176\,Char\,t\,0\,\;188\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbs:0.500000><prbt:100.000000><prbo:0.360000><prbon:1>>\x0D\x0A"
			. "<dps:STAT\_batter" . $ts . "=<Nextstyle:STAT\_batter" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Char\,t\,0\,\;69\,Char\,t\,0\,\;82\,Char\,t\,0\,\;94\,Char\,t\,0\,\;104\,Char\,t\,0\,\;116\,Char\,t\,0\,\;128\,Char\,t\,0\,\;140\,Char\,t\,0\,\;152\,Char\,t\,0\,\;164\,Char\,t\,0\,\;176\,Char\,t\,0\,\;188\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><prac:Black><prat:100.000000><prbc:Black><prbt:100.000000>>\x0D\x0A"
			. "<dps:CAREER\_batter" . $ts . "=<Nextstyle:CAREER\_batter" . $ts . "><cc:PANTONE 300 C><ct:77 Bold Condensed><cs:5.000000><chs:0.900000><clig:0><csw:0.965937><ptc:HL Single><cbs:-0.000000><phll:0><palp:1.199996><cl:5.000000><ph:0><pmcbh:3><phc:0><pswh:6><phz:0.000000><ptr:7\,Left\,.\,0\,\;44\,Char\,.\,0\,\;57\,Char\,t\,0\,\;69\,Char\,t\,0\,\;82\,Char\,t\,0\,\;94\,Char\,t\,0\,\;104\,Char\,t\,0\,\;116\,Char\,t\,0\,\;128\,Char\,t\,0\,\;140\,Char\,t\,0\,\;152\,Char\,t\,0\,\;164\,Char\,t\,0\,\;176\,Char\,t\,0\,\;188\,Char\,t\,0\,\;><cf:Helvetica Neue LT Std><pdws:1.100006><pmaws:2.500000><pmiws:0.850006><pmaxl:0.039993><pras:0.500000><prat:100.000000><prao:4.104000><prbc:Black><prbt:100.000000><praon:1>>\x0D\x0A";


		foreach ($statsLines as $key => $line)
		{
			$styleType = "STAT";
			
			if ($key == 0)
			{
				//if first line
				$styleType = "STAT HEADER";
				//remove YR and CLUB from non-VETERAN
				if (strtoupper($cardSubject["legal"]) != "VETERAN")
				{
					$line = str_ireplace("YR\tCLUB", " \t ", $line);
				}
			}
			else if ($key == (count($statsLines) - 1))
			{
				//if last line
				$styleType = "CAREER";
				$line = str_replace("\t\t", "\t", $line);
				$line = str_replace("MAJ. LEA. TOTALS", "<cstyle:MAJ. LEA. TOTALS" . $ts . ">MAJ. LEA. TOTALS<cstyle:>", $line);
				$line = str_replace("JPN. LEA. TOTALS", "<cstyle:MAJ. LEA. TOTALS" . $ts . ">JPN. LEA. TOTALS<cstyle:>", $line);
				$line = str_replace("CUB. LEA. TOTALS", "<cstyle:MAJ. LEA. TOTALS" . $ts . ">CUB. LEA. TOTALS<cstyle:>", $line);
			}
			else
			{
				//otherwise process as normal
				//$line = InDesignTaggedText::addTagsToStatsLine($line, "<cstyle:LL\_italic>", "<ct:Regular><cf:Zapf Dingbats>u<ct:><cf:>");
				$line = InDesignTaggedText::addTagsToStatsLine($line, "<cstyle:LL\_italic>", "<ct:Regular><cf:Wingdings>t<ct:><cf:>");

				//shorten  long names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

			}

			$taggedStats .= "<pstyle:" . $styleType . "\_" . $stylePlayerPos . $ts . ">";
			$taggedStats .= $line;
			$taggedStats .= "\x0D\x0A";
		}

		return $taggedStats;

	}
	
	public static function createTaggedStatsFile_12TFB1_Base($data, $cardVariableId)
	{
		$ts = time();
		
		$horizontalScaling = array();
		
		$horizontalScaling['GOLDEN PANTHERS'] = '<chs:0.80>GOLDEN PANTHERS<chs:>';
		$horizontalScaling['THUNDERING HERD'] = '<chs:0.85>THUNDERING HERD<chs:>';
		$horizontalScaling['SCARLET KNIGHTS'] = '<chs:0.85>SCARLET KNIGHTS<chs:>';

		$taggedText = "<UNICODE-WIN>\x0D\x0A"
					. "<vsn:6><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><red:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
					. "<dcs:LEADER_" . $ts . "=<Nextstyle:LEADER_" . $ts . "><cc:red><ct:Roman><cs:6.000000><cf:Agency><csk:8.000000><clig:0><cl:6.500000>>\x0D\x0A"
					. "<dcs:TIE_" . $ts . "=<Nextstyle:TIE_" . $ts . "><cc:red><ct:Medium><cl:6.500000><cs:4.000000><cbs:1.000000><cf:ITC Zapf Dingbats Std>>\x0D\x0A"
					. "<dps:DEF_Stat_" . $ts . "=<Nextstyle:DEF_Stat_" . $ts . "><ct:55 Roman><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><ct:Roman><cs:6.000000><cl:6.500000><ptr:9\,Left\,.\,0\,\;50\,Char\,u\,0\,\;66\,Char\,u\,0\,\;85\,Char\,u\,0\,\;100\,Char\,u\,0\,\;116\,Char\,u\,0\,\;131\,Char\,u\,0\,\;146\,Char\,u\,0\,\;159\,Char\,.\,0\,\;>>\x0D\x0A"
					. "<dps:DEF_Total_" . $ts . "=<BasedOn:DEF_Stat_" . $ts . "><Nextstyle:DEF_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:DEF_PUNT_Stat_" . $ts . "=<Nextstyle:DEF_PUNT_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><ptr:9\,Left\,.\,0\,\;49\,Char\,u\,0\,\;64\,Char\,u\,0\,\;75\,Char\,u\,0\,\;88\,Char\,.\,0\,\;100\,Char\,u\,0\,\;111\,Char\,u\,0\,\;124\,Char\,u\,0\,\;137\,Char\,u\,0\,\;147\,Char\,.\,0\,\;160\,Char\,.\,0\,\;>>\x0D\x0A"
					. "<dps:DEF_PUNT_Total_" . $ts . "=<BasedOn:DEF_PUNT_Stat_" . $ts . "><Nextstyle:DEF_PUNT_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:KICK_Stat_" . $ts . "=<Nextstyle:KICK_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><ptr:9\,Left\,.\,0\,\;50\,Char\,u\,0\,\;66\,Char\,u\,0\,\;81\,Char\,u\,0\,\;100\,Char\,u\,0\,\;116\,Char\,u\,0\,\;133\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:KICK_Total_" . $ts . "=<BasedOn:KICK_Stat_" . $ts . "><Nextstyle:KICK_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:PASS_Stat_" . $ts . "=<Nextstyle:PASS_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><ptr:9\,Left\,.\,0\,\;50\,Char\,u\,0\,\;66\,Char\,u\,0\,\;81\,Char\,u\,0\,\;100\,Char\,u\,0\,\;116\,Char\,u\,0\,\;130\,Char\,.\,0\,\;143\,Char\,u\,0\,\;160\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:PASS_Total_" . $ts . "=<BasedOn:PASS_Stat_" . $ts . "><Nextstyle:PASS_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:PASS_RUSH_Stat_" . $ts . "=<Nextstyle:PASS_RUSH_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;46\,Char\,u\,0\,\;60\,Char\,u\,0\,\;74\,Char\,u\,0\,\;85\,Char\,.\,0\,\;100\,Char\,u\,0\,\;111\,Char\,u\,0\,\;124\,Char\,u\,0\,\;137\,Char\,u\,0\,\;147\,Char\,.\,0\,\;160\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:PASS_RUSH_Total_" . $ts . "=<BasedOn:PASS_RUSH_Stat_" . $ts . "><Nextstyle:PASS_RUSH_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:PUNT_Stat_" . $ts . "=<Nextstyle:PUNT_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;53\,Char\,u\,0\,\;72\,Char\,u\,0\,\;91\,Char\,u\,0\,\;110\,Char\,.\,0\,\;129\,Char\,.\,0\,\;148\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:PUNT_Total_" . $ts . "=<BasedOn:PUNT_Stat_" . $ts . "><Nextstyle:PUNT_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:REC_Stat_" . $ts . "=<Nextstyle:REC_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;53\,Char\,u\,0\,\;72\,Char\,u\,0\,\;91\,Char\,u\,0\,\;110\,Char\,.\,0\,\;129\,Char\,.\,0\,\;148\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:REC_Total_" . $ts . "=<BasedOn:REC_Stat_" . $ts . "><Nextstyle:REC_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:REC_KICK_Stat_" . $ts . "=<Nextstyle:REC_KICK_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;46\,Char\,u\,0\,\;62\,Char\,u\,0\,\;75\,Char\,u\,0\,\;86\,Char\,.\,0\,\;100\,Char\,u\,0\,\;111\,Char\,u\,0\,\;124\,Char\,u\,0\,\;137\,Char\,u\,0\,\;147\,Char\,.\,0\,\;160\,Char\,.\,0\,\;>>\x0D\x0A"
					. "<dps:REC_KICK_Total_" . $ts . "=<BasedOn:REC_KICK_Stat_" . $ts . "><Nextstyle:REC_KICK_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:REC_PUNT_Stat_" . $ts . "=<Nextstyle:REC_PUNT_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;49\,Char\,u\,0\,\;64\,Char\,u\,0\,\;75\,Char\,u\,0\,\;88\,Char\,.\,0\,\;100\,Char\,u\,0\,\;111\,Char\,u\,0\,\;124\,Char\,u\,0\,\;137\,Char\,u\,0\,\;147\,Char\,.\,0\,\;160\,Char\,.\,0\,\;>>\x0D\x0A"
					. "<dps:REC_PUNT_Total_" . $ts . "=<BasedOn:REC_PUNT_Stat_" . $ts . "><Nextstyle:REC_PUNT_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:RUSH_Stat_" . $ts . "=<Nextstyle:RUSH_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;53\,Char\,u\,0\,\;72\,Char\,u\,0\,\;91\,Char\,u\,0\,\;110\,Char\,.\,0\,\;129\,Char\,.\,0\,\;148\,Char\,u\,0\,\;>>\x0D\x0A"
					. "<dps:RUSH_Total_" . $ts . "=<BasedOn:RUSH_Stat_" . $ts . "><Nextstyle:RUSH_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "<dps:RUSH_REC_Stat_" . $ts . "=<Nextstyle:RUSH_REC_Stat_" . $ts . "><ct:55 Roman><cs:6.000000><clig:0><ph:0><cf:Agency><pmaws:1.500000><pmiws:1.000000><ptr:9\,Left\,.\,0\,\;46\,Char\,u\,0\,\;62\,Char\,u\,0\,\;75\,Char\,u\,0\,\;86\,Char\,.\,0\,\;100\,Char\,u\,0\,\;111\,Char\,u\,0\,\;124\,Char\,u\,0\,\;137\,Char\,u\,0\,\;147\,Char\,.\,0\,\;160\,Char\,.\,0\,\;>>\x0D\x0A"
					. "<dps:RUSH_REC_Total_" . $ts . "=<BasedOn:RUSH_REC_Stat_" . $ts . "><Nextstyle:RUSH_REC_Total_" . $ts . "><pras:0.250000><prao:5.040000><praon:1><ct:Bold>>\x0D\x0A"
					. "";

		$tabbedStats = DataParsers::csvStatsToTabbedStats($data);
		
		$tabbedStats = str_replace("\r\n", "\n", $tabbedStats);

		$lines = explode("\n", trim($tabbedStats));
		
		if (!count($lines))
		{
			return "";
		}
		
		$statsType = "";

		require_once('class.CardVariables.php');
		
		$cardVariables = new CardVariables();
		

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
		
		if (!isset($vitals["Header"]))
		{
			$vitals["Header"] = "";	
		}
		
		//dome headers have underscores and some don't, so normalize them here

		$lines[0] = strtoupper(str_replace("_", "", $lines[0]));

		if ($lines[0] == "YR	TEAM	SACK	TKL	SOLO	INT	YDS	FF	FR	TD")
		{
			$statsType = "DEF";	
		}

		if ($lines[0] == "YR	TEAM	SACK	TKL	INT	YDS	TD	NO	YDS	AVG	LG	TD")
		{
			$statsType = "DEF_PUNT";
		}

		if ($lines[0] == "YR	TEAM	FGM	FGA	LG	XPM	XPA	PTS")
		{
			$statsType = "KICK";	
		}

		if ($lines[0] == "YR	TEAM	ATT	COMP	PCT	YDS	AVG	TD	INT	RAT")
		{
			$statsType = "PASS";	
		}

		if ($lines[0] == "YR	TEAM	ATT	CMP	YDS	TD	RAT	ATT	YDS	AVG	LG	TD")
		{
			$statsType = "PASS_RUSH";	
		}

		if ($lines[0] == "YR	TEAM	PUNT	YDS	AVG	LG	IN20")
		{
			$statsType = "PUNT";	
		}

		if ($lines[0] == "YR	TEAM	REC	YDS	AVG	LG	TD")
		{
			$statsType = "REC";	
		}

		if ($lines[0] == "YR	TEAM	NO	YDS	AVG	LG	TD	NO	YDS	AVG	LG	TD"
		|| ($lines[0] == "YR	TEAM	REC	YDS	AVG	LG	TD	NO	YDS	AVG	LG	TD"
		&& $vitals["Header"] == "COMPLETE NFL RECEIVING RECORD PUNT RETURN RECORD"))
		{
			$statsType = "REC_PUNT";	
		}

		if ($lines[0] == "YR	TEAM	REC	YDS	AVG	LG	TD	NO	YDS	AVG	LG	TD")
		{
			$statsType = "REC_KICK";	
		}

		if ($lines[0] == "YR	TEAM	ATT	YDS	AVG	LG	TD")
		{
			$statsType = "RUSH";	
		}

		if ($lines[0] == "YR	TEAM	ATT	YDS	AVG	LG	TD	REC	YDS	AVG	LG	TD")
		{
			$statsType = "RUSH_REC";	
		}

		//process lines
		foreach ($lines as $key => $line)
		{
			if ($key == 0)
			{
				//skip first line as we are using static headers
				continue;
			}

			$line = trim($line);
			
			$lineVals = explode("\t", $line);
			
			for ($i = 2; $i < count($lineVals); $i++)
			{
				if (stristr($lineVals[$i], "Did Not Play") !== false
				|| stristr($lineVals[$i], "Practice Squad") !== false)
				{
					//add tab before text
					$lineVals[$i] = "\t" . str_replace("\t-", "\t", str_replace("\t", "", $lineVals[$i]));
					//remove rest of line -- ususally dahses
					$countLineVals = count($lineVals);
					for ($j = ($i + 1); $j < $countLineVals; $j++)
					{
						if (isset($lineVals[$j])) unset($lineVals[$j]);
					}
					//skip the line
					$i = ($j + 1);
					continue;
				}

				$has_t = false;
				$has_l = false;
				$has_d = false;

				if (stristr($lineVals[$i], "t") !== false)
				{
					$has_t = true;
				}

				if (stristr($lineVals[$i], "l") !== false)
				{
					$has_l = true;
				}

				if (stristr($lineVals[$i], "d") !== false)
				{
					$has_d = true;
				}

/*
				if ($has_l && $has_t) //L and T gets italics and diamond
				{
					$lineVals[$i] = str_ireplace("t", "", $lineVals[$i]);
					$lineVals[$i] = str_ireplace("l", "", $lineVals[$i]);

					$lineVals[$i] = "<cstyle:LEADER>" . $lineVals[$i] . "<cstyle:><cstyle:TIE>u<cstyle:>";
				}
				else if ($has_l) //only L gets italics
				{
					$lineVals[$i] = str_ireplace("l", "", $lineVals[$i]);
					$lineVals[$i] = "<cstyle:LEADER>" . $lineVals[$i] . "<cstyle:>";
				}
				else //nothing OR just T
				{
					//if neither OR just T, then leave it alone	
				}
*/				
				if ($has_t)
				{
					//do nothing
				}
				if ($has_d)	//make sure this comes before L in case it has both
				{
					//D gets both italic and diamond
					$lineVals[$i] = str_ireplace("l", "", $lineVals[$i]);
					$lineVals[$i] = str_ireplace("d", "", $lineVals[$i]);
					$lineVals[$i] = "<cstyle:LEADER_" . $ts . ">" . $lineVals[$i] . "<cstyle:><cstyle:TIE_" . $ts . ">u<cstyle:>";
				}
				else if ($has_l)
				{
					//L gets only italic, unless it has D (above)
					$lineVals[$i] = str_ireplace("l", "", $lineVals[$i]);
					$lineVals[$i] = "<cstyle:LEADER_" . $ts . ">" . $lineVals[$i] . "<cstyle:>";
				}
			}

			$line = implode("\t", $lineVals);

			if ($key == (count($lines) - 1))	//totals line
			{
				$taggedText .= "<pstyle:" . $statsType . "_Total_" . $ts . ">" . str_replace("\t\t", "\t", $line) . "\x0D\x0A";
			}
			else
			{
				//shorten  long team names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

				$taggedText .= "<pstyle:" . $statsType . "_Stat_" . $ts . ">" . $line . "\x0D\x0A";
			}
		}

		return $taggedText;
		
	}


	public function createTaggedStatsLeaderFile_12TFB1_Base($data, $cardVariableId)
	{
		if (!strlen(trim($data)))
		{
			return "";	
		}
		
		$ts = time();
		
		$taggedText = "<UNICODE-WIN>\x0D\x0A"
					. "<vsn:6><fset:InDesign-Roman><ctable:=<red:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
					. "<dcs:CONF_LEADER_" . $ts . "=<Nextstyle:CONF_LEADER_" . $ts . "><cc:red><ct:Roman><cs:5.000000><cf:Agency><csk:0.000000><ccase:All Caps>>\x0D\x0A"
					. "<dcs:CONF_TIE_" . $ts . "=<Nextstyle:CONF_TIE_" . $ts . "><cc:red><ct:Medium><cs:4.000000><cbs:0.500000><csk:0.000000><cf:ITC Zapf Dingbats Std>>\x0D\x0A"
					. "<dps:CONF_NPS_" . $ts . "=<Nextstyle:CONF_NPS_" . $ts . "><ct:55 Roman><cs:7.000000><clig:0><ph:0><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000>>\x0D\x0A"
					. "";
		
		$vitals = current(DataParsersSupport::parseCSV2Array($data));
		
		$line = "";
		
		if (!empty($vitals["IsLeader"]))
		{
			$line = $vitals["IsLeader"];
		}
		
		if (!empty($vitals["isLeader"]))
		{
			$line = $vitals["isLeader"];
		}
		
		
		if (!empty($line))
		{
			$line = str_replace("(", "", $line);
			$line = str_replace(")", "", $line);
			
			$line = "<pstyle:CONF_NPS_" . $ts . "><cstyle:CONF_LEADER_" . $ts . ">" . $line . "<cstyle:>\x0D\x0A";
			
			$line = str_replace("*", "<cstyle:><cstyle:CONF_TIE_" . $ts . ">u", $line);
			
			$taggedText .= $line;
		}

		return $taggedText;
	}


	public function getTaggedStatsTitle_13TBB1_Base($data)
	{
		//if data is empty then return empty string
		if (trim($data) == '')
		{
			return '';
		}
		
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);

		$vitals = current(DataParsersSupport::parseCSV2Array($data));

		$return = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:7.5><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1><C\=0 M\=100 Y\=100 K\=0:COLOR:CMYK:Process:0,1,1,0>>\x0D\x0A"
			. "<dcs:DIAMOND" . $ts . "=<Nextstyle:DIAMOND" . $ts . "><ct:Medium><cs:4.000000><clig:0><cf:ITC Zapf Dingbats><cct:-1.000000><cc:C\=0 M\=100 Y\=100 K\=0><ctk:50><cbs:0.500000><cl:3.000000><cotfcalt:0>>\x0D\x0A";

		$title = "";
		if (isset($vitals["Title"]))
		{
			$title = $vitals["Title"];
		}
		else
		if (isset($vitals["Header"]))
		{
			$title = $vitals["Header"];
		}
		
		$return .= "<pstyle:><ph:0><ptr:226\,Right\,.\,0\,\;><prac:Black><pras:7.000000><prao:-1.620000><ct:85 Heavy><cs:5.000000><clig:0><cbs:0.750000><ccase:All Caps><cl:5.000000><cf:Helvetica Neue LT Std>"
				. $title . "\t" . "<ct:><cs:><clig:><cbs:><ccase:><cl:><cf:>";
		
		$hasDiamond = false;
		if (isset($vitals["isleader"]))
		{
			$vitals["isleader"] = str_ireplace("INLEADER", "LEAGUE LEADER IN ITALICS, TIE(D)", $vitals["isleader"]);

			if (stristr($vitals["isleader"], '(D)') !== false)
			{
				$vitals["isleader"] = str_ireplace('(D)', '', $vitals["isleader"]);
				$hasDiamond = true;
			}
			
			$return .= "<cc:C\=0 M\=100 Y\=100 K\=0><ct:67 Medium Condensed Oblique><cs:4.000000><clig:0><csw:0.100000><cbs:0.750000><ccase:All Caps><cl:5.000000><cf:Helvetica Neue LT Std>"
					. $vitals["isleader"] . "<cc:><ct:><cs:><clig:><csw:><cbs:><ccase:><cl:><cf:>";
		}
		
		if ($hasDiamond)
		{
			$return .= "<cstyle:DIAMOND" . $ts . "> F<cstyle:>";
		}
		
		$return .= "<ct:85 Heavy><cs:5.000000><clig:0><cbs:0.750000><ccase:All Caps><cl:5.000000><cf:Helvetica Neue LT Std>\x0D\x0A"
				. "<ct:><cs:><clig:><cbs:><ccase:><cl:><cf:><ph:><ptr:><prac:><pras:><prao:>";
		
		return $return;
	}

/*
	public static function getTaggedStats_13TBB1_Base($data, $cardVariableId)
	{
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);
		
		$horizontalScaling = array();
		
//		$horizontalScaling['RANCHO CUCAMONGA'] = '<chs:0.85>RANCHO CUCAMONGA<chs:>';
//		$horizontalScaling['MAHONING VALLEY'] = '<chs:0.85>MAHONING VALLEY<chs:>';
//		$horizontalScaling['SOUTHWEST MICHIGAN'] = '<chs:0.75>SOUTHWEST MICHIGAN<chs:>';
//		$horizontalScaling['COLORADO SPRINGS'] = '<chs:0.85>COLORADO SPRINGS<chs:>';
//		$horizontalScaling['SCRANTON/WILKESBARRE'] = '<chs:0.75>SCRANTON/WILKESBARRE<chs:>';

		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		
		//get the position of the player so that we know which styles to use (PITCHER or BATTER)
		$stylePlayerPos = "BATTER";
		$playerLegal = "";
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$stylePlayerPos = "PITCHER";
		}
		$playerLegal = strtoupper($cardSubject['legal']);

		//convert csv stats to tabbed stats line array
		$statsLines = explode("\n", trim(DataParsers::csvStatsToTabbedStats($data)));

		//get the stats count so we know which styles to use (1-18 or 18plus)
		$styleLineCount = "1-18";
		if (count($statsLines) > 18)
		{
			$styleLineCount = "18plus";
		}
		
		$isRookieStats = false;
		if ($playerLegal == "ROOKIE")// || count($statsLines) == 3)
		{
			$isRookieStats = true;	
			//$styleLineCount = "RK";
		}
		

		//the stats header
			
		$taggedStats = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:7.5><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 1-18=<Nextstyle:LL ITALIC RED 1-18><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 18plus=<Nextstyle:LL ITALIC RED 18plus><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:DIAMOND" . $ts . "=<Nextstyle:DIAMOND" . $ts . "><ct:Medium><cs:4.000000><clig:0><cf:ITC Zapf Dingbats><cct:-1.000000><cc:C\=0 M\=100 Y\=100 K\=0><ctk:50><cbs:0.500000><cl:3.000000><cotfcalt:0>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 1-18=<Nextstyle:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 1-18><ct:57 Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Char\,F\,0\,\;71\,Char\,F\,0\,\;82\,Char\,F\,0\,\;96\,Char\,.\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;162\,Char\,F\,0\,\;174\,Char\,F\,0\,\;187\,Char\,F\,0\,\;197\,Char\,F\,0\,\;212\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 1-18=<Nextstyle:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 1-18><ct:77 Bold Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;96\,Char\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 18plus=<Nextstyle:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 18plus><ct:57 Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Char\,F\,0\,\;71\,Char\,F\,0\,\;82\,Char\,F\,0\,\;96\,Char\,.\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;162\,Char\,F\,0\,\;174\,Char\,F\,0\,\;187\,Char\,F\,0\,\;197\,Char\,F\,0\,\;212\,Char\,F\,0\,\;225\,Char\,F\,0\,\;226\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 18plus=<Nextstyle:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 18plus><ct:77 Bold Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;96\,Char\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;226\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:STATS" . $ts . "\_BATTER 1-18=<Nextstyle:STATS\_BATTER\:STATS" . $ts . "\_BATTER 1-18><ct:57 Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Char\,F\,0\,\;72\,Char\,F\,0\,\;85\,Char\,F\,0\,\;99\,Char\,F\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;159\,Char\,F\,0\,\;171\,Char\,F\,0\,\;184\,Char\,F\,0\,\;196\,Char\,F\,0\,\;211\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 1-18=<Nextstyle:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 1-18><ct:77 Bold Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Right\,.\,0\,\;72\,Right\,.\,0\,\;85\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;159\,Right\,.\,0\,\;171\,Right\,.\,0\,\;184\,Right\,.\,0\,\;196\,Right\,.\,0\,\;211\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:STATS" . $ts . "\_BATTER 18plus=<Nextstyle:STATS\_BATTER\:STATS" . $ts . "\_BATTER 18plus><ct:57 Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Char\,F\,0\,\;72\,Char\,F\,0\,\;85\,Char\,F\,0\,\;99\,Char\,F\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;159\,Char\,F\,0\,\;171\,Char\,F\,0\,\;184\,Char\,F\,0\,\;196\,Char\,F\,0\,\;211\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 18plus=<Nextstyle:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 18plus><ct:77 Bold Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Right\,.\,0\,\;72\,Right\,.\,0\,\;85\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;159\,Right\,.\,0\,\;171\,Right\,.\,0\,\;184\,Right\,.\,0\,\;196\,Right\,.\,0\,\;211\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "";
			
		foreach ($statsLines as $key => $line)
		{
			$styleType = "STATS";
			
			if ($key == 0)
			{
				//skip header
				continue;
			}
			else if ($key == (count($statsLines) - 1))
			{
				//if last line
				$styleType = "CAREER";
				$line = str_replace("\t\t", "\t", $line);
			}
			else
			{
				if ($isRookieStats)
				{
					//this year, they actually put the team, so no asterisk is needed
					$line = substr($line, 0, strpos($line, "\t")) . "\t*" . substr($line, strpos($line, "\t"));
				}
			
				//any other line
				if (stristr($line, 'Did Not Play - Injured') !== false)
				{
					//if did not play
					$searchStrDNP = 'Did Not Play - Injured';
					$line = str_replace("\t-\t", "\t\t", $line); //remove dashes in between tabs
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				if (stristr($line, 'Did Not Play') !== false)
				{
					//if did not play
					$searchStrDNP = 'Did Not Play';
					$line = str_replace("-", "", $line); //remove dashes in between tabs
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				{
					//otherwise process as normal
					$line = InDesignTaggedText::addTagsToStatsLine($line, "<cstyle:LL ITALIC RED " . $styleLineCount . ">", "<cstyle:DIAMOND" . $ts . ">F<cstyle:>");
				}
				
				//shorten  long names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

			}

			$taggedStats .= "<pstyle:STATS\_" . $stylePlayerPos . "\:" . $styleType . $ts . "\_" . $stylePlayerPos . " " . $styleLineCount . ">";
			$taggedStats .= $line;
			$taggedStats .= "\x0D\x0A";
		}
		
		return $taggedStats;

	}
*/

	public static function getTaggedStats_13TBB1_Base($data, $cardVariableId)
	{
		//add a timestamp to each style to ensure unique styles for this block of tagged text
		//use microtime because we may generate two files in less than one second
		$ts = microtime(1);
		
		$horizontalScaling = array();
		
//		$horizontalScaling['RANCHO CUCAMONGA'] = '<chs:0.85>RANCHO CUCAMONGA<chs:>';
//		$horizontalScaling['MAHONING VALLEY'] = '<chs:0.85>MAHONING VALLEY<chs:>';
//		$horizontalScaling['SOUTHWEST MICHIGAN'] = '<chs:0.75>SOUTHWEST MICHIGAN<chs:>';
//		$horizontalScaling['COLORADO SPRINGS'] = '<chs:0.85>COLORADO SPRINGS<chs:>';
//		$horizontalScaling['SCRANTON/WILKESBARRE'] = '<chs:0.75>SCRANTON/WILKESBARRE<chs:>';

		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		
		//get the position of the player so that we know which styles to use (PITCHER or BATTER)
		$stylePlayerPos = "BATTER";
		$playerLegal = "";
		$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
		if (strtoupper(trim($cardSubject['position'])) == 'P')
		{
			$stylePlayerPos = "PITCHER";
		}
		$playerLegal = strtoupper($cardSubject['legal']);

		//convert csv stats to tabbed stats line array
		$statsLines = explode("\n", trim(DataParsers::csvStatsToTabbedStats($data)));

		//get the stats count so we know which styles to use (1-18 or 18plus)
		$styleLineCount = "1-18";
		if (count($statsLines) > 18)
		{
			$styleLineCount = "18plus";
		}
		
		$isRookieStats = false;
		if ($playerLegal == "ROOKIE")// || count($statsLines) == 3)
		{
			$isRookieStats = true;	
			//$styleLineCount = "RK";
		}
		

		//the stats header
			
		$taggedStats = "<UNICODE-WIN>\x0D\x0A"
			. "<vsn:7.5><fset:InDesign-Roman><ctable:=<Black:COLOR:CMYK:Process:0,0,0,1>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 1-18=<Nextstyle:LL ITALIC RED 1-18><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:LL ITALIC RED 18plus=<Nextstyle:LL ITALIC RED 18plus><cc:C\=0 M\=100 Y\=100 K\=0><ct:47 Light Condensed Oblique>>\x0D\x0A"
			. "<dcs:DIAMOND" . $ts . "=<Nextstyle:DIAMOND" . $ts . "><ct:Medium><cs:4.000000><clig:0><cf:ITC Zapf Dingbats><cct:-1.000000><cc:C\=0 M\=100 Y\=100 K\=0><ctk:50><cbs:0.500000><cl:3.000000><cotfcalt:0>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 1-18=<Nextstyle:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 1-18><ct:57 Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Char\,F\,0\,\;71\,Char\,F\,0\,\;82\,Char\,F\,0\,\;96\,Char\,.\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;162\,Char\,F\,0\,\;174\,Char\,F\,0\,\;187\,Char\,F\,0\,\;197\,Char\,F\,0\,\;212\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 1-18=<Nextstyle:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 1-18><ct:77 Bold Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;96\,Char\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 18plus=<Nextstyle:STATS\_PITCHER\:STATS" . $ts . "\_PITCHER 18plus><ct:57 Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Char\,F\,0\,\;71\,Char\,F\,0\,\;82\,Char\,F\,0\,\;96\,Char\,.\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;162\,Char\,F\,0\,\;174\,Char\,F\,0\,\;187\,Char\,F\,0\,\;197\,Char\,F\,0\,\;212\,Char\,F\,0\,\;225\,Char\,F\,0\,\;226\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 18plus=<Nextstyle:STATS\_PITCHER\:CAREER" . $ts . "\_PITCHER 18plus><ct:77 Bold Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;60\,Right\,.\,0\,\;71\,Right\,.\,0\,\;82\,Right\,.\,0\,\;96\,Char\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;162\,Right\,.\,0\,\;174\,Right\,.\,0\,\;187\,Right\,.\,0\,\;197\,Right\,.\,0\,\;212\,Right\,.\,0\,\;225\,Right\,.\,0\,\;226\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:STATS" . $ts . "\_BATTER 1-18=<Nextstyle:STATS\_BATTER\:STATS" . $ts . "\_BATTER 1-18><ct:57 Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Char\,F\,0\,\;72\,Char\,F\,0\,\;85\,Char\,F\,0\,\;99\,Char\,F\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;159\,Char\,F\,0\,\;171\,Char\,F\,0\,\;184\,Char\,F\,0\,\;196\,Char\,F\,0\,\;211\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 1-18=<Nextstyle:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 1-18><ct:77 Bold Condensed><cs:4.750000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Right\,.\,0\,\;72\,Right\,.\,0\,\;85\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;159\,Right\,.\,0\,\;171\,Right\,.\,0\,\;184\,Right\,.\,0\,\;196\,Right\,.\,0\,\;211\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:STATS" . $ts . "\_BATTER 18plus=<Nextstyle:STATS\_BATTER\:STATS" . $ts . "\_BATTER 18plus><ct:57 Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Char\,F\,0\,\;72\,Char\,F\,0\,\;85\,Char\,F\,0\,\;99\,Char\,F\,0\,\;111\,Char\,F\,0\,\;123\,Char\,F\,0\,\;135\,Char\,F\,0\,\;148\,Char\,F\,0\,\;159\,Char\,F\,0\,\;171\,Char\,F\,0\,\;184\,Char\,F\,0\,\;196\,Char\,F\,0\,\;211\,Char\,F\,0\,\;225\,Char\,F\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.500000><prat:100.000000><prao:9.000000><prbc:Black><prbs:0.250000><prbt:50.000000><prbo:0.450000><prbon:1><pta:JustifyLeft>>\x0D\x0A"
			. "<dps:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 18plus=<Nextstyle:STATS\_BATTER\:CAREER" . $ts . "\_BATTER 18plus><ct:77 Bold Condensed><cs:4.000000><clig:0><ccase:All Caps><pli:1.000000><cl:3.000000><ph:0><ptr:8\,Left\,.\,0\,\;59\,Right\,.\,0\,\;72\,Right\,.\,0\,\;85\,Right\,.\,0\,\;99\,Right\,.\,0\,\;111\,Right\,.\,0\,\;123\,Right\,.\,0\,\;135\,Right\,.\,0\,\;148\,Right\,.\,0\,\;159\,Right\,.\,0\,\;171\,Right\,.\,0\,\;184\,Right\,.\,0\,\;196\,Right\,.\,0\,\;211\,Right\,.\,0\,\;225\,Right\,.\,0\,\;><cf:Helvetica Neue LT Std><pmaws:1.500000><pmiws:1.000000><pmaxl:0.150000><prac:Black><pras:0.250000><prat:30.000000><prao:-0.900000><pta:JustifyLeft>>\x0D\x0A"
			. "";
			
		foreach ($statsLines as $key => $line)
		{
			$styleType = "STATS";
			
			if ($key == 0)
			{
				//skip header
				continue;
			}
			else if ($key == (count($statsLines) - 1))
			{
				//if last line
				$styleType = "CAREER";
				$line = str_replace("\t\t", "\t", $line);
			}
			else
			{
				if ($isRookieStats)
				{
					//this year, they actually put the team, so no asterisk is needed
					$line = substr($line, 0, strpos($line, "\t")) . "\t*" . substr($line, strpos($line, "\t"));
				}
			
				//any other line
				if (stristr($line, 'Did Not Play - Injured') !== false)
				{
					//if did not play
					$searchStrDNP = 'Did Not Play - Injured';
					$line = str_replace("\t-\t", "\t\t", $line); //remove dashes in between tabs
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				if (stristr($line, 'Did Not Play - Retired') !== false)		// added 2/15/13 Marco
				{
					//if did not play
					$searchStrDNP = 'Did Not Play - Retired';
					$line = str_replace("\t-\t", "\t\t", $line); //remove dashes in between tabs
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				if (stristr($line, 'Did Not Play') !== false)
				{
					//if did not play
					$searchStrDNP = 'Did Not Play';
					$line = str_replace("-", "", $line); //remove dashes in between tabs
					$line = substr($line, 0, (stripos($line, $searchStrDNP) + strlen($searchStrDNP)));
					$line = str_ireplace($searchStrDNP, "\t\t\t\t\t" . $searchStrDNP, $line);
				}
				else
				{
					//otherwise process as normal
					$line = InDesignTaggedText::addTagsToStatsLine($line, "<cstyle:LL ITALIC RED " . $styleLineCount . ">", "<cstyle:DIAMOND" . $ts . ">F<cstyle:>");
				}
				
				//shorten  long names
				foreach ($horizontalScaling as $oldStr => $newStr)
				{
					if (stristr($line, $oldStr) !== false)
					{
						$line = str_ireplace($oldStr, $newStr, $line);
					}
				}

			}

			$taggedStats .= "<pstyle:STATS\_" . $stylePlayerPos . "\:" . $styleType . $ts . "\_" . $stylePlayerPos . " " . $styleLineCount . ">";
			$taggedStats .= $line;
			$taggedStats .= "\x0D\x0A";
		}
		
		return $taggedStats;

	}

}












?>