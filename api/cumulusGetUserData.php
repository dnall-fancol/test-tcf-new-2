<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.Users.php');

//declare vars and define defaults
$api = new API();

try
{
	if (empty($_REQUEST['userId']))
	{
		throw new Exception("Missing parameter: userId");
	}

	//set libxml to use internal errors so php warnings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);

	//set the body from our main function for this particular page
	$api->setBody(cumulusGetUserData($_REQUEST['userId']));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetUserData($userId)
{
	$xml = '';

	$users = new Users();

	$user = $users->fetchById($userId);

	if (!$user)
	{
		throw new Exception('User not found with ID = ' . $userId);
	}

	$xml .= '<User '
		 . 'id="' . API::xmlencode($user['id']) . '" '
		 . 'username="' . API::xmlencode($user['username']) . '" '
		 . 'first_name="' . API::xmlencode($user['first_name']) . '" '
		 . 'last_name="' . API::xmlencode($user['last_name']) . '" '
		 . 'email="' . API::xmlencode($user['email']) . '" '
		 . '/>';

	return $xml;
}

