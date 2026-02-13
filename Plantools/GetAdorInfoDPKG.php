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
<div id="main">
<body>


<script type="text/javascript">
function caps(id)
	{
		document.getElementById(id).value = document.getElementById(id).value.toUpperCase();
	}
</script>


  
  
  <div id="main">
    <h3>&nbsp;</h3>
    <h3>&nbsp;</h3>
    <h3>&nbsp;</h3>
    <h3>&nbsp;</h3>
    <h3>&rsaquo; Ador <span class="br">Search</span></h3>
    <p>&nbsp;</p>
    <div class="active" id="content">
      <table align="center" cellpadding="0" cellspacing="0" width="auto">
        <form action="GetAdorInfoDPKG.php" method="get">
          <tr>
            <tdA height="10" colspan='1' align='center'> Search Project for Ador data: </tdA>
            <tdA colspan='1' align='center'><input type="text" name="PROJECT" /></tdA>
            <tdA height="10" colspan='1' align='center'>
				<input type="submit" size="15" onclick="caps('PROJECT');"/>
            	
			</tdA>
          </tr>
        </form>
      </table>
    </div>
    <div class='active' id='content'>
<?php

if($_GET)
{
    if (!ctype_alnum($_GET['PROJECT'])) {
        die('Error: Project code not formatted correctly.');
    }

$projectReference = strtoupper($_GET['PROJECT']);

$dir = '//192.168.14.202/main/t/topps/CARDS/' . $_GET['PROJECT'] . '/' . $_GET['PROJECT'] . '_Templates';
$dirDestination = '//192.168.14.202/main/t/topps/CARDS/' . strtoupper($_GET['PROJECT']) . '/';
$pattern = "*[a-zA-Z].dpkg";

function find($dir, $pattern){
    $dir = escapeshellcmd($dir);
    $files = glob("$dir/$pattern");
    foreach (glob("$dir/{.[^.]*,*}", GLOB_BRACE|GLOB_ONLYDIR) as $sub_dir){
        $arr   = find($sub_dir, $pattern);  // resursive call
        $files = array_merge($files, $arr); // merge array with files from subdirectory
    }
    return $files;
}

$DPKG_DIR_array = find($dir,$pattern);
			
$VARIABLE_CSV = $dirDestination . $projectReference . "_AdorLIST.csv";
$VARIABLE_CSVHandle = fopen($VARIABLE_CSV, 'w') or die("can't open file");

$adorlistCSV = "PLAN,ADOR,TYPE,TEMPLATE\n";
$adorlistdisplay = "PLAN,ADOR,TYPE,TEMPLATE\n<BR>";

echo "<strong>".strtoupper($_GET['PROJECT'])."</strong><br><br>";

foreach($DPKG_DIR_array as $DPKG)
{
	$filelocation = file_get_contents('zip://'.$DPKG.'#Document/xmpie.sig');
if (($filelocation))
{
    $xml = simplexml_load_string($filelocation);
	$xmlbody = $xml->DESIGN_REF->attributes()->Src[0];
	$xmlAs_String = strip_tags($xmlbody->asXML());
}
 else
{
    exit('Failed to open load xml.');
}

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


?>

	  
    </div>
    <br />
    <br />
    <p>&nbsp;</p>
  </div>
  <div class="br"></div>
  <div id="footer"> <br />
  </div>
</div>
</body>
</div>
</html>