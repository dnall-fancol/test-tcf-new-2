<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$nullVar = new Zend_Db_Expr('NULL');

var_dump(is_object($nullVar));

$csVal = null;

if (($csVal !== null || !is_object($nullVar))) {
    echo 'test';
}