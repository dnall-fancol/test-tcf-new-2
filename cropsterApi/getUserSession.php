<?php

require_once('../includes/config.inc.php');

$response['error'] = 0;
$response['message'] = "";
$response['result'] = "";

try
{
	if (empty($_REQUEST['sessionId'])) {
		throw new Exception('Missing required parameter: sessionId');
	}
	$userSession = getUserSession($_REQUEST['sessionId']);
	if ($userSession) {
		$response['result'] = (array) $userSession;
	}
}
catch (Exception $e)
{
	$response['error'] = 1;
	$response['message'] = $e->getMessage();
}

header("Access-Control-Allow-Origin: *");
header('Content-type: application/json');
echo json_encode($response);

function getUserSession($sessionId) {
	$query = "SELECT users.id as user_id, users.username, user_sessions.time
				FROM user_sessions
				INNER JOIN users on users.id = user_sessions.user_id
				WHERE user_sessions.session_id = '" . mysql_real_escape_string($sessionId) . "'
				ORDER BY time DESC 
				LIMIT 1";

	$userSession = Zend_Registry::get('dbCardFactory')->query($query)->fetchAll();

	if ($userSession) {
		$userSession = $userSession[0];
		if (strtotime($userSession['time']) < (time() - 86400)) {
			$userSession = null;
		}
	}

	return $userSession;
}




















?>