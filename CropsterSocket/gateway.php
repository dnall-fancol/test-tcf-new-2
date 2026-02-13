<?php


	require_once('../includes/config.inc.php');
	require_once('../includes/class.Socket.php');

	// No timeouts, 
	set_time_limit(0);

	// flush content immediatly
	ob_implicit_flush(true);

	$server = new Socket();














?>