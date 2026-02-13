<?php

require_once('ImageBillingHelper.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Impositions.php');

$projectsTable = new Projects();

$year = $_POST['year'];

if(isset($_POST['force_archive']) && !empty($_POST['force_archive'])) {
    ImageBillingHelper::get_billings(null, true, $year);
} else {
    ImageBillingHelper::get_billings(null, false, $year);
}

ImageBillingHelper::setup_billing_summary('normal');
ImageBillingHelper::parse_billing_summary('normal');

$year_sum = array();

foreach(ImageBillingHelper::$billing_summary as $billing_summary) {
    $project = $projectsTable->fetchById($billing_summary['project_id']);

    if(!$project) { continue; }

    $status = $project->get_status_array();
    $impositions = Imposition::get_by_project($project->id);

    $year_sum[$project->id]['project_code'] = $project->code;

    if(!$status) {
        $year_sum[$project->id]['total_cps'] = 0;
        $year_sum[$project->id]['total_compositions'] = 0;
    } else {
        $year_sum[$project->id]['total_cps'] = $status['dash_total_card_panel_sides'];
        $year_sum[$project->id]['total_compositions'] = $status['full_composed'];
    }

    $year_sum[$project->id]['level1'] = $billing_summary['level1'];
    $year_sum[$project->id]['level2'] = $billing_summary['level2'];
    $year_sum[$project->id]['level3'] = $billing_summary['level3'];
    $year_sum[$project->id]['pickups'] = $billing_summary['pickups'];
    $year_sum[$project->id]['num_pu_pip'] = $billing_summary['num_pu_pip'];
    $year_sum[$project->id]['impositions'] = count($impositions);

    $year_sum[$project->id]['imposed_proofs'] = 0;

    foreach($impositions as $imposition) {
        $year_sum[$project->id]['imposed_proofs'] += $imposition->get_num_proofsets_published_for_impo();
    }
}

echo json_encode($year_sum);

?>