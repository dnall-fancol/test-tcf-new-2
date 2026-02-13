<?php
function planCoderLoader($planfile,$coding)
{
					if($coding=="IMPORT")
					{
						$rawPlan = str_replace("unicode","UTF-8",mb_convert_encoding(file_get_contents($planfile),"UTF-8","unicode"));
						$outputPlanXML = simplexml_load_string($rawPlan);
						return $outputPlanXML;
					}
					if($coding=="EXPORT")
					{
						$planExport_for_write = mb_convert_encoding(str_replace("UTF-8","unicode",$planfile->asXML()),"unicode","UTF-8");
						return $planExport_for_write;
					}
}

function generatePlanDisplay($planXML,$srcdes)
{
					$return="";
					foreach ($planXML->CONTENT_OBJECTS_LIST->CONTENT_OBJECT as $child)
					{
						$groupDisplaysingle = "";
						$checkGrouping = $child->PROPERTIES_LIST;
						if($checkGrouping=="")
						{
							$groupDisplaysingle .= "<li adortype='".$child->attributes()->Type."' originplan='" .$srcdes. "' adorname='".strtoupper($child->attributes()->Name)."' assignment='".htmlentities($child->ASSIGNMENT)."'>" .$child->attributes()->Name."</li>";
						}
					   	$return .= $groupDisplaysingle;
					}
					
					foreach ($planXML->CONTENT_OBJECTS_LIST->GROUP as $child)
					{
						$groupID=$child->attributes()->ID;
						$Adors = $planXML->xpath(sprintf('/P_PLAN/CONTENT_OBJECTS_LIST/CONTENT_OBJECT/PROPERTIES_LIST/PROPERTY[@Value="%s"]', $groupID));
	   					$groupDisplay = "<li item-expanded='true' originplan='" .$srcdes. "' groupid='".$groupID."' groupname='".strtoupper($child->attributes()->Name)."' id='".$srcdes.$child->attributes()->Name."'>".$child->attributes()->Name."<ul>";
						
						$i=0;
						while($i < count($Adors))
						{
							$parentnodePROPLIST = current($Adors[$i]->xpath('parent::*'));
							$parentnodeCONTOBJ = current($parentnodePROPLIST->xpath('parent::*'));
							$groupDisplay .= "<li item-level='1' adortype='".$parentnodeCONTOBJ->attributes()->Type."' originplan='" .$srcdes. "' adorname='".strtoupper($parentnodeCONTOBJ->attributes()->Name)."' assignment='".htmlentities($parentnodeCONTOBJ->ASSIGNMENT)."'>".$parentnodeCONTOBJ->attributes()->Name."</li>";
							$i++;
						}
					   	$return .= $groupDisplay."</ul></li>";
					}
					return $return;
}

function CreateNewPlan()
{
	$srcplan = basename($_POST['srcplan']);
	$desplan = basename($_POST['desplan']);

	if (substr($srcplan, -5) !== '.plan' || substr($desplan, -5) !== '.plan') {
		die('Invalid file names');
	}

	$SourcePlan_temp = "../MultiPlanManager/plan_temp/src_temp/" . $srcplan;
	$TargetPlan_temp = "../MultiPlanManager/plan_temp/des_temp/" . $desplan;
	
	$SourcePlanXML = planCoderLoader($SourcePlan_temp,"IMPORT");
	$TargetPlanXML = planCoderLoader($TargetPlan_temp,"IMPORT");
	$OutputPlanXML = planCoderLoader($TargetPlan_temp,"IMPORT");;

	//empty the content object list
	$OutputPlanXML->CONTENT_OBJECTS_LIST ="";
	$adorsArray = explode("||",substr($_POST['adors'],2));
	$groupsArray = explode("||",substr($_POST['groups'],2));

	echo "<textarea>";
	print_r($adorsArray);
	echo "</textarea><br>";
	
	foreach($adorsArray as $ador)
	{
		$ador = explode("|",$ador);
		
		$path = "/P_PLAN/CONTENT_OBJECTS_LIST/CONTENT_OBJECT[@Name='".$ador[0]."']";
		
		if(!isset($ador[2])){
			echo "Issue with ador, Direction not set";
			echo print_r($ador);
			die();
		}
		
		if($ador[2]=="src")
		{
			$getAdor = $SourcePlanXML->xpath($path);
		}
		else
		{
			$getAdor = $TargetPlanXML->xpath($path);
		}
		
		$newADORtarget = $OutputPlanXML->CONTENT_OBJECTS_LIST->addChild('CONTENT_OBJECT');
		$newADORtarget->addAttribute('Name', $getAdor[0]->attributes()->Name);
		$newADORtarget->addAttribute('Type', $getAdor[0]->attributes()->Type);
		$newADORtarget->addAttribute('ContentSource', $getAdor[0]->attributes()->ContentSource);
		$newADORtarget->addAttribute('ExpressionType', $getAdor[0]->attributes()->ExpressionType);
		$newADORtarget->addChild('ASSIGNMENT',htmlspecialchars($getAdor[0]->ASSIGNMENT));
		$newADORtarget->addChild('WRITE_ASSIGNMENT');
		

		if( $ador[1]!="null" && $ador[1]!=null && $ador[1]!=0)
		{
			$newADORtarget->addChild('PROPERTIES_LIST');
			$newADORtarget->PROPERTIES_LIST->addChild('PROPERTY');
			$newADORtarget->PROPERTIES_LIST->PROPERTY->addAttribute('Name', "ParentID");
			$newADORtarget->PROPERTIES_LIST->PROPERTY->addAttribute('Value', $ador[1]);
		}

	}
	
	foreach($groupsArray as $group)
	{
		$group = explode("|",$group);
		$newGROUPtarget = $OutputPlanXML->CONTENT_OBJECTS_LIST->addChild('GROUP');
		$newGROUPtarget->addAttribute('ID', $group[1]);
		$newGROUPtarget->addAttribute('Name', $group[0]);
	}
	
	$outXMLstring = planCoderLoader($OutputPlanXML,"EXPORT");
	file_put_contents("../MultiPlanManager/plan_temp/generated_plans/".$desplan,$outXMLstring);
	
}









function generate()
{
	$return = "";

//$return .= var_dump($_POST)."<br><br><br>";

$return .= var_dump($_FILES)."<br><br><br>";

$adorsArray = explode("||",substr($_POST['adors'],2));
$groupsArray = explode("||",substr($_POST['groups'],2));


foreach($adorsArray as $ador)
{
	$ador = explode("|",$ador);
	$return .= $ador[0]." - name                 ".$ador[1]." group name ----originplan-----".$ador[2]."<br>";
}

$return .= "<br><br><br>";

foreach($groupsArray as $group)
{
	$group = explode("|",$group);
	$return .= $group[0]." - name ".$group[1]." group name<br>";
}
return $return;
}





















?>

