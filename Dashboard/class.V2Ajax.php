<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Impositions.php');

class V2Ajax {


    public static function get_impositions_from_project($project_id) {
        $impos = Imposition::get_by_project($project_id);
        echo json_encode($impos);
    }

    public static function get_imposition($imposition_id, $side) {
        $impositions = Imposition::get_by_id($imposition_id, false, $side);
        $imposition = $impositions[0];
        echo json_encode($imposition);
    }
}

if(isset($_REQUEST)) {
    if(isset($_REQUEST['get_impositions_from_project'])) {
        V2Ajax::get_impositions_from_project($_REQUEST['get_impositions_from_project']);
    } else if(isset($_REQUEST['get_imposition'])) {
        if(isset($_REQUEST['imposition_side']) && !empty($_REQUEST['imposition_side']))
            $spec_side = $_REQUEST['imposition_side'];
        else
            $spec_side = false;

        V2Ajax::get_imposition($_REQUEST['get_imposition'], $spec_side);
    }
}

?>