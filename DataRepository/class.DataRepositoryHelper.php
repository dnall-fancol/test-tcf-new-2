<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.DataRepositorySets.php');

class DataRepositoryHelper {
    public static $dataRepoSetsClass = null;

    public static function get_dr_set($set_id, $to_array = true) {
        if(!self::$dataRepoSetsClass)
            self::$dataRepoSetsClass = new DataRepositorySets();

        $set = self::$dataRepoSetsClass->fetchById($set_id);
        if($to_array && $set) $set = $set->toArray();
        return $set;
    }
}

if(isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if(isset($_REQUEST['get_dr_set'])) {
        echo json_encode(DataRepositoryHelper::get_dr_set($_REQUEST['get_dr_set']));
    }
}

?>