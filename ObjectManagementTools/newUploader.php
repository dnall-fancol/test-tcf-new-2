<?php

		require_once('../login/loginChecker.php');
		require_once('../includes/config.inc.php');
		require_once('../includes/class.Cumulus_Queue_Actions.php');;
		require_once('../includes/class.Users.php');

if (isset($_REQUEST['panelID']))
	$panelId = $_REQUEST['panelID'];
else
	throw new Exception('Missing parameter: panelid');
if (isset($_REQUEST['projectId']))
	$projectId = $_REQUEST['projectId'];
else
	throw new Exception('Missing parameter: projectId');





//echo ( $_FILES["file"]["name"]);
//echo $_POST['imageType'];
//exit();


if(isset($_POST['save'])) {
	$aName =  explode(	".", strtolower($_FILES["file"]["name"] ) );
	if( $aName[1] == 'psd' ) {
		//if (($_FILES["file"]["type"] == "image/gif")|| ($_FILES["file"]["type"] == "image/jpeg")|| ($_FILES["file"]["type"] == "image/jpg")|| ($_FILES["file"]["type"] == "image/pjpeg")||($_FILES["file"]["type"] == "image/png")){
		if ($_FILES["file"]["error"] > 0) {
			$error = "Return Code: " . $_FILES["file"]["error"] . "<br />";
		}else{
			$projInfoRes = mysql_query("SELECT * FROM projects WHERE id='$projectId'");
			$projObj = mysql_fetch_object($projInfoRes);
			if(is_object($projObj)){
				$projectFramesFolder = $projObj->code;
				$pathToProjFolder = "../CropsterFrames/{$projectFramesFolder}/";
				if (!file_exists($pathToProjFolder)) {//echo "The directory $pathToProjFolder exists";
					mkdir("$pathToProjFolder", 0777);
				}
				if(file_exists($pathToProjFolder . $_FILES["file"]["name"])){
					unlink($pathToProjFolder . $_FILES["file"]["name"]);
				}
				
				// move file from tmp folder to cropster temp
				move_uploaded_file($_FILES["file"]["tmp_name"], "../CropsterFrames/IncomingFrames/" . $_FILES["file"]["name"]);
				
				$users = new Users( );
				$userRow = $users->fetchById($_SESSION["Login"]["UserID"]);
				$imageType = $_POST['imageType'];
				$lastMessage = "projectName=". $projectFramesFolder;
				$lastMessage .= "&tableFieldField=" . $_POST['imageType'];
				$lastMessage .= "&email=" . $userRow->email;
				//$lastMessage .= "&projectId=" . $projectId;
				$lastMessage .= "&panelID="   . $panelId;
				
				
				
				//$error =$lastMessage;
				
				// insert subset panel data
				//mysql_query("UPDATE subset_panels SET $imageType='{$_FILES["file"]["name"]}' WHERE id='$panelId'");
				
				
				// insert data into queue database
				$mySql = array(
								//'id' // auto-asigned
								'catalog_name' 		=> 'Topps_Production',
								'image_name' 		=> $_FILES["file"]["name"],
								'image_ext'	 		=> 'psd',
								'action' 			=> 'cropster_frame',
							//'action_param_1' 	=> $pathToProjFolder . $_FILES["file"]["name"],// folder name
								'last_message' 		=> $lastMessage,
							//	'last_message' 		=> "\\\\Xmpie\\toppscardfactory\\CropsterFrames\\". $projectFramesFolder,// folder name
								//'last_message' 		=> $cropsterData->userName . '_rex3_ms_rex3_'.$cropsterData->notes,
								//'last_error' 		=> '',
								'image_record_id' 	=> ''// cumulus record id
							);
				//try{
				$cumulusQueueTable = new Cumulus_Queue_Actions( );
				$cumulusQueueTable->insert( $mySql );
				//	}catch( Exception  $e){
				$closeWindow = "$(document).ready(function() {window.close();});";
			}else{
				$error = "Error locating project information.";
			}
		}
	}else{
		$error = "Invalid File (Not A PSD)";
		//$error = $_FILES["file"]["name"];
		//$error = $aName[1];
	}
	// close window here
	//echo $_FILES["file"]["type"];


















/*
if(isset($_POST['save'])) {
	$aName =  explode(	".", strtolower($_FILES["file"]["name"] ) );
	if( $aName[1] == 'psd' ) {
		//if (($_FILES["file"]["type"] == "image/gif")|| ($_FILES["file"]["type"] == "image/jpeg")|| ($_FILES["file"]["type"] == "image/jpg")|| ($_FILES["file"]["type"] == "image/pjpeg")||($_FILES["file"]["type"] == "image/png")){
		if ($_FILES["file"]["error"] > 0) {
			$error = "Return Code: " . $_FILES["file"]["error"] . "<br />";
		} else {
			$projInfoRes = mysql_query("SELECT * FROM projects WHERE id='$projectId'");
			$projObj = mysql_fetch_object($projInfoRes);
			if(is_object($projObj)){
				$projectFramesFolder = $projObj->code;
				$pathToProjFolder = "../CropsterFrames/{$projectFramesFolder}/";
				if (file_exists($pathToProjFolder)) {
					//echo "The directory $pathToProjFolder exists";
				} else {
					mkdir("$pathToProjFolder", 0777);
				}
				$imageType = $_POST['imageType'];
				if(file_exists($pathToProjFolder . $_FILES["file"]["name"])){
					unlink($pathToProjFolder . $_FILES["file"]["name"]);
				}
				move_uploaded_file($_FILES["file"]["tmp_name"], $pathToProjFolder . $_FILES["file"]["name"]);
				
				// insert subset panel data
				//mysql_query("UPDATE subset_panels SET $imageType='{$_FILES["file"]["name"]}' WHERE id='$panelId'");
				
				
				// insert data into queue database
				$mySql = array(
								//'id' // auto-asigned
								'catalog_name' 		=> 'Topps_Production',
								'image_name' 		=> $_FILES["file"]["name"],
								'image_ext'	 		=> 'png',
								'action' 			=> 'cropster_frame',
								'last_message' 		=> "\\\\Xmpie\\toppscardfactory\\CropsterFrames\\". $projectFramesFolder,// folder name
								//'action_param_1' 	=> $pathToProjFolder . $_FILES["file"]["name"],// folder name
								//'last_message' 		=> $cropsterData->userName . '_rex3_ms_rex3_'.$cropsterData->notes,
								//'last_error' 		=> '',
								'image_record_id' 	=> ''// cumulus record id
							);
				//try{
				$cumulusQueueTable = new Cumulus_Queue_Actions( );
				$cumulusQueueTable->insert( $mySql );
				//	}catch( Exception  $e){
				$closeWindow = "$(document).ready(function() {window.close();});";
			}else{
				$error = "Error locating project information.";
			}
		}
	}else{
		$error = "Invalid file";
		$error = $_FILES["file"]["name"];
		$error = $aName[1];
	}
	// close window here
	//echo $_FILES["file"]["type"];
*/

	

	 
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Update Card Variables</title>
<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
<link rel='stylesheet' href='../css/styles.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
</head>

<body>

<div id="contatiner" style="width: 550px;">

    <!-- START HEADER -->
    <div id="header">

        <!-- START LOGO -->
        <div id="logo">
            <img src="../images/logo.png" title="Topps Card Factory" width="450" height="75" />
        </div>

        <!-- END LOGO -->

    </div>
    <!-- END HEADER -->

<div id="content" style="width: 550px;">

<div id="main_content" class="fullwidth">

<h5>Upload A Cropster Frame</h5>

<form id="form1" name="form1" method="post" action="" enctype="multipart/form-data">
	<input type="hidden" name="panelId" value="<?php echo htmlentities($panelId); ?>" />

        <div>

        <?php if(isset($error)) { echo "<p style='color: red'>{$error}</p>"; } ?>

            <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Cropster Frame Type</label>

            <select name="imageType" id="imageTypeSel">

                <option value="default_frame_front_vertical">Default Frame Front</option>
                <option value="default_frame_front_horizontal">Alt Frame Front</option>
                <option value="default_frame_back_vertical">Default Frame Back</option>
                <option value="default_frame_back_horizontal">Alt Frame Back</option>

            </select>

			<label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Image Upload</label>
            <input type="file" name="file" id="file" />

        </div>

	<p>
	<input type="submit" name="save" id="upload_button" class="button2" value="Upload" />
	</p>

    <br />

    <div id="status_box"></div>

</form>

</div>

</div>

</div>

<div id="footer" style="width: 550px;"></div>

<script type="text/javascript">






$(document).ready(function() {
	
	$("form").submit(function() {
		var file_name = $('#file').val();
		var imageType = $("#imageTypeSel").val();
		//alert($panelId);
		
		if(file_name != ""){
			var fileExt = file_name.substring(file_name.lastIndexOf(".")+1);
			if(fileExt.toLowerCase( ) == "psd" ){
				$.ajax({
					type: "POST",
					async: false,
					url: "uploadCropsterFrameCheck.php",
					data: "file_name=" + file_name + "&projectId=<?php echo $projectId; ?>&imageType=" + imageType + "&panelId=<?php echo $panelId; ?>",
					dataType: "text",
					success: function(msg) {
						if(msg == 'Exists'){
							canSubmit = false;
						} else  {
							canSubmit = true;
						}
					}
				});
				if ( canSubmit == true)  {
					return true;
				}  else  {// message exists so we must ask to replace
					var doSubmit = confirm("Frame exists for this panel. Replace it?")
					if (doSubmit){
						return true;
					}else{
						$("#status_box").append("File not uploaded");
						return false;
					}
				}
				return true;
			}else{
				alert("Invalid File Format Selected\nPlease upload a PSD.");
				return false;
			}
		}
		return false;
	});
});









		/*
		$(document).ready(function() {
			$("form").submit(function() {
				var file_name = $('#file').val();
				var imageType = $("#imageTypeSel").val();
				alert($panelId);
				$.ajax({
					type: "POST",
					async: false,
					url: "uploadCropsterFrameCheck.php",
					data: "file_name=" + file_name + "&projectId=<?php echo $projectId; ?>&imageType=" + imageType + "&panelId=<?php echo $panelId; ?>",
					dataType: "text",
					success: function(msg) {
						if(msg == 'Exists'){
							canSubmit = false;
						} else  {
							canSubmit = true;
						}
					}
				});
				if ( canSubmit == true)  {
					return true;
				}  else  {// message exists so we must ask to replace
					var doSubmit = confirm("Frame exists for this panel. Replace it?")
					if (doSubmit){
						return true;
					}else{
						$("#status_box").append("File not uploaded");
						return false;
					}
				}
			});
		});

*/
		<?php if(isset($closeWindow) && !empty($closeWindow)) echo $closeWindow; ?>
		







    
</script>
</body>
</html>