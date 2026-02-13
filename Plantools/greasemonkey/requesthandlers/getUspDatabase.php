<?php
exit();
$databaseName = "";
$jobNumber = "";
$cell = "";
$cellPattern = "/(?<=Cell )\d{3}/i";

	if(!empty($_GET["dbname"]))
	{
		$databaseName = $_GET["dbname"];
		$jobNumber = substr(str_replace(" ","",$databaseName),4,6);
		$cell = preg_match($cellPattern,$databaseName,$cellid);
		$cell = $cellid[0];

/*
		if(strpos(strtoupper($databaseName),"FALL")!=-1){
			$season = "Fall";
		}else{
			$season = "Fall";
		}
		
		$season = 
	*/	
		echo $databaseName." Hello from php world".$jobNumber."\n".$cell;
	}
	

	

$dir = '\\\192.168.14.202\main/u/Utility Service Partners/137210 - F13/137210_Cell_157_F13/USP - 137210 Fall 2013 Cell 157 DataBaseD2';
//$pattern = $databaseName.".csv";
//$pattern = "USP - 137210 Fall 2013 Cell 157.csv";
$pattern = "*157.csv";

function find($dir, $pattern){
    $dir = escapeshellcmd($dir);
    $files = glob("$dir/$pattern");
    foreach (glob("$dir/{.[^.]*,*}", GLOB_BRACE|GLOB_ONLYDIR) as $sub_dir){
        $arr   = find($sub_dir, $pattern);  // resursive call
        $files = array_merge($files, $arr); // merge array with files from subdirectory
    }
    return $files;
}

$uspDatabaseCollect = find($dir,$pattern);

echo var_dump($uspDatabaseCollect);
//echo file_get_contents($dir.$pattern);
	
	
	
	
	
	
	
	
	
	

	
	
	
	
	//M:\u\Utility Service Partners\137210 - F13\137210_Cell_356_F13\USP - 137210 Fall 2013 Cell 356 DataBase
	//USP - 137210 Fall 2013 Cell 250
?>