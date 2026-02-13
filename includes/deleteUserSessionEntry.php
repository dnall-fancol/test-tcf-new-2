<?php
	
    require_once('../includes/config.inc.php');
    include("../includes/class.Login.php");
    
    @session_start();    
    Login::deleteUserSessionEntry();    
    echo 'Deleted';
    
?>