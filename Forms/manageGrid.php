<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();
$projectsT = new Projects();
$form = null;
$project = null;

if (!$formsT->userHasAccessToManageForms($User)) {
    die('Please request access to this page by contacting dev.');
}

if (!empty($_GET['formId'])) {
    $form = $formsT->fetchById((int)$_GET['formId']);
}

if (!$form) {
    throw new Exception('Invalid form');
}

$project = $form->getProject();
$validRotationVals = FormCards::getValidRotationValues();

$allSubsetsRes = mysql_query("select su.id, su.name 
            from components co 
            inner join subsets su on co.id = su.component_id 
            where co.project_id = {$project->id} 
                and su.name not like 'zzz%' 
            order by su.name");

$packzTemplateData = ($form->packz_template_data) ? json_decode($form->packz_template_data, true) : null;
$formArr = $form->toArray();

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Forms: Manage Grid</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/manage.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/manage_grid.css?v15=15"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div class="project-form-name-wrap">
                <span>
                    <a href="manage.php?projectId=<?php echo $project->id; ?>" title="View Form List">
                        <img style="height: 16px; vertical-align: middle;" src="../images/grid.png"/>
                    </a>
                </span>
                <span><?php echo $project->code; ?></span>
                <span><?php echo $form->name; ?></span>
                <span>
                    <?php
                    if ($form->name_description) {
                        echo "{$form->name_description}";
                    } else {
                        echo "{$form->getFormNameFormatted()}";
                    }
                    ?>
                </span>
                <span>
                    <?php
                    if ($form->description_alt) {
                        echo "{$form->description_alt}";
                    }
                    ?>
                </span>
                <span><?php echo "PACKZ Template <b>{$form->getPackzTemplateName()}</b>"; ?></span>
                <span id="inactive-card-list"></span>
            </div>
            <div id="inline_headers">
                <div class="pull-left">
                    <table class="manage-grid-info-table">
                        <thead>
                        <tr>
                            <th>Slots</th>
                            <th>Wide</th>
                            <th>Assigned</th>
                            <th>Approved</th>
                            <th>Selected</th>
                            <th>Deselected</th>
                            <th>Hybrid</th>
                            <th>Impos</th>
                            <th>Selectors</th>
                            <th>Actions</th>
                            <th>Copy Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><?php echo $form->num_slots_total; ?></td>
                            <td><?php echo $form->num_slots_wide; ?></td>
                            <td><span id="num_slots_assigned"></span></td>
                            <td><span id="num_slots_approved"></span></td>
                            <td><span id="num_slots_selected"></span></td>
                            <td><span id="num_slots_deselected"></span></td>
                            <td>
                                <button id="num_hybrid_requests"></button>
                            </td>
                            <td>
                                <button id="num_cf_impos"></button>
                            </td>
                            <td>
                                <div>
                                    <button id="select_all_slots">All</button>
                                    <button id="deselect_all_slots">None</button>
                                </div>
                                <div style="margin-top: 5px;">
                                    <button id="select_like_rows">Like Rows</button>
                                </div>
                                <div style="margin-top: 5px;">
                                    <button id="select_like_columns">Like Columns</button>
                                </div>
                            </td>
                            <td class="actions">
                                <div>
                                    <select id="mass_rotations">
                                        <option value="">Rotation</option>

                                        <?php foreach ($validRotationVals as $validRotationVal) { ?>
                                            <option value="<?php echo $validRotationVal; ?>"><?php echo $validRotationVal; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div>
                                    <input type="checkbox" id="mass_unassign"/>
                                    <label for="mass_unassign">Unassign</label>
                                </div>

                                <div>
                                    <button id="save_mass">Save</button>
                                </div>
                            </td>
                            <td class="actions">
                                <div>
                                    <input type="checkbox" id="copy_up"/>
                                    <label for="copy_up">Copy Up</label>
                                </div>

                                <div>
                                    <input type="checkbox" id="copy_down"/>
                                    <label for="copy_down">Copy Down</label>
                                </div>

                                <div>
                                    <input type="checkbox" id="copy_right"/>
                                    <label for="copy_right">Copy Right</label>
                                </div>

                                <div>
                                    <input type="checkbox" id="copy_left"/>
                                    <label for="copy_left">Copy Left</label>
                                </div>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pull-right">
                    <div class="top-right-buttons">
                        <a class="top-right-button-ele" href="editForm.php?formId=<?php echo $form->id; ?>">Form
                            Settings</a>
                        <button id="assign_subset_toggle" class="top-right-button-ele">Assign Subset</button>
                        <button id="mirror_side" class="top-right-button-ele">Mirror Side</button>
                        <button id="upload_csv" class="top-right-button-ele">Upload CSV</button>
                    </div>

                    <div class="top-right-buttons">
                        <button id="fetch_hybrid_licensors" class="top-right-button-ele"
                                title="Fetch Hybrid Licensors">Refresh Licensors
                        </button>
                        <button id="fetch_hybrid_asset_data" class="top-right-button-ele"
                                title="Fetch Hybrid Asset Data (mod times etc)">Refresh PDF Mod
                        </button>
                        <button id="compare_dates" class="top-right-button-ele"
                                title="Compare Hybrid mod dates to Proofs">Compare Dates
                        </button>
                    </div>

                    <div class="top-right-buttons">
                        <button id="push_imposition" class="top-right-button-ele">Push Impo</button>
                        <button id="send_hybrid" class="top-right-button-ele">Send Hybrid</button>
                    </div>

                    <div class="top-right-buttons">
                        <label for="operator_note">Operator Note:</label><br/>
                        <textarea rows="3" cols="30" id="operator_note"><?php echo $form->operator_note; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="clearfix"></div>
            <div id="mg_loading_wrap"></div>
            <div class="clearfix"></div>

            <div id="mg_hybrid_requests">
                <div>
                    <button id="manual_refresh_hybrid_requests">Refresh Hybrid History</button>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Id</th>
                        <th>Created At</th>
                        <th>Created By</th>
                        <th>Status</th>
                        <th>Last History</th>
                    </tr>
                    </thead>
                    <tbody id="mg_hybrid_requests_tbody"></tbody>
                </table>
            </div>

            <div class="clearfix"></div>

            <div id="mg_cf_impos">
                <div>
                    <button id="manual_refresh_cf_impos">Refresh CF Impo History</button>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Id</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Revision</th>
                        <th>Dashboard</th>
                    </tr>
                    </thead>
                    <tbody id="mg_cf_impos_tbody"></tbody>
                </table>
            </div>

            <div class="clearfix"></div>

            <div id="mg_assign_subset">
                <div>
                    <label for="mg_assign_subset_select">Select Subset</label>

                    <select id="mg_assign_subset_select">
                        <?php
                        while ($allSubsetsRow = mysql_fetch_assoc($allSubsetsRes)) {
                            echo "<option value='{$allSubsetsRow['id']}'>{$allSubsetsRow['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div>
                    <label>Sides</label>

                    <select id="mg_assign_subset_sides">
                        <option value="FB">F &amp; B</option>
                        <option value="F">F</option>
                        <option value="B">B</option>
                    </select>
                </div>

                <div>
                    <label>Only Insert Into Empty Slots</label>

                    <input type="checkbox" id="mg_assign_subset_only_empty_slots" checked/>
                </div>

                <div>
                    <button id="mg_assign_subset_populate">Populate Form</button>
                </div>
            </div>

            <div class="clearfix"></div>
            <div id="mg_grid_wrap"></div>
            <div class="clearfix"></div>

            <div id="mg_grid_gripper">
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <span class="gripper-text">GRIPPER</span>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
                <div class="icons8-dotted-line"></div>
            </div>

            <div class="clearfix"></div>

        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">
        var project = <?php echo json_encode($project->toArray()); ?>;
        var form = <?php echo json_encode($formArr); ?>;
        var formPackzTemplateData = <?php echo json_encode($packzTemplateData); ?>;
        var validRotationValues = <?php echo json_encode($validRotationVals); ?>;
        var cfBaseUrl = '<?php echo URL_APPLICATION_BASE; ?>';
    </script>

    <script type="text/javascript" src="js/manage_grid.js?v31=31"></script>
<?php include('../includes/footer.php'); ?>