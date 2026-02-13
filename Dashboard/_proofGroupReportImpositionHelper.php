<?php

set_time_limit(500);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "500");

require_once('../includes/config.inc.php');
require_once('../includes/class.Impositions.php');

$impos = Imposition::get_by_project($_REQUEST['project_id'], false, true);
$data = array();

if(isset($_REQUEST['show_all_rounds']) && !empty($_REQUEST['show_all_rounds']))
    $show_all_rounds = true;
else
    $show_all_rounds = false;

$highest_round = 0;

foreach($impos as $impo) {
    foreach(array('F', 'B') as $side) {
        $side_disp = ($side == 'F') ? 'FR' : 'BK';
        $data[$impo->imposition_id][$side]['name'] = $impo->name . " <span class='code_side_disp'>{$side_disp}</span>";
        $data[$impo->imposition_id][$side]['revision'] = $impo->revision;

        if($show_all_rounds) {
            $rounds = $impo->get_current_round($side, true, true);
            $data[$impo->imposition_id][$side]['rounds'] = array();
            $round_i = 0;

            foreach($rounds as $current_round) {
                $data[$impo->imposition_id][$side]['rounds'][$round_i] = array();
                get_round_info($current_round, $data[$impo->imposition_id][$side]['rounds'][$round_i]);
                $round_i++;
            }

            $data[$impo->imposition_id][$side]['date_published'] = '';
            $data[$impo->imposition_id][$side]['date_checked_in'] = '';
            $data[$impo->imposition_id][$side]['round'] = '';
        }

        $current_round = $impo->get_current_round($side, true);
        get_round_info($current_round, $data[$impo->imposition_id][$side]);

        if($current_round['version'] > $highest_round)
            $highest_round = $current_round['version'];

        $data[$impo->imposition_id][$side]['total_cps'] = $impo->total_unique_cps[$side];
        $data[$impo->imposition_id][$side]['approved'] = $impo->num_approved[$side];
        $data[$impo->imposition_id][$side]['rejected'] = $impo->num_pending_revised_composition[$side];
        $data[$impo->imposition_id][$side]['pending'] = $impo->num_pending_decision[$side];
        $data[$impo->imposition_id][$side]['never_composed'] = $impo->num_pending_first_composition[$side] + $impo->num_pending_content[$side];

        $data[$impo->imposition_id][$side]['subsets'] = $impo->subset_names_in_impo;

        $data[$impo->imposition_id][$side]['all_approved'] = ($data[$impo->imposition_id][$side]['approved'] == $data[$impo->imposition_id][$side]['total_cps'] && $data[$impo->imposition_id][$side]['total_cps'] > 0) ? true : false;
    }
}

function get_round_info($current_round, &$arr) {
    if($current_round) {
        $arr['date_published'] = date("m-d-y", strtotime($current_round['date_published']));
        $arr['date_checked_in'] = date("m-d-y", strtotime($current_round['date_checked_in']));

        $arr['round'] = $current_round['version'];
        $arr['id'] = $current_round['id'];

        if($arr['date_published'] == '12-31-69')
            $arr['date_published'] = '';

        if($arr['date_checked_in'] == '12-31-69')
            $arr['date_checked_in'] = '';
    } else {
        $arr['date_published'] = '';
        $arr['date_checked_in'] = '';
        $arr['round'] = '';
        $arr['id'] = '';
    }
}

$data['highest_round'] = $highest_round;

echo json_encode($data);

?>