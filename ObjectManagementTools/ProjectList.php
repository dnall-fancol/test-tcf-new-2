<?php
require_once('../login/loginChecker.php');
require_once("includes/Data.php");
require_once("../includes/class.Vendors.php");

$projectsTable = new Projects();
$vendorsTable = new Vendors();

$filters = array(
    'active' => 'active',
    'shipped_product' => 'unshipped',
);

if (isset($_GET['shipped_product'])) {
    $filters['shipped_product'] = $_GET['shipped_product'];
}

if (isset($_GET['active'])) {
    $filters['active'] = $_GET['active'];
}

$sel = $projectsTable->select();

if ($filters['active'] === 'active') {
    $sel->where('active = 1');
} else if ($filters['active'] === 'inactive') {
    $sel->where('active = 0');
}

if ($filters['shipped_product'] === 'shipped') {
    $sel->where('shipped_product = 1');
} else if ($filters['shipped_product'] === 'unshipped') {
    $sel->where('shipped_product = 0');
}

$sel->order('code ASC');
/**
 * @var Project[] $projectsList
 */
$projectsList = $projectsTable->fetchAll($sel);

$vendors = $vendorsTable->fetchAll();
$printVendors = $vendorsTable->fetchAllPrintVendors();
$usersClass = new Users();
$vendorsTable = new Vendors();
$userPrefs = new MessagingUserPreferences($User->id);

$impoLocationsT = new ImpoDeliveryLocations();
$allImpoLocations = $impoLocationsT->fetchAllImpoDeliveryLocations();
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Topps Card Factory :: Object Management Tools</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/validation.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" href="ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            .openProject {
                border-bottom: none;
                color: #067EBD;
                text-decoration: none;
            }

            .openProject:hover {
                border-bottom: 1px dotted #067EBD;
                text-decoration: none !important;
            }

            #projectListTable_length, #projectListTable_paginate, #projectListTable_info {
                display: none;
            }

            #projectListTable_filter {
                float: left;
                text-align: left;
                margin-bottom: 20px;
            }

            #projectListTable {
                clear: left;
            }

            table thead tr th {
                font-size: 10px;
                font-weight: 300;
            }

            .sorting {
                background: none !important;
            }

            #content {
                width: 960px !important;
            }

            #top_nav_main {
                width: 1000px;
            }

            select.change-user-type {
                margin-left: 0;
            }

            form#project_list_filters {
                margin-right: 35px;
            }

            form#project_list_filters {
                display: inline;
                float: right;
            }

            form#project_list_filters div {
                display: inline;
                float: left;
                margin-right: 10px;
            }
        </style>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>

        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <style type="text/css">
            #main_content, #content {  width: 99% !important; }
            #top_nav_main { width: 99.8%; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4>Project List
                <a href="#new_project" id="add_project"><img src="ui/add.png" title="Add Project"/> Add Project</a>
                <a style="margin-right: 5px; float: right;" id="add_message_box" title="Messaging Center" class="back"
                   href="../Messaging/message_send.php">
                    <img style="height: 16px; margin-right: 5px;" title="Messaging Center"
                         src="../images/messages_center.png"/>
                </a>
                <form action="ProjectList.php" method="get" id="project_list_filters">
                    <div>
                        <select name="active">
                            <option value="active" <?php if ($filters['active'] === 'active') echo 'selected'; ?>>
                                Active
                            </option>
                            <option value="inactive" <?php if ($filters['active'] === 'inactive') echo 'selected'; ?>>
                                Inactive
                            </option>
                            <option value="either" <?php if ($filters['active'] === 'either') echo 'selected'; ?>>
                                Either
                            </option>
                        </select>
                    </div>

                    <div>
                        <select name="shipped_product">
                            <option value="unshipped" <?php if ($filters['shipped_product'] === 'unshipped') echo 'selected'; ?>>
                                Unshipped
                            </option>
                            <option value="shipped" <?php if ($filters['shipped_product'] === 'shipped') echo 'selected'; ?>>
                                Shipped
                            </option>
                            <option value="either" <?php if ($filters['shipped_product'] === 'either') echo 'selected'; ?>>
                                Either
                            </option>
                        </select>
                    </div>

                    <input type="submit" name="submit" value="Filter">
                </form>
            </h4>
            <table cellpadding="0" cellspacing="0" id="projectListTable">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th width="35">Active</th>
                    <th title="PC" width="75">PC</th>
                    <th title="Topps Coordinator" width="75">Topps Coord</th>
                    <th width="70">Brand Manager</th>
                    <th width="70">ABM</th>
                    <th width="70">Art Director</th>
                    <th width="70">Designer 1</th>
                    <th width="70">Designer 2</th>
                    <th width="70">Editor</th>
                    <th width="70">Topps PM</th>
                    <th width="70">APM</th>
                    <th width="70" title="Production Assistant">PA</th>
                    <th width="70">Mastered By</th>
                    <th title="Default Retouch Vendor">Retoucher</th>
                    <th title="Default Print Vendor">Printer</th>
                    <th title="EPSON Destination">EPSON Dest</th>
                    <th>Effects</th>
                </tr>
                </thead>
                <tbody id="table_body">
                <?php $i = 0; ?>
                <?php
                foreach ($projectsList as $rowProjects) {
                    $extra_classes = '';
                    $retouch_vendor_project = ($rowProjects->retouch_vendor) ? $vendorsTable->fetchById($rowProjects->retouch_vendor, true) : null;
                    $print_vendor_project = ($rowProjects->print_vendor) ? $vendorsTable->fetchById($rowProjects->print_vendor, true) : null;
                    $impoLocation = ($rowProjects->impo_delivery_location_id) ? $impoLocationsT->fetchById($rowProjects->impo_delivery_location_id, true) : null;

                    if ($rowProjects['shipped_product']) {
                        $extra_classes .= 'shipped_product ';
                    }
                    ?>
                    <tr class="projectRow <?php echo $extra_classes; ?>"
                        id="project_<?php echo $rowProjects['code']; ?>_<?php echo $rowProjects['id']; ?>"
                        class="<?php echo ($i & 1) ? "odd" : ""; ?>">
                        <td><a class="openProject"
                               href="specificProject.php?projectId=<?php echo $rowProjects['id']; ?>"><?php echo $rowProjects['code']; ?></a>
                        </td>
                        <td><?php echo $rowProjects['name']; ?></td>
                        <td><?php echo ($rowProjects['active']) ? "<img src='../images/green_check.gif' style='width: 14px; opacity: .50;' />" : "<img src='../images/red_x.png' style='width: 14px; opacity: .50;' />"; ?></td>
                        <?php
                        $userTypes = array(
                            'production_coordinator',
                            'production_coordinator_topps',
                            'brand_manager',
                            'assistant_brand_manager',
                            'art_director',
                            'lead_designer',
                            'designer',
                            'subject_list_editor',
                            'project_manager_topps',
                            'associate_project_manager',
                            'production_assistant',
                            'mastered_by'
                        );
                        foreach ($userTypes as $userType) {
                            echo '<td class="edit-user-type" id="pr_' . $rowProjects['id'] . '_' . $userType . '">';
                            if ($rowProjects[$userType]
                                && $pUser = $usersClass->fetchById($rowProjects[$userType], true)) {
                                echo $pUser->getFirstInitialLastName();
                            }
                            echo '</td>';
                        }
                        ?>
                        <td>
                            <?php if ($retouch_vendor_project) echo $retouch_vendor_project->company; ?>
                        </td>
                        <td>
                            <?php if ($print_vendor_project) echo $print_vendor_project->company; ?>
                        </td>
                        <td>
                            <?php if ($impoLocation) echo $impoLocation->name; ?>
                        </td>
                        <td>
                            <?php echo $rowProjects->getEffectsDisplayStr(); ?>
                        </td>
                    </tr>
                    <?php $i++; ?>
                <?php } ?>
                </tbody>
            </table>
            <div style="display: none;">
                <div id="new_project" class="modal_popup create_edit_project_modal">
                    <table>
                        <tbody>
                        <tr>
                            <td>Project Name <span class="redText">*</span></td>
                            <td><input type="text" id="project_name" autocomplete="off"/></td>
                        </tr>
                        <tr>
                            <td>Project Code <span class="redText">*</span></td>
                            <td><input style="width: 65px;" type="text" id="project_code" autocomplete="off"
                                       maxlength="6"/></td>
                        </tr>
                        <tr>
                            <td>Tier</td>
                            <td>
                                <select id="tier">
                                    <?php
                                    echo "<option value=''></option>";

                                    for ($tierI = 0; $tierI <= Project::maxTier(); $tierI++) {
                                        echo "<option value='{$tierI}'>{$tierI}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Active</td>
                            <td><input style="display: inline; margin-left: 5px;" type="checkbox" id="project_active"
                                       checked="checked"/></td>
                        </tr>
                        <tr>
                            <td>PC</td>
                            <td><select id="project_rc">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Topps Coordinator</td>
                            <td><select id="project_tc">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Topps PM</td>
                            <td><select id="project_tm">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Brand Manager</td>
                            <td><select id="project_bm">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Asst Brand Manager</td>
                            <td><select id="project_abm">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Art Director</td>
                            <td><select id="project_ad">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Designer 1</td>
                            <td><select id="project_ld">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Designer 2</td>
                            <td><select id="project_dsr">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Editor</td>
                            <td><select id="project_ed">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Associate Project Manager</td>
                            <td><select id="project_apm">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Production Assistant</td>
                            <td><select id="project_pa">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Mastered By</td>
                            <td><select id="project_mb">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Category <span class="redText">*</span></td>
                            <td><select id="project_sc">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Division <span class="redText">*</span></td>
                            <td><select id="project_div">
                                    <option value="0"></option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Default Retouch Vendor</td>
                            <td>
                                <select id="project_rtv">
                                    <option selected='selected' value=''>Retouch Vendors</option>
                                    <?php
                                    foreach ($vendors as $vendor) {
                                        echo "<option value='{$vendor->id}'>{$vendor->company}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Default Print Vendor</td>
                            <td>
                                <select id="project_pv">
                                    <option selected='selected' value=''>Print Vendors</option>
                                    <?php
                                    foreach ($printVendors as $printVendor_) {
                                        echo "<option value='{$printVendor_->id}'>{$printVendor_->company}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>EPSON Destination</td>
                            <td>
                                <select id="project_impo_delivery_location_id">
                                    <option selected='selected' value=''></option>
                                    <?php
                                    foreach ($allImpoLocations as $allImpoLocation) {
                                        echo "<option value='{$allImpoLocation->id}'>{$allImpoLocation->name}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Num Rex Vars</td>
                            <td>
                                <select id="project_num_rex_vars">
                                    <?php for ($ip = 1; $ip < 26; $ip++) {
                                        $ip_sel = ($ip == 10) ? 'selected="selected"' : '';
                                        echo "<option {$ip_sel} value='{$ip}'>{$ip}</option>";
                                    } ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Has Effects? <span class="redText">*</span></td>
                            <td>
                                <label class="forRadio"><input type="radio" name="project_effects"
                                                               value="U"/>Unknown</label>
                                <label class="forRadio"><input type="radio" name="project_effects" value="N"/>No</label>
                                <label class="forRadio"><input type="radio" name="project_effects"
                                                               value="Y"/>Yes</label>
                            </td>
                        </tr>
                        <tr>
                            <td>Street Date</td>
                            <td><input style="width: 120px;" type="text" id="street_date"/></td>
                        </tr>
                        <tr>
                            <td>COA Code</td>
                            <td><input style="width: 85px;" type="text" id="coa_code" autocomplete="off"
                                       maxlength="7"/></td>
                        </tr>
                        </tbody>
                    </table>
                    <a id="create_project" class="button2" href="javascript:;" title="Create"
                       style="margin-bottom: 30px;">Create Project</a>
                </div>
            </div>


        </div>
    </div>
    <script type="text/javascript">
        $(document).ready(function () {
            $('td.edit-user-type').bind('contextmenu', function (e) {
                e.preventDefault();
                var that_td = $(this);
                var tdIdSplit = that_td.attr('id').split('_');
                tdIdSplit.shift();
                var projectId = tdIdSplit.shift();
                var type = tdIdSplit.join('_');
                $('.edit-user-types-wrap').remove();

                var edit_wrap = $('<div class="edit-user-types-wrap" />');

                var sel = $('<select class="change-user-type" />').hide();
                sel.append("<option value=\"\"></option>");

                getForProjectSelects(function (data) {
                    var props = {
                        production_coordinator_topps: 'toppsCoords',
                        project_manager_topps: 'toppsManagers',
                        production_coordinator: 'rexCoords',
                        brand_manager: 'bms',
                        assistant_brand_manager: 'abms',
                        art_director: 'ads',
                        lead_designer: 'lds',
                        designer: 'dsr',
                        subject_list_editor: 'eds',
                        associate_project_manager: 'apms',
                        production_assistant: 'pas',
                        mastered_by: 'mbs'
                    };

                    if (!props.hasOwnProperty(type)) return;

                    $.each(data[props[type]], function () {
                        sel.append("<option value=\"" + this.id + "\">" + this.name + "</option>");
                    });

                    var selectList = sel.find('option');

                    selectList.sort(function (a, b) {
                        if (a.text > b.text) return 1;
                        else if (a.text < b.text) return -1;
                        else return 0
                    });

                    sel.empty().append(selectList);
                    sel.find('option').first().attr('selected', 'selected');
                    sel.show();
                });

                edit_wrap.append(sel);
                that_td.append(edit_wrap);

                $('select.change-user-type').change(function () {
                    var that_sel = $(this);
                    var user_id = that_sel.val();

                    if (user_id) {
                        $.post(
                            'quickUpdateProjectUser.php',
                            {user_type: type, user_id: user_id, project_id: projectId},
                            function (result) {
                                that_td.empty();
                                that_td.append(result.first_name.substring(0, 1) + '. ' + result.last_name);
                            },
                            'json'
                        );
                    }
                });
                return false;
            });
        });

        function error_border(element_str, add_border) {
            var cell = $(element_str).closest('tr').find('td').first();
            if (add_border) {
                cell.addClass("error-in-cell");
            } else {
                cell.removeClass("error-in-cell");
            }
        }

        $("#create_project").click(function () {
            var errors_present = false;
            if (vld_project_code($("#project_code").val())) {
                error_border("#project_code", false);
            } else {
                errors_present = true;
                error_border("#project_code", true);
            }

            if (str_len_greater($("#project_name").val(), 2)) {
                error_border("#project_name", false);
            } else {
                errors_present = true;
                error_border("#project_name", true);
            }

            $.ajax({
                type: "POST",
                async: false,
                url: "../Dashboard/DashMiscInfo.php",
                data: "check_project_code_exists=" + $("#project_code").val(),
                dataType: "json",
                success: function (msg) {
                    if (msg.exists) {
                        errors_present = true;
                        error_border("#project_code", true);
                    }
                }
            });

            var active;
            if ($("#project_active").is(":checked")) {
                active = 1;
            } else {
                active = 0;
            }

            var code = $("#project_code").val();
            var name = $("#project_name").val();
            var coordinator = $("#project_rc").val();
            var topps_coordinator = $("#project_tc").val();
            var topps_manager = $("#project_tm").val();
            var brand_manager = $("#project_bm").val();
            var asst_brand_manager = $("#project_abm").val();
            var art_director = $("#project_ad").val();
            var lead_designer = $("#project_ld").val();
            var designer = $("#project_dsr").val();
            var SLEditor = $("#project_ed").val();
            var associate_project_manager = $("#project_apm").val();
            var production_assistant = $('#project_pa').val();
            var mastered_by = $("#project_mb").val();
            var sport_cat = $("#project_sc").val();
            var sport_div = $("#project_div").val();
            var num_rex_vars = $("#project_num_rex_vars").val();
            var retouch_vendor = $("#project_rtv").val();
            var print_vendor = $("#project_pv").val();
            var effects = $('input[name=project_effects]:checked');
            var street_date = $("#street_date").val();
            var coa_code = $("#coa_code").val();
            var tier = $("#tier").val();
            var impo_delivery_location_id = $("#project_impo_delivery_location_id").val();

            if (effects.length < 1) {
                errors_present = true;
                error_border('input[name=project_effects]', true);
            } else {
                effects = effects.val();
                error_border('input[name=project_effects]', false);
            }

            if (parseInt(sport_cat) == 0) {
                errors_present = true;
                error_border('#project_sc', true);
            } else {
                error_border('#project_sc', false);
            }

            if (parseInt(sport_div) == 0) {
                errors_present = true;
                error_border('#project_div', true);
            } else {
                error_border('#project_div', false);
            }

            if (!errors_present) {
                let addProjPostData = "type=addProject&code=" + encodeURIComponent(code) + "&name=" + encodeURIComponent(name) + "&active=" + active + "&coordinator=" + coordinator + "&topps_coordinator=" + topps_coordinator + "&topps_manager=" + topps_manager + "&brand_manager=" + brand_manager + "&asstBrandManager=" + asst_brand_manager + "&art_director=" + art_director + "&lead_designer=" + lead_designer + "&designer=" + designer + "&subjectListEditor=" + SLEditor + "&sport_cat=" + sport_cat + "&sport_div=" + sport_div + "&num_rex_vars=" + num_rex_vars + "&retouch_vendor=" + retouch_vendor + "&print_vendor=" + print_vendor + "&associate_project_manager=" + associate_project_manager + "&mastered_by=" + mastered_by + "&effects=" + effects + "&production_assistant=" + production_assistant + "&userId=<?php echo $User->id; ?>&street_date=" + street_date + "&coa_code=" + coa_code + "&impo_delivery_location_id=" + impo_delivery_location_id + `&tier=${tier}`;

                $.ajax({
                    type: "POST",
                    async: true,
                    url: "Save.php",
                    data: addProjPostData,
                    dataType: "text",
                    success: function (msg) {
                        msg = $.trim(msg);

                        $.ajax({
                            url: "set_milestones.php",
                            data: "id=" + msg
                        });

                        window.location = "specificProject.php?projectId=" + msg;
                    }
                });
            }
        });

        function getForProjectSelects(cb) {
            $.ajax({
                type: "POST",
                async: true,
                url: "Save.php",
                data: "type=getForProjectSelects",
                dataType: "json",
                success: cb
            });
        }

        $("#add_project").fancybox({
            'scrolling': 'yes',
            'titleShow': false,
            'autoDimensions': true,
            'onStart': function () {
                var cb = function (data) {
                    var props = {
                        toppsCoords: 'project_tc',
                        toppsManagers: 'project_tm',
                        rexCoords: 'project_rc',
                        bms: 'project_bm',
                        abms: 'project_abm',
                        ads: 'project_ad',
                        lds: 'project_ld',
                        dsr: 'project_dsr',
                        eds: 'project_ed',
                        cats: 'project_sc',
                        divs: 'project_div',
                        apms: 'project_apm',
                        pas: 'project_pa',
                        mbs: 'project_mb'
                    };

                    $.each(props, function (k, v) {
                        var sel = $("#" + v);
                        $.each(data[k], function () {
                            sel.append("<option value=\"" + this.id + "\">" + this.name + "</option>");
                        });
                    });

                    $('input[name=project_effects]').attr('checked', false);
                };
                getForProjectSelects(cb);
            }
        });

        $('#projectListTable').dataTable({
            "aaSorting": [[0, 'asc'], [1, 'asc']],
            "iDisplayLength": 9999,
            "aoColumns": [
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null
            ],
            "bAutoWidth": false,
            "oLanguage": {
                "sLengthMenu": 'Display <select>' +
                    '<option value="15">15</option>' +
                    '<option value="30">30</option>' +
                    '<option value="45">45</option>' +
                    '<option value="99999">All</option>' +
                    '</select> records'
            }
        });
    </script>
    <script type="text/javascript" src="../script/inputDateHelper.js"></script>
<?php include('../includes/footer.php'); ?>