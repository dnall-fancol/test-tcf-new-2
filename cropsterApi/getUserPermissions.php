<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.CropsterAPI.php');
	
	
	
	
	
	
	
	
	
$user_id = null;


//get the project id
if (!empty($_REQUEST['user_id'])){
	$user_id = $_REQUEST['user_id'];
}



	

	
	
	try{
		set_time_limit(120);
		$cropsterApi = new CropsterAPI(); 
		$permissions = $cropsterApi->getUserPermissions( $user_id );
		
		//don't write this header until after getProjectData(), as that's where exception will occur
		header('Content-type: text/xml');
		header('Pragma: no-cache');
		echo $permissions;
	}catch (Exception $e){
		$cropsterApi->displayError($e->getMessage());
	}


?>


