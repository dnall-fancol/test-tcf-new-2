<?php
/*split on return and Keep first two lines

%!Adobe-FontList 1.13
%Locale:0x409


then split

fonts = explode on %BeginFont

foreach fonts as font

	find FontType:Invalid
		flag
		if font type invalid change to Type1 (default for now unless the replacement font is true type)
		then regex for file name (?<=OutlineFileName:)(.{1,})\/[A-Z]{1,}-?[A-Z]{1,}$
		
		list all fonts by name in a select list
		
user makes selection then packages all fonts


192.168.14.202/Topps_XMPie_Fonts


//192.168.14.202/main

*/

function find($dir, $pattern){
    $dir = escapeshellcmd($dir);
    $files = glob("$dir/$pattern");
    foreach (glob("$dir/{.[^.]*,*}", GLOB_BRACE|GLOB_ONLYDIR) as $sub_dir){
        $arr   = find($sub_dir, $pattern);  // resursive call
        $files = array_merge($files, $arr); // merge array with files from subdirectory
    }
    return $files;
}

$masterFontsDir = "//192.168.14.202/masteritems/Topps_XMPie_Fonts/";
$fontSearch = "10Minutes.otf";
$masterFonts = find($masterFontsDir,$fontSearch);
echo var_dump($masterFonts);




if($_POST)
{




	if(isset($_POST["createplan"]))
	{
		CreateNewPlan();

        $desPlanFilename = basename($_POST['desplan']);

        if (substr($desPlanFilename, -5) !== '.plan') {
            die('Bad file name provided.');
        }

        echo "NEW PLAN CREATED <a href='../MultiPlanManager/plan_DL.php?filename=" . $desPlanFilename . "'>Download</a>";
	}
	else
	if($_POST['submit']=="Submit")
	{
		$adobeFntLst = file_get_contents($_FILES["adobeFntLst"]["tmp_name"]);
		
		$fntLstHeader = explode("\n",$adobeFntLst);
		$fntLstHeader = $fntLstHeader[0]."\n<br/>".$fntLstHeader[1]."\n\n";
		echo $fntLstHeader;
		
		
		
		$fonts = explode("%BeginFont",$adobeFntLst);
		
		//foreach($fonts as $font)
		//{
			
		//}
		
		//echo "yesy";
		
		$masterFontsDir = "//192.168.14.202/masteritems/Topps_XMPie_Fonts/";
		$fontSearch = "10Minutes.otf";
		$masterFonts = find($masterFontsDir,$fontSearch);
		echo var_dump($masterFonts);
		
		
	
		$fontselect = "<select name='select'>";
	
		foreach($masterFonts as $masterFont)
		{
			$masterFontName = str_replace($masterFontsDir,"",$masterFont);
			echo $masterFontName."<br/>";
			//<option value="value1">Value 1</option> 
		}

		
	}
}
?>
<form method="post" enctype="multipart/form-data">
			<input id="adobeFntLst" type="file"  name="adobeFntLst" >
			<input id="submit" type="submit" name="submit" value="Submit">
</form>
