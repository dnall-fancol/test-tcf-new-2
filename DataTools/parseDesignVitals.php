<?php

if (!function_exists('parse_design')){
function parse_design($design,$isPitcher)
{
$design = trim($design);
$design = preg_replace('/(SIGNED)/',"DRAFTED",$design);
$design = preg_replace('/(Signed)/',"Drafted",$design);
$design = preg_replace('/(Signed)/',"Drafted",$design);
$bats_location = strpos($design,"Bats");
$bats_location .= strpos($design,"BATS");
$bats_location .= strpos($design,"BT:");
$throws_location = strpos($design,"Throws");
$throws_location .= strpos($design,"THROWS");
$throws_location .= strpos($design,"TH:");

if($throws_location<$bats_location)
{
	$design = preg_replace('/(Bats)/',"Thr~~ows",$design);
	$design = preg_replace('/(BATS)/',"THR~~OWS",$design);
	$design = preg_replace('/(BT:)/',"T~~H:",$design);
	$design = preg_replace('/(Throws)/',"Bats",$design);
	$design = preg_replace('/(THROWS)/',"BATS",$design);
	$design = preg_replace('/(TH:)/',"BT:",$design);
	$design = str_replace("~~","",$design);
}


		/************************************************************************
					Field Name Tail (: )
		*************************************************************************/

$fieldNmTail = array(
				"height" => '/(?<=HEIGHT):(?=\S)/i',
				"weight" => '/(?<=WEIGHT):(?=\S)/i',
				"bats" => '/(?<=BATS):(?=\S)/i',
				"throws" => '/(?<=THROWS):(?=\S)/i',
				"born" => '/(?<=BORN|BIRTHDATE):(?=\S)/i',
				"drafted" => '/(?<=DRAFTED|DRAFT):(?=\S)/i',
				"acquired" => '/(?<=ACQUIRED|ACQ):(?=\S)/i',
				"home" => '/(?<=HOME):(?=\S)/i',
				"college" => '/(?<=COL|COLLEGE):(?=\S)/i',
				"yrspro" => '/(?<=YRS PRO|YEARS PRO):(?=\S)/i',
				"twitter" => '/(?<=TWITTER):(?=\S)/i',
				"age" => '/(?<=AGE):(?=\S)/i',
				"highschool" => '/(?<=HIGH SCHOOL):(?=\S)/i',
				);

$design = preg_replace($fieldNmTail,": ",$design);






		/************************************************************************
					Field Names (search)
		*************************************************************************/

$searches = array(
				"height_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=HT: |HEIGHT: |HGT: )/i',
				"height" => '/(HT: |HEIGHT: |HGT: )/i',
				"weight_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=WT: |WEIGHT: |WGT: )/i',
				"weight" => '/(WT: |WEIGHT: |WGT: )/i',
				"bats_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=BATS: )/i',
				"bats" => '/(BATS: )/i',
				"throws_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=THROWS: )/i',
				"throws" => '/(THROWS: )/i',
				"born_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=BORN: |BIRTHDATE: )/i',
				"born" => '/(BORN: |BIRTHDATE: )/i',
				"drafted_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=DRAFTED: |DRAFT: )/i',
				"drafted" => '/(DRAFTED: |DRAFT: )/i',
				"acquired_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=ACQUIRED: |ACQ: )/i',
				"acquired" => '/(ACQUIRED: |ACQ: )/i',
				"home_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=HOME: )/i',
				"home" => '/(HOME: )/i',
				"college_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=COL: |COLLEGE: )/i',
				"college" => '/(COL: |COLLEGE: )/i',
				"yrspro_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=YRS PRO: |YEARS PRO: )/i',
				"yrspro" => '/(YRS PRO: |YEARS PRO: )/i',
				"twitter_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=TWITTER: )/i',
				"twitter" => '/(TWITTER: )/i',
				"age_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=AGE: )/i',
				"age" => '/(AGE: )/i',
				"highschool_sep" => '/[^A-Z0-9”"@\?]+(\r\n|\r|\n|\t)?(?=HIGH SCHOOL: )/i',
				"highschool" => '/(HIGH SCHOOL: )/i',
				);
				
foreach($searches as $search => $pattern)
{
	preg_match($pattern,$design,$matches);
	
	if($matches)
	{
		$result = str_replace("\r\n","\n",$matches[0]);
		$result = str_replace(" \n","\n",$result);
		//$result = preg_replace('/ {4,}/',"\t",$result);
	}
	else
	{
		$result = null;
	}
	
	
	${$search}=array(
					"result"=>$result,
					"location"=>strpos($design,$result),
					"rank"=>null,					
					"name"=>$search,
					);
}

		/************************************************************************
					Field Names (array)
		*************************************************************************/

$vitals_parse = array(
				"height" => $height,
				"weight" => $weight,
				"bats" => $bats,
				"throws" => $throws,
				"born" => $born,
				"drafted" => $drafted,
				"acquired" => $acquired,
				"home" => $home,
				"college" => $college,
				"yrspro" => $yrspro,
				"twitter" => $twitter,
				"age" => $age,
				"highschool" => $highschool,
				);
$rank="";
foreach($vitals_parse as $field)
{
		$r=0;
		
		/************************************************************************
					Field Names (processing)
		*************************************************************************/
		
		if($field['location']>$height['location'] && $height['result']!=null)$r++;
		if($field['location']>$weight['location'] && $weight['result']!=null)$r++;
		if($field['location']>$bats['location'] && $bats['result']!=null)$r++;
		if($field['location']>$throws['location'] && $throws['result']!=null)$r++;
		if($field['location']>$born['location'] && $born['result']!=null)$r++;
		if($field['location']>$drafted['location'] && $drafted['result']!=null)$r++;
		if($field['location']>$acquired['location'] && $acquired['result']!=null)$r++;
		if($field['location']>$home['location'] && $home['result']!=null)$r++;
		if($field['location']>$college['location'] && $college['result']!=null)$r++;
		if($field['location']>$yrspro['location'] && $yrspro['result']!=null)$r++;
		if($field['location']>$twitter['location'] && $twitter['result']!=null)$r++;
		if($field['location']>$age['location'] && $age['result']!=null)$r++;
		if($field['location']>$highschool['location'] && $highschool['result']!=null)$r++;
		if((string)$field['location']=="0")
		{
			$vitals_parse[$field['name']]['rank']= 1;
		}
		else
		if($field['location']!=false)
		{
			$vitals_parse[$field['name']]['rank']= $r+1;
		}
		else
		{
			$vitals_parse[$field['name']]['rank']= null;	
		}
		
		if($field['result']!=null)$rank[$vitals_parse[$field['name']]['rank']] = $field['name'];
}
ksort($rank);

if($isPitcher)
{
	//flip rank array (1=>bats - bats=>1)
	$rank_flip = array_flip($rank);
	
	//store bats rank
	$bats_r=$rank_flip['bats'];
	$bats_sep_old=$bats_sep['result'];
	
	//store throws rank
	$throws_r=$rank_flip['throws'];
	$throws_sep_old=$throws_sep['result'];
	
	//assign bats the throw rank
	$rank_flip['bats']=$throws_r;
	$bats_sep['result']=$throws_sep_old;
	
	//assign throws the bats rank
	$rank_flip['throws']=$bats_r;
	$throws_sep['result']=$bats_sep_old;
	
	//flip array back and store in new array
	$new_rank=array_flip($rank_flip);
	
	//sort the new array by rank
	ksort($new_rank);
	
	//replace old rank array with new rank array and continue with parsing
	$rank = $new_rank;
}

$new_vitals="";
foreach($rank as $field_name)
{
	$new_vitals .= ${$field_name."_sep"}['result'].${$field_name}['result']."value_".$field_name;
}
return $new_vitals;

}}

?>