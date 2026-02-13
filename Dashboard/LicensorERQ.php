<?php

ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('class.CardImagesNoZ.php');
require_once('../Forms/_formAPIFuncs.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$imagePlatesClass = new ImagePlates();

$load_images = false;
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = 0;
$load_by = 'subset';
$load_by_board = 0;
$link_id_root = 0;
$link_id_disp = '';
$existing_plates = array();
$component_id = '';
$subset_board_id = '';
$project_id = '';
$positions_json = '';
$projectTeam = null;
$db = (isset($_GET['db'])) ? (int)$_GET['db'] : 0;
$projectIsTeamMode = false;
$hybrid_img_list = array();

mysql_query("SET NAMES utf8");

if (isset($_GET['subset_id']) && isset($_GET['project_id'])) {
    $subset_id = $_GET['subset_id'];
    $project_id = (int)$_GET['project_id'];
    $project = $projectsTable->fetchById($project_id);

    if ($project
        && $project->composition_system !== 'CLOUDFLOW_CLOUD') {
        $getSide = (isset($_GET['side'])) ? "&side={$_GET['side']}" : '';
        $getStatus = (isset($_GET['status'])) ? "&status={$_GET['status']}" : '';
        header("Location: Licensor.php?subset_id={$subset_id}&project_id={$project_id}&db={$db}{$getSide}{$getStatus}");
        exit();
    }

    if ($project) {
        if ($project->team_mode) {
            $projectIsTeamMode = true;
        }
    }

    $components = $componentsTable->fetchByProject($project_id, 'name ASC');
    $subset_board_id = $subset_id;

    if (strpos($subset_id, 'board_') === 0) {
        $sub_aux = str_replace('board_', '', $subset_id);

        $q = "SELECT
                    ci.*,
                    sp.panel_code,
                    sp.default_frame_front_vertical,
                    sp.default_frame_back_vertical,
                    sp.default_frame_front_horizontal,
                    sp.default_frame_back_horizontal,
                    cp.orientation,
                    cp.board,
                    cp.cropster_lock_front,
                    cp.cropster_lock_back,
                    cp.pickup_card_front,
                    cp.pickup_card_back,
                    ca.active AS card_active,
                    ca.do_not_compose dnc,
                    ci.pickup_image AS pu_image,
                    topps_card_id,
                    cs.team,
                    CONCAT(cs.first_name, cs.last_name) As full_name,
                    cs.card_number, 
                    su.id as subset_id,
                    su.name as subsets_name,
                    su.rampage_name,
                    co.name as componente_name,
                    ct.name as card_type_name,
                    sp.composition_not_required_front,
                    sp.composition_not_required_back,
                    ct.front_required as card_type_front_required,
                    ct.back_required as card_type_back_required
                FROM subset_panels sp
                LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                LEFT JOIN cards ca ON cp.card_id = ca.id 
                LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                INNER JOIN subsets su ON sp.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                INNER JOIN card_types ct ON su.card_type = ct.id
                WHERE pr.id = {$project_id}
                AND cp.board = {$sub_aux}
                ORDER BY topps_card_id, sp.panel_code, ci.image_position";

        $images = mysql_query($q);
        $load_by_board = 1;
        $load_by = 'board';
        $board_id = $sub_aux;
    } else if (strpos($subset_id, 'team_') === 0) {
        $sub_aux = str_replace('team_', '', $subset_id);

        $q = "SELECT
                    ci.*,
                    sp.panel_code,
                    sp.default_frame_front_vertical,
                    sp.default_frame_back_vertical,
                    sp.default_frame_front_horizontal,
                    sp.default_frame_back_horizontal,
                    cp.orientation,
                    cp.board,
                    cp.cropster_lock_front,
                    cp.cropster_lock_back,
                    cp.pickup_card_front,
                    cp.pickup_card_back,
                    ca.active AS card_active,
                    ca.do_not_compose dnc,
                    ci.pickup_image AS pu_image,
                    topps_card_id,
                    cs.team,
                    CONCAT(cs.first_name, cs.last_name) As full_name,
                    cs.card_number, 
                    su.id as subset_id,
                    su.name as subsets_name,
                    su.rampage_name,
                    co.name as componente_name,
                    ct.name as card_type_name,
                    sp.composition_not_required_front,
                    sp.composition_not_required_back,
                    ct.front_required as card_type_front_required,
                    ct.back_required as card_type_back_required
                FROM subset_panels sp
                LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                LEFT JOIN cards ca ON cp.card_id = ca.id 
                LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                INNER JOIN subsets su ON sp.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                INNER JOIN card_types ct ON su.card_type = ct.id
                WHERE pr.id = {$project_id}
                AND cs.team = '{$sub_aux}'
                ORDER BY topps_card_id, sp.panel_code, ci.image_position";

        $images = mysql_query($q);
        $load_by = 'team';
        $projectTeam = $sub_aux;
    } else if (strpos($subset_id, 'subset_') === 0 || (int)$subset_id) {
        $sub_aux = intval(str_replace('subset_', '', $subset_id));
        $subset = $subsetsTable->fetchById($sub_aux);

        $q = "SELECT
                        ci.*,
                        sp.panel_code,
                        sp.default_frame_front_vertical,
                        sp.default_frame_back_vertical,
                        sp.default_frame_front_horizontal,
                        sp.default_frame_back_horizontal,
                        cp.orientation,
                        cp.board,
                        cp.cropster_lock_front,
                        cp.cropster_lock_back,
                        cp.pickup_card_front,
                        cp.pickup_card_back,
                        ca.active AS card_active,
                        ca.do_not_compose dnc,
                        ci.pickup_image AS pu_image,
                        topps_card_id,
                        cs.team,
                        CONCAT(cs.first_name, cs.last_name) As full_name,
                        cs.card_number,
                        su.id as subset_id,
                        su.name as subsets_name,
                        su.rampage_name,
                        co.name as componente_name,
                        sp.num_images_back,
                        ct.name as card_type_name,
                        sp.composition_not_required_front,
                        sp.composition_not_required_back,
                        ct.front_required as card_type_front_required,
                        ct.back_required as card_type_back_required
                    FROM subset_panels sp
                    LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                    LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                    LEFT JOIN cards ca ON cp.card_id = ca.id 
                    LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                    INNER JOIN subsets su ON sp.subset_id = su.id
                    INNER JOIN components co ON su.component_id = co.id
                    INNER JOIN card_types ct ON su.card_type = ct.id
             WHERE sp.subset_id={$sub_aux} 
             ORDER BY topps_card_id, sp.panel_code, ci.image_position";

        $images = mysql_query($q);
        $load_by = 'subset';
    } else {
        throw new Exception("No group type found.");
    }

    $subsets = $subsetsTable->fetchById($subset_id);
    if ($subsets != NULL) {
        $component = $componentsTable->fetchById($subsets["component_id"]);
    }

    $load_images = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';

    $preload_component = 1;
} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = 1;

    if ($project) {
        if ($project->team_mode) {
            $projectIsTeamMode = true;
        }
    }
}

$selProjects = $projectsTable->select()
    ->where('active = 1')
    ->where('shipped_product = 0')
    ->order('code ASC');

$projects = $projectsTable->fetchAll($selProjects);
$evaluated_panels_status = array();
$panels_in_list = array();

$sides_in_list = array(
    0 => "FR",
    1 => "BK",
);

$status_in_list = array(
    0 => "Active",
    1 => "Inactive",
);

$teamsInList = array();

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Licensor</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css"
              integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T"
              crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css"
              integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf"
              crossorigin="anonymous">

        <link href="../css/html5tooltips.css" rel="stylesheet">
        <link href="../css/html5tooltips.animation.css" rel="stylesheet">
        <link href="../css/licensor_erq.css?v2=2" rel="stylesheet">

        <script type="text/javascript">
            window.load_by = '<?php echo $load_by; ?>';
            window.project_is_team_mode = '<?php echo ($projectIsTeamMode) ? 1 : 0; ?>';
        </script>
    </head>

    <div class="loader dnone"></div>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Licensor
                <?php include_once('_project_licensor_selects_display_helper.php'); ?>
                <div id="image_filters"></div>
                <span id="right_top_menu"></span>
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <?php if ($load_images) { ?>
                    <div class="row" style="margin-bottom: 20px;">
                        <div class="col-sm-2">
                            <input id="selectall" type="checkbox"/>
                            <span class="image_name"> Select / Deselect All</span>
                        </div>
                        <div class="col-sm-9" >
                            <a id="stitchLicensor" class="btn btn-dark" style="">
                                <img src="../images/download_pdf.png" title="Stitch Licensor PDF with Selected"
                                     style="width: 20px; vertical-align: sub;"/>Stitch Licensor PDF with Selected</a>

                            <a id="downloadLicensor" class="btn btn-dark" style="margin-left: 15px;">
                                <img src="../images/download_xls.png"
                                     style="width: 20px; vertical-align: sub;"/>Download Licensor Report for Selected</a>

                            <a id="requeueLicensorGeneration" class="btn btn-dark" style="margin-left: 15px;">
                                <img src="../images/licensor_link.png"
                                     style="width: 20px; vertical-align: sub;"/>Requeue Licensor Generation</a>
                        </div>
                    </div>
                    <div class="row img-licensor">
                        <?php
                        $arrayS = array("L", "R", "O");
                        $row_num = 0;
                        $image_s = array();
                        $image_c = array();
                        $image_num_card = array();
                        $positions_in_list = array();

                        while ($images_ = mysql_fetch_assoc($images)) {
                            if (!in_array($images_['panel_code'], $panels_in_list)) {
                                $panels_in_list[] = $images_['panel_code'];
                            }

                            array_push($image_s, $images_);
                        }

                        foreach ($image_s as $i => $image_) {
                            if (!isset($subset)) {
                                $subset = $subsetsTable->fetchById($image_["subset_id"]);
                            }

                            $image = new CardImagesNoZ($image_);
                            $panelSide = ($image->card_panel_side === 'F' || $image_['card_panel_side'] === NULL) ? 'FR' : 'BK';
                            $pdf_licensor_link = $image_['rampage_name'];

                            if (in_array($image_['panel_code'], $arrayS) && $row_num == 0) {
                                unset($sides_in_list[1]);
                            }

                            $status = ((int)$image_['card_active'] === 1) ? 'Active' : 'Inactive';

                            if (!in_array($image->image_position, $positions_in_list)) {
                                $positions_in_list[] = $image->image_position;
                            }

                            $row_num++;

                            foreach ($sides_in_list as $side) {
                                if (($image_['panel_code'] == "L" || $image_['panel_code'] == "R" || $image_['panel_code'] == "O") && $side == 'BK') {
                                    continue;
                                }

                                if ($image_['dnc'] != '') {
                                    continue;
                                }

                                if ($side === 'BK' && (!$image_['card_type_back_required'] || $image_['composition_not_required_back'])) {
                                    continue;
                                }

                                if ($side === 'FR' && (!$image_['card_type_front_required'] || $image_['composition_not_required_front'])) {
                                    continue;
                                }

                                $panel_code = ($image_['panel_code'] === 'A' && $image_['card_type_name'] === 'Normal') ? '' : $image_['panel_code'];
                                $jpg_title = "{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}";

                                if (in_array($jpg_title, $image_c, true)) {
                                    continue;
                                }

                                $image_c[] = $jpg_title;

                                $subsets_name = (isset($image_['subsets_name'])) ? $image_['subsets_name'] : $subset["name"];
                                $componente_name = (isset($image_['componente_name'])) ? $image_['componente_name'] : $component['name'];

                                $cps_status = '';

                                $resCPS = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    cp.id={$image_['card_panel_id']}
                                ");

                                $rowCPS = mysql_fetch_assoc($resCPS);

                                if ($rowCPS) {
                                    $rowCPS['card_panel_side'] = $image->card_panel_side;
                                    $tcfCPS = new CardPanelSide($rowCPS, true, false, false);
                                    $cps_status = $tcfCPS->status_str;
                                }

                                $gside = '';
                                if ((isset($_GET['side']) && $_GET['side'] != $side) || ($status === 'Inactive')) {
                                    $gside = 'display: none';
                                }

                                array_push($hybrid_img_list, $jpg_title);

                                if (!isset($teamsInList[$image_['team']])) {
                                    $teamsInList[$image_['team']] = true;
                                }

                                $dataMoreContent = "<p>Project: {$project['code']}</p><p>Component: {$componente_name}</p><p>Subset: {$subsets_name}</p><p>Proof Status: {$cps_status}</p><p>Card Number: " . htmlspecialchars($image_['card_number'], ENT_QUOTES, "UTF-8") . "</p><p>" . htmlspecialchars($image_['team'], ENT_QUOTES, "UTF-8") . "</p><p>" . htmlspecialchars($image_['full_name'], ENT_QUOTES, "UTF-8") . "</p>";

                                echo "<div class='col-sm-12 col-md-4 col-lg-2 div-licensor' data-panel='{$panel_code}'  data-side='{$side}' data-position='{$image_['image_position']}'  data-toppscardid='{$image_["topps_card_id"]}'  data-status='{$status}' style='{$gside}' data-team='" . htmlspecialchars($image_['team'], ENT_QUOTES, "UTF-8") . "'>
                                    <div class='themed-container div-{$jpg_title}'>
                                        <input type='hidden' class='show-image' data-img='{$jpg_title}'  data-img-alt='{$project['code']}_{$image_["topps_card_id"]}{$image_['panel_code']}_{$side}'  data-img-old='{$project['code']}_{$image_["topps_card_id"]}_{$side}'  value='' data-old-img='' data-hybrid=''  data-pdf='' data-rute=''  data-pdf-new='' data-rute-new='' data-dir=''/>
                                        <div class='' style='text-align: initial;'>
                                            <label>
                                                <input type='checkbox' id='lic_{$jpg_title}' class='checkbox-case' data-card-panel-id='{$image_['card_panel_id']}' data-pdf='' data-component='{$componente_name}' data-card='{$image_['topps_card_id']}' data-image_name='{$image->image_name}'  data-name='{$jpg_title}'  data-status='{$cps_status}' data-pu='{$image->pu_image}' data-position='{$image_['image_position']}'  data-panel='{$image_['panel_code']}' /> 
                                                <span class='image_name'>{$jpg_title}</span>
                                            </label>
                                        </div>
                                        <div class='zoom' id='img-{$jpg_title}' style='text-align: center; height: 250px; '>
                                            <img id='{$jpg_title}' style='width:140px; margin-top: 8px;' src='../images/loading-icon.png' class='rotate'/>
                                        </div>
                                        <div class='' style='display: flex; justify-content: center;'>
                                            <a class='btn btn-outline-light btn-disabled btn-pdf' target='_blank' href='#'><i class='fa fa-download' download></i> PDF</a>
                                            <a class='btn btn-outline-light btn-disabled btn-jpg' target='_blank' href='#><i class='fa fa-download' download></i> JPG</a>
                                            <button type='button' class='btn btn-outline-light btn-info' placeholder='{$jpg_title}' data-tooltip='{$jpg_title}' data-tooltip-more='{$dataMoreContent}' data-tooltip-stickto='top' data-tooltip-maxwidth='200' data-tooltip-animate-function='foldin' data-tooltip-color='smoke'> <i class='fa fa-info'></i></button>
                                        </div>
                                    </div>
                                </div>";

                            }
                        }
                        $positions_json = ($positions_in_list != '') ? json_encode($positions_in_list) : '';
                        ?>
                    </div>
                <?php }
                if (count($hybrid_img_list) > 0) {
                    $hybrid_list = callHybrid($hybrid_img_list);
                }

                if ($db === 1) {
                    echo json_encode($hybrid_img_list);
                    echo $hybrid_list;
                } ?>
            </div>

            <div id="images_num_wrap"></div>
        </div>
    </div>
<?php

$teamsInList = array_keys($teamsInList);
sort($teamsInList);

function callHybrid($hybrid_img_list)
{
    try {
        $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "loadMultipleLicensorPreviews.php";

        $res = HybridHelpers::quickPost(
            $endpoint,
            array(
                'sizeType' => 'both',
                'fileType' => 'both',
                'names' => $hybrid_img_list,
                'api_key' => ERQ_API_KEY,
            )
        );

        if ($res === false) {
            // formAPIError("Error making request to get licensors.");
            return json_encode(array(
                'error' => true,
                'name_thumbs' => "",
                'message' => "Error making request to get licensors.",
            ));
        }

        if (empty($res)) {
            // formAPIError("No response from ERQ for latest licensor information.");
            return json_encode(array(
                'error' => true,
                'name_thumbs' => "",
                'message' => "No response from ERQ for latest licensor information.",
            ));
        } else {
            $resJ = json_decode($res, true);

            if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
                // formAPIError("Bad response from ERQ.");
                return json_encode(array(
                    'error' => true,
                    'name_thumbs' => "",
                    'message' => "Bad response from ERQ: {$res}",
                ));
            } else if ($resJ['error']) {
                $error = implode(" ", $resJ['messages']);
                formAPIError($error);
            } else if (!empty($resJ['data']) && count($resJ['data'])) {
                return json_encode(array(
                    'error' => false,
                    'name_thumbs' => $resJ['data'],
                ));
            } else {
                return json_encode(array(
                    'error' => true,
                    'name_thumbs' => "",
                    'message' => "Unknown response from ERQ.",
                ));
                // formAPIError("Unknown response from ERQ.");
            }
        }

        // formAPIError("Unable to locate licensors.");
        return json_encode(array(
            'error' => true,
            'name_thumbs' => "",
            'message' => "Unable to locate licensors.",
        ));
    } catch (Exception $e) {
        error_log($e);
        // formAPIError("Error gathering hybrid licensors: " . $e->getMessage());

        return json_encode(array(
            'error' => true,
            'name_thumbs' => "",
            'message' => "Error gathering hybrid licensors: " . $e->getMessage(),
        ));
    }
}

?>
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css"/>

    <script type="text/javascript">
        var page_name_title = 'Licensor';
        var panels_in_list = <?php echo json_encode($panels_in_list); ?>;
        var sides_in_list = <?php echo json_encode($sides_in_list); ?>;
        var status_in_list = <?php echo json_encode($status_in_list); ?>;

        var $main_table = $('#main_table');
        var $image_filters = $('#image_filters');
        var $images_wrap = $('.img-licensor');
        var $images_num_wrap = $('#images_num_wrap');
        var $images_rows = $images_wrap.find('.div-licensor');
        var _project_id = '<?php echo $project_id; ?>';
        var _component_id = '<?php echo $component_id; ?>';
        var _subset_board_id = '<?php echo $subset_board_id; ?>';
        var _preload_component = <?php echo isset($preload_component) ? $preload_component : 0;?>;
        var hybrid_list =  <?php echo isset($hybrid_list) ? $hybrid_list : "''";?>;
        var teamsInList = <?php echo json_encode($teamsInList); ?>;
        var show_img = [];

        var updateRows = function () {
            $images_rows.show();
            var filter_statuses = {};

            $('.image_filter_input').each(function () {
                var $that_input = $(this);
                filter_statuses[$that_input.attr('id')] = $that_input.is(':checked');
            });

            let $teamSel = $('#team_filter_sel')

            $images_rows.each(function () {
                var $image_row = $(this);

                var panel = $image_row.attr('data-panel');
                var side = $image_row.attr('data-side');
                var status = $image_row.attr('data-status');

                if (panel == '') {
                    if (!filter_statuses['pil_' + side] || !filter_statuses['st_' + status]) {
                        $image_row.find("td").find("input").prop("checked", false);
                        //$image_row.find("div").find(".checkbox-case").prop("disabled", true);
                        $image_row.hide();
                    } else {
                        if ($image_row.find("div").find(".checkbox-case").attr('data-disable') != 1) {
                            $image_row.find("td").find("input").prop("checked", true);
                            //$image_row.find("div").find(".checkbox-case").prop("disabled", false);
                        }
                    }
                } else {
                    if (!filter_statuses['pilp_' + panel] || !filter_statuses['pil_' + side] || !filter_statuses['st_' + status] /*|| !filter_statuses['pilpo_' + position]*/) {
                        $image_row.find("td").find("input").prop("checked", false);
                        //$image_row.find("div").find(".checkbox-case").prop("disabled", true);
                        $image_row.hide();
                    } else {
                        if ($image_row.find("div").find(".checkbox-case").attr('data-disable') != 1) {
                            $image_row.find("td").find("input").prop("checked", true);
                            //$image_row.find("div").find(".checkbox-case").prop("disabled", false);
                        }
                    }
                }

                if ($teamSel.length) {
                    let teamSelected = $teamSel.val()

                    if (teamSelected && teamSelected !== $image_row.attr('data-team')) {
                        $image_row.hide();
                    }
                }
            });

            $main_table.trigger('update');
            update_num_images();
        };

        $(document).ready(function () {
            <?php if($load_images) { ?>
            var $panel_filter_wrap = $('<div><label class="main_label">Panels</label></div>');
            var $side_filter_wrap = $('<div><label class="main_label">Sides</label></div>');
            var $status_filter_wrap = $('<div><label class="main_label">Status</label></div>');
            var disabled = 'disabled';

            if (panels_in_list.length > 1) {
                disabled = '';
            }

            $.each(panels_in_list, function () {
                $panel_filter_wrap.append('<span><label for="pilp_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilp_' + this + '" value="' + this + '" ' + disabled + '/></span>');
            });

            $.each(sides_in_list, function () {
                <?php if(isset($_GET['side'])) { ?>
                $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="pil_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>
                $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pil_' + this + '" value="' + this + '"/></span>');
                <?php } ?>
            });

            $.each(status_in_list, function () {
                <?php if(isset($_GET['status'])) { ?>
                $status_filter_wrap.append('<span><label for="st_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="st_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>
                $status_filter_wrap.append(`<span><label for="st_${this}">${this}</label><input class="image_filter_input" type="checkbox" checked="checked" id="st_${this}" value="${this}"/></span>`);
                <?php } ?>
            });

            $image_filters.append($panel_filter_wrap).append($side_filter_wrap).append($status_filter_wrap)

            if (teamsInList.length > 1) {
                var $team_filter_sel = $(`<select id="team_filter_sel"><option value=''>Team</option></select>`)

                $.each(teamsInList, function () {
                    $team_filter_sel.append(`<option value="${this}">${this}</option>`);
                });

                $image_filters.append($('<div><label class="main_label">Team</label></div>').append($team_filter_sel));
            }

            $('#team_filter_sel').change(function() {
                $('.checkbox-case').prop('checked', false);
            });

            $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter, #team_filter_sel').change(updateRows);

            <?php } ?>
            <?php if($preload_component) { ?>
            $('#projects option[value=' + _project_id + ']').attr('selected', 'selected');
            $('#projects').change();
            <?php } ?>

            $main_table.tablesorter({
                widgets: ['zebra'],
            });

            update_num_images();

            $("#selectall").on("change", function () {
                $(".checkbox-case:visible").prop("checked", this.checked);
            });

            $(".checkbox-case").on("click", function () {
                if ($(".checkbox-case").length == $(".checkbox-case:checked").length) {
                    $("#selectall").prop("checked", true);
                } else {
                    $("#selectall").prop("checked", false);
                }
            });

            <?php if(isset($_GET['side'])) { ?>
            var side = '<?php echo $_GET['side'] ?>';
            $("#pil_" + side).prop("checked", true);
            <?php } ?>

            <?php if(isset($_GET['status'])) { ?>
            var status = '<?php echo $_GET['status'] ?>';
            $("#st_" + status).prop("checked", true);
            <?php } else { ?>
            $("#st_Inactive").prop("checked", false);
            <?php } ?>
        });

        function update_num_images() {
            var total_images = $images_rows.length;
            var showing_images = $images_rows.not(':hidden').length;

            $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
        }

        $('#component_select').change(function () {
            $('.img-licensor').empty();
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');

            $.each(show_img, function (i, item) {
                item.abort();
            });

            if ($('#component_select').val() != 0) {
                window.location = "LicensorERQ.php?project_id=" + $('#project_licensor_select option:selected').val() + "&subset_id=" + encodeURIComponent($('#component_select').val());
            }
        });

        $(document).ready(function () {
            update_num_images();

            function unique(array) {
                return array.filter(function (el, index, arr) {
                    return index == arr.indexOf(el);
                });
            }

            var statusArray = [];

            $("#main_table tr").find('td.receivedStatus #image_status').each(function () {

                valor = $(this).html();
                statusArray.push(valor);
            })

            const uniqueArray = unique(statusArray);
            $.each(uniqueArray, function (i, item) {
                $('#status_select').append($('<option>', {
                    value: item,
                    text: item
                }));
            });

            $("#status_select").on("change", function () {
                $(".checkbox-case").prop("checked", false);
                $("#selectall").prop("checked", false);

                var select = $(this).val();
                $('tr').each(function () {
                    if ($(this).data("status") == select) {
                        $(this).find('.checkbox-case').prop("checked", true);
                    }
                });
            });

            <?php if (isset($project) && $project && $project->composition_system === 'CLOUDFLOW_CLOUD') { ?>
            let count_img = 0;
            let waitTime = 500;

            $(".show-image").each(function () {
                let id = $(this).data('img');
                count_img++;

                if (count_img >= 10) {
                    count_img = 0;
                    waitTime = waitTime + 500;
                }

                setTimeout(showHybrid, waitTime, id)
            });
            <?php } ?>

            function showHybrid(id) {
                let $img = $('#' + id)
                let $btnPdf = $('.div-' + id + ' .btn-pdf')
                let $btnJpg = $('.div-' + id + ' .btn-jpg')
                let $lic = $('#lic_' + id)

                if (!hybrid_list['error']
                    && hybrid_list.hasOwnProperty('name_thumbs')
                    && hybrid_list.name_thumbs.hasOwnProperty(id)
                    && hybrid_list.name_thumbs[id]
                    && hybrid_list['name_thumbs'][id]['jpeg']['full']
                    && hybrid_list['name_thumbs'][id]['pdf']['proxy']) {
                    $img.attr("src", hybrid_list['name_thumbs'][id]['jpeg']['full'])
                    $btnJpg.attr('href', hybrid_list['name_thumbs'][id]['jpeg']['full'])
                    $btnPdf.attr('href', hybrid_list['name_thumbs'][id]['pdf']['proxy'])
                    $btnPdf.attr('onclick', `window.open("${hybrid_list['name_thumbs'][id]['pdf']['full']}")`)
                    $btnPdf.attr('data-cloudflow', hybrid_list['name_thumbs'][id]['pdf']['cloudflow'])
                    $lic.attr('data-pdf', id)
                } else {
                    $img.parent().parent().css("border-color", "red")
                    $btnPdf.addClass('a-disabled')
                    $btnJpg.addClass('a-disabled')
                    $lic.prop("checked", false)
                    //$lic.attr('disabled', 'disabled')
                    $lic.attr({"data-disable": "1"})
                    $img.attr("src", '../css/images/pdf_not_available.png')
                }

                $img.removeClass('rotate')
                $img.parent().parent().parent().removeClass('d-none')
            }

            $('#stitchLicensor').click(function () {
                $.confirm({
                    title: 'Confirm Stitch Licensor PDF with Selected',
                    content: 'The merge will only be performed if the PDF exists.',
                    type: 'succes',
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Stitch Licensor PDF',
                            btnClass: 'btn-red',
                            action: function () {
                                $("body").addClass("opacity-3");
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");
                                let image_checked = [];

                                $('.checkbox-case:checked').each(function () {
                                    if (!$(this).is(':disabled')) {
                                        let $that = $(this)
                                        let hybridImageUrl = $that.parent().parent().parent().find('a.btn-pdf').attr('data-cloudflow')

                                        if (hybridImageUrl) {
                                            image_checked.push(hybridImageUrl);
                                        }
                                    }
                                });

                                var project = $('#project_licensor_select option:selected').text();
                                var subset = $('#component_select option:selected').text().replace(/ /g, '_');

                                if (image_checked.length > 0) {
                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_actionLicensorPDFERQ.php",
                                        data: {
                                            targets: image_checked,
                                            project: project,
                                            subset: subset,
                                        },
                                        dataType: "json",
                                        success: function (res) {
                                            $('.alert-message').removeClass('d-none');

                                            if (res
                                                && res.hasOwnProperty('error')
                                                && !res.error
                                                && res.hasOwnProperty('data')
                                                && res.data.hasOwnProperty('id')
                                                && res.data.id) {
                                                $('.alert-message').html('<center><font color="#FF0000"><big><strong>Licensors have been queued for stitching. You will receive an email when complete.</strong></big></font></center>');
                                            } else {
                                                let errorMessage = 'An error occurred while attempting to queue the PDF.';

                                                if (res
                                                    && res.hasOwnProperty('error')
                                                    && res.error
                                                    && res.hasOwnProperty('message')
                                                    && res.message) {
                                                    errorMessage = res.message;
                                                }

                                                $('.alert-message').html('<div class="alert alert-warning" role="alert">' + errorMessage + '</div>');
                                            }

                                            swal.close();
                                            $("body").removeClass("opacity-3");
                                            $("body").removeClass("opacity-3");
                                            $(".loader").addClass("dnone");
                                        }
                                    });
                                } else {
                                    $("body").removeClass("opacity-3");
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");

                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Licensor.</strong></big></font></center>');
                                }
                            }
                        },
                    }
                });
            });

            $('#requeueLicensorGeneration').click(function () {
                $.confirm({
                    title: 'Confirm Requeue Licensor Generation',
                    type: 'succes',
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Requeue',
                            btnClass: 'btn-red',
                            action: function () {
                                $("body").addClass("opacity-3");
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");
                                let selectedCPSs = []

                                $('.checkbox-case:checked').each(function () {
                                    let $thatChk = $(this)

                                    //if (!$thatChk.is(':disabled')) {
                                    let checkedCardPanelId = +$thatChk.attr('data-card-panel-id')

                                    if (checkedCardPanelId) {
                                        let $divLicensor = $thatChk.closest('.div-licensor')

                                        if ($divLicensor.length) {
                                            let $dataSide = $divLicensor.attr('data-side')
                                            let sideSingle = null;

                                            if ($dataSide === 'FR') {
                                                sideSingle = 'F'
                                            } else if ($dataSide === 'BK') {
                                                sideSingle = 'B'
                                            }

                                            if (sideSingle && checkedCardPanelId) {
                                                selectedCPSs.push({
                                                    'card_panel_id': checkedCardPanelId,
                                                    'card_panel_side': sideSingle,
                                                })
                                            }
                                        }
                                    }
                                    //}
                                });

                                if (selectedCPSs.length > 0) {
                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_queueCPSLicensorGen.php",
                                        data: {
                                            cardPanelSides: selectedCPSs,
                                        },
                                        dataType: "json",
                                        success: function (data) {
                                            $('.alert-message').removeClass('d-none');

                                            if (data && data.hasOwnProperty('queue_ids')) {
                                                if (data.queue_ids.length > 0) {
                                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>Licensor generation queue entries created.</strong></big></font></center>');
                                                } else {
                                                    $('.alert-message').html('<div class="alert alert-warning" role="alert">No licensor generation queue entries were created for these licensors. No files exist.</div>');
                                                }
                                            } else {
                                                $('.alert-message').html('<div class="alert alert-warning" role="alert">Error sending request to Hybrid cloud.</div>');
                                            }

                                            swal.close();
                                            $("body").removeClass("opacity-3");
                                            $("body").removeClass("opacity-3");
                                            $(".loader").addClass("dnone");
                                        }
                                    });
                                } else {
                                    $("body").removeClass("opacity-3");
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");

                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Licensor.</strong></big></font></center>');
                                }
                            }
                        },
                    }
                });
            })

            $('#downloadLicensor').click(function () {
                $.confirm({
                    title: 'Confirm Download Licensor Report for Selected',
                    // content: 'The merge will only be performed if the PDF exists.',
                    type: 'succes',
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Download Report',
                            btnClass: 'btn-red',
                            action: function () {
                                $("body").addClass("opacity-3");
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");

                                var m = 1;
                                var project = $('#project_licensor_select option:selected').text();
                                var subset = $('#component_select option:selected').text().replace(/ /g, '_');
                                var csvFileData = [];
                                csvFileData[0] = ['Project Code', 'Project Name', 'Subset Name', 'Card ID', 'Approval Status', 'Image #', 'Pickup Source', 'Uniform Change', ''];


                                var image_checked = [];
                                var cards = [];
                                var positions_in_list = [];
                                <?php if($positions_json != ''){ ?>
                                positions_in_list = <?php echo $positions_json; ?>;
                                <?php } ?>
                                $('.checkbox-case:checked').each(function () {
                                    let $that = $(this)

                                    if ($that.is(':disabled') != true) {
                                        let hybridImageUrl = $that.parent().parent().parent().find('a.btn-pdf').attr('data-cloudflow')

                                        if (hybridImageUrl) {
                                            var card = $(this).data("card");
                                            var component = $(this).data("component");
                                            var status = $(this).data("status");
                                            var panel = $(this).data("panel");
                                            var pu = $(this).data("pu");

                                            $.each(positions_in_list, function (indice, valor) {
                                                var found = image_checked.includes(project + "_" + card + panel + "F" + valor);

                                                if (found === false) {
                                                    image_checked[m] = project + "_" + card + panel + "F" + valor;
                                                    cards[m] = card;
                                                    csvFileData[m] = [project, component, subset, card, status, valor, pu, 'No', project + "_" + card + panel + "F" + valor];
                                                    m++;
                                                }
                                            });
                                        }
                                    }
                                });

                                var unique = image_checked.filter((x, j) => image_checked.indexOf(x) === j);
                                csvFileData = csvFileData.filter((x, j) => csvFileData.indexOf(x) === j);

                                if (image_checked.length > 0) {
                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_getVersionHistory.php",
                                        data: "images=" + unique,
                                        dataType: "text",
                                        success: function (data) {
                                            var obj = JSON.parse(data);
                                            var uc = obj.images;

                                            download(csvFileData, uc, project + ' ' + subset + ' Licensor Report');
                                        }
                                    });

                                } else {
                                    $("body").removeClass("opacity-3");
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");

                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Licensor.</strong></big></font></center>');
                                }
                            }
                        },
                    }
                });
            });


            function download(csvFileData, uc, title) {
                var csv = '';
                var rowfirst = '';

                csvFileData.forEach(function (row) {

                    if (uc[row[8]]) {
                        if (uc[row[8]].uc) {
                            row[7] = 'Yes';
                        }
                        if (uc[row[8]].pu) {
                            row[6] = uc[row[8]].pu;
                        }
                    }
                    row[8] = '';
                    if (rowfirst != row.join(',')) {
                        csv += row.join(',');
                        csv += "\n";
                        rowfirst = row;
                    }
                });

                var csv = new Blob([csv], {
                    type: "text/csv"
                });

                var hiddenElement = document.createElement('a');
                hiddenElement.href = URL.createObjectURL(csv);

                //provide the name for the CSV file to be downloaded
                hiddenElement.download = title + '.csv';
                hiddenElement.click();

                $("body").removeClass("opacity-3");
                $("body").removeClass("opacity-3");
                $(".loader").addClass("dnone");
            }

            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: {
                    existBoardbyProject: $('#project_licensor_select').val(),
                },
                dataType: "text",
                cache: true,
                success: function (r) {
                    if (r > 0) {
                        $('#select_subset_board').removeClass('d-none');
                        $('#component_select_label_wrap').text('Board');
                    } else {
                        $('#select_subset_board').addClass('d-none');
                        $('#component_select_label_wrap').text('Subset');
                    }

                    if (window.load_by === 'subset' || window.load_by === 'team') {
                        $('#component_select_label_wrap').text('Subset');
                    }
                }
            });

        });


        $('#project_licensor_select').change(function () {
            var id = $(this).val();

            if (id == 0) {
                return;
            }

            _subset_board_id = '';
            $('#component_select').empty();
            $('.img-licensor').empty();
        });

        $('#select_subset_board').click(function () {
            $('#component_select').empty();

            if ($('#select_subset_board u').text() == '(Show Boards Instead)') {
                $('#select_subset_board u').text('(Show Subsets Instead)');
                $('#component_select_label_wrap').text('Board');
                getBoards();
            } else {
                $('#select_subset_board u').text('(Show Boards Instead)');
                $('#component_select_label_wrap').text('Subset');
                let withTeams = (window.load_by === 'team' || window.project_is_team_mode) ? 1 : 0;
                getSubsets(withTeams);
            }

            var path = location.href;
            var url = path.split('&');
            window.history.replaceState(null, null, url[0]);

        });
    </script>

    <script src="../script/project_licensor_selects.js"></script>
    <script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>