<?php

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once('../login/loginChecker.php');

if (isset($_GET['hide_queued_data'])) {
    $show_queued_data = false;
} else {
    $show_queued_data = true;
}

require_once('query.GetSubjects.php');
require_once('SLEditor/checkCPSApproved.php');
require_once('SLEditor/getNumImagesOnSubjects.php');

require_once('../includes/class.SubsetPanelOptions.php');
require_once('../includes/class.CardPanelOptions.php');
require_once('../includes/class.CardPanelOptionGetters.php');

$subsetPanelOptionsClass = new SubsetPanelOptions();
$required_columns_options = $subsetPanelOptionsClass->getColumnsForOSLE($subsetRow['id']);
$cardPanelOptionLists = new CardPanelOptionLists();

$current_user_res = mysql_query("SELECT * FROM users WHERE id={$User->id}");
$current_user = mysql_fetch_assoc($current_user_res);
$editable = true;

if ($projectRow['code'] == '11UMOT' || $projectRow['code'] == '12TTFB' || $projectRow['code'] == '12TMFB')
    $editable = false;

$allowed_to_sync_users = array('krio', 'dnall', 'vsita', 'csukhadia', 'Jay');

$res_u = mysql_query("SELECT u.username FROM users u WHERE
                        u.id='{$projectRow['production_coordinator']}'
                        OR u.id='{$projectRow['production_coordinator_topps']}'
                        OR u.id='{$projectRow['assistant_brand_manager']}'
                        OR u.id='{$projectRow['subject_list_editor']}'");

while ($row_u = mysql_fetch_assoc($res_u))
    $allowed_to_sync_users[] = $row_u['username'];

if (!in_array($current_user['username'], $allowed_to_sync_users))
    $hide_sync_button = true;
else
    $hide_sync_button = false;

if (isset($_REQUEST['edit_mode'])) {
    $edit_mode = true;
} else {
    $edit_mode = false;
}

$active_card_numbers_in_view = array();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>TCF :: Subject List View</title>
    <link rel="stylesheet" href="grid/slick.grid.css" type="text/css" media="screen" charset="utf-8"/>
    <link rel="stylesheet" href="grid/examples/examples.css" type="text/css" media="screen" charset="utf-8"/>
    <link rel="stylesheet" href="grid/controls/slick.pager.css" type="text/css" media="screen" charset="utf-8"/>
    <link rel="stylesheet" href="grid/css/smoothness/jquery-ui-1.8.5.custom.css" type="text/css" media="screen"
          charset="utf-8"/>
    <link rel="stylesheet" href="grid/controls/slick.columnpicker.css" type="text/css" media="screen" charset="utf-8"/>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <link rel="stylesheet" href="../css/osle.css?v5=5" type="text/css"/>
    <style>
        <?php
            if($hide_sync_button) {
               echo " #download_synced_sheet { display: none !important; } ";
            }
        ?>
    </style>
</head>
<body>
<a style="position: absolute; top: 4px; right: 310px;" target="_blank"
   href="SubjectListView_printable.php?subsetId=<?php echo $subsetRow['id']; ?>"><img style="width:16px;"
                                                                                      title="View Printable"
                                                                                      src="../images/print_big.png"></a>
<div style="width:99.9%;float:left;">
    <div class="grid-header" style="width:100%" id="grid_head_holder">
        <label><?php echo $projectRow['code'] . " :: " . $componentRow['name'] . " :: " . $subsetRow['name'];
            if ($subsetStatusRow && $subsetStatusRow['dash_hi_low_topps_card_id']) echo " :: " . $subsetStatusRow['dash_hi_low_topps_card_id'];
            if (!$editable) echo " <b style='color: red;' title='Formula error on SL.'>NOT EDITABLE</b>"; ?></label>
        <span id='filter_panel' class="top_menu_item" title="Toggle search panel" onClick="toggleFilterRow()">Filter Panel</span>
        <span class="top-bar-margin version-list">Version <?php echo $SLRow['list_version']; ?><span
                    id="plus_sign">+</span></span>
        <?php
        if ($errored_sl && $errored_sl['id'] >= $SLRow['id']) {
            echo "<img title='An upload is currently in progress for this project. Please check back to sync.' style='padding-top: 4px; margin-left: 30px; width: 16px; height: 16px;' src='../images/yellow_ex.png'/>";
        } else { ?>
            <a class="top-bar-margin" title="Download merged SL with latest updates AND optionally sync the project"
               href="../Excel_V2/SyncChangesToList.php?projectId=<?php echo $projectRow['id']; ?>"
               id="download_synced_sheet" target="_blank">
                Sync this version
            </a>
        <?php } ?>
        <?php
        if ($errored_sl && $errored_sl['id'] >= $SLRow['id']) {
            echo "<img title='An upload is currently in progress for this project. Please check back to download.' style='float: right; padding-top: 4px; margin-right: 30px; width: 16px; height: 16px;' src='../images/yellow_ex.png'/>";
        } else { ?>
            <a style="float: right; margin-right: 20px;" class="top-bar-margin"
               href="../Excel_V2/SyncChangesToList.php?projectId=<?php echo $projectRow['id']; ?>"
               id="download_synced_sheet_no_sync" title="Download latest SL with merged updates" target="_blank">
                SL Download
            </a>
            <span id='viewing_mode' class="top_menu_item"
                  title="<?php echo ($edit_mode) ? 'Change to view mode by clicking here' : 'Change to edit mode by clicking here'; ?>"
                  onClick="toggleViewingMode()"><?php echo ($edit_mode) ? 'In Edit Mode' : 'In View Mode'; ?></span>
        <?php } ?>
    </div>
    <div id="myGrid" style="width:100%;height:700px;"></div>
    <div id="pager" style="width:100%;height:40px;"></div>
</div>

<div id="inlineFilterPanel">
    <span class="individual_filter">Card ID: <input type="text" id="cardIdSearch"></span>
    <span class="individual_filter">F Name: <input type="text" id="fNameSearch"></span>
    <span class="individual_filter">L Name: <input type="text" id="lNameSearch"></span>
    <span class="individual_filter">Team: <input type="text" id="teamSearch"></span>
    <span class="individual_filter">Inactive: <input type="checkbox" checked id="inactiveSearch"></span>
    <span class="individual_filter">Approved: <input type="checkbox" checked id="approvedSearch"></span>
    <!--<span class="individual_filter">Hide Queued Data: <input type="checkbox" <?php if (!$show_queued_data) echo 'checked'; ?> id="hide_queued_data"></span>-->
    <span class="individual_filter">
				Plate:
				<select id="plateSearch">
					<option value=""></option>
				</select>
			</span>
    <span class="individual_filter">
				Panel:
				<select id="panelSearch">
					<option value=""></option>
				</select>
			</span>
    <span class="individual_filter">
				Subject:
				<select id="subjectSearch">
					<option value=""></option>
				</select>
			</span>
    <span class="individual_filter">
				Subset:
				<select id="changeSubset">
					<?php
                    foreach ($subsetsInProject as $subsetInProj) {
                        if ($subsetInProj['id'] == $subsetRow['id'])
                            echo "<option selected value=\"{$subsetInProj['id']}\">{$subsetInProj['name']}</option>";
                        else
                            echo "<option value=\"{$subsetInProj['id']}\">{$subsetInProj['name']}</option>";
                    }
                    ?>
				</select>
			</span>
</div>

<div id="botton_menu_osle">
    <?php if (TCF_APP_ENV == 'PROD') { ?>
        <a id='view_pending' title="View all unsynced updates for this project"
           href="https://toppscardfactory.rex3.com/Dashboard/showOSLEPendingData.php?project_id=<?php echo $projectRow['id']; ?>">View
            Pending Sync</a>
    <?php } else { ?>
        <a id='view_pending' title="View all unsynced updates for this project"
           href="https://dev.rex3.com/Krio/ToppsCardFactory_NEW/Dashboard/showOSLEPendingData.php?project_id=<?php echo $projectRow['id']; ?>">View
            Pending Sync</a>
    <?php } ?>

    <a href="javascript:;" id="update_this_subset">Refresh dashboard with new data</a>

    <?php if ($User->hasRole('Prepress Supervisor')) { ?>
        <?php
        $columnsWithLocks = array();

        $histColsRes = mysql_query("SELECT distinct osle_history.column_name
                FROM osle_history
                         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
                         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                         INNER JOIN cards ON cards.id = card_panels.card_id
                         INNER JOIN subsets ON subsets.id = cards.subset_id
                         INNER JOIN components ON components.id = subsets.component_id
                         INNER JOIN projects ON projects.id = components.project_id
                WHERE osle_history.sync_date IS NULL
                  AND subsets.id = '{$subsetRow['id']}'
                  AND osle_history.column_name NOT IN ('pickup_image_front', 'pickup_image_back')
                 ");

        while ($histColRow = mysql_fetch_assoc($histColsRes)) {
            $columnsWithLocks[] = $histColRow['column_name'];
        }

        sort($columnsWithLocks);
        ?>
        <?php if (count($columnsWithLocks)) { ?>
            <select id="unlock_cells_in_subset_column">
                <?php foreach ($columnsWithLocks as $columnWithLock) { ?>
                    <option value="<?php echo $columnWithLock; ?>"><?php echo $columnWithLock; ?></option>
                <?php } ?>
            </select>

            <span id='unlock_cells_in_subset' title="Unlock all cells in subset">
            Unlock Cells In Subset
        </span>
        <?php } ?>
    <?php } ?>
</div>

<script src="grid/lib/firebugx.js"></script>
<script src="grid/lib/jquery-1.4.3.min.js"></script>
<script src="grid/lib/jquery-ui-1.8.5.custom.min.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
<script src="grid/lib/jquery.event.drag-2.0.min.js"></script>
<script src="grid/lib/jquery.curstyles.min.js"></script>
<script src="grid/slick.core.js"></script>
<script src="grid/slick.editors.js"></script>
<script src="grid/plugins/slick.rowselectionmodel.js"></script>
<script src="grid/slick.grid.js"></script>
<script src="grid/slick.dataview.js"></script>
<script src="grid/controls/slick.pager.js"></script>
<script src="grid/controls/slick.columnpicker.js"></script>
<script src="grid/plugins/slick.autotooltips.js"></script>
<script src="grid/plugins/slick.cellrangedecorator.js"></script>
<script src="grid/plugins/slick.cellrangeselector.js"></script>
<script src="grid/plugins/slick.cellcopymanager.js"></script>
<script src="grid/plugins/slick.cellselectionmodel.js"></script>
<script src="SLEditor/jquery.json-2.2.min.js"></script>
<script type="text/javascript" src="../script/osle.js"></script>
<script>
    var dataView;
    var selectedRowIds = [];
    var edit_mode = <?php echo ($edit_mode) ? 'true' : 'false'; ?>;
    var num_subjects = <?php echo $num_subjects; ?>;
    var num_rex_vars = <?php echo $projectRow['num_rex_vars']; ?>;
    var subset_arr = <?php echo json_encode($subsetRow->toArray()); ?>;
    var project_arr = <?php echo json_encode($projectRow->toArray()); ?>;
    var subjectIdRowIdMap = {};

    function queueAndExecuteCommand(item, column, editCommand) {
        if (item.approval_status != '' && column.field.toLowerCase() != 'alternate') {
            return;
        }
        editCommand.execute();
    }

    function SelectCellEditor(args) {
        var $select;
        var defaultValue;
        var scope = this;

        this.init = function () {
            var disabled_ = '';

            if (args.item.subject_number != 1) {
                alert('This column must be edited on the first subject.');
                disabled_ = "disabled='disabled'";
            }

            var opt_values = [];
            var option_str = "";

            if (args.column.options) {
                var opts_rows = args.column.options.split(',');

                $.each(opts_rows, function () {
                    if (this == '') {
                        opt_values.push(this);
                    } else {
                        var opt_a = this.split(':::');
                        if (opt_a[0] == args.item.Panel)
                            opt_values.push(opt_a[1]);
                    }
                });
            }

            for (var i in opt_values) {
                var v = opt_values[i];
                option_str += "<OPTION value='" + v + "'>" + v + "</OPTION>";
            }

            $select = $("<SELECT " + disabled_ + " tabIndex='0' class='editor-select'>" + option_str + "</SELECT>");
            $select.appendTo(args.container);
            $select.focus();
        };

        this.destroy = function () {
            $select.remove();
        };

        this.focus = function () {
            $select.focus();
        };

        this.loadValue = function (item) {
            defaultValue = item[args.column.field];
            $select.val(defaultValue);
        };

        this.serializeValue = function () {
            if (args.column.options) {
                return $select.val();
            } else {
                return ($select.val() == "");
            }
        };

        this.applyValue = function (item, state) {
            item[args.column.field] = state;
        };

        this.isValueChanged = function () {
            return ($select.val() != defaultValue);
        };

        this.validate = function () {
            return {
                valid: true,
                msg: null
            };
        };

        this.init();
    }

    function toggleViewingMode() {
        if (edit_mode) {
            window.location = "SubjectListView.php?subsetId=<?php echo $subsetRow['id']; ?>";
        } else {
            window.location = "SubjectListView.php?subsetId=<?php echo $subsetRow['id']; ?>&edit_mode=1";
        }
    }

    var cIndMap = {
        topps_card_id: '0',
        Panel: '1',
        subject_number: '2',
        approval_status: '3',
        lock_status: '4',
        card_number: '5',
        first_name: '6',
        last_name: '7',
        team: '8',
        position: '9',
        card_title: '10',
        board: '11',
        form: '12',
        orientation: '13',
        inactive: '14',
        legal: '15',
        info_column: '16',
        pickup_image_front: '17',
        pickup_image_back: '18',
        pickup_variable_front: '19',
        pickup_variable_back: '20',
        pickup_card_front: '21',
        pickup_card_back: '22',
        sell_sheet_image: '23',
        box_image: '24',
        info_column2: '25'
        <?php
        if ($show_design_column) {
            echo ",design: '26'";
            $next_index = 27;
        } else {
            $next_index = 26;
        }
        ?>
    };

    var cur_index = <?php echo $next_index; ?>;
    for (var ir = 1; ir < num_rex_vars + 1; ir++) {
        cIndMap['rex_var_' + ir] = cur_index++;
    }

    cIndMap.alternate = cur_index++;
    cIndMap.exclude_from_checklist = cur_index++;
    cIndMap.do_not_compose = cur_index++;

    <?php
    foreach ($required_columns_options as $required_column_option) {
        $id_c = "option_col_{$required_column_option['card_panel_option_id']}_{$required_column_option['side']}";
        echo "cIndMap.{$id_c} = cur_index++;";
    }
    ?>

    cIndMap.total_card_quantity = cur_index++;
    cIndMap.card_panel_id = cur_index++;
    cIndMap.card_subject_id = cur_index++;
    cIndMap.inactive_columns = cur_index++;
    cIndMap.plate_number = cur_index++;

    var columns_arr = [
        {
            id: "topps_card_id",
            name: "Card ID",
            field: "topps_card_id",
            width: 55,
            behavior: "select",/* editor:TextCellEditor, validator:checkIfNumber,*/
            cssClass: "cell-selection",
            resizable: false,
            sortable: true
        },
        {
            id: "Panel",
            name: "Panel",
            field: "Panel",
            width: 43,
            sortable: true/*, editor:TextCellEditor, validator:checkIfSingleLetter*/
        },
        {
            id: "subject_number",
            name: "Sub",
            field: "subject_number",
            width: 35,
            sortable: true/*, editor:TextCellEditor, validator:checkIfNumber*/
        },
        {
            id: "approval_status",
            name: "Approved Status",
            field: "approval_status",
            width: 30,
            sortable: true,
            cssClass: "cell-effort-driven"
        },
        {
            id: "lock_status",
            name: "Lock Status",
            field: "lock_status",
            width: 30,
            sortable: true,
            cssClass: "cell-effort-driven"
        },
        {id: "card_number", name: "Card Num", field: "card_number", width: 65, sortable: true},
        {id: "first_name", name: "First Name", field: "first_name", width: 90, sortable: true, editor: TextCellEditor},
        {id: "last_name", name: "Last Name", field: "last_name", width: 90, sortable: true, editor: TextCellEditor},
        {id: "team", name: "Team", field: "team", width: 135, sortable: true, editor: TextCellEditor},
        {id: "position", name: "Position", field: "position", width: 52, sortable: true, editor: TextCellEditor},
        {id: "card_title", name: "Card Title", field: "card_title", width: 130, sortable: true, editor: TextCellEditor},
        {
            id: "board",
            name: "Board",
            field: "board",
            width: 43,
            sortable: true,
            editor: TextCellEditor,
            validator: checkIfBoardNumber
        },
        {id: "form", name: "Form", field: "form", width: 80, sortable: true, editor: TextCellEditor},
        {
            id: "orientation",
            name: "Orientation",
            field: "orientation",
            width: 60,
            sortable: true,
            editor: TextCellEditor,
            validator: checkOrientation
        },
        {
            id: "inactive",
            name: "Inactive",
            field: "inactive",
            width: 53,
            sortable: true,
            formatter: BoolCellFormatter,
            cssClass: "cell-effort-driven",
            editor: YesNoCheckboxCellEditor
        },
        {
            id: "legal",
            name: "Legal",
            field: "legal",
            width: 80,
            sortable: true,
            editor: TextCellEditor /* editor:LongTextCellEditor */
        },
        {
            id: "info_column",
            name: "Marker",
            field: "info_column",
            width: 100,
            cssClass: "cell-selection-no-float",
            resizable: true,
            sortable: false
        },
        {
            id: "pickup_image_front",
            name: "Pickup Image FR",
            field: "pickup_image_front",
            width: 115,
            sortable: true,
            editor: TextCellEditor,
            validator: checkIfPickupImage
        },
        {
            id: "pickup_image_back",
            name: "Pickup Image BK",
            field: "pickup_image_back",
            width: 115,
            sortable: true,
            editor: TextCellEditor,
            validator: checkIfPickupImage
        },
        {
            id: "pickup_variable_front",
            name: "Pickup Variable FR",
            field: "pickup_variable_front",
            width: 110,
            sortable: true,
            editor: TextCellEditor
        },
        {
            id: "pickup_variable_back",
            name: "Pickup Variable BK",
            field: "pickup_variable_back",
            width: 110,
            sortable: true,
            editor: TextCellEditor
        },
        {
            id: "pickup_card_front",
            name: "Pickup Card FR",
            field: "pickup_card_front",
            width: 93,
            sortable: true,
            editor: TextCellEditor
        },
        {
            id: "pickup_card_back",
            name: "Pickup Card BK",
            field: "pickup_card_back",
            width: 93,
            sortable: true,
            editor: TextCellEditor
        },
        {
            id: "sell_sheet_image",
            name: "Sell Sheet Image",
            field: "sell_sheet_image",
            width: 93,
            sortable: true,
            editor: TextCellEditor
        },
        {id: "box_image", name: "Box Image", field: "box_image", width: 93, sortable: true, editor: TextCellEditor},
        {
            id: "info_column2",
            name: "Marker",
            field: "info_column2",
            width: 100,
            cssClass: "cell-selection-no-float",
            resizable: true,
            sortable: false
        }
        <?php if ($show_design_column) echo ',{ id:"Design", name:"Design", field:"design", sortable:true}'; ?>
    ];

    for (var ir = 1; ir < num_rex_vars + 1; ir++) {
        columns_arr.push({
            id: "rex_var_" + ir,
            name: "RexVar" + ir,
            field: "rex_var_" + ir,
            width: 70,
            sortable: true,
            editor: TextCellEditor
        });
    }

    columns_arr.push({
        id: "alternate",
        name: "Alternate",
        field: "alternate",
        width: 70,
        sortable: true,
        editor: TextCellEditor
    });
    columns_arr.push({
        id: "exclude_from_checklist",
        name: "Exclude From Checklist",
        field: "exclude_from_checklist",
        width: 70,
        sortable: true,
        editor: TextCellEditor
    });
    columns_arr.push({
        id: "do_not_compose",
        name: "Do Not Compose",
        field: "do_not_compose",
        width: 85,
        sortable: true,
        editor: TextCellEditor
    });
    columns_arr.push({
        id: "total_card_quantity",
        name: "Total Card Quantity",
        field: "total_card_quantity",
        width: 70,
        sortable: true,
        editor: TextCellEditor
    });

    <?php
    foreach ($required_columns_options as $required_column_option) {
        $id_c = "option_col_{$required_column_option['card_panel_option_id']}_{$required_column_option['side']}";
        $opts_side_str = ($required_column_option['side'] == 'F') ? 'Front' : 'Back';

        if ($required_column_option['subset_panel_option'] == 'Logo Position')
            $editor__ = 'editor:SelectCellEditor,';
        else
            $editor__ = '';

        echo "columns_arr.push({
                          id:'{$id_c}',
                          name:'{$required_column_option['subset_panel_option']} {$opts_side_str}',
                          field:'{$id_c}',
                          width:110,
                          sortable:false,
                          {$editor__}
                          options: '{$required_column_option['options']}'
                      });";
    }
    ?>

    columns_arr.push({
        id: "card_panel_id",
        name: "Card Panel ID",
        field: "card_panel_id",
        width: 20,
        sortable: false,
        resizable: false
    });
    columns_arr.push({
        id: "card_subject_id",
        name: "Card Subject ID",
        field: "card_subject_id",
        width: 20,
        sortable: false,
        resizable: false
    });
    columns_arr.push({
        id: "inactive_columns",
        name: "Inactive Columns",
        field: "inactive_columns",
        width: 20,
        sortable: false,
        resizable: false
    });
    columns_arr.push({
        id: "plate_number",
        name: "Plate",
        field: "plate_number",
        width: 20,
        sortable: true,
        resizable: false/*, editor:TextCellEditor, validator:checkIfNumber*/
    });

    var grid,
        data = [],
        columns = columns_arr,
        options = {
            editable: <?php if ($editable) echo 'true'; else echo 'false'; ?>,
            enableAddRow: true,
            enableCellNavigation: true,
            forceFitColumns: false,
            topPanelHeight: 25,
            autoEdit: true,
            cellHighlightCssClass: "changed",
            enableColumnReorder: false,
            editCommandHandler: queueAndExecuteCommand
        };

    var sortcol = "topps_card_id";
    var sortdir = 1;
    var percentCompleteThreshold = 0;
    var searchString = "";
    var showInactive = true;
    var showApproved = true;
    var plateSearch = "";
    var subjectSearch = "";
    var panelSearch = "";
    var fNameSearch = "";
    var lNameSearch = "";
    var teamSearch = "";
    var locked_columns = [];
    var has_locked_columns = false;
    var last_entered_image_pickup_suffix = 'AF1';
    var card_subject_num_images_cache = JSON.parse('<?php echo json_encode($subject_side_img_num); ?>');

    <?php if ($other_subset_edited) {
        echo "has_locked_columns = true; \n";
    } ?>

    function show_header_when_osle_changed() {
        $("#update_this_subset").fadeIn();
        $("#download_synced_sheet").fadeIn();
        $("#plus_sign").fadeIn();
    }

    function requiredFieldValidator(value) {
        if (value == null || value == undefined || !value.length)
            return {valid: false, msg: "This is a required field"};
        else
            return {valid: true, msg: null};
    }

    function checkIfSingleLetter(value) {
        if (value != null && value != undefined && value.length == 1) {
            if (!isNaN(value * 1)) {
                return {valid: false, msg: "Cannot be a number"};
            } else {
                return {valid: true, msg: null};
            }
        } else {
            return {valid: false, msg: "Must be a single letter"};
        }
    }

    function checkOrientation(value) {
        if (value != null && value != undefined && value.length == 1) {
            if (value == 'V' || value == 'H' || value == 'L' || value == 'R') {
                return {valid: true, msg: null};
            } else {
                return {valid: false, msg: "Must be V, H, L, R"};
            }
        } else {
            return {valid: false, msg: "Must be V, H, L, R"};
        }
    }

    function checkIfNumber(value) {
        if (value == null || value == undefined || !value.length || isNaN(value * 1))
            return {valid: false, msg: "This must be a number"};
        else
            return {valid: true, msg: null};
    }

    function checkIfBoardNumber(value) {
        if (value == null || value == undefined || !value.length || isNaN(value * 1))
            return {valid: false, msg: "This must be a number"};
        else
            return {valid: true, msg: null};
    }

    function checkIfPickupImage(value) {

        return {valid: true, msg: null}; // override for now to do

        var regExpression;
        if (value == '' || value == "N/A" || value == "NA" || value == "na" ||
            value == "n/a" || value == undefined || value == null || value == !value.length) {
            return {valid: true, msg: null};
        }
        // check the regular style of pickup without the splats at the end *
        if (value.length == 6)
            regExpression = /(.{4})(F|B)(\d)/; //1234F1
        else if (value.length == 7)
            regExpression = /(.{4})([A-z]{1})(F|B)(\d)/; //1234AF1
        else if (value.length == 13)
            regExpression = /(.{6})_(.{4})(F|B)(\d)/; //11ODBB_1234F1
        else if (value.length == 14)
            regExpression = /(.{6})_(.{4})([A-z]{1})(F|B)(\d)/; //11ODBB_1234AF1
        else
            regExpression = false;

        if (regExpression && regExpression.test(value))
            return {valid: true, msg: null}; // valid

        // check pickups with possible splats at end * (\*{1})
        if (value.length == 7)
            regExpression = /(.{4})(F|B)(\d)(\*{1})/; //1234F1*
        else if (value.length == 8)
            regExpression = /(.{4})([A-z]{1})(F|B)(\d)(\*{1})/; //1234AF1*
        else if (value.length == 14)
            regExpression = /(.{6})_(.{4})(F|B)(\d)(\*{1})/; //11ODBB_1234F1*
        else if (value.length == 15)
            regExpression = /(.{6})_(.{4})([A-z]{1})(F|B)(\d)(\*{1})/; //11ODBB_1234AF1*
        else
            regExpression = false;

        if (regExpression && regExpression.test(value))
            return {valid: true, msg: null}; // valid

        return {valid: false, msg: "This must be a valid pickup image"}; // invalid pickup
    }

    function myFilter(item) {
        if (searchString != "" && item["topps_card_id"].indexOf(searchString) == -1)
            return false;

        if (showInactive == false && item["inactive"])
            return false;

        if (showApproved == false && item["approval_status"] != '')
            return false;

        if (plateSearch != "" && item["plate_number"].indexOf(plateSearch) == -1)
            return false;

        if (panelSearch != "" && item["Panel"].indexOf(panelSearch) == -1)
            return false;

        if (teamSearch != "" && item["team"].toLowerCase().indexOf(teamSearch.toLowerCase()) == -1)
            return false;

        if (fNameSearch != "" && item["first_name"].toLowerCase().indexOf(fNameSearch.toLowerCase()) == -1)
            return false;

        if (lNameSearch != "" && item["last_name"].toLowerCase().indexOf(lNameSearch.toLowerCase()) == -1)
            return false;

        if (subjectSearch != "" && item["subject_number"].indexOf(subjectSearch) == -1)
            return false;

        return true;
    }

    function comparer(a, b) {
        var x = a[sortcol], y = b[sortcol];
        return (x == y ? 0 : (x > y ? 1 : -1));
    }

    function toggleFilterRow() {
        if ($(grid.getTopPanel()).is(":visible"))
            grid.hideTopPanel();
        else
            grid.showTopPanel();
    }

    function filter_changed() {
        grid.getEditController().commitCurrentEdit();
    }

    $(function () {
        var changes = {};
        var gridFuncDone = false;
        <?php
        $i = 0;
        $panelsArr = array();
        $platesArr = array();
        $subjectsArr = array();
        $replace = array('"', "\n");
        $replace_with = array('\"', " ");
        $previousCardSubjectId = 0;

        function outputEx($val) {
            $replace = array('"', "\n");
            $replace_with = array('\"', " ");

            $val = str_replace($replace, $replace_with, $val);

            if (strlen($val) > 0) {
                if (substr($val, -1, 1) === "\\"
                    && (strlen($val) === 1
                        || (strlen($val) > 1 && substr($val, -2, 1) !== "\\"))) {
                    $val = substr_replace($val,"\\\\",-1);
                }
            }

            return $val;
            //return htmlspecialchars($val); // can't currently do this because when they go to edit the cell we need to find a way to transform it back
        }

        while ($subjectListRow = mysql_fetch_assoc($getSubjectsRes)) {
            if (isset($locked_subjects[$subjectListRow['card_subject_id']])) {
                $is_subject_locked = true;
                $locked_status = "<img title='Row locked: updates will be stored in queue' alt='Row locked: updates will be stored in queue' src='../images/white_lock.gif'/>";
                foreach ($locked_subjects[$subjectListRow['card_subject_id']] as $locked_col) {
                    $json = json_decode($locked_col['changed_to'], true);
                    if ($json) {
                        $locked_col['changed_to'] = $json[0]['changed_to'];
                    }
                    $subjectListRow[$locked_col['locked_column_name']] = $locked_col['changed_to'];
                    echo "has_locked_columns = true; \n";
                    echo "locked_columns.push({card_subject_id: {$subjectListRow['card_subject_id']}, column_id_name: \"{$locked_col['locked_column_name']}\", color: \"blue\"}); \n";
                    $locked_status = "<img class='lock_icon_yellow' title='Row locked & data in queue: updates will be stored in queue' alt='Row locked & data in queue: updates will be stored in queue' src='../images/small_lock.gif'/>";
                }
            } else {
                $is_subject_locked = false;
                $locked_status = '';
            }
            if ($previousCardSubjectId != $subjectListRow['card_subject_id']) {
                $approval_res = checkBothCPSApproved($subjectListRow['card_panel_id']);
                if ($approval_res == '1') {
                    $approval_res = "<img src='../images/tick.png' alt='All sides of this panel are approved' title='All sides of this panel are approved'/>";
                } else {
                    $approval_res = "";
                }

                $cnum = trim($subjectListRow['card_number']);
                if (!empty($cnum) && empty($subjectListRow['inactive']))
                    $active_card_numbers_in_view[$cnum] = "{$subjectListRow['topps_card_id']}_{$subjectListRow['plate_number']}";

                echo 'subjectIdRowIdMap[' . $subjectListRow['card_subject_id'] . '] = ' . $i . ';';

                $puImageBackVal = outputEx($subjectListRow['pickup_image_back']);
                $puImageFrontVal = outputEx($subjectListRow['pickup_image_front']);

                if ($puImageBackVal === "\\") {
                    $puImageBackVal = '';
                }

                if ($puImageFrontVal === "\\") {
                    $puImageFrontVal = '';
                }

                echo "data[{$i}] = {
                            id: \"id_\" + {$i},
                            topps_card_id: \"" . outputEx($subjectListRow['topps_card_id']) . "\",
                            Panel: \"" . outputEx($subjectListRow['panel_code']) . "\",
                            subject_number: \"" . outputEx($subjectListRow['subject_number']) . "\",
                            approval_status: \"{$approval_res}\",
                            lock_status: \"" . $locked_status . "\",
                            card_number: \"" . outputEx($subjectListRow['card_number']) . "\",
                            first_name: \"" . outputEx($subjectListRow['first_name']) . "\",
                            last_name: \"" . outputEx($subjectListRow['last_name']) . "\",
                            team: \"" . outputEx($subjectListRow['team']) . "\",
                            position: \"" . outputEx($subjectListRow['position']) . "\",
                            card_title: \"" . outputEx($subjectListRow['card_title']) . "\",
                            board: \"" . outputEx($subjectListRow['board']) . "\",
                            form: \"" . outputEx($subjectListRow['form']) . "\",
                            orientation: \"" . outputEx($subjectListRow['orientation']) . "\",
                            inactive: \"" . outputEx($subjectListRow['inactive']) . "\",
                            legal: \"" . outputEx($subjectListRow['legal']) . "\",
                            info_column: \"" . outputEx($subjectListRow['topps_card_id'] .
                        '-' . $subjectListRow['panel_code'] . '-' . $subjectListRow['subject_number'] .
                        '-' . substr($subjectListRow['last_name'], 0, 5)) . "\",
                            pickup_image_front: \"" . $puImageFrontVal . "\",
                            pickup_image_back: \"" . $puImageBackVal . "\",
                            pickup_variable_front: \"" . outputEx($subjectListRow['pickup_variable_front']) . "\",
                            pickup_variable_back: \"" . outputEx($subjectListRow['pickup_variable_back']) . "\",
                            pickup_card_front: \"" . outputEx($subjectListRow['pickup_card_front']) . "\",
                            pickup_card_back: \"" . outputEx($subjectListRow['pickup_card_back']) . "\",
                            sell_sheet_image: \"" . outputEx($subjectListRow['sell_sheet_image']) . "\",
                            box_image: \"" . outputEx($subjectListRow['box_image']) . "\",
                            info_column2: \"" . outputEx($subjectListRow['topps_card_id'] .
                        '-' . $subjectListRow['panel_code'] . '-' . $subjectListRow['subject_number'] .
                        '-' . substr($subjectListRow['last_name'], 0, 5)) . "\",";

                if ($show_design_column) {
                    if (isset($designs_cache[$subjectListRow['subset_id']]))
                        echo "design: \"{$designs_cache[$subjectListRow['subset_id']]->name}\",";
                    else
                        echo "design: \"\",";
                }

                for ($ir = 1; $ir < $projectRow['num_rex_vars'] + 1; $ir++)
                    echo "rex_var_{$ir}: \"" . outputEx($subjectListRow["rex_var_{$ir}"]) . "\",";

                echo "alternate: \"" . outputEx($subjectListRow['alternate']) . "\",
                            exclude_from_checklist: \"" . outputEx($subjectListRow['exclude_from_checklist']) . "\",
                            do_not_compose: \"" . outputEx($subjectListRow['do_not_compose']) . "\",
                            total_card_quantity: \"" . outputEx($subjectListRow['total_card_quantity']) . "\",";

                foreach ($required_columns_options as $required_column_option) {
                    $side_disp_ = ($required_column_option['side'] == 'F') ? 'front' : 'back';
                    $label_cp_node_val = '';
                    $current_cp_node_val = $subjectListRow["{$required_column_option['card_panel_option']->node_name}_{$side_disp_}"];

                    if (!empty($current_cp_node_val)) {
                        if ($required_column_option['card_panel_option']->node_name == 'logo_position') {
                            $cp_options_list = $cardPanelOptionLists->fetchByCardPanelOptionIdAndValue($required_column_option['card_panel_option']->id, $current_cp_node_val);
                            if ($cp_options_list) {
                                $label_cp_node_val = $cp_options_list->label;
                            }
                        } else {
                            $label_cp_node_val = $current_cp_node_val;
                        }
                    }

                    $co_val = outputEx($label_cp_node_val);
                    echo "option_col_{$required_column_option['card_panel_option_id']}_{$required_column_option['side']}: \"{$co_val}\",";
                }

                echo "card_panel_id: \"" . outputEx($subjectListRow['card_panel_id']) . "\",
                            card_subject_id: \"" . outputEx($subjectListRow['card_subject_id']) . "\",
                            inactive_columns: \"\",
                            plate_number: \"" . outputEx($subjectListRow['plate_number']) . "\"
                        }; \n";
                $previousCardSubjectId = $subjectListRow['card_subject_id'];
                $i++;
                if (!in_array($subjectListRow['panel_code'], $panelsArr)) {
                    $panelsArr[] = $subjectListRow['panel_code'];
                    echo "\n $(\"#panelSearch\").append(\"<option value=\\\"{$subjectListRow['panel_code']}\\\">{$subjectListRow['panel_code']}</option>\"); \n ";
                }
                if (!in_array($subjectListRow['plate_number'], $platesArr)) {
                    $platesArr[] = $subjectListRow['plate_number'];
                    echo "\n $(\"#plateSearch\").append(\"<option value=\\\"{$subjectListRow['plate_number']}\\\">{$subjectListRow['plate_number']}</option>\"); \n ";
                }
                if (!in_array($subjectListRow['subject_number'], $subjectsArr)) {
                    $subjectsArr[] = $subjectListRow['subject_number'];
                    echo "\n $(\"#subjectSearch\").append(\"<option value=\\\"{$subjectListRow['subject_number']}\\\">{$subjectListRow['subject_number']}</option>\"); \n ";
                }
            }
            // if locked_column_name is !empty then the column is locked and should be highlighted
            if (!empty($subjectListRow['locked_column_name']) && !$is_subject_locked) {
                echo "has_locked_columns = true; \n";
                echo "locked_columns.push({card_subject_id: {$subjectListRow['card_subject_id']}, column_id_name: \"{$subjectListRow['locked_column_name']}\", color: \"red\"}); \n";
            }

        }
        ?>
        dataView = new Slick.Data.DataView();
        grid = new Slick.Grid("#myGrid", dataView, columns, options);
        //grid.setSelectionModel(new Slick.RowSelectionModel());
        grid.setSelectionModel(new Slick.CellSelectionModel());
        grid.registerPlugin(new Slick.AutoTooltips());

        grid.getCanvasNode().focus();

        var copyManager = new Slick.CellCopyManager();
        grid.registerPlugin(copyManager);

        copyManager.onPasteCells.subscribe(function (e, args) {
            if (args.from.length !== 1 || args.to.length !== 1) {
                throw "This implementation only supports single range copy and paste operations";
            }

            var from = args.from[0];
            var to = args.to[0];
            var val;
            for (var i = 0; i <= from.toRow - from.fromRow; i++) {
                for (var j = 0; j <= from.toCell - from.fromCell; j++) {
                    if (i <= to.toRow - to.fromRow && j <= to.toCell - to.fromCell) {
                        val = data[from.fromRow + i][columns[from.fromCell + j].field];
                        data[to.fromRow + i][columns[to.fromCell + j].field] = val;
                        grid.invalidateRow(to.fromRow + i);
                    }
                }
            }
            grid.render();
        });

        var pager = new Slick.Controls.Pager(dataView, grid, $("#pager"));

        function setLockedColumnColors() {
            if (!gridFuncDone) return; // wait until everything is loaded for this to work
            if (edit_mode) {
                return;
            } // if in edit mode, don't implement colors
            var changes = [];
            $.each(locked_columns, function (key, value) {
                var row_num = subjectIdRowIdMap[value.card_subject_id];
                if (changes[row_num] == undefined) {
                    changes[row_num] = {};
                }
                if (value.color == 'blue') {
                    changes[row_num][value.column_id_name] = "queued";
                } else {
                    changes[row_num][value.column_id_name] = "changed";
                }
            });
            grid.setCellCssStyles("highlight", changes);
            grid.render();
        }

        $("#inlineFilterPanel")
            .appendTo(grid.getTopPanel())
            .show();

        function get_num_images_given(pu_field) {
            var pu_arr = pu_field.split('/');
            return pu_arr.length;
        }

        function images_setup_correctly(card_subject_id, pickup_image_front, pickup_image_back) {

            if (pickup_image_back == '' && pickup_image_front == '') return true;

            if (!card_subject_num_images_cache.hasOwnProperty(card_subject_id)
                || card_subject_num_images_cache[card_subject_id]['F'] < get_num_images_given(pickup_image_front)
                || card_subject_num_images_cache[card_subject_id]['B'] < get_num_images_given(pickup_image_back)) {

                return false;
            }

            return true;
        }

        grid.onCellChange.subscribe(function (e, args) {
            var col_ = grid.getColumns()[args.cell];
            var column_field = col_.field;
            var column_low = column_field.toLowerCase();

            if (col_.id.indexOf('option_col_') != -1) {
                var col_id__a = col_.id.split('_');
                var ops_col_side = col_id__a.pop();
                var ops_card_panel_option_id = col_id__a.pop();

                var opts_col_to_save = {
                    card_panel_option_id: ops_card_panel_option_id,
                    side: ops_col_side,
                    new_label: args.item[column_field],
                    card_panel_id: args.item['card_panel_id']
                };

                var opts_col_enc = encodeURIComponent(JSON.stringify(opts_col_to_save));

                $.ajax({
                    type: "POST",
                    url: "class.EditSLRow.php",
                    data: "cropster_options_panel_edit=" + opts_col_enc,
                    dataType: 'text',
                    success: function (data) {
                        //alert(data);
                    }
                });

                dataView.updateItem(args.item.id, args.item);
                return;
            }

            if (column_low !== 'rex_var_8' && column_low !== 'rex_var_9' && column_low !== 'rex_var_10') {
                if (confirm("Editing of SL data on the OSLE has been disabled. Please contact the editor for SL changes. Do you want to view the contact list?")) {
                    window.open(`../ContactLists/index.php?projectCode=${project_arr.code}&contactListSearch=SL`)
                }

                return
            }

            if (column_low == 'board' && args.item.board != 0 && (!subset_arr.proof_by_board || subset_arr.proof_by_board == '0')) {
                alert('Subset is not set to proof by board. Cell change not saved.');
                return;
            }

            if (args.item.approval_status != '' && column_low != 'alternate') {
                alert('Both sides of this card panel are approved. These changes cannot be applied through the OSLE. Cell change not saved.');
                return;
            }

            if (column_low == 'card_number') {
                var card_num_trim = $.trim(args.item.card_number);
                var tcidplusplate = args.item.topps_card_id + '_' + args.item.plate_number;
                if (card_num_trim != '' &&
                    !args.item.inactive &&
                    card_num_trim in active_card_numbers_in_view &&
                    active_card_numbers_in_view[card_num_trim] != tcidplusplate) {
                    alert('This card number is a duplicate. Cell change not saved.');
                    return;
                } else {
                    active_card_numbers_in_view[card_num_trim] = tcidplusplate;
                }
            }

            if (!images_setup_correctly(args.item.card_subject_id, args.item.pickup_image_front, args.item.pickup_image_back)) {
                alert('This subject is not setup to process the provided images. Please update project admin. Change not saved.');
                return;
            }

            dataView.updateItem(args.item.id, args.item);
            saveRowToDb(args.item);

            if (args.item.lock_status != '') {
                var color = 'blue';
            } else {
                var color = 'red';
            }

            locked_columns.push({
                card_subject_id: args.item.card_subject_id,
                column_id_name: column_field,
                color: color
            });
            setLockedColumnColors();
        });

        function saveRowToDb(row) {
            var new_row = jQuery.extend(true, {}, row); // make a true copy of the object so we don't mess with the grid
            new_row.sl_id = "<?php echo $SLRow['id']; ?>";
            new_row.project_id = "<?php echo $projectId; ?>";
            new_row.id = new_row.card_subject_id; // this is the id of the html table.. we don't need this.. its not the id of the sql table
            delete new_row.card_subject_id; // this is the id of the sql table

            var new_row_ = encodeURIComponent(JSON.stringify(new_row));

            $.ajax({
                type: "POST",
                url: "class.EditSLRow.php",
                data: "set_row=1&new_row=" + new_row_,
                dataType: 'text',
                success: function (data) {

                    if (!has_locked_columns) {
                        show_header_when_osle_changed();
                    }
                }
            });
        }

        grid.onAddNewRow.subscribe(function (e, args) {
            var item = {
                "num": data.length,
                "id": "new_" + (Math.round(Math.random() * 10000)),
                "title": "New task",
                "duration": "1 day",
                "percentComplete": 0,
                "start": "01/01/2009",
                "finish": "01/01/2009",
                "effortDriven": false
            };
            $.extend(item, args.item);
            dataView.addItem(item);
        });

        grid.onKeyDown.subscribe(function (e) {
            // select all rows on ctrl-a
            if (e.which != 65 || !e.ctrlKey)
                return false;

            var rows = [];
            selectedRowIds = [];

            for (var i = 0; i < dataView.rows.length; i++) {
                rows.push(i);
                selectedRowIds.push(dataView.rows[i].id);
            }

            grid.setSelectedRows(rows);
            e.preventDefault();
        });

        grid.onSelectedRowsChanged.subscribe(function (e) {
            selectedRowIds = [];
            var rows = grid.getSelectedRows();
            for (var i = 0, l = rows.length; i < l; i++) {
                var item = dataView.rows[rows[i]];
                if (item) selectedRowIds.push(item.id);
            }
        });

        grid.onSort.subscribe(function (e, data) {
            var sortCol = data.sortCol;
            var sortAsc = data.sortAsc;
            sortdir = sortAsc ? 1 : -1;
            sortcol = sortCol.field;
            dataView.fastSort(sortcol, sortAsc);

            setLockedColumnColors();
        });

        // wire up model events to drive the grid
        dataView.onRowCountChanged.subscribe(function (e, args) {
            grid.updateRowCount();
            grid.render();
            setLockedColumnColors();
        });

        dataView.onRowsChanged.subscribe(function (e, args) {
            grid.invalidateRows(args.rows);
            grid.render();

            if (selectedRowIds.length > 0) {
                // since how the original data maps onto rows has changed,
                // the selected rows in the grid need to be updated
                var selRows = [];
                for (var i = 0; i < selectedRowIds.length; i++) {
                    var idx = dataView.getRowById(selectedRowIds[i]);
                    if (idx != undefined)
                        selRows.push(idx);
                }

                grid.setSelectedRows(selRows);
            }
            setLockedColumnColors();
        });

        dataView.onPagingInfoChanged.subscribe(function (e, pagingInfo) {
            var isLastPage = pagingInfo.pageSize * (pagingInfo.pageNum + 1) - 1 >= pagingInfo.totalRows;
            var enableAddRow = isLastPage || pagingInfo.pageSize == 0;
            var options = grid.getOptions();

            if (options.enableAddRow != enableAddRow)
                grid.setOptions({enableAddRow: enableAddRow});
        });

        var h_runfilters = null;

        // wire up the search textbox to apply the filter to the model
        $("#cardIdSearch").keyup(function (e) {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            // clear on Esc
            if (e.which == 27)
                this.value = "";

            searchString = this.value;
            dataView.refresh();
        });

        $("#teamSearch").keyup(function (e) {
            Slick.GlobalEditorLock.cancelCurrentEdit();

            // clear on Esc
            if (e.which == 27)
                this.value = "";

            teamSearch = this.value;
            dataView.refresh();
            filter_changed();
        });

        $("#fNameSearch").keyup(function (e) {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            // clear on Esc
            if (e.which == 27)
                this.value = "";

            fNameSearch = this.value;
            dataView.refresh();
        });

        $("#lNameSearch").keyup(function (e) {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            // clear on Esc
            if (e.which == 27)
                this.value = "";

            lNameSearch = this.value;
            dataView.refresh();
        });

        $("#plateSearch").live("change", function () {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            plateSearch = $(this).val();
            dataView.refresh();
        });

        $("#panelSearch").live("change", function () {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            panelSearch = $(this).val();
            dataView.refresh();
        });

        $("#subjectSearch").live("change", function () {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            subjectSearch = $(this).val();
            dataView.refresh();
        });

        $("#inactiveSearch").live("change", function () {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            if ($("#inactiveSearch").is(":checked")) {
                showInactive = true;
            } else {
                showInactive = false;
            }

            dataView.refresh();
        });

        $("#approvedSearch").live("change", function () {
            filter_changed();
            Slick.GlobalEditorLock.cancelCurrentEdit();

            if ($("#approvedSearch").is(":checked")) {
                showApproved = true;
            } else {
                showApproved = false;
            }

            dataView.refresh();
        });

        $("#btnSelectRows").click(function () {
            if (!Slick.GlobalEditorLock.commitCurrentEdit()) {
                return;
            }

            var rows = [];
            selectedRowIds = [];

            for (var i = 0; i < 10 && i < dataView.rows.length; i++) {
                rows.push(i);
                selectedRowIds.push(dataView.rows[i].id);
            }

            grid.setSelectedRows(rows);
        });

        // initialize the model after all the events have been hooked up
        dataView.beginUpdate();
        dataView.setItems(data);
        dataView.setFilter(myFilter);
        dataView.endUpdate();
        $("#gridContainer").resizable();
        gridFuncDone = true;
        setLockedColumnColors();
    })

    $(document).ready(function () {
        $(".grid-header .ui-icon")
            .addClass("ui-state-default ui-corner-all")
            .mouseover(function (e) {
                $(e.target).addClass("ui-state-hover")
            })
            .mouseout(function (e) {
                $(e.target).removeClass("ui-state-hover")
            });
        $("#changeSubset").live("change", function () {
            var subsetId = $(this).val();
            window.location = "SubjectListView.php?subsetId=" + subsetId + "";
        });
        $("#download_synced_sheet_confirm").live("change", function () {
            $.ajax({
                type: "POST",
                url: "SLEditor/SyncProjectCells.php",
                data: "project_id=<?php echo $projectRow['id'];?>",
                async: true,
                success: function () {
                    alert("The project has been synced. You will now be redirected to the new version.");
                    window.location = "SubjectListView.php?subsetId=<?php echo $subsetRow['id']; ?>";
                }
            });
        });
        $("#download_synced_sheet").live("click", function () {
            $("#download_synced_sheet").replaceWith("<input type='checkbox' id='download_synced_sheet_confirm'/> Confirm Syncing of project");
            $('#view_pending').trigger('click');
        });
        $("#download_synced_sheet_no_sync").live("click", function () {
            $("#download_synced_sheet_no_sync").replaceWith("<span class='top-bar-margin' style='float: right'>New SL downloaded. Please refresh.</span>");
        });
        $("#update_this_subset").live("click", function () {
            $("#update_this_subset").html("Updating...");
            var summary_updated = false;
            var cp_updated = false;
            var cps_updated = false;
            $("#update_this_subset").removeClass("red_text");
            $.ajax({
                type: "POST",
                url: "_cron_updateCardList.php",
                data: "updateBySubset=<?php echo $subsetRow['id'];?>",
                async: true,
                success: function () {
                    summary_updated = true;
                    if (cp_updated && cps_updated) {
                        $("#update_this_subset").addClass("red_text");
                    }
                }
            });
            $.ajax({
                type: "POST",
                url: "_cron_updateCardList_panel.php",
                data: "updateBySubset=<?php echo $subsetRow['id'];?>",
                async: true,
                success: function () {
                    cp_updated = true;
                    if (summary_updated && cps_updated) {
                        $("#update_this_subset").addClass("red_text");
                    }
                }
            });
            $.ajax({
                type: "POST",
                url: "_cron_updateCardList_panel_side.php",
                data: "updateBySubset=<?php echo $subsetRow['id'];?>",
                async: true,
                success: function () {
                    $("#update_this_subset").html("Update Complete.");
                    cps_updated = true;
                    if (cp_updated && summary_updated) {
                        $("#update_this_subset").addClass("red_text");
                    }
                }
            });
        });
        if (has_locked_columns == true) {
            show_header_when_osle_changed();
        }

        $('#hide_queued_data').live('change', function () {
            if ($(this).is(':checked')) {
                var res = confirm('By enabling this feature you will no longer see the latest TCF data and it will cause the page to refresh. Continue?')
                if (res) {
                    window.location = "SubjectListView.php?subsetId=<?php echo $subsetRow['id']; ?>&hide_queued_data=1";
                } else {
                    $('#hide_queued_data').attr('checked', false);
                }
            } else {
                window.location = "SubjectListView.php?subsetId=<?php echo $subsetRow['id']; ?>";
            }
        });

        $('.lock_icon_yellow').live('click', function () {
            var topps_card_id = $(this).parent().parent().children('div.c' + cIndMap.topps_card_id).html();
            var panel_code = $(this).parent().parent().children('div.c' + cIndMap.Panel).html();
            var hash = topps_card_id + '-' + panel_code + '-F';

            window.open("../includes/panel_locker.php?subset_id=<?php echo $subsetRow['id']; ?>#" + hash, "Panel Locks", "width=1024,height=700,scrollbars=yes");
        });

        $("#view_pending").fancybox();

        $('.changed').live('hover', function () {
            $(this).attr('title', 'This value has been updated from the OSLE.'); //
        });

        $('.queued').live('hover', function () {
            $(this).attr('title', 'This value is stored in queue.');
        });

        active_card_numbers_in_view = <?php echo json_encode($active_card_numbers_in_view); ?>;

        $('#unlock_cells_in_subset').click(function () {
            if (!confirm('Are you sure you want to unlock all cells in this subset?')) {
                return;
            }

            let col = $('#unlock_cells_in_subset_column').val()

            if (!col) {
                alert('Please select a column to unlock.');
                return;
            }

            $.ajax({
                type: "POST",
                url: "_unlockCellsInSubset.php",
                data: {
                    subsetId: <?php echo $subsetRow['id']; ?>,
                    columnName: col,
                },
                dataType: 'json',
                success: function (data) {
                    window.location.reload();
                }
            });
        })
    });
</script>
</body>
</html>