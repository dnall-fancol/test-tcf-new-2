<?php

require_once('Zend/DB.php');
require_once('Zend/Registry.php');

//connect to cumulus queue PRE APPROVED db
try
{
	$dbCumulusQueuePreApproved = Zend_Db::factory('Pdo_Mysql', $dbCumulusQueuePreApprovedParams);
	$dbCumulusQueuePreApproved->query('SET NAMES utf8');
	$dbCumulusQueuePreApproved->query('SET CHARACTER SET utf8');
	Zend_Registry::set('dbCumulusQueuePreApproved', $dbCumulusQueuePreApproved);
}
catch (Exception $e)
{
	error_log($e);
	Zend_Registry::set('dbCumulusQueuePreApproved', NULL);
}

?>