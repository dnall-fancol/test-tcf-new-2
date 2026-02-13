<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.Users.php');
	require_once('../includes/class.XmlTeamsServer.php');
	
	
function downloadFile($url, $path){
	$newfname	= $path;
	$file		= fopen ($url, "rb");
	if ($file){
		$newf = fopen ($newfname, "wb");
		if ($newf)
		while(!feof($file)) {
			fwrite($newf, fread($file, 1024 * 8 ), 1024 * 8 );
		}
	}
	if ($file) fclose($file);
	if ($newf) fclose($newf);
 }
 
 
 ?>


	<html>
		<script type="text/javascript" src="../script/script.js?v=<?php echo strtotime('now'); ?>"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		
        <link rel="stylesheet" type="text/css" href="../script/shadowbox/shadowbox.css">
        <script type="text/javascript" src="../script/shadowbox/shadowbox.js"></script>
        <script type="text/javascript">
            Shadowbox.init({skipSetup: true});
        </script>
		<!--<textarea>http://toppscards:r00k13@clients.xmlteam.com/toppscards/depot/Baseball/BB-Bowman/2015/veterans/</textarea>-->
		<form method="get">
			<table>
				<tbody>
					<tr>
						<td>URL:</td>
						<td><input name="url" size="50" /></td>
					</tr>
					<tr>
						<td>Project:</td>
						<td><input style="width:50px" name="PROJECT" size="50" /><input name="submit" type="submit" /></td>
					</tr>
				</tbody>
			</table>
		</form>
<?php
    // maximum execution time in seconds
    set_time_limit (24 * 60 * 60);

    if (!isset($_GET['submit'])) die();

	$url = trim($_GET['url']);
	$creds   = "toppscards:r00k13@";
	$pos = strpos($url, $creds);
	$projectCode ='';
	
	$xmlServer = new XmlTeamsServer();
	$projectCode = $xmlServer->getProjectCodeByUrl($url);
	
	if(isset($_GET['PROJECT'])
	&& trim($_GET['PROJECT']) != ''
	&& strlen(trim($_GET['PROJECT'])) == 6) $projectCode = trim(strtoupper($_GET['PROJECT']));

    if (!ctype_alnum($projectCode)) {
        die('Error: Project code not formatted correctly.');
    }
	
	if ($pos === false) {
		$url = str_replace("clients.xmlteam.com","toppscards:r00k13@clients.xmlteam.com",$url);
	}

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        die('Error: Invalid URL');
    }

    $parsedUrl = parse_url($url);

    if (!isset($parsedUrl['host']) || $parsedUrl['host'] !== 'clients.xmlteam.com') {
        die('Error: Invalid url host');
    }

    $urlExplode = explode("/",$url);
	if($urlExplode[count($urlExplode)-1]=="")
	{
		$sourceFolder = $urlExplode[count($urlExplode)-2];
	}
	else
	{
		$sourceFolder = $urlExplode[count($urlExplode)-1];
	}

	$destination_folder = '//192.168.14.202/main/t/topps/CARDS/' . $projectCode . '/text_docs_received/'.$sourceFolder."_" .date("mdy_hi");

	$ext = pathinfo($sourceFolder, PATHINFO_EXTENSION);
	$date2 = date("mdy_hi");
	if($ext != ''){
		
		echo '<h4 style="margin-bottom:0px">'.$projectCode.'</h4>';
		
		mkdir($destination_folder,0,true);

		$sourceFolder = str_replace("%20","_",$sourceFolder);	
			
		downloadFile($url,$destination_folder.'/'.$sourceFolder );

		echo '<a class="xml_data_csv" href="javascript:;" title="'.$sourceFolder.'" onclick="popup_set(this);">'.$sourceFolder.'</a><br>';
		
		$localFileData = file_get_contents($destination_folder.'/'.$sourceFolder);
		
		echo '<textarea style="display:none" id="'.$sourceFolder.'">'.$localFileData.'</textarea>';
		echo '<pre>';
		echo $destination_folder."<br>";
		echo "DONE";

	}
	else
	{
		$username = 'toppscards'; // secure server username to login
		$password = 'r00k13'; // secure server password to login
		
		$context = stream_context_create(	array( 'http' =>
											array( 'header' => "Authorization: Basic " . base64_encode("$username:$password") ) ));

		$data = file_get_contents($url, false, $context);
		mkdir($destination_folder,0,true);
		
		$NameRegex = '/(?<=href=").+\.[DOCTXTLSV]+(?=">)/i';
		$template = preg_match_all($NameRegex, $data, $fileNames);

		echo '<h4 style="margin-bottom:0px">'.$projectCode.'</h4>';

		foreach($fileNames[0] as $filelocation){
			echo '<a class="xml_data_csv" href="javascript:;" title="'.str_replace("%20","_",$filelocation).'" onclick="popup_set(this);">'.$filelocation.'</a><br>';
		}

		$i=0;
		$file = $fileNames[0];
		while($i < count($file))
		{
				$newname = str_replace("%20","_",$file[$i]);
				downloadFile($url."/".$file[$i], $destination_folder."/".$newname);
				$localFileData = file_get_contents($destination_folder."/".$newname);
				echo '<textarea style="display:none" id="'.$newname .'">'.$localFileData.'</textarea>';
				$i++;
		}	
		echo '<pre>';
		echo $destination_folder."<br>";
		echo "DONE";
	}
?>

</html> 

<script type="text/javascript">

function popup_set(link) {
    Shadowbox.open({
        content:    '<textarea id="shadow_contents" style="width:100%;height:100%">'+document.getElementById($(link).title).innerHTML+'</textarea>',
        player:     "html",
        title:      $(link).title,
        width:      830,
        height:     575,
        options : {
            onOpen : function() {
				
				
                $(document.body).addEvent("keydown:relay(.raw_set_wrapper)", function(event, element) {
                    
					//console.log(event.key.toLowerCase() );
					
					if (event.key.toLowerCase() == 'control' 
					|| event.key.toLowerCase() == 'command' 
					|| event.key.toLowerCase() == '[' || event.meta) ctrlDown = true;
					
					if (ctrlDown
					&& (event.key.toLowerCase() == 'f' 
						||event.key.toLowerCase() == 'a'
						||event.key.toLowerCase() == 'c'
						|| event.key.toLowerCase() == 'v')){
					
						return true;
					}
                    event.stop();
                    return false;
                });

                $(document.body).addEvent("keyup:relay(.raw_set_wrapper)", function(event, element) {
                    if (event.key.toLowerCase() == 'control' || event.key.toLowerCase() == '[' || event.meta) ctrlDown = false;
                });
				
				//jQuery('#sb-player').focus();
            },
			onFinish : function() {

				jQuery('#shadow_contents').focus().select();

            }
        }
    });
	
	
	
	
}



</script>
<script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
<script type="text/javascript">
$.noConflict();
jQuery(document).ready(function($)
{
	var ctrlDown = false;
	var selected = false;
	$('body').on('keydown', '#shadow_contents', function(event) {
		if (event.key.toLowerCase() == 'control' || event.key.toLowerCase() == '[' || event.meta) ctrlDown = true;
		if (ctrlDown && (event.key.toLowerCase() == 'c')){
				title = $('#sb-title-inner').html();
				$('a[title="'+title+'"]').addClass('copied');

		}
		
	}).on('keyup', '#shadow_contents', function(event) {
		if (event.key.toLowerCase() == 'control' || event.key.toLowerCase() == '[' || event.meta) ctrlDown = false;

	});
	

	
});
</script>
<style>
	.copied{color:green;}
</style>




