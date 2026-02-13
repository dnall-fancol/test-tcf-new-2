<?php
require_once('../login/loginChecker.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en-AU">
<head align='left'>
 <title>Compile Ador Info by Project</title>
 <meta http-equiv="content-type" content="application/xhtml; charset=UTF-8" />
 <link rel="stylesheet" type="text/css" href="plantools_style.css" media="screen, tv, projection" />



<div align='left' id="container">
  <div id="logo">
    <h1><span class="pink">plan</span>tools</h1>
  </div>
 
 
  <div class="br"></div>

 <div align='left' id="navlist">
<ul>
<li><a href="#" class="active">ador search</a></li>
<li><a href="#">plan pickup</a></li>
</ul>
</div>




</head>
<body>


<script type="text/javascript">
function caps(id)
	{
		document.getElementById(id).value = document.getElementById(id).value.toUpperCase();
	}
</script>


  
  

    <div class="active" id="content">
      <table align="center" cellpadding="0" cellspacing="0" width="auto">
        <form action="performPlanPickup.php" method="get">
          <tr>
            <tdA height="10" colspan='1' align='center'> Search Project for Ador data: </tdA>
            <tdA colspan='1' align='center'><input type="text" name="srcPROJECT" /></tdA>
            <tdA height="10" colspan='1' align='center'>
				<input type="submit" size="15" onclick="caps('PROJECT');"/>
            	
			</tdA>
          </tr>
        </form>
      </table>
    </div>
    <div class='active' id='content'>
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


if($_GET)
{
$projectReference = strtoupper($_GET['srcPROJECT']);

    if (!ctype_alnum($_GET['srcPROJECT'])) {
        die('Error: Project code not formatted correctly.');
    }

$SourceplanFile = '//192.168.14.202/main/t/topps/CARDS/' . $_GET['srcPROJECT'] . '/' . $_GET['srcPROJECT'] . '.plan';
$DestinationplanFile = '//192.168.14.202/main/t/topps/CARDS/' . $_GET['srcPROJECT'] . '/' . "test" . '.plan';
$DestinationplanFileTXT = '//192.168.14.202/main/t/topps/CARDS/' . $_GET['srcPROJECT'] . '/' . "test" . '.txt';

			
//$VARIABLE_CSV = $dirDestination . $projectReference . "_AdorLIST.csv";
$newplan_Handle = fopen($DestinationplanFile, 'w') or die("can't open file");
$newplanTEMP_Handle = fopen($DestinationplanFileTXT, 'w') or die("can't open file");
$SourceplanContents = planCoderLoader($SourceplanFile,"IMPORT");

//$NewplanContents = str_replace("@{Topps_Card_ID_Format}=&quot;", "|-&gt;[Topps_Card_ID]=&quot;000", $strvar)."ASDFASDFA"; 
//$NewplanContents = str_replace("Topps", "CATS", $strvar)."ASDFASDFA";

fwrite($newplanTEMP_Handle, $SourceplanContents);
$SourceContents = file_get_contents($DestinationplanFileTXT, NULL, NULL, 2, 1000000);
$NewContents = str_replace("Topps", "CATS", $SourceContents);
//$NewContents = str_replace(">", "CATS", $NewContents)."ASDFASDFA";
//$NewContents = str_replace("/", "CATS", $NewContents)."ASDFASDFA";
//$NewContents = str_replace("{", "CATS", $NewContents)."ASDFASDFA";
//$NewContents = str_replace("}", "CATS", $NewContents)."ASDFASDFA";
$NewContents = str_replace("Topps", "CATS", $NewContents);
fclose($newplanTEMP_Handle);




fwrite($newplan_Handle, $NewContents);
fclose($newplan_Handle);



//$NewplanContents = $SourceplanContents;
//$pattern = '/@{Topps_Card_ID_Format} ?= ?&quot;/i';
//$strvar = (string) $NewplanContents;
//$search = array("@{Topps_Card_ID_Format}= &quot;","@{Topps_Card_ID_Format} =&quot;","@{Topps_Card_ID_Format} = &quot;","|-&gt;[Topps_Card_ID]=&quot;","|-&gt;[Topps_Card_ID]= &quot;","|-&gt;[Topps_Card_ID] =&quot;");


//$NewplanContents = str_replace("@{Topps_Card_ID_Format}=&quot;", "|-&gt;[Topps_Card_ID]=&quot;000", $strvar)."ASDFASDFA"; 
//$NewplanContents = str_replace("Topps", "CATS", $strvar)."ASDFASDFA"; 



echo $NewContents;


//echo "<BR>". $strvar;
}

/*
$NameRegex = '/(?<=Src=")\d{2}.+(?=")/i';
$template = preg_match($NameRegex, $xmlAs_String, $TemplateMatches);
$ProjectCodeRegex = '/(?<=Src=")\d{2}.{4}(?=_)/i';
$Project = preg_match($ProjectCodeRegex, $xmlAs_String, $ProjectMatches);

$REQUIRED_OBJECTS = $xml->REQ_DYNOBJ_DESCS->children();

echo "<table align='center' cellpadding='10' cellspacing='0' width='auto'><tr><td width='auto' cellpadding='10' height='23' colspan='2' align='center' bgcolor='#FFFFFF' color='#FFFFFF' border-style='solid' border-width='5px' border-color='#C4628F'>Adors Used in the ".$xml->DESIGN_REF['Src']." Template</td></tr><tr><td height='21' width='auto' bgcolor='#666666' align='center'>Name</td><td width='auto' bgcolor='#666666' align='center'>Type</td></tr>";

foreach($REQUIRED_OBJECTS as $adors)
{
	echo "<tr><td height='21' colspan='1' align='center' border-style='solid' border-width='2px' border-color='#f4fff4'>".$adors['Name']."</td><td colspan='1' align='center'>".$adors['Type']."</td></tr>";      
}
	echo "</table><br><br>";

$adorlistCSV = "PLAN,ADOR,TYPE,TEMPLATE\n";
	
	
	foreach($REQUIRED_OBJECTS as $adors)
{
	//For each ador array in $adors echo its name followed by its type
	$adorlistCSV .=  implode('' ,$ProjectMatches).",".$adors['Name'].",".$adors['Type'].",".$xml->DESIGN_REF['Src']."\n";
	$adorlistdisplay .=  implode('' ,$ProjectMatches).",".$adors['Name'].",".$adors['Type'].",".$xml->DESIGN_REF['Src']."\n<BR>";
	

}


}
fwrite($VARIABLE_CSVHandle, $adorlistCSV);
fclose($VARIABLE_CSVHandle);
echo "<br><br><br><br>CSV has been output to -- \\desktopserver\main\\t\\topps\CARDS\\" . $projectReference .'\\'. $projectReference . "_AdorLIST.csv" . "<br>Preview Below:<br><br>".$adorlistdisplay."<br><br><br><br><br><br><br><br>";
}
*/

?>

	  

</div>
</body>

</html>