<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('class.IndividualProject.php');
require_once('../Messaging/class.userPreferences.php');
require_once('../Messaging/class.dashboardView.php');
require_once('../Messaging/class.miscMessagingFunctions.php');
require_once('../Excel_V2/class.SLMisc.php');

$usersT = new Users();
$projectDivisionsT = new ProjectDivisions();
$allProjectDivisions = $projectDivisionsT->fetchAllForList();

$userPrefs = new MessagingUserPreferences($User->id);

if (isset($_GET['dashboardView']))
    $userPrefsView = new DashboardView($_GET['dashboardView']);
else
    $userPrefsView = new DashboardView();

$defaultDashPrefs = "http://" . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];

if (isset($_GET['clearFilters'])) {
    $userPrefs->dash_prefs = "";
    $userPrefs->updateUserPrefs();

    if (!isset($_GET['dashboardView']))
        header("Location: DashMain.php");
    else
        header("Location: DashMain.php?dashboardView={$_GET['dashboardView']}");

    exit();
} else if (!isset($_GET['showAllProjects']) && !isset($_GET['showFullProjectName']) && !isset($_GET['showMyProjects']) && !isset($_GET['showShipped']) && !isset($_GET['excludeBilled'])) {
    if (!empty($userPrefs->dash_prefs) && $defaultDashPrefs != $userPrefs->dash_prefs) {
        header("Location: {$userPrefs->dash_prefs}");
        exit();
    }
} else {
    if ($defaultDashPrefs !== $userPrefs->dash_prefs) {
        $userPrefs->dash_prefs = $defaultDashPrefs;
        $userPrefs->updateUserPrefs();
    }
}

$projectsTable = new Projects();
$checked = '';
$checked_show_shipped = '';
$checked_exclude_billed = '';
$checked_show_my_projects = '';
$checked_show_full_project_name = '';

if (isset($_GET['showAllProjects'])) $checked = 'checked';
if (isset($_GET['showShipped'])) $checked_show_shipped = 'checked';
if (isset($_GET['excludeBilled'])) $checked_exclude_billed = 'checked';
if (isset($_GET['showFullProjectName'])) $checked_show_full_project_name = 'checked';
if (isset($_GET['showMyProjects'])) {
    $checked_show_my_projects = 'checked';
    $showMyProjects = true;
} else {
    $showMyProjects = false;
}

$projectsFromSubsRes = mysql_query("SELECT ps.project_id FROM project_subscriptions ps WHERE ps.user_id = {$User->id}");
$projectsUserSubscribedTo = array();

while ($rowProjectFromSubs = mysql_fetch_assoc($projectsFromSubsRes)) {
    $projectsUserSubscribedTo[] = $rowProjectFromSubs['project_id'];
}

$projectDivisionId = null;

if (!empty($_GET['projectDivisionId'])) {
    $projectDivisionId = (int)$_GET['projectDivisionId'];
}

$activeWhere = "";
$shippedWhere = "";

if ($projectDivisionId) {
    $projDivisionWhere = "AND pr.project_division_id = {$projectDivisionId}";
} else {
    $projDivisionWhere = "";
}

if (isset($_GET['showAllProjects'])) {

} else if (isset($_GET['showShipped'])) {
    $activeWhere = "AND pr.active = 1";
} else {
    $activeWhere = "AND pr.active = 1";
    $shippedWhere = "AND pr.shipped_product = 0";
}

if (!empty($checked_exclude_billed)) {
    $billedWhere = "AND pr.billed = 0";
} else {
    $billedWhere = "";
}

if ($showMyProjects && count($projectsUserSubscribedTo)) {
    $showMyProjectsWhere = "AND pr.id IN (" . implode(",", $projectsUserSubscribedTo) . ")";
} else {
    $showMyProjectsWhere = "";
}

$where = trim("{$activeWhere}
          {$shippedWhere}
          {$projDivisionWhere}
          {$billedWhere}
          {$showMyProjectsWhere}");

if (strpos($where, 'AND ') === 0) {
    $where = substr($where, 4);
}

if ($where !== '') {
    $where = "WHERE {$where}";
}

$projectsQ = "SELECT pr.id,
                   pr.code,
                   pr.name,
                   pr.billed,
                   pr.last_sl_faulty,
                   pr.production_coordinator,
                   pr.associate_project_manager,
                   pr.assistant_brand_manager,
                   pr.art_director,
                   pr.lead_designer,
                   pr.subject_list_editor,
                   pr.mastered_by,
                   COUNT(su.id)                                                                      AS num_subsets,
                   (SELECT sl_in.id from subject_lists sl_in WHERE sl_in.project_id = pr.id LIMIT 1) AS has_sl_upload,
                   stat.*
            FROM projects pr
                     LEFT JOIN components co ON pr.id = co.project_id
                     LEFT JOIN subsets su ON co.id = su.component_id
                     LEFT JOIN project_status stat on pr.code = stat.project_code
                {$where}
            GROUP BY pr.id
            ORDER BY pr.code";

$projectsRes = mysql_query($projectsQ);

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Dashboard Main</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/dash_main.css"/>
        <?php
        if ($userPrefs->stretch_project_details_to_window_size) {
            echo '
                <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

                <style type="text/css">
                    #main_content, #content {  width: 99% !important; }
                    #top_nav_main { width: 99.8%; }
                </style>
            ';
        }
        ?>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <style type="text/css">
            #rex_image_view_printable_csv {
                float: right;
                margin-right: 15px;
            }

            #rex_image_view_printable_csv:hover {
                cursor: pointer;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4 style="margin-bottom: 5px !important;">Project Information Dashboard
                <select style="margin-left: 35px; float: right;" id="dashboardView">
                    <?php
                    $selectedViewId = (isset($_GET['dashboardView'])) ? $_GET['dashboardView'] : 0;

                    echo DashboardView::getAvailableViewsInputs($User->id, $selectedViewId);

                    echo "<option value='grid'>Grid View</option>";
                    echo "<option value='image_view'>Image View</option>";

                    if ($User->getUserCompanyType() === 'rex') {
                        echo "<option value='billing'>Billing View</option>";
                    }

                    echo "<option value='user_settings'>User Settings</option>";
                    echo "<option value='grid'>Grid View</option>";
                    ?>
                </select>

                <a href="javascript:;" id="dropdown_filters_button">Filters</a>

                <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export'/>
            </h4>

            <div id="dropdown_filters">
                <span class="drop_filter_entry">
                    <input type="checkbox" <?php echo $checked; ?> id="showAllProjects"/>
                    <span class="filter_text">Include inactive</span>
                </span>
                <span class="drop_filter_entry">
                    <input type="checkbox" <?php echo $checked_show_shipped; ?> id="showShipped"/>
                    <span class="filter_text">Include shipped</span>
                </span>
                <span class="drop_filter_entry">
                    <input type="checkbox" <?php echo $checked_exclude_billed; ?> id="excludeBilled"/>
                    <span class="filter_text">Exclude Billed</span>
                </span>
                <span class="drop_filter_entry">
                    <input type="checkbox" <?php echo $checked_show_my_projects; ?> id="showMyProjects"/>
                    <span class="filter_text">Show only my projects</span>
                </span>
                <span class="drop_filter_entry">
                    <input type="checkbox" <?php echo $checked_show_full_project_name; ?> id="showFullProjectName"/>
                    <span class="filter_text">Show full project name</span>
                </span>
                <span class="drop_filter_entry">
                    <select id="projectDivision">
                        <option value="">All</option>

                        <?php foreach ($allProjectDivisions as $allProjectDivision) { ?>
                            <?php
                            $pdSel = '';
                            if ($projectDivisionId && $projectDivisionId == $allProjectDivision->id) {
                                $pdSel = 'selected';
                            }
                            ?>
                            <option <?php echo $pdSel; ?> value="<?php echo $allProjectDivision->id; ?>"><?php echo $allProjectDivision->name; ?></option>
                        <?php } ?>
                    </select>
                    <span class="filter_text">Division</span>
                </span>
            </div>

            <table cellpadding="0" cellspacing="0" id="projectListTable">
                <thead>
                <tr>
                    <th title="Project Code" class="tooltip">Project</th>
                    <th title="Project Name" class="tooltip">Name</th>
                    <th id="dash_main_num_subsets" title="Number of Subsets" class="tooltip removable">Num <br/> Subsets
                    </th>
                    <th id="dash_main_total_cards" title="Total Number of Cards" class="tooltip removable">Total <br/>
                        Cards
                    </th>
                    <th id="dash_main_total_card_panel_sides" title="Total Number of Card Panel Sides"
                        class="tooltip removable">Total CPS
                    </th>
                    <th id="heading_dash_main_total_approved" title="Total Panel Sides Approved"
                        class="tooltip removable">Total <br/>Approved
                    </th>
                    <th id="dash_main_total_composed" title="Total Panel Sides Composed" class="tooltip removable">Total
                        <br/>Composed
                    </th>
                    <th id="dash_main_total_CPS_composed_gross" title="Total Panel Sides Composed"
                        class="tooltip removable">Total CPS <br/>Composed
                    </th>
                    <th id="dash_main_out_for_proof" title="Total Panels Sides Out For Proof" class="tooltip removable">
                        Out For <br/>Proof
                    </th>
                    <th id="dash_main_total_images" class="removable">Images <br/> Expected</th>
                    <th id="dash_main_images_received" class="removable">Images Rec <br/> w/ Pickups</th>
                    <th id="dash_main_images_received_rex" class="removable">Images Rec Rex</th>
                    <th id="dash_main_images_missing" class="removable">Images <br/> Missing</th>
                    <th id="dash_main_images_missing_rex" class="removable">Images Missing Rex</th>
                    <th id="dash_main_incoming_files" class="removable">Incoming <br/> Files</th>
                    <th id="dash_main_images_level1" class="removable">Level1</th>
                    <th id="dash_main_images_level2" class="removable">Level2</th>
                    <th id="dash_main_images_level3" class="removable">Level3</th>
                    <th id="dash_main_images_level4" class="removable">Level4</th>
                    <th id="dash_main_images_total_pickups" class="removable">Pickups</th>
                    <th id="dash_main_images_retouched" class="removable">Total <br/> Retouched</th>
                    <th id="dash_main_images_replacements" class="removable">Img <br/> Replaced</th>
                    <th id="dash_main_pickup_cards" class="removable">Pickup <br/> Cards</th>
                    <th id="dash_main_pickup_cards_f" class="removable">PU Cards <br/> Front</th>
                    <th id="dash_main_pickup_cards_b" class="removable">PU Cards <br/> Back</th>
                    <th id="dash_main_earliest_r1" title="Earliest R1 Proof" class="tooltip removable">Earliest R1<br/>
                        Proof Due
                    </th>
                    <th id="dash_main_subject_lists" class="removable">Sub <br/> Lists</th>
                    <th id="dash_main_rex_contact" class="removable">Rex <br/> Contact</th>
                    <th id="dash_main_topps_contact_tc" class="removable">APM</th>
                    <th id="dash_main_topps_contact_abm" class="removable">Assistant <br/> Brand Manager</th>
                    <th id="dash_main_topps_contact_ad" class="removable">Art <br/> Director</th>
                    <th id="dash_main_topps_contact_lsd" class="removable">Lead <br/> Designer</th>
                    <th id="dash_main_topps_contact_sle" class="removable">Subject List <br/> Editor</th>
                    <th id="dash_main_mastered_by" class="removable">Mastered By</th>
                </tr>
                </thead>
                <tbody id="table_body">
                <?php
                while ($project = mysql_fetch_assoc($projectsRes)) {
                    if ($checked_show_full_project_name !== 'checked' && strlen($project['name']) > 20) {
                        $project['name'] = substr($project['name'], 0, 27) . '...';
                    }

                    echo '<tr class="projectRow" id="project_' . $project['code'] . '_' . $project['id'] . '">';

                    echo '<td width="65">';
                    if (in_array($project['id'], $projectsUserSubscribedTo)) {
                        echo '<a href="javascript:;" class="subscribe" title="Unsubscribe from project" id="project_unsubscribe_' . $project['id'] . '">
                    <img src="../Messaging/images/on_star.png"/></a>';
                    } else {
                        echo '<a href="javascript:;" class="subscribe" title="Subscribe to project" id="project_subscribe_' . $project['id'] . '">
                    <img src="../Messaging/images/off_star.gif"/></a>';
                    }
                    echo '<a href="DashProjectDetails.php?projectId=' . $project['id'] . '">' . $project['code'] . '</a>';
                    echo '</td>';

                    echo '<td width="170">' . $project['name'] . '</td>';

                    echo '<td>' . $project['num_subsets'] . '</td>';

                    echo '<td>' . $project['dash_total_cards'] . '</td>';
                    echo '<td>' . $project['dash_total_card_panel_sides'] . '</td>';
                    echo '<td>' . $project['dash_total_approved'] . '</td>';
                    echo '<td>' . $project['dash_total_composed'] . '</td>';
                    echo '<td>' . $project['full_composed'] . '</td>';
                    echo '<td>' . $project['dash_out_for_proof'] . '</td>';
                    echo '<td>' . $project['dash_total_images'] . '</td>';
                    echo '<td>' . $project['dash_images_received'] . '</td>';
                    echo '<td>' . $project['totalImagesReceivedRex'] . '</td>';

                    echo '<td>';
                    echo $project['dash_total_images'] - $project['dash_images_received'];
                    echo '</td>';

                    echo '<td>';
                    echo $project['dash_total_images'] - $project['totalImagesReceivedRex'];
                    echo '</td>';

                    echo '<td>' . $project['incoming_files'] . '</td>';
                    echo '<td>' . $project['level1'] . '</td>';
                    echo '<td>' . $project['level2'] . '</td>';
                    echo '<td>' . $project['level3'] . '</td>';
                    echo '<td>' . $project['level4'] . '</td>';
                    echo '<td>' . $project['pickups'] . '</td>';
                    echo '<td>' . $project['retouched'] . '</td>';
                    echo '<td>' . $project['replacements'] . '</td>';
                    echo '<td>' . $project['pickup_cards'] . '</td>';
                    echo '<td>' . $project['pickup_cards_f'] . '</td>';
                    echo '<td>' . $project['pickup_cards_b'] . '</td>';

                    $earliestR1Proofs = '';

                    if ($project['earliest_r1_proofs']) {
                        $earliestR1Proofs = date('n/j/y', strtotime($project['earliest_r1_proofs']));
                    }

                    echo '<td>' . $earliestR1Proofs . '</td>';

                    echo '<td>';
                    if ($project['last_sl_faulty']) {
                        echo "<a target='_blank' class='sl_exclamation_link' href='../Excel_V2/subjectListUploads.php?project_id={$project['id']}'><img width='18' class='sl_warn' src='../images/excla2.png' title='Last upload with errors'/></a>";
                    } else if ($project['has_sl_upload']) {
                        echo "<a class='sl_download_disc_link' target='_blank' href='subjectListDownloader.php?projectId={$project['id']}'><img alt='Download SL' src='../images/download.png'/></a>";
                    }
                    echo '</td>';

                    foreach (array('production_coordinator', 'associate_project_manager',
                                 'assistant_brand_manager', 'art_director', 'lead_designer',
                                 'subject_list_editor', 'mastered_by') as $userIdFetchInfo) {
                        echo '<td width="75">';
                        if ($project[$userIdFetchInfo] && $userFetchedInfo = $usersT->fetchById($project[$userIdFetchInfo], true)) {
                            echo $userFetchedInfo->getFirstInitialLastName();
                        }
                        echo '</td>';
                    }

                    echo '</tr>';
                }
                ?>
                </tbody>
            </table>

            <br/>

            <div style="display: block; clear: both; padding-top: 15px;"><img src="../images/lightning.png"
                                                                              title="Instant Card Search"
                                                                              style="margin-right: 8px;"/><input
                        type="text" id="cardSearch" name="cardSearch"/></div>

            <table id="searchResultsCard" style="display: none; ">
                <thead>
                <tr>
                    <th>Card</th>
                    <th>Project</th>
                    <th>Subset</th>
                </tr>
                </thead>
                <tbody id="search_table_body">
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        var user_id = <?php echo $User->id; ?>;
        var show_my_projects = <?php echo (isset($_GET['showMyProjects'])) ? 'true' : 'false'; ?>;
        var user_type = '<?php echo $User->getUserCompanyType(); ?>';
        var current_view_name = null, ctrlPressed = false;

        <?php if($userPrefsView->name == 'Production View' || $userPrefsView->name == 'Billing View') { ?>
        var viewEditable = false;
        <?php } else { ?>
        var viewEditable = true;
        <?php } ?>

        $(document).ready(function () {
            $(window).keydown(function (evt) {
                if (evt.which == 17) { // ctrl
                    ctrlPressed = true;
                }
            }).keyup(function (evt) {
                if (evt.which == 17) { // ctrl
                    ctrlPressed = false;
                }
            });

            $("th.removable").live("click", function () {
                var that = $(this);
                var columnName = that.attr('id');

                if (viewEditable && ctrlPressed) {
                    $.ajax({
                        type: "POST",
                        url: "DashMiscInfo.php",
                        data: "removeColumnFromView=<?php echo $userPrefsView->id; ?>&columnName=" + columnName + "",
                        dataType: "text",
                        success: function (data) {
                            buildFilterString();
                        }
                    });
                }
            });

            $('#projectListTable').dataTable({
                "aaSorting": [[0, 'asc'], [1, 'asc']],
                "iDisplayLength": 9999,
                "aoColumns": [
                    null,
                    null,
                    <?php

                    if ($userPrefsView->dash_main_num_subsets) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_cards) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_card_panel_sides) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_approved) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_composed) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_CPS_composed_gross) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_out_for_proof) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_total_images) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_received) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_received_rex) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_missing) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_missing_rex) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    /*if($userPrefsView->dash_main_incoming_files) echo "null,";
                    else*/ echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_level1) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_level2) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_level3) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_level4) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_total_pickups) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    /*if($userPrefsView->dash_main_images_retouched) echo "null,";
                    else*/ echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_images_replacements) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_pickup_cards) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_pickup_cards_f) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_pickup_cards_b) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_earliest_r1) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_subject_lists) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_rex_contact) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_topps_contact) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_abm) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_ad) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_ld) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_sle) echo "null,";
                    else echo "{ \"bVisible\": false },";

                    if ($userPrefsView->dash_main_mastered_by) echo "null";
                    else echo "{ \"bVisible\": false }";

                    ?>
                ],
                "bAutoWidth": false,
                "oLanguage": {
                    "sLengthMenu": 'Display <select>' +
                        '<option value="99999">All</option>' +
                        '<option value="10">10</option>' +
                        '<option value="20">20</option>' +
                        '<option value="40">40</option>' +
                        '<option value="60">60</option>' +
                        '</select> records'
                }
            });

            $("#projectListTable").stickyTableHeaders();

            $('#rex_image_view_printable_csv').click(function () {
                table_to_csv($('#projectListTable'), "1", "DashboardMain", "Dashboard");
            });
        });
    </script>
    <script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
    <script src="../script/sl_error.js"></script>
    <script src="subscribe_project.js"></script>
    <script src="../script/dash_main_view_header_handler.js?v=5"></script>
    <script src="../script/dash_main.js"></script>
<?php include('../includes/footer.php'); ?>