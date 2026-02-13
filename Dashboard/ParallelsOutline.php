<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');

$projectsClass = new Projects();
$parallelTypesClass = new ParallelTypes();
$inspectionRejectionReasonsClass = new ParallelCardInspectionRejectionReasons();

$projects = $projectsClass->fetchAllProjects("code ASC");
$parallel_types = $parallelTypesClass->fetchAll(null, "name ASC");
$all_rejection_reasons = $inspectionRejectionReasonsClass->fetchAllOrdered();

if(isset($_GET['projectCode']) && !empty($_GET['projectCode'])) {
    $projectGet = $projectsClass->fetchByCode(strtoupper(trim($_GET['projectCode'])));
} else {
    $projectGet = null;
}
?>
<!DOCTYPE html
        PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<!--suppress ALL -->
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Parallels Outline</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css"
          type="text/css" media="screen" />
    <script src="../script/jquery.contextMenu/jquery.contextMenu.js" type="text/javascript"></script>
    <script src="../script/licensor_source_builder_v2.js" type="text/javascript"></script>
    <link href="../script/jquery.contextMenu/jquery.contextMenu.css" rel="stylesheet" type="text/css" />
    <style type="text/css">
        #main_content { width: 99% !important; }
        #top_nav { width: 99.85%; }
        .right10 { margin-right: 10px; }
        table tbody tr td {
            font-size: 10px;
            padding: 3px 7px;
        }
        table thead tr th {
            font-size: 10px;
            font-weight: 600 !important;
            padding: 2px 7px;
        }
        #filters_spinner, .spinner-display { width: 14px; }
        .fancybox-inner-wrapper { padding: 10px; }
        #newparallel_num_parallels, .small-num { width: 35px; }
        .single-letter-input { width: 25px; }
        .priority-display-img { width: 14px; padding 0; margin: 0; }
        .completed-display-img:hover, #select_all_inspections:hover { cursor: pointer; }
        #new_note_text, #newinspection_note { width: 300px; height: 40px; }
        .submit-fancybox-button { margin-top: 10px; }
        .fancybox-inner-wrapper { line-height: 28px; }
        .hidden_card_level_row_from_search { display: none; }
        .rrn_reason_type_name { font-weight: 900; margin-right: 5px; }
        #parallel_card_history_table { width: auto; margin-bottom: 5px; }
        .missing-card-list { margin-right: 10px; }
        #process_new_inspection_goto { margin-right: 10px; }
        #card_level_table_searcher { width: 120px; }
        #process_new_inspection_and_goto_card_id { width: 120px !important; }
        form .input { padding: 5px; }
        .remove_rejection_reason { width: 16px; height: 16px; }
        .remove_rejection_reason:hover { cursor: pointer; }
        .action_item_inspection_history img { width: 16px; }
        .action_item_inspection_history img:hover { cursor: pointer; }
        .show-on-collapser:hover { cursor: pointer; }
        .related-link-wrap { margin-right: 5px; }
        .styled_textarea { font-size: 11px; }
        #add_new_rejection_note:hover { cursor: pointer; }
        #fancybox-inner-wrap-new-inspection label { margin-bottom: 0; }
        .new_rejection_note { width: 230px; }
        .first_label { margin-top: 0; }
        .new_rejection_note_wrap { margin-bottom: 5px; }
        .small-num-single { width: 20px; }
        .rrn_history_outline_display {
            border-bottom: 1px solid #cecece;
        }
        .related-link, a {
            text-decoration: none;
            color: #067EBD;
        }
        .related-link:hover { text-decoration: underline; cursor: pointer; }
        .show-on-collapser {
            margin-bottom: 5px;
        }
        #cli-table, #parallel_subset_card_level_table, #main_table { width: auto; }
        #parallel_subset_card_level_tbody tr td {
            padding: 2px 7px;
        }
        #card-level-info { margin-bottom: 10px; }
        #main_table { display: none; }
        #top_filters {
            display: block;
            clear: both;
            width: 100%;
            margin-bottom: 8px;
        }
        #project_reporting {
            display: none;
            float: right;
        }
        #project_reporting img {
            width: 18px;
            margin-left: 10px;
        }
        .hd_ele { display: none !important; }
        #newinspection_missing_num_error { color: red; font-weight: 600; }
        .quick-approve-parallel-card-number { width: 12px; }
        .quick-approve-parallel-card-number:hover { cursor: pointer; }
        #new_inspection_rejection_reasons_wrap { margin-bottom: 20px; }
        #num_insp_rej_table { width: 350px; display: inline; float: left; margin-top: 20px; }
        #num_insp_rej_table h4 { display: block; clear: both; border-bottom: none; }
        table tbody tr.serial-status-row td, #num_insp_rej_table table tbody tr td { padding-top: 0; padding-bottom: 0; }
        #num_insp_rej_table table { width: auto; }
        #newinspection_parallel_card_number { width: 70px; }
        #loader_wrap { display: none; }
    </style>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <div id="top_filters">
            <select class="filter_item right10" id="show_by_project">
                <option value=''>Projects</option>
                <?php
                foreach($projects as $project)
                {
                    echo "
                            <option value='{$project->id}'>
                                {$project->code}
                            </option>";
                }
                ?>
            </select>
            <div id="project_reporting">
                <a id="setup_for_printing" href=""><img title="Setup page for printing" src="../images/print_big.png"/></a>
            </div>
        </div>
        <div id="loader_wrap">
            <img src="../images/spinner.gif"/>
        </div>
        <div id="main_table_wrap">
            <table id="main_table" class="tableWithFloatingHeader">
                <thead>
                <tr>
                    <th>Subset</th>
                    <th title='Priority'><!--Priority--></th>
                    <th>Type</th>
                    <th>CC #</th>
                    <th>Card Num Prefix</th>
                    <th># Per Card</th>
                    <th title='Live Quantity'>Live Qty</th>
                    <th title='Alternate Quantity'>Alt Qty</th>
                    <th title='Total Quantity Required'>Total Qty</th>
                    <th title='Number Approved'># App</th>
                    <th title='Number Rejected'># Rej</th>
                    <th># Uninspected</th>
                    <th># Inspected</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
                </thead>
                <tbody id="main_table_body"></tbody>
            </table>
        </div>
        <div id="card-level-wrap">
            <div id="card-level-info"></div>
            <div id="card-level-table-wrap"></div>
        </div>
    </div>
</div>
<ul id="rightClickParallelSubsetRow" class="contextMenu">
    <li class="add"><a href="#addParallel">Add Parallel</a></li>
    <li class="edit"><a href="#editParallel">Edit Parallel</a></li>
    <li class="updateGroupPriority"><a href="#updatePriority">Update Priority</a></li>
    <li class="approve"><a href="#approveAll">Approve All</a></li>
    <li class="override"><a href="#resetNumRequired">Reset # Required</a></li>
    <li class="add"><a href="#addNote">Add Note</a></li>
    <li class="cardLevel"><a id="viewCardLevelLink" href="#viewCardLevel">View Card Level</a></li>
</ul>
<ul id="rightClickSubsetRow" class="contextMenu">
    <li class="add"><a href="#addParallel">Add Parallel</a></li>
    <li class="report"><a href="#initialAssemblyLog">Init Assembly</a></li>
    <li class="report"><a href="#subjectChecklist">Subject Checklist</a></li>
    <li class="report"><a href="#finalInspectionCheckList">Final Insp CL</a></li>
    <li class="report"><a href="#assemblyLoadTag">Assem. Load Tag</a></li>
    <li class="report"><a href="#cardSleeveFlags">Card Sleeve Flag</a></li>
    <li class="report"><a href="#printLabels">Print Labels</a></li>
    <li class="report"><a href="#printLabelsCompact">Print Compact</a></li>
</ul>
<ul id="rightClickNote" class="contextMenu">
    <li class="delete"><a href="#hideNote">Hide Note</a></li>
</ul>
<ul id="rightClickParallelCardRow" class="contextMenu">
    <li class="add"><a href="#addParallelCardInspection">Add Inspection</a></li>
    <li class="edit"><a href="#editAssemblyPanel">Assembly Panel</a></li>
    <li class="override"><a href="#overrideParallelCardStats">Override Stats</a></li>
    <li class="cardLevel"><a id="viewNumLevelLink" href="#viewInspectionHistory">View # Level</a></li>
</ul>
<ul id="rightClickShipeReportStatusTd" class="contextMenu">
    <li class="truck"><a href="#markShipped">Ship</a></li>
</ul>
<script type="text/javascript">
    var main_table_wrap = $('#main_table_wrap');
    var main_table = $('#main_table');
    var main_table_body = $('#main_table_body');
    var user = <?php echo json_encode($User->toArray()); ?>;
    var parallel_types = <?php echo json_encode($parallel_types->toArray()); ?>;
    var parallel_types_select_default = null;
    var card_level_wrap = $('#card-level-wrap');
    var card_level_table_wrap = $('#card-level-table-wrap');
    var card_level_info = $('#card-level-info');
    var all_rejection_reasons = <?php echo json_encode($all_rejection_reasons->toArray()); ?>;
    var all_rejection_reasons_select_default = null;
    var projectGet = <?php if($projectGet) echo json_encode($projectGet->toArray()); else echo 'null'; ?>;

    $(document).ready(function()
    {
        parallel_types_select_default = $('<select/>');
        $.each(parallel_types, function()
        {
            parallel_types_select_default.append('<option value="'+this.id+'">'+this.name+'</option>');
        });

        all_rejection_reasons_select_default = $('<select/>');
        $.each(all_rejection_reasons, function()
        {
            all_rejection_reasons_select_default.append('<option value="'+this.id+'">'+this.name+'</option>');
        });

        if(projectGet) {
            $('#show_by_project').val(projectGet.id);
            $('#show_by_project').trigger('change');
        }
    });

    $('#setup_for_printing').click(function()
    {
        $('#hide_tcf_headers').trigger('click');
        $('#project_reporting').hide();
        $('.show-on-collapser').hide();
        $('#main_content input:visible').each(function()
        {
            var that = $(this);
            that.replaceWith(that.val());
        });
        $('#main_content select:visible').each(function()
        {
            var that = $(this);
            that.replaceWith(that.find('option:selected').text());
        });
        $('#contatiner').css({
            'padding': '0px',
            'margin': '0px'
        });
        $('#content').css({
            'background-color': 'white',
            'padding-top': '0px',
            'padding-bottom': '0px'
        });
        $('table:visible').each(function()
        {
            var that = $(this);
            var header_rows = that.find('thead tr:visible');
            if(header_rows.length > 1)
            {
                header_rows.first().remove();
            }
        })
        destroy_all_right_click_menus();
        return false;
    });

    function destroy_all_right_click_menus()
    {
        destroy_ship_report_status_context_menu();
        destroy_card_level_row_right_click();
        destroy_right_click_menus();
    }

    function destroy_right_click_menus()
    {
        destroy_right_click_subset_row_menu();
        destroy_right_click_parallel_subset_row_menu();
        $('.parallel-subset-note-wrap').destroyContextMenu();
    }

    function setup_right_click_subset_row_menu()
    {
        $('.subset-row').contextMenu({
            menu: 'rightClickSubsetRow'
        },
        function(action, el, pos)
        {
            var that_subset_row = $(el).closest('.subset-row');
            var subset_id = that_subset_row.attr('id').split('_').pop();

            if(action == 'addParallel')
            {
                show_add_parallel_light_box(subset_id);
            }
        });

        $('.subset-name-td').contextMenu({
            menu: 'rightClickSubsetRow'
        },
        function(action, el, pos)
        {
            var that_subset_row = $(el).closest('tr');
            var subset_id = that_subset_row.attr('id').split('_')[1];

            if(action == 'addParallel')
            {
                show_add_parallel_light_box(subset_id);
            }
            else if(action == 'cardSleeveFlags')
            {
                window.open('ParallelsLoadTagAndSleeveReport.php?default_report=sleeve_report&subset_id='+subset_id);
            }
            else if(action == 'outputReport')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportPanelOutput&subset_id='+subset_id);
            }
            else if(action == 'rejectionLogReport')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportRejectionLog&subset_id='+subset_id);
            }
            else if(action == 'initialAssemblyLog')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportInitialAssemblyLog&subset_id='+subset_id);
            }
            else if(action == 'subjectChecklist')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportSubjectChecklist&subset_id='+subset_id);
            }
            else if(action == 'finalInspectionCheckList')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportFinalInspectionChecklist&subset_id='+subset_id);
            }
            else if(action == 'finalInspectionInChecklist')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportFinalInspectionInChecklist&subset_id='+subset_id);
            }
            else if(action == 'finalInspectionFailLog')
            {
                window.open('ParallelsReportCreator.php?report_name=ParallelsReportFinalInspectionFailLog&subset_id='+subset_id);
            }
            else if(action == 'assemblyLoadTag')
            {
                window.open('ParallelsLoadTagAndSleeveReport.php?default_report=load_tag_report&subset_id='+subset_id);
            }
            else if(action == 'printLabels')
            {
                window.open('ParallelsOutlineLabels.php?subsetId='+subset_id);
            }
            else if(action == 'printLabelsCompact')
            {
                window.open('ParallelsOutlineLabels.php?subsetId='+subset_id+'&density=compact');
            }
            else if(action == 'rejectionReport')
            {
                show_spinner_modal('Loading rejected and/or missing cards for this subset.');
                load_parallel_subset_card_level(null, subset_id, null, 'rejectionReport');
            }
            else if(action == 'subsetOverviewReport')
            {
                show_spinner_modal('Loading subset overview report.');
                load_parallel_subset_card_level(null, subset_id, null, 'subsetOverviewReport');
            }
            else if(action == 'shipReport')
            {
                show_spinner_modal('Loading shipping report.');
                load_parallel_subset_card_level(null, subset_id, null, 'shipReport');
            }
        });
    }

    function show_spinner_modal(message)
    {
        var temp_div = $('<div><div><img style="width: 16px;" src="../images/spinner.gif"/> '+message+'</div></div>');
        $.fancybox (
            temp_div.html(),
            {
                'autoDimensions': true,
                'modal' : true,
                'transitionIn' : 'none'
            }
        );
    }

    function destroy_right_click_subset_row_menu()
    {
        $('.subset-row').destroyContextMenu();
        $('.subset-name-td').destroyContextMenu();
    }

    function get_parallel_subset_details(parallel_subset_id, callback, par_details_async)
    {
        var async = (typeof par_details_async === 'undefined') ? true : par_details_async;
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineHelper.php",
            data: "get_parallel_subset_details="+parallel_subset_id,
            dataType: "json",
            async: async,
            success: callback
        });
    }

    function get_parallel_card_details(parallel_card_id, callback, par_details_async)
    {
        var async = (typeof par_details_async === 'undefined') ? true : par_details_async;
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineCardLevelHelper.php",
            data: "get_parallel_card_details="+parallel_card_id,
            dataType: "json",
            async: async,
            success: callback
        });
    }

    function get_inspection_details(inspection_id, callback, par_details_async)
    {
        var async = (typeof par_details_async === 'undefined') ? true : par_details_async;
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineCardLevelHelper.php",
            data: "get_inspection_details="+inspection_id,
            dataType: "json",
            async: async,
            success: callback
        });
    }

    function setup_right_click_parallel_subset_row_menu()
    {
        $('.parallel-subset-row').contextMenu({
            menu: 'rightClickParallelSubsetRow'
        },
        function(action, el, pos)
        {
            if(action == 'addParallel')
            {
                var that_subset_row = $(el).closest('.parallel-subset-row');
                var subset_id = that_subset_row.attr('id').split('_')[1];
                show_add_parallel_light_box(subset_id);
            }
            else if(action == 'updatePriority')
            {
                var that_subset_row = $(el).closest('.parallel-subset-row');
                var id__split = that_subset_row.attr('id').split('_');
                var parallel_subset_id = id__split.pop();
                var subset_id = id__split.pop();
                var cb = function(details)
                {
                    var temp_div = $('<div/>');
                    var form_wrap = $('<div class="fancybox-inner-wrapper"/>');
                    var priority_select = $('<select class="update_priority_select" id="updatepriority_'+subset_id+'_'+parallel_subset_id+'"/>');
                    var selected = (details.priority == 0) ? " selected='selected'" : '';
                    priority_select.append('<option'+selected+' value="0">White</option>');
                    selected = (details.priority == 1) ? " selected='selected'" : '';
                    priority_select.append('<option'+selected+' value="1">Green</option>');
                    selected = (details.priority == 2) ? " selected='selected'" : '';
                    priority_select.append('<option'+selected+' value="2">Yellow</option>');
                    selected = (details.priority == 3) ? " selected='selected'" : '';
                    priority_select.append('<option'+selected+' value="3">Red</option>');
                    temp_div.append(form_wrap.append(priority_select));
                    $.fancybox (
                        temp_div.html(),
                        {
                            'autoDimensions': true
                        }
                    );
                }
                get_parallel_subset_details(parallel_subset_id, cb);
            }
            else if(action == 'addNote')
            {
                var that_subset_row = $(el).closest('.parallel-subset-row');
                var id__split = that_subset_row.attr('id').split('_');
                var parallel_subset_id = id__split.pop();
                var subset_id = id__split.pop();

                var temp_div = $('<div/>');
                var form_wrap = $('<div class="fancybox-inner-wrapper"/>');
                form_wrap.append($('<input type="hidden" id="new_note_parallel_subset_id" value="'+parallel_subset_id+'"/>'));
                form_wrap.append($('<textarea id="new_note_text"/><br/>'));
                form_wrap.append($('<button class="submit-fancybox-button" id="submit_new_note">Add Note</button>'));
                temp_div.append(form_wrap);

                $.fancybox (
                    temp_div.html(),
                    {
                        'autoDimensions': true,
                        'onComplete': function() {
                            $('#new_note_text').focus();
                            $("#submit_new_note").click(function() {
                                var new_note_text = $.trim($('#new_note_text').val());
                                if(!new_note_text)
                                {
                                    alert('Please enter a note.');
                                    return;
                                }
                                var new_note = {
                                    parallel_subset_id: $('#new_note_parallel_subset_id').val(),
                                    note: new_note_text,
                                    created_by_user_id: user.id
                                };
                                new_note = encodeURIComponent(JSON.stringify(new_note));
                                $.ajax({
                                    type: "GET",
                                    url: "ParallelsOutlineHelper.php",
                                    data: "add_note="+new_note,
                                    dataType: "html",
                                    success: function(new_row_html) {
                                        //console.log(new_row_html);
                                        replace_rows($('.subsetid_'+subset_id), $(new_row_html));
                                        $.fancybox.close();
                                    }
                                });
                            });
                        }
                    }
                );
            }
            else if(action == 'viewCardLevel')
            {
                var that_subset_row = $(el).closest('.parallel-subset-row');
                var id__split = that_subset_row.attr('id').split('_');
                var parallel_subset_id = id__split.pop();
                var subset_id = id__split.pop();

                load_parallel_subset_card_level(parallel_subset_id, subset_id);
            }
            else if(action == 'editParallel')
            {
                var that_subset_row = $(el).closest('.parallel-subset-row');
                var id__split = that_subset_row.attr('id').split('_');
                var parallel_subset_id = id__split.pop();

                var cb = function(details)
                {
                    var temp_div = $('<div/>');
                    var form_wrap = get_add_edit_parallel_form_wrap(subset_id, details);
                    temp_div.append(form_wrap);
                    $.fancybox (
                        temp_div.html(),
                        {
                            'autoDimensions': true,
                            'onComplete': function() {
                                $('#process_updated_parallel').click(function()
                                {
                                    var that_submit_button = $(this);
                                    that_submit_button.attr('disabled', 'disabled');
                                    var subset_id = $('#newparallel_subset_id').val();
                                    var new_parallel = get_parallel_object_from_form();
                                    new_parallel.id = parallel_subset_id;
                                    var verify_has_errors = verify_add_edit_parallel(new_parallel);
                                    if(verify_has_errors === true)
                                    {
                                        that_submit_button.attr('disabled', false);
                                        return;
                                    }
                                    new_parallel = encodeURIComponent(JSON.stringify(new_parallel));
                                    $.ajax({
                                        type: "GET",
                                        url: "ParallelsOutlineHelper.php",
                                        data: "edit_parallel="+new_parallel,
                                        dataType: "html",
                                        success: function(new_row_html) {
                                            //console.log(new_row_html);
                                            replace_rows($('.subsetid_'+subset_id), $(new_row_html));
                                            reset_card_level();
                                            $.fancybox.close();
                                        }
                                    });
                                });
                            }
                        }
                    );
                }
                get_parallel_subset_details(parallel_subset_id, cb);
            }
            else if(action == 'approveAll')
            {
                if(confirm('Are you sure you want to approve ALL cards in this parallel subset?'))
                {
                    var parallel_subset_id = $(el).closest('.parallel-subset-row').attr('id').split('_').pop();
                    $.post(
                        'ParallelsRapidInspectionsHelper.php',
                        {
                            'mass_approve_parallel_subset' : 1,
                            'parallel_subset_id' : parallel_subset_id,
                            'user_id' : user.id
                        },
                        function() {
                            alert('This parallel subset has been queued for approval. It will be processed with the next set of rapid inspections.');
                        }
                    );
                }
            }
            else if(action == 'resetNumRequired')
            {
                if(confirm('Are you sure you want to reset the num required for ALL cards in this parallel subset? This CANNOT be undone!!!!! It may take a few minutes depending on the size of the subset.'))
                {
                    var parallel_subset_id = $(el).closest('.parallel-subset-row').attr('id').split('_').pop();
                    $.post(
                        'ParallelsResetNumRequiredHelper.php',
                        {
                            'parallel_subset_id' : parallel_subset_id
                        },
                        function() {
	                        $('#show_by_project').trigger('change');
	                        reset_card_level();
                        }
                    );
                }
            }
        });
    }

    function destroy_ship_report_status_context_menu()
    {
        $('.ship_report_status_td').destroyContextMenu();
    }

    function init_card_level_row_handlers()
    {
        $('.editable-assembly-pc-input').unbind('change');
        $('.editable-assembly-pc-input').unbind('keyup');
        $('.related-parallel-link').unbind('click');

        $('.editable-assembly-pc-input').change(function()
        {
            var that_assemb_input = $(this);
            var that_parallel_card_row = that_assemb_input.closest('tr.parallel-card-row');
            var parallel_card_id = that_parallel_card_row.attr('id').split('_').pop();
            var new_assemb_code = $.trim(that_assemb_input.val().toUpperCase());
            if(new_assemb_code.length > 3 || !/[A-Z0-9]/i.test(new_assemb_code))
            {
                alert('Panel codes should be no more than 3 characters. CHANGE NOT SAVED.');
                return;
            }
            else if(!new_assemb_code)
            {
                alert('Please enter an assembly panel code. CHANGE NOT SAVED.');
                return;
            }
            edit_assembly_panel_updater(new_assemb_code, parallel_card_id, that_parallel_card_row, function() {});
        });
        $('.editable-assembly-pc-input').keyup(function(e)
        {
            var that_assemb_input = $(this);
            var that_parallel_card_row = that_assemb_input.closest('tr.parallel-card-row');
            if (e.keyCode == 13) {
                that_parallel_card_row.next().find('.editable-assembly-pc-input').focus();
            }
        });
        $('.related-parallel-link').click(function()
        {
            var that_id_split = $(this).attr('id').split('_');
            var parallel_subset_id = that_id_split.pop();
            var subset_id = that_id_split.pop();
            var topps_card_id = that_id_split.pop();
            topps_card_id = {
                search_input: topps_card_id,
                search_input_type: 'topps_card_id'
            };
            load_parallel_subset_card_level(parallel_subset_id, subset_id, topps_card_id);
        });
    }

    function load_parallel_subset_card_level(parallel_subset_id, subset_id, topps_card_id_focus,
                                             report_name, open_inspection_to_focus, use_add_and_goto_parallel_cache)
    {
        var topps_card_id_focus = (typeof topps_card_id_focus !== 'undefined') ? topps_card_id_focus : null;
        var report_name = (typeof report_name !== 'undefined') ? report_name : 'subsetParallelCardLevelList';
        var open_inspection_to_focus = (typeof open_inspection_to_focus !== 'undefined') ? open_inspection_to_focus : false;
        var use_add_and_goto_parallel_cache = (typeof use_add_and_goto_parallel_cache !== 'undefined') ? use_add_and_goto_parallel_cache : false;

        reset_card_level();
        var req = '';
        var dataTypeResult = 'html';
        if(report_name === 'subsetParallelCardLevelList')
        {
            req = "load_card_level_table="+parallel_subset_id;
        }
        else if(report_name === 'rejectionReport')
        {
            req = "load_card_level_rejection_report_table="+subset_id;
            dataTypeResult = 'json';
        }
        else if(report_name === 'subsetOverviewReport')
        {
            req = "load_card_level_subset_overview_report_table="+subset_id;
            dataTypeResult = 'json';
        }
        else if(report_name === 'shipReport')
        {
            req = "load_card_level_subset_ship_report="+subset_id;
            dataTypeResult = 'json';
        }
        var cLevelSuccess = function(card_level_table) {
            if(report_name === 'rejectionReport' || report_name === 'subsetOverviewReport' || report_name === 'shipReport')
            {
                var cli_table = $(card_level_table.cli_table);
                card_level_table = $(card_level_table.parallel_subset_card_level_table);
                card_level_info.append(cli_table);
            }
            else
            {
                var card_level_table = $(card_level_table);
            }
            card_level_table_wrap.append(card_level_table);
            if(report_name === 'rejectionReport' || report_name === 'subsetOverviewReport')
            {
                implement_card_level_table_search_input(null);
                implement_card_level_card_number_search_input(null);
            }
            else if(report_name === 'shipReport')
            {
                destroy_ship_report_status_context_menu();
                $('.ship_report_status_td').contextMenu({
                        menu: 'rightClickShipeReportStatusTd'
                    },
                    function(action, el, pos)
                    {
                        if(action == 'markShipped')
                        {
                            var that_card_row = $(el).closest('.parallel-card-row');
                            var card_id = that_card_row.attr('id').split('_').pop();
                            $.ajax({
                                type: "GET",
                                url: "ParallelsOutlineCardLevelHelper.php",
                                data: "change_card_shipped_status="+card_id+"&new_card_shipped_status=1&user_id="+user.id,
                                dataType: "text",
                                success: function(data) {
                                    $(el).text('Shipped');
                                }
                            });
                        }
                    });
            }
            else
            {
                setup_card_level_row_right_click();
            }
            setFloatingTableHeaders();
            $.fancybox.close();
            if(report_name === 'subsetParallelCardLevelList')
            {
                init_card_level_row_handlers();
                var search_input_type = null;

                if(topps_card_id_focus !== null && topps_card_id_focus)
                {
                    if(typeof topps_card_id_focus === "object" && topps_card_id_focus.search_input && topps_card_id_focus.search_input_type)
                    {
                        search_input_type = topps_card_id_focus.search_input_type;
                        topps_card_id_focus = topps_card_id_focus.search_input;
                    }
                    else
                    {
                        search_input_type = 'card_number';
                    }
                }

                if(search_input_type === 'card_number')
                {
                    implement_card_level_table_search_input(null);
                    implement_card_level_card_number_search_input(topps_card_id_focus);
                }
                else if(search_input_type === 'topps_card_id')
                {
                    implement_card_level_card_number_search_input(null);
                    implement_card_level_table_search_input(topps_card_id_focus);
                }
                else
                {
                    implement_card_level_table_search_input(null);
                    implement_card_level_card_number_search_input(null);
                }

                $(".licensor-image-link").click(function(e) {
                    e.preventDefault();
                    var that_anchor = $(this);
                    $("<img/>")
                        .load(function() { window.open(that_anchor.attr('href')); })
                        .error(function() {
                            var anchor_href = that_anchor.attr('href');
                            anchor_href = anchor_href.replace(licensor_production_server, licensor_archive_server);
                            window.open(anchor_href);
                        })
                        .attr("src", that_anchor.attr("href"));
                });

                if(open_inspection_to_focus === true) {
                    var that_card_row = $('#parallel_subset_card_level_tbody tr:visible:first');
                    if(that_card_row.length === 0)
                    {
                        alert('Error forwarding to card number. Cannot find card number on this card level. Try using the card number column search input box.');
                        return;
                    }
                    trigger_show_add_edit_inspection_from_card_level_row(that_card_row);
                }
            }
        };

        var display_subset_details = function(details) {
            var cli_table = $('<table id="cli-table"/>');
            var cli_table_thead = $('<thead/>');
            var thead_row = $('<tr/>');

            thead_row.append('<th>Report</th>');
            thead_row.append('<th>Type</th>');
            thead_row.append('<th>CC #</th>');
            thead_row.append('<th>Card Num Prefix</th>');
            thead_row.append('<th>Number</th>');
            thead_row.append('<th>Status</th>');
            thead_row.append('<th>Created By</th>');
            thead_row.append('<th>Alternates</th>');
            thead_row.append('<th>All Columns Search</th>');
            thead_row.append('<th>Card Number Column Search</th>');

            cli_table.append(cli_table_thead.append(thead_row));
            var cli_table_tbody = $('<tbody/>');
            var cli_row = $('<tr/>');

            cli_row.append('<td>Card Level Report</td>');
            cli_row.append($('<td>'+details.parallel_type.name+'</td>'));
            cli_row.append('<td>'+details.cc_number+'</td>');
            cli_row.append('<td id="parallel_subset_card_level_card_number_prefix">'+details.card_number_prefix+'</td>');
            cli_row.append('<td>'+details.num_parallels+'</td>');
            cli_row.append('<td>'+details.completed_display+'</td>');
            cli_row.append('<td>'+details.created_display+'</td>');
            cli_row.append('<td><select id="clr-alt"><option selected="selected" value="include"></option><option value="hide">Hide</option><option value="only">Only</option></select></td>');
            cli_row.append('<td id="card_level_table_searcher_wrap"></td>');
            cli_row.append('<td id="card_level_card_number_searcher_wrap">'+details.card_number_prefix+'-</td>');

            card_level_info.append(cli_table.append(cli_table_tbody.append(cli_row)));
            implement_card_level_table_search_input(null);
            implement_card_level_card_number_search_input(null);

            $("#clr-alt").change(function(e) {
                e.preventDefault();
                $('#card_level_card_number_searcher').val('');
                $('#card_level_table_searcher').val('');
                var that_chk_v = $(this).val();
                var alt_rows = $('tr.parallel-card-row.pcr-alt');
                var non_alt_rows = $('tr.parallel-card-row:not(.pcr-alt)');
                if(that_chk_v === 'only') {
                    alt_rows.removeClass('hidden_card_level_row_from_search');
                    non_alt_rows.addClass('hidden_card_level_row_from_search');
                } else if(that_chk_v === 'hide') {
                    alt_rows.addClass('hidden_card_level_row_from_search');
                    non_alt_rows.removeClass('hidden_card_level_row_from_search');
                } else {
                    alt_rows.removeClass('hidden_card_level_row_from_search');
                    non_alt_rows.removeClass('hidden_card_level_row_from_search');
                }
                return false;
            });
        };

        if(use_add_and_goto_parallel_cache === true
            && add_and_go_to_parallel_cache.hasOwnProperty(parallel_subset_id)
            && add_and_go_to_parallel_cache[parallel_subset_id].hasOwnProperty('card_level')
            && add_and_go_to_parallel_cache[parallel_subset_id].hasOwnProperty('subset_details'))
        {
            if(parallel_subset_id !== null)
            {
                display_subset_details(add_and_go_to_parallel_cache[parallel_subset_id]['subset_details']);
            }

            cLevelSuccess(add_and_go_to_parallel_cache[parallel_subset_id]['card_level']);
        }
        else
        {
            get_card_level(req, dataTypeResult, cLevelSuccess);

            if(parallel_subset_id !== null)
            {
                get_parallel_subset_details(parallel_subset_id, display_subset_details);
            }
        }

        hide_on_main_table_except(subset_id);
    }

    function get_card_level(req, dataTypeResult, cb) {
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineCardLevelHelper.php",
            data: req,
            dataType: dataTypeResult,
            success: cb
        });
    }

    var last_default_card_level_table_search = null;
    function implement_card_level_table_search_input(default_search)
    {
        if(default_search !== null) last_default_card_level_table_search = default_search;
        var cli_table__ = $('#cli-table');
        var parallel_subset_card_level_table__ = $('#parallel_subset_card_level_table');
        if(cli_table__.length > 0 && parallel_subset_card_level_table__.length > 0)
        {
            var card_level_table_searcher__ = $('<input type="text" id="card_level_table_searcher"/>');
            $('#card_level_table_searcher_wrap').append(card_level_table_searcher__);
            card_level_table_searcher__.keyup(function()
            {
                if($(this).val()) $('#card_level_card_number_searcher').val('');
                $("#clr-alt").val('include');
                search_card_level_table_filter($(this).val());
            });
            if(last_default_card_level_table_search !== null)
            {
                card_level_table_searcher__.val(last_default_card_level_table_search);
                card_level_table_searcher__.trigger('keyup');
            }
            last_default_card_level_table_search = null;
        }
    }

    var last_default_card_level_card_number_search = null;
    function implement_card_level_card_number_search_input(default_search)
    {
        if(default_search !== null) last_default_card_level_card_number_search = default_search;
        var cli_table__ = $('#cli-table');
        var parallel_subset_card_level_table__ = $('#parallel_subset_card_level_table');
        if(cli_table__.length > 0 && parallel_subset_card_level_table__.length > 0)
        {
            var card_level_table_searcher__ = $('<input type="text" id="card_level_card_number_searcher"/>');
            $('#card_level_card_number_searcher_wrap').append(card_level_table_searcher__);
            card_level_table_searcher__.keyup(function()
            {
                if($(this).val()) $('#card_level_table_searcher').val('');
                $("#clr-alt").val('include');
                search_card_level_table_filter($(this).val(), null, 'card_level_col_card_number');
            });
            if(last_default_card_level_card_number_search !== null)
            {
                card_level_table_searcher__.val(last_default_card_level_card_number_search);
                card_level_table_searcher__.trigger('keyup');
            }
            last_default_card_level_card_number_search = null;
        }
    }

    function search_card_level_table_filter(val_to_search, cb_all_hidden_after_cl_search, specific_column_class)
    {
        val_to_search = $.trim(val_to_search).toLowerCase();
        var val_to_search_len = val_to_search.length;
        cb_all_hidden_after_cl_search = (typeof cb_all_hidden_after_cl_search !== 'undefined') ?
                cb_all_hidden_after_cl_search : null;
        specific_column_class = (typeof specific_column_class !== 'undefined') ?
                specific_column_class : null;
        if(val_to_search.indexOf(';') == val_to_search_len-1 && /[a-z0-9]/.test(val_to_search.substring(0, val_to_search_len-1)))
        {
            val_to_search = val_to_search.substring(0, val_to_search_len-1);
            specific_column_class = 'card_level_col_assembly_panel_code';
        }
        /*else if(val_to_search.charAt(2) === ';' && /[a-z]/.test(val_to_search.charAt(0)) && /[0-9]/.test(val_to_search.charAt(1)))
        {
            val_to_search = val_to_search.charAt(0)+val_to_search.charAt(1);
            specific_column_class = 'card_level_col_assembly_panel_code_plate_num';
        }*/
        $('#parallel_subset_card_level_table tbody tr.hidden_card_level_row_from_search').removeClass('hidden_card_level_row_from_search');
        if(!val_to_search)
        {
            return;
        }
        var found_a_match = false;
        $('#parallel_subset_card_level_table tbody tr').each(function()
        {
            var that_row = $(this);
            if(specific_column_class !== null)
            {
                if(specific_column_class === 'card_level_col_card_number')
                {
                    var col_text = that_row.find('.'+specific_column_class).text().toLocaleLowerCase();
                    var par_subset_card_num_prefix = $('#parallel_subset_card_level_card_number_prefix').text().toLocaleLowerCase();
                    if(par_subset_card_num_prefix.length > 0 && val_to_search.indexOf(par_subset_card_num_prefix) === -1)
                    {
                        val_to_search = par_subset_card_num_prefix+'-'+val_to_search;
                    }
                    if(col_text == val_to_search)
                    {
                        var indexOfRes = 0;
                    }
                    else if(col_text.indexOf('-') !== -1)
                    {
                        var col_text_slash = col_text.split('-');
                        col_text_slash = col_text_slash.pop();
                        if(col_text_slash == val_to_search)
                        {
                            var indexOfRes = 0;
                        }
                        else
                        {
                            var indexOfRes = -1;
                        }
                    }
                    else
                    {
                        var indexOfRes = -1;
                    }
                }
                else if(specific_column_class === 'card_level_col_assembly_panel_code_plate_num')
                {
                    var panel_code_text = that_row.find('.card_level_col_assembly_panel_code .hd_ele').text().toLocaleLowerCase();
                    if(panel_code_text == val_to_search.charAt(0) && that_row.find('.card_level_col_plate_number').text() == val_to_search.charAt(1))
                    {
                        var indexOfRes = 0;
                    }
                    else
                    {
                        var indexOfRes = -1;
                    }
                }
                else
                {
                    var indexOfRes = that_row.find('.'+specific_column_class).text().toLocaleLowerCase().indexOf(val_to_search);
                }
            }
            else
            {
                var indexOfRes = that_row.text().toLocaleLowerCase().indexOf(val_to_search);
            }
            if(indexOfRes === -1)
            {
                that_row.addClass('hidden_card_level_row_from_search');
            }
            else
            {
                found_a_match = true;
            }
        });
        if(found_a_match === false && cb_all_hidden_after_cl_search !== null)
        {
            cb_all_hidden_after_cl_search();
        }
    }

    function reset_card_level()
    {
        card_level_info.empty();
        card_level_table_wrap.empty();
    }

    function destroy_card_level_row_right_click()
    {
        $('.parallel-card-row').destroyContextMenu();
    }

    $('#newinspection_num_inspected, .new_rejection_note_num_rejections_for_note').live (
            'change',
            function(e)
            {
                var that = $(this);
                var trimmed_val = $.trim(that.val());
                if(!/^\d+$/.test(trimmed_val))
                {
                    that.val('0');
                }
                else
                {
                    that.val(trimmed_val);
                }
            }
    );

    function get_count_of_rejection_notes()
    {
        var num_count = 0;
        $('.new_rejection_note_num_rejections_for_note').each(function()
        {
            num_count += parseInt($(this).val());
        });
        return num_count;
    }

    function verify_new_inspection(new_inspection, parallel_subset_details)
    {
        var has_error = false;
        if(!isNumber(new_inspection.num_approved) || new_inspection.num_approved < 0)
        {
            alert('Please review the number inspected and rejected.');
            has_error = true;
        }
        $.each(new_inspection.rejection_reasons_notes, function()
        {
            if(!$.trim(this.note))
            {
                alert('Please either delete the empty rejection notes or add a note.');
                has_error = true;
                return has_error;
            }
        });
        var check_parallel_card_number_ = check_parallel_card_number(new_inspection.parallel_card_number);
        var check_num_inspected_num_rejected_ = check_num_inspected_num_rejected($('#newinspection_num_inspected_v2').val(), $('#newinspection_num_rejected_v2').val());
        if((check_parallel_card_number_ === true && check_num_inspected_num_rejected_ === true) || (check_parallel_card_number_ === false && check_num_inspected_num_rejected_ === false))
        {
            alert('Please provide either a serial number or a number inspected & rejected.');
            has_error = true;
        }
        else if(check_parallel_card_number_ === false && check_num_inspected_num_rejected_ === true)
        {
            if(parseInt($('#newinspection_num_rejected_v2').val()) > 0 && new_inspection.rejection_reasons_notes.length < 1)
            {
                alert('Please provide at least one rejection note for the rejected inspections.');
                has_error = true;
            }
        }
        return has_error;
    }

    function check_num_inspected_num_rejected(num_inspected, num_rejected)
    {
        if(isNumber(num_inspected) && isNumber(num_rejected))
        {
            num_inspected = parseInt(num_inspected);
            num_rejected = parseInt(num_rejected);
            var parallel_card_number_new_to = parseInt($('#parallel_card_number_new_to').text());

            if(num_inspected >= 1 && num_rejected <= num_inspected && num_inspected <= parallel_card_number_new_to)
            {
                return true;
            }
        }
        return false;
    }

    function check_parallel_card_number(parallel_card_num)
    {
        var parallel_card_number_new_to = parseInt($('#parallel_card_number_new_to').text());

        if(parallel_card_num.indexOf(',') !== -1)
        {
            var nums = parallel_card_num.split(',');
            var has_non_num = false;
            $.each(nums, function() {
                var num_this = parseInt(this);
                if(!isNumber($.trim(this)) || num_this < 1 || num_this > parallel_card_number_new_to)
                {
                    has_non_num = true;
                    return false;
                }
            });
            return (has_non_num) ? false: true;
        }
        else if(isNumber(parallel_card_num))
        {
            parallel_card_num = parseInt(parallel_card_num);
            if(parallel_card_num >= 1 && parallel_card_num <= parallel_card_number_new_to)
            {
                return true;
            }
        }
        return false;
    }

    function replace_subset_and_card_level_rows_update(that_card_row, updated_rows, show_on_add)
    {
        show_on_add = (typeof show_on_add !== 'undefined') ? show_on_add : true;
        var replacement = $(updated_rows.card_level_row);
        that_card_row.replaceWith(replacement);
        if(show_on_add === false) replacement.addClass('hidden_card_level_row_from_search');

        setup_card_level_row_right_click();
        replace_rows (
            $('.subsetid_'+updated_rows.subset_id),
            $(updated_rows.parallel_subset_level_rows)
        );
        init_card_level_row_handlers();
    }

    function get_rejection_note_wrap(edit_inspection_reason)
    {
        if(edit_inspection_reason === null)
        {
            edit_inspection_reason = {
                note: '',
                reason_id: '6',
                id: ''
            };
        }
        var rejection_note_wrap = $('<p class="new_rejection_note_wrap"/>');
        rejection_note_wrap.append('<label>Rejection note</label>');
        rejection_note_wrap.append('<input class="new_rejection_reason_id" type="hidden" value="'+edit_inspection_reason.id+'"/>');
        var select_reason = all_rejection_reasons_select_default.clone();
        select_reason.addClass('new_rejection_note_reason_select');
        select_reason.addClass('input');
        select_reason.find('option').each(function()
        {
            var that_opt = $(this);
            if(that_opt.attr('value') == edit_inspection_reason.reason_id)
            {
                that_opt.replaceWith($('<option selected="selected" value="'+that_opt.attr('value')+'">'+that_opt.text()+'</option>'));
            }
        });
        rejection_note_wrap.append(select_reason);
        rejection_note_wrap.append('<input type="text" value="'+edit_inspection_reason.note+'" class="new_rejection_note input"/>');
        rejection_note_wrap.append('<img src="../images/red_x.png" title="Remove this rejection reason" class="remove_rejection_reason"/>');
        return rejection_note_wrap;
    }

    Array.prototype.remove = function(from, to) {
        var rest = this.slice((to || from) + 1 || this.length);
        this.length = from < 0 ? this.length + from : from;
        return this.push.apply(this, rest);
    };

    function process_num_inspected_rejected(parallel_card_id, newinspection_note,
                                            newinspection_inspected_by_group_id, rejection_reasons_notes)
    {
        var num_inspected = parseInt($('#newinspection_num_inspected_v2').val());
        var num_rejected = parseInt($('#newinspection_num_rejected_v2').val());
        var num_approved = num_inspected - num_rejected;
        var total_serials = parseInt($('#parallel_card_number_new_to').text());
        var serials_organized = { missing: [], rejected: [], approved: [] };
        var examined_serials = [];

        $('.serial-status-row').each(function() {
            var that_row = $(this);
            var serial = parseInt($.trim(that_row.find('.unapproved-parallel-card-num-serial').text()));
            var status = $.trim(that_row.find('.unapproved-parallel-card-num-status').text());

            if(status.toLowerCase() === 'missing')
            {
                serials_organized.missing.push(serial);
            }
            else if(status.toLowerCase() === 'rejected')
            {
                serials_organized.rejected.push(serial);
            }

            examined_serials.push(serial);
        });

        for(var i=1; i<=total_serials; i++)
        {
            if($.inArray(i, examined_serials) === -1)
            {
                serials_organized.approved.push(i);
                examined_serials.push(i);
            }
        }

        var new_inspections = [];

        if(num_approved > 0)
        {
            for(var i=1; i<=num_approved; i++)
            {
                var taken_from_rejected = false;
                $.each(serials_organized.rejected, function(k,v) {
                    var serial_number = v;
                    new_inspections.push({
                        user_id: user.id,
                        parallel_card_id: parallel_card_id,
                        parallel_card_number: serial_number,
                        num_approved: 1,
                        note: newinspection_note,
                        inspected_by_group_id: newinspection_inspected_by_group_id,
                        rejection_reasons_notes: []
                    });
                    serials_organized.rejected.remove(k);
                    taken_from_rejected = true;
                    return false;
                });
                if(taken_from_rejected === false)
                {
                    $.each(serials_organized.missing, function(k,v) {
                        var serial_number = v;
                        new_inspections.push({
                            user_id: user.id,
                            parallel_card_id: parallel_card_id,
                            parallel_card_number: serial_number,
                            num_approved: 1,
                            note: newinspection_note,
                            inspected_by_group_id: newinspection_inspected_by_group_id,
                            rejection_reasons_notes: []
                        });
                        serials_organized.missing.remove(k);
                        return false;
                    });
                }
            }
        }

        if(num_rejected > 0)
        {
            for(var i=1; i<=num_rejected; i++)
            {
                var taken_from_missing = false;
                $.each(serials_organized.missing, function(k,v) {
                    var serial_number = v;
                    new_inspections.push({
                        user_id: user.id,
                        parallel_card_id: parallel_card_id,
                        parallel_card_number: serial_number,
                        num_approved: 0,
                        note: newinspection_note,
                        inspected_by_group_id: newinspection_inspected_by_group_id,
                        rejection_reasons_notes: rejection_reasons_notes
                    });
                    serials_organized.missing.remove(k);
                    taken_from_missing = true;
                    return false;
                });
                if(taken_from_missing === false)
                {
                    var taken_from_rejected = false;
                    $.each(serials_organized.rejected, function(k,v) {
                        var serial_number = v;
                        new_inspections.push({
                            user_id: user.id,
                            parallel_card_id: parallel_card_id,
                            parallel_card_number: serial_number,
                            num_approved: 0,
                            note: newinspection_note,
                            inspected_by_group_id: newinspection_inspected_by_group_id,
                            rejection_reasons_notes: rejection_reasons_notes
                        });
                        serials_organized.rejected.remove(k);
                        taken_from_rejected = true;
                        return false;
                    });
                    if(taken_from_rejected === false)
                    {
                        $.each(serials_organized.approved, function(k,v) {
                            var serial_number = v;
                            new_inspections.push({
                                user_id: user.id,
                                parallel_card_id: parallel_card_id,
                                parallel_card_number: serial_number,
                                num_approved: 0,
                                note: newinspection_note,
                                inspected_by_group_id: newinspection_inspected_by_group_id,
                                rejection_reasons_notes: rejection_reasons_notes
                            });
                            serials_organized.approved.remove(k);
                            return false;
                        });
                    }
                }
            }
        }

        return new_inspections;
    }

    $('#newinspection_num_inspected_v2, #newinspection_num_rejected_v2').live('change', function() {
        var inspected = parseInt($('#newinspection_num_inspected_v2').val());
        var rejected = parseInt($('#newinspection_num_rejected_v2').val());
        $('#num_insp_rej_table').remove();

        if(inspected > 0 && rejected > 0)
        {
            var table_wrap = $('<div id="num_insp_rej_table"><h4>New Number Inspected / Rejected Changes</h4></div>');
            var table = $('<table><thead><tr><th>Updated Serial</th><th>Status</th></tr></thead></table>');
            var tbody = $('<tbody />');

            var new_inspections = process_num_inspected_rejected(0, '', 0, []);
            $.each(new_inspections, function() {
                var row = $('<tr />');
                row.append($('<td />').append(this.parallel_card_number));
                var status = (this.num_approved > 0) ? 'Approved' : 'Rejected';
                row.append($('<td />').append(status));
                tbody.append(row);
            });

            $('#fancybox-inner-wrap-new-inspection').append(table_wrap.append(table.append(tbody)));
        }
    });

    function show_add_edit_inspection(that_card_row, parallel_card_id, parallel_subset_id, edit_type)
    {
        var parallel_subset_details = null;
        get_parallel_subset_details (
            parallel_subset_id,
            function(details)
            {
                parallel_subset_details = details;
            },
            false
        );

        var to_edit_inspection = null;
        if(edit_type !== 'add')
        {
            get_inspection_details(
                edit_type,
                function(details)
                {
                    to_edit_inspection = details;
                },
                false
            );
        }
        else
        {
            to_edit_inspection = {
                num_inspected: 1,
                num_rejected: 0,
                num_missing_user_defined: 0,
                note: '',
                id: null,
                inspected_by_group_id : 1,
                rejection_reason_notes: [],
                parallel_card_number: ''
            };
        }

        var temp_div = $('<div/>');
        var form_wrap = $('<div id="fancybox-inner-wrap-new-inspection" class="fancybox-inner-wrapper"/>');

        var form = $('<form style="display: inline; float: left;" />');
        form.append('<input type="hidden" id="newinspection_parallel_card_id" value="'+parallel_card_id+'"/>');
        form.append('<input class="input small small-num" type="hidden" id="newinspection_num_inspected" value="'+to_edit_inspection.num_inspected+'"/>');

        form.append('<input class="input small small-num" type="hidden" id="newinspection_num_missing_user_defined" value="'+to_edit_inspection.num_missing_user_defined+'"/>');

        form.append('<p><label>Parallel Serial Number (<span>1</span> - <span id="parallel_card_number_new_to"></span>)</label><input class="input small small-num" type="text" id="newinspection_parallel_card_number" value="'+to_edit_inspection.parallel_card_number+'"/></p>');
        form.append('<b style="display: block; margin-top: 10px;">Or</b>');

        var num__wrap = $('<div style="height: 70px;" />');
        num__wrap.append('<p style="display: inline; float: left;"><label>Num Inspected</label><input class="input small small-num" type="text" id="newinspection_num_inspected_v2" /></p>');
        num__wrap.append('<p style="display: inline; float: left; margin-left: 30px;"><label>Num Rejected</label><input class="input small small-num" type="text" id="newinspection_num_rejected_v2" /></p>');
        form.append(num__wrap);

        var group_id_sel = $("<select id='newinspection_inspected_by_group_id'/>");
        group_id_sel.append('<option value="1">Rex</option>');

        if(to_edit_inspection && to_edit_inspection.inspected_by_group_id == 2)
            group_id_sel.append('<option selected="selected" value="2">Topps</option>');
        else
            group_id_sel.append('<option value="2">Topps</option>');

        form.append($('<p><label>Inspection Team</label></p>').append(group_id_sel));

        form.append('<p><label>Note</label><textarea class="styled_textarea" id="newinspection_note">'+to_edit_inspection.note+'</textarea></p>');

        form.append('<p><label>Rejected?</label><img src="../images/grey_plus.png" title="Add rejection note" id="add_new_rejection_note"/></p>');

        var reasons_wrap = $('<div id="new_inspection_rejection_reasons_wrap"/>');
        if(to_edit_inspection.id !== null && to_edit_inspection.rejection_reason_notes && to_edit_inspection.rejection_reason_notes.length > 0)
        {
            $.each(to_edit_inspection.rejection_reason_notes, function()
            {
                reasons_wrap.append(get_rejection_note_wrap(this));
            });
        }
        form.append(reasons_wrap);
        var button_add_edit_text = (to_edit_inspection.id !== null) ? 'Edit' : 'Add';
        form.append('<button class="submit-fancybox-button" id="process_new_inspection">'+button_add_edit_text+'</button><br/>');
        var related_parallels = that_card_row.find('.related-parallel-link');
        var preload_related_goto = [];
        if(related_parallels.length > 0)
        {
            form.append('Add and go to parallel: ');
            related_parallels.each(function()
            {
                var that_par = $(this);
                form.append('<button class="submit-fancybox-button process_new_inspection_goto_parallel" id="goto_parallel_'+that_par.attr('id')+'">'+that_par.text()+'</button>');
                preload_related_goto.push(that_par.attr('id').split('_').pop());
            });
            form.append('<br/>');
        }
        form.append('<button class="submit-fancybox-button" id="process_new_inspection_goto">'+button_add_edit_text+' and go to card #:</button>');
        var par_subset_card_num_prefix = $("#parallel_subset_card_level_card_number_prefix").text();
        if(par_subset_card_num_prefix.length > 0)
        {
            var prefix_line = par_subset_card_num_prefix+'-';
        }
        else
        {
            var prefix_line = '';
        }
        form.append(prefix_line+'<input type="text" class="input small" id="process_new_inspection_and_goto_card_id" value=""/>');

        temp_div.append(form_wrap.append(form));

        $.fancybox (
            temp_div.html(),
            {
                'autoDimensions': false,
                'speedIn': 0,
                'centerOnScroll': true,
                'speedOut': 0,
                'width': 850,
                'height': 685,
                'onComplete': function() {
                    var parallel_card_details = null;
                    get_parallel_card_details(
                        parallel_card_id,
                        function(parallel_card_details)
                        {
                            var par_car_info_table = $('<table />');
                            var pc_info_row_header = $('<tr/>');
                            pc_info_row_header.append('<th>Card #</th>');
                            pc_info_row_header.append('<th>Name</th>');
                            pc_info_row_header.append('<th>OSLE</th>');
                            pc_info_row_header.append('<th>Parallel Type</th>');
                            pc_info_row_header.append('<th># Req</th>');
                            pc_info_row_header.append('<th># App</th>');
                            pc_info_row_header.append('<th># Rej</th>');
                            pc_info_row_header.append('<th>Related</th>');
                            par_car_info_table.append($('<thead/>').append(pc_info_row_header));
                            var pc_info_row_body = $('<tbody/>');
                            var pc_info_row = $('<tr/>');
                            pc_info_row.append('<td id="popupinsp_parallel_card_card_number">'+parallel_card_details.card.card_number+'</td>');
                            pc_info_row.append('<td>'+parallel_card_details.card.subject_name_summary+'</td>');
                            pc_info_row.append('<td><a href="SubjectListView.php?subsetId='+parallel_subset_details.subset_id+'" target="_blank">OSLE</a></td>');
                            pc_info_row.append('<td>'+parallel_subset_details.parallel_type.name+'</td>');
                            pc_info_row.append('<td>'+parallel_card_details.num_required+'</td>');
                            pc_info_row.append('<td>'+parallel_card_details.num_approved+'</td>');
                            pc_info_row.append('<td>'+parallel_card_details.num_missing_user_defined+'</td>');
                            var related_parallels = that_card_row.find('.related-parallel-link');
                            var pc_info_related_td = $('<td/>');
                            if(related_parallels.length > 0)
                            {
                                related_parallels.each(function()
                                {
                                    var that_par = $(this);
                                    pc_info_related_td.append('<span class="related-link-wrap"><span id="relatedcardsubparlink_'+parallel_card_details.card.topps_card_id+'_'+parallel_subset_details.subset_id+'_'+parallel_subset_details.id+'" class="related-link related-parallel-link-add-insp-poup">'+that_par.text()+'</span></span>');
                                });
                            }
                            pc_info_row.append(pc_info_related_td);
                            var next_card_number = (parallel_card_details.card.next_card_in_subset) ? parallel_card_details.card.next_card_in_subset.card_number : '';
                            if(par_subset_card_num_prefix.length > 0 && next_card_number.indexOf(par_subset_card_num_prefix) !== -1)
                            {
                                $('#process_new_inspection_and_goto_card_id').val(next_card_number.replace(par_subset_card_num_prefix+'-', ''));
                            }
                            else
                            {
                                $('#process_new_inspection_and_goto_card_id').val(next_card_number);
                            }
                            $('#fancybox-inner-wrap-new-inspection').prepend($('<div/>').append(par_car_info_table.append(pc_info_row_body.append(pc_info_row))));
                            if(parallel_card_details.last_inspection && parseInt(parallel_card_details.last_inspection.num_missing_user_defined) > 0)
                            {
                                $('#newinspection_missing_num_error').text('Missing cards have been added from the previous inspection.');
                                $("#newinspection_num_missing_user_defined").val(parallel_card_details.last_inspection.num_missing_user_defined);
                            }
                            $('#parallel_card_number_new_to').text(parallel_card_details.num_required);

                            $('.related-parallel-link-add-insp-poup').click(function()
                            {
                                var that_id_split = $(this).attr('id').split('_');
                                var parallel_subset_id = that_id_split.pop();
                                var subset_id = that_id_split.pop();
                                var topps_card_id = that_id_split.pop();
                                topps_card_id = {
                                    search_input: topps_card_id,
                                    search_input_type: 'topps_card_id'
                                };
                                $.fancybox.close();
                                load_parallel_subset_card_level(parallel_subset_id, subset_id, topps_card_id);
                            });
                        }
                    );
                    getUnapprovedParallelCardNumbers(
                        parallel_card_id,
                        function(unapproved)
                        {
                            var tbody = $('<tbody/>');
                            $.each(unapproved, function() {
                                var row = $('<tr class="serial-status-row" id="unapprovedparallelcardnum_'+parallel_card_id+'_'+this.parallel_card_number+'"/>');
                                row.append($('<td class="unapproved-parallel-card-num-serial"/>').append(this.parallel_card_number));
                                row.append($('<td class="unapproved-parallel-card-num-status"/>').append(this.status));
                                if(this.inspection != null)
                                {
                                    var reason_notes_td = $('<td/>');
                                    $.each(this.inspection.rejection_reason_notes, function() {
                                        var created_time = moment(this.created_time);
                                        reason_notes_td.append('<div class="rrn_history_outline_display">'+created_time.format('M/D')+' - '+this.note+'</div>');
                                    });
                                    row.append(reason_notes_td);
                                }
                                else
                                {
                                    row.append($('<td/>'));
                                }
                                row.append($('<td/>').append('<img title="Quick approve this parallel card serial number" class="quick-approve-parallel-card-number" src="../images/green_check.gif" />'));
                                tbody.append(row);
                            });
                            $('#fancybox-inner-wrap-new-inspection').append(
                                $('<table style="float: right; width: auto; display: inline; height: auto; max-width: 420px;" />')
                                    .append('<thead><tr><th>Serial</th><th>Status</th><th>Rejection Notes</th><th></th></tr></thead>')
                                    .append(tbody)
                            );

                            $('.quick-approve-parallel-card-number').click(function() {
                                var that = $(this);
                                that.hide();
                                var row = that.closest('tr');
                                var row_id_split = row.attr('id').split('_');
                                var parallel_card_number = row_id_split.pop();
                                var parallel_card_id = row_id_split.pop();
                                quickApproveParallelCardNumber(parallel_card_id, parallel_card_number, function(updated_rows) {
                                    row.remove();
                                    var that_card_row_id = that_card_row.attr('id');
                                    replace_subset_and_card_level_rows_update(that_card_row, updated_rows);
                                    that_card_row = $('#'+that_card_row_id);
                                });
                            });
                        }
                    );
                    $('#process_new_inspection, #process_new_inspection_goto, .process_new_inspection_goto_parallel').click(function()
                    {
                        var that_button_ele = $(this);
                        that_button_ele.attr('disabled', 'disabled');
                        var that_button_id = that_button_ele.attr('id');
                        var focus_to_card_id = false;
                        if(that_button_id == 'process_new_inspection_goto')
                        {
                            var topps_card_id_to_go_to = $.trim($('#process_new_inspection_and_goto_card_id').val());
                            if(!topps_card_id_to_go_to)
                            {
                                alert('No card number provided.');
                                that_button_ele.attr('disabled', false);
                                return;
                            }
                            if(par_subset_card_num_prefix.length > 0 && topps_card_id_to_go_to.indexOf(par_subset_card_num_prefix) === -1)
                            {
                                topps_card_id_to_go_to = par_subset_card_num_prefix+'-'+topps_card_id_to_go_to;
                            }
                            focus_to_card_id = true;
                        }
                        var parallel_card_id = $('#newinspection_parallel_card_id').val();
                        var num_inspected = parseInt($('#newinspection_num_inspected').val());
                        var num_rejected = ($('.new_rejection_note_wrap').length > 0) ? 1 : 0;
                        var num_approved = num_inspected - num_rejected;
                        var num_missing_user_defined = parseInt($('#newinspection_num_missing_user_defined').val());
                        var inspected_by_group_id = parseInt($('#newinspection_inspected_by_group_id').val());
                        var new_inspection = {
                            user_id: user.id,
                            parallel_card_id: parallel_card_id,
                            parallel_card_number: $('#newinspection_parallel_card_number').val(),
                            num_approved: num_approved,
                            note: $.trim($("#newinspection_note").val()),
                            inspected_by_group_id: inspected_by_group_id,
                            rejection_reasons_notes: []
                        };
                        $('.new_rejection_note_wrap').each(function()
                        {
                            var that_reason_wrap = $(this);
                            var note_ = $.trim(that_reason_wrap.find('.new_rejection_note').val());
                            if(note_ == 'Reason for rejection...')
                            {
                                note_ = '';
                            }
                            var reason_note = {
                                reason_id: that_reason_wrap.find('.new_rejection_note_reason_select').val(),
                                user_id: user.id,
                                note: note_
                            };
                            if(edit_type !== 'add')
                            {
                                reason_note.id = that_reason_wrap.find('.new_rejection_reason_id').val();
                            }
                            new_inspection.rejection_reasons_notes.push(reason_note);
                        });
                        var has_errors = verify_new_inspection(new_inspection, parallel_subset_details);
                        if(has_errors === true)
                        {
                            that_button_ele.attr('disabled', false);
                            return;
                        }
                        var extra_data_url = '';
                        if(check_num_inspected_num_rejected($('#newinspection_num_inspected_v2').val(), $('#newinspection_num_rejected_v2').val()) === true)
                        {
                            new_inspection = process_num_inspected_rejected(parallel_card_id, $.trim($("#newinspection_note").val()), inspected_by_group_id, new_inspection.rejection_reasons_notes);
                            extra_data_url += '&multi_process=1';
                        }
                        else
                        {
                            if(edit_type !== 'add')
                            {
                                new_inspection.id = edit_type;
                            }
                        }

                        new_inspection = encodeURIComponent(JSON.stringify(new_inspection));
                        var inspection_endpoint = (to_edit_inspection.id !== null) ? 'edit_inspection' : 'add_inspection';

                        if(focus_to_card_id === true)
                        {
                            $('#card_level_card_number_searcher').val(topps_card_id_to_go_to);
                            search_card_level_table_filter(topps_card_id_to_go_to, function()
                            {
                                if(topps_card_id_to_go_to.indexOf('-') !== -1)
                                {
                                    var end_of_card_num = topps_card_id_to_go_to.split('-');
                                    end_of_card_num.shift();
                                    end_of_card_num = end_of_card_num.join('-');
                                    search_card_level_table_filter(end_of_card_num, null);
                                }
                            });
                            var card_level_visible_rows = $('#parallel_subset_card_level_table tbody tr:visible');
                            if(card_level_visible_rows.length === 1)
                            {
                                trigger_show_add_edit_inspection_from_card_level_row($(card_level_visible_rows.first()));
                            }
                        }

                        var _goto_parallel_card_card_number = $('#popupinsp_parallel_card_card_number').text();

                        $.fancybox.close();

                        $.ajax({
                            type: "GET",
                            url: "ParallelsOutlineCardLevelHelper.php",
                            data: inspection_endpoint+"="+new_inspection+extra_data_url,
                            dataType: "json",
                            success: function(updated_rows) {
                                var show_card_row_on_update = (focus_to_card_id === true) ? false : true;
                                if(that_button_ele.hasClass('process_new_inspection_goto_parallel'))
                                {
                                    replace_rows (
                                        $('.subsetid_'+updated_rows.subset_id),
                                        $(updated_rows.parallel_subset_level_rows)
                                    );
                                }
                                else
                                {
                                    replace_subset_and_card_level_rows_update(that_card_row, updated_rows, show_card_row_on_update);
                                }
                            }
                        });

                        if(that_button_ele.hasClass('process_new_inspection_goto_parallel'))
                        {
                            var _split_id_goto = that_button_ele.attr('id').split('_');
                            var _parallel_subset_id_goto = _split_id_goto.pop();
                            var _subset_id_goto = _split_id_goto.pop();

                            load_parallel_subset_card_level(_parallel_subset_id_goto, _subset_id_goto, _goto_parallel_card_card_number, 'subsetParallelCardLevelList', true, true);
                        }
                    });

                    $('#add_new_rejection_note').click(function()
                    {
                        var inspection_reject_notes_wrap = $('#new_inspection_rejection_reasons_wrap');
                        var rejection_note_wrap = get_rejection_note_wrap(null);
                        inspection_reject_notes_wrap.append(rejection_note_wrap);
                        setup_new_rejection_reason_handler();
                    });

                    if(edit_type !== 'add')
                    {
                        setup_new_rejection_reason_handler();
                    }

                    $.each(preload_related_goto, function() {
                        var parallel_subset_id__ = this;
                        add_and_go_to_parallel_cache[parallel_subset_id__] = {};
                        get_card_level('load_card_level_table='+parallel_subset_id__, 'html', function(c_level) {
                            add_and_go_to_parallel_cache[parallel_subset_id__]['card_level'] = c_level;
                        });
                        get_parallel_subset_details(parallel_subset_id__, function(details) {
                            add_and_go_to_parallel_cache[parallel_subset_id__]['subset_details'] = details;
                        });
                    });
                }
            }
        );
    }

    var add_and_go_to_parallel_cache = {};

    function setup_new_rejection_reason_handler()
    {
        $('.remove_rejection_reason').click(function()
        {
            $(this).closest('.new_rejection_note_wrap').remove();
        });

        $('.new_rejection_note').focus(function()
        {
            var that = $(this);
            if(that.val() == 'Reason for rejection...')
            {
                that.val('');
            }
        });
    }

    function trigger_show_add_edit_inspection_from_card_level_row(that_card_row)
    {
        var split_id = that_card_row.attr('id').split('_');
        var parallel_card_id = split_id.pop();
        var parallel_subset_id = split_id.pop();
        show_add_edit_inspection(that_card_row, parallel_card_id, parallel_subset_id, 'add');
    }

    function setup_card_level_row_right_click()
    {
        destroy_card_level_row_right_click();
        $('.parallel-card-row').contextMenu({
            menu: 'rightClickParallelCardRow'
        },
        function(action, el, pos)
        {
            if(action == 'addParallelCardInspection')
            {
                var that_card_row = $(el).closest('.parallel-card-row');
                trigger_show_add_edit_inspection_from_card_level_row(that_card_row);
            }
            else if(action == 'viewInspectionHistory')
            {
                var that_card_row = $(el).closest('.parallel-card-row');
                var split_id = that_card_row.attr('id').split('_');
                var parallel_card_id = split_id.pop();
                var parallel_subset_id = split_id.pop();

                $.ajax({
                    type: "GET",
                    url: "ParallelsOutlineCardLevelHelper.php",
                    data: "view_inspection_history="+parallel_card_id,
                    dataType: "html",
                    success: function(history_table) {
                        //console.log(history_table); return;
                        var temp_div = $('<div/>');
                        temp_div.append($('<div class="fancybox-inner-wrapper"/>').append($(history_table)));
                        $.fancybox (
                            temp_div.html(),
                            {
                                'autoDimensions': true,
                                'onComplete': function() {
                                    $('.delete_inspection').click(function()
                                    {
                                        var c = confirm("Are you sure you want to delete this inspection?");
                                        if(c!==true)
                                        {
                                            return;
                                        }
                                        var that_inspection_row = $(this).closest('tr');
                                        var inspection_id = that_inspection_row.attr('id').split('_').pop();
                                        $.ajax({
                                            type: "GET",
                                            url: "ParallelsOutlineCardLevelHelper.php",
                                            data: "delete_inspection="+inspection_id,
                                            dataType: "json",
                                            success: function(updated_rows) {
                                                that_inspection_row.remove();
                                                replace_subset_and_card_level_rows_update(that_card_row, updated_rows);
                                                $.fancybox.close();
                                            }
                                        });
                                    });
                                    $('.edit_inspection').click(function()
                                    {
                                        var that_inspection_row = $(this).closest('tr');
                                        var inspection_id = that_inspection_row.attr('id').split('_').pop();
                                        show_add_edit_inspection(that_card_row, parallel_card_id, parallel_subset_id, inspection_id);
                                    });
                                    $('#select_all_inspections').click(function()
                                    {
                                        var inspections = $('.sel_inspection');
                                        if(inspections.first().is(':checked')) {
                                            inspections.attr('checked', false);
                                        } else {
                                            inspections.attr('checked', true);
                                        }
                                    });
                                    $('#delete_selected_inspections').click(function()
                                    {
                                        var inspections = $('.sel_inspection:checked');
                                        var errors = [];
                                        var inspections_ids = [];
                                        inspections.each(function() {
                                            var that_check = $(this);
                                            var that_row = that_check.closest('tr');
                                            var status = that_row.find('.status_col').text();
                                            if(status != 'Missing')
                                            {
                                                inspections_ids.push(that_row.attr('id').split('_').pop());
                                            }
                                            else
                                            {
                                                errors.push('Missing statuses cannot be removed.');
                                            }
                                        });
                                        if(errors.length > 0)
                                        {
                                            alert(errors.join('\n'));
                                        }
                                        else
                                        {
                                            $.post(
                                                'ParallelsOutlineCardLevelHelper.php',
                                                { quickDeleteInspections : inspections_ids },
                                                function() {
                                                    $('#viewNumLevelLink').click();
                                                    $('#viewCardLevelLink').click();
                                                }
                                            );
                                        }
                                    });
                                    $('#approved_selected_inspections').click(function()
                                    {
                                        var inspections = $('.sel_inspection:checked');
                                        var errors = [];
                                        var serial_nums = [];
                                        inspections.each(function() {
                                            var that_check = $(this);
                                            var that_row = that_check.closest('tr');
                                            var status = that_row.find('.status_col').text();
                                            if(status != 'Approved')
                                            {
                                                var serial_num = that_row.find('.serial_num_col').text();
                                                serial_nums.push(serial_num);
                                            }
                                            else
                                            {
                                                errors.push('Approved statuses cannot be approved again.');
                                            }
                                        });
                                        if(errors.length > 0)
                                        {
                                            alert(errors.join('\n'));
                                        }
                                        else
                                        {
                                            $('.fancybox-inner-wrapper').empty().append('Approving...');
                                            $.each(serial_nums, function()
                                            {
                                                var serial_num_ = parseInt(this);
                                                quickApproveParallelCardNumber(parallel_card_id, serial_num_,
                                                    function() {}, false);
                                            });
                                            $('#viewNumLevelLink').click();
                                            $('#viewCardLevelLink').click();
                                        }
                                    });
                                }
                            }
                        );
                    }
                });
            }
            else if(action == 'editAssemblyPanel')
            {
                var that_card_row = $(el).closest('.parallel-card-row');
                var split_id = that_card_row.attr('id').split('_');
                var parallel_card_id = split_id.pop();
                var previous_assembly_panel_code = '';

                get_parallel_card_details(
                    parallel_card_id,
                    function(details)
                    {
                        previous_assembly_panel_code = details.assembly_panel_code;
                    },
                    false
                );

                var temp_div = $('<div/>');
                var form_wrap = $('<div class="fancybox-inner-wrapper"/>');
                form_wrap.append('<input type="hidden" id="updateassemblypanel_parallel_card_id" value="'+parallel_card_id+'"/>');
                form_wrap.append('Assembly Panel: <input class="small-num" type="text" id="updateassemblypanel_assembly_panel_code" value="'+previous_assembly_panel_code+'"/></br>');
                form_wrap.append('<button class="submit-fancybox-button" id="process_update_assembly_panel">Update</button>');
                temp_div.append(form_wrap);
                $.fancybox (
                    temp_div.html(),
                    {
                        'autoDimensions': true,
                        'onComplete': function() {
                            $('#updateassemblypanel_assembly_panel_code').focus();
                            $('#process_update_assembly_panel').click(function()
                            {
                                var parallel_card_id = $('#updateassemblypanel_parallel_card_id').val();
                                var assembly_panel_code = $.trim($('#updateassemblypanel_assembly_panel_code').val());
                                if(assembly_panel_code.length > 3)
                                {
                                    alert('Assembly panel code should be no longer than 3 characters.');
                                    return;
                                }
                                else if(!assembly_panel_code) {
                                    alert('Please provide an assembly panel code.');
                                    return;
                                }
                                var edit_assembly_panel_updater_cb = function()
                                {
                                    $.fancybox.close();
                                }
                                edit_assembly_panel_updater(assembly_panel_code, parallel_card_id, that_card_row, edit_assembly_panel_updater_cb);
                            });
                            $('#updateassemblypanel_assembly_panel_code').keyup(function(e)
                            {
                                var that_assembly_pc = $(this);
                                var that_asssembly_pc_val = that_assembly_pc.val();
                                that_asssembly_pc_val = that_asssembly_pc_val.toUpperCase();
                                that_assembly_pc.val(that_asssembly_pc_val);
                                if (e.keyCode == 13) {
                                    $('#process_update_assembly_panel').trigger('click');
                                }
                            });
                        }
                    }
                );
            }
            else if(action == 'overrideParallelCardStats')
            {
                var that_card_row = $(el).closest('.parallel-card-row');
                var split_id = that_card_row.attr('id').split('_');
                var parallel_card_id = split_id.pop();

                var parallel_card_details = null;
                get_parallel_card_details(
                    parallel_card_id,
                    function(details)
                    {
                        parallel_card_details = details;
                    },
                    false
                );

                var override_num_parallels_default = '';
                if(parallel_card_details.override_num_parallels)
                {
                    override_num_parallels_default = $.trim(parallel_card_details.override_num_parallels);
                }
                var temp_div = $('<div/>');
                var form_wrap = $('<div class="fancybox-inner-wrapper"/>');
                form_wrap.append('<input type="hidden" id="overrideparallelcard_parallel_card_id" value="'+parallel_card_id+'"/>');
                form_wrap.append('Num Required: <input class="small-num" type="text" id="overrideparallelcard_override_num_parallels" value="'+override_num_parallels_default+'"/></br>');
                form_wrap.append('<button class="submit-fancybox-button" id="process_override_card_panel">Update</button>');
                temp_div.append(form_wrap);
                $.fancybox (
                    temp_div.html(),
                    {
                        'autoDimensions': true,
                        'onComplete': function() {
                            $('#process_override_card_panel').click(function()
                            {
                                var parallel_card_id = $('#overrideparallelcard_parallel_card_id').val();
                                var override_num_parallels = $.trim($('#overrideparallelcard_override_num_parallels').val());
                                if(override_num_parallels.length > 0)
                                {
                                    if(!/[0-9]/i.test(override_num_parallels) || parseInt(override_num_parallels) < 0)
                                    {
                                        alert('The number of parallels must be a number >= 0. Leave blank to remove an override.');
                                        return;
                                    }
                                }
                                var override_parallel_card_stats = {
                                    'parallel_card_id': parallel_card_id,
                                    'override_num_parallels': override_num_parallels
                                };
                                $.ajax({
                                    type: "GET",
                                    url: "ParallelsOutlineCardLevelHelper.php",
                                    data: "override_parallel_card_stats="+encodeURIComponent(JSON.stringify(override_parallel_card_stats)),
                                    dataType: "json",
                                    success: function(updated_rows) {
                                        replace_subset_and_card_level_rows_update(that_card_row, updated_rows);
                                        $.fancybox.close();
                                    }
                                });
                            });
                        }
                    }
                );
            }
        });
    }

    function edit_assembly_panel_updater(assembly_panel_code, parallel_card_id, that_card_row, cb)
    {
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineCardLevelHelper.php",
            data: "edit_assembly_panel="+assembly_panel_code+"&parallel_card_id="+parallel_card_id+"&user_id="+user.id,
            dataType: "html",
            success: function(row_html) {
                that_card_row.replaceWith($(row_html));
                setup_card_level_row_right_click();
                cb();
            }
        });
    }

    function hide_on_main_table_except(subset_id)
    {
        main_table_body.find('tr').hide();
        main_table_body.find('.subsetid_'+subset_id).show();
        $('#show_on_main_table_except').remove();
        main_table_wrap.prepend($('<img title="Show all subsets" class="show-on-collapser" id="show_on_main_table_except" src="../images/maximize.png"/>'));

        $('#show_on_main_table_except').click(function()
        {
            show_on_main_table_except();
        });
    }

    function show_on_main_table_except()
    {
        main_table_body.find('tr').show();
        $('#show_on_main_table_except').remove();
        reset_card_level();
    }

    $('.update_priority_select').live('change', function()
    {
        var that_sel = $(this);
        var id_split = that_sel.attr('id').split('_');
        var parallel_subset_id = id_split.pop();
        var subset_id = id_split.pop();
        var new_priority = that_sel.val();
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineHelper.php",
            data: "update_priority="+parallel_subset_id+"&new_priority="+new_priority,
            dataType: "html",
            success: function(new_row_html) {
                replace_rows($('.subsetid_'+subset_id), $(new_row_html));
                $.fancybox.close();
            }
        });
    });

    function destroy_right_click_parallel_subset_row_menu()
    {
        $('.parallel-subset-row').destroyContextMenu();
    }

    function verify_add_edit_parallel(new_parallel)
    {
        var has_errors = false;
        if(!new_parallel.num_parallels || !isNumber(new_parallel.num_parallels) || new_parallel.num_parallels < 1)
        {
            alert('Please enter a number.');
            has_errors = true;
        }
        return has_errors;
    }

    function get_add_edit_parallel_form_wrap(subset_id, editable_parallel_subset)
    {
        var editable_parallel_subset = (typeof editable_parallel_subset !== 'undefined') ? editable_parallel_subset : null;
        var type_sel = parallel_types_select_default.clone().attr('id', 'newparallel_type_id');
        var priority_select = $('<select id="newparallel_priority"/>');
        priority_select.append('<option value="0">White</option>');
        priority_select.append('<option value="1">Green</option>');
        priority_select.append('<option value="2">Yellow</option>');
        priority_select.append('<option value="3">Red</option>');
        var num_parallels = 1;
        var cc_number = '';
        var card_number_prefix = '';
        var button_submit_text = 'Add';
        var button_submit_id = 'process_new_parallel';
        var type_label = 'Type: ';
        if(editable_parallel_subset !== null)
        {
            var subset_id = editable_parallel_subset.subset_id;
            button_submit_text = 'Update';
            button_submit_id = 'process_updated_parallel';
            num_parallels = editable_parallel_subset.num_parallels;
            cc_number = editable_parallel_subset.cc_number;
            card_number_prefix = editable_parallel_subset.card_number_prefix;
            var to_select_opt = type_sel.find('option[value="'+editable_parallel_subset.parallel_type_id+'"]');
            if(to_select_opt.length)
                to_select_opt.replaceWith($('<option selected="selected" value="'+to_select_opt.val()+'">'+to_select_opt.text()+'</option>'));

            to_select_opt = priority_select.find('option[value="'+editable_parallel_subset.priority+'"]');

            if(to_select_opt.length)
                to_select_opt.replaceWith($('<option selected="selected" value="'+to_select_opt.val()+'">'+to_select_opt.text()+'</option>'));

            type_sel.css({display: 'none'});
            type_label = '';
        }
        else
        {
            $.ajax({
                type: "GET",
                url: 'ParallelsOutlineHelper.php',
                data: { get_subset_card_number_prefix: subset_id },
                success: function(prefix_) {
                    card_number_prefix = prefix_;
                },
                async: false,
                dataType: 'text'
            });
        }
        var form_wrap = $('<div class="fancybox-inner-wrapper"/>');
        form_wrap.append('<input type="hidden" id="newparallel_subset_id" value="'+subset_id+'"/>');
        form_wrap.append(type_label).append(type_sel);
        if(editable_parallel_subset === null) form_wrap.append('<br/>');
        form_wrap.append('Cards Required: <input type="text" id="newparallel_num_parallels" value="'+num_parallels+'"/></br>');
        form_wrap.append('CC Number: <input type="text" id="newparallel_cc_number" value="'+cc_number+'"/></br>');
        form_wrap.append('Card Num Prefix: <input type="text" id="newparallel_card_number_prefix" value="'+card_number_prefix+'"/></br>');
        form_wrap.append('Priority: ').append(priority_select).append('<br/>');
        form_wrap.append('<button class="submit-fancybox-button" id="'+button_submit_id+'">'+button_submit_text+'</button>');
        return form_wrap;
    }

    function get_parallel_object_from_form()
    {
        var new_parallel = {
            created_by_user_id: user.id,
            subset_id: $('#newparallel_subset_id').val(),
            parallel_type_id: $('#newparallel_type_id').val(),
            priority: $('#newparallel_priority').val(),
            num_parallels: parseInt($('#newparallel_num_parallels').val()),
            cc_number: $.trim($('#newparallel_cc_number').val()),
            card_number_prefix: $.trim($('#newparallel_card_number_prefix').val())
        };
        return new_parallel;
    }

    function show_add_parallel_light_box(subset_id)
    {
        var temp_div = $('<div/>');
        var form_wrap = get_add_edit_parallel_form_wrap(subset_id, null);
        temp_div.append(form_wrap);
        $.fancybox (
            temp_div.html(),
            {
                'width': 320,
                'height' : 270,
                'autoDimensions' : false,
                'onComplete': function() {
                    $('#process_new_parallel').click(function()
                    {
                        var that_submit_button = $(this);
                        that_submit_button.attr('disabled', 'disabled');
                        var subset_id = $('#newparallel_subset_id').val();
                        var new_parallel = get_parallel_object_from_form();
                        var verify_has_errors = verify_add_edit_parallel(new_parallel);
                        if(verify_has_errors === true)
                        {
                            that_submit_button.attr('disabled', false);
                            return;
                        }
                        new_parallel = encodeURIComponent(JSON.stringify(new_parallel));
                        $.ajax({
                            type: "GET",
                            url: "ParallelsOutlineHelper.php",
                            data: "add_parallel="+new_parallel,
                            dataType: "html",
                            success: function(new_row_html) {
                                if($.trim(new_row_html) === 'parallel_exists_for_subset')
                                {
                                    alert('This parallel already exists for this subset.');
                                    that_submit_button.attr('disabled', false);
                                    return;
                                }
                                replace_rows($('.subsetid_'+subset_id), $(new_row_html));
                                reset_card_level();
                                $.fancybox.close();
                            }
                        });
                    });
                }
            }
        );
    }

    function isNumber(n) {
        return !isNaN(parseFloat(n)) && isFinite(n);
    }

    function replace_rows(previous_rows, new_rows)
    {
        destroy_right_click_menus();
        previous_rows.first().before(new_rows);
        previous_rows.remove();
        setup_right_click_menus();
        setup_completed_click_flag();
    }

    function setup_completed_click_flag()
    {
        $('.completed-display-img').click(function()
        {
            var that_img = $(this);
            var that_parallel_subset_row = that_img.closest('tr');
            var id_split = that_parallel_subset_row.attr('id').split('_');
            var parallel_subset_id = id_split.pop();
            var subset_id = id_split.pop();

            var c = confirm("Are you sure you want to manaully toggle the status?");
            if(c == true)
            {
                $.ajax({
                    type: "GET",
                    url: "ParallelsOutlineHelper.php",
                    data: "flip_complete_status="+parallel_subset_id+"&user_id="+user.id,
                    dataType: "html",
                    success: function(new_row_html) {
                        replace_rows($('.subsetid_'+subset_id), $(new_row_html));
                    }
                });
            }
        });
    }

    function setup_right_click_menus()
    {
        setup_right_click_subset_row_menu();
        setup_right_click_parallel_subset_row_menu();
        $('.parallel-subset-note-wrap').contextMenu({
            menu: 'rightClickNote'
        },
        function(action, el, pos)
        {
            if(action == 'hideNote')
            {
                var that_note_wrap = $(el);
                var note_id = that_note_wrap.attr('id').split('_').pop();
                $.ajax({
                    type: "GET",
                    url: "ParallelsOutlineHelper.php",
                    data: "hide_note="+note_id+"&user_id="+user.id,
                    dataType: "html",
                    success: function(new_rows) {
                        that_note_wrap.remove();
                    }
                });
            }
        });
    }

    $('#show_by_project').change(function()
    {
        var project_id = $(this).val();
        if(!project_id)
        {
            alert('Please select a project.');
            return;
        }
        $('#loader_wrap').show();
        main_table.hide();
        $.ajax({
            type: "GET",
            url: "ParallelsOutlineHelper.php",
            data: "filter_submit=1&project_id="+project_id,
            dataType: "html",
            success: function(new_rows) {
                destroy_right_click_menus();
                main_table_body.empty();
                main_table_body.append(new_rows);
                setup_right_click_menus();
                setup_completed_click_flag();
                main_table.show();
                var project_reporting_wrap = $('#project_reporting');
                project_reporting_wrap.find('#card_num_list_report_link').remove();
                project_reporting_wrap.find('#card_cut_map_link').remove();
                project_reporting_wrap.append('<a id="card_num_list_report_link" target="_blank" href="ParallelsReportCreator.php?report_name=ParallelsReportCardNumberList&project_id='+project_id+'"><img title="Card Number List Report" src="../images/card-report.png"/></a>');
                project_reporting_wrap.append('<a id="card_cut_map_link" target="_blank" href="../ObjectManagementTools/cardCutColumnMapper.php?project_id='+project_id+'"><img title="Card Cut Mapper" src="../images/cuttext.png"/></a>');
                project_reporting_wrap.show();
                $('#loader_wrap').hide();
            }
        });
    });

    $('form').live('submit', function() { return false; });

    function getUnapprovedParallelCardNumbers(parallel_card_id, cb) {
        $.getJSON(
            'ParallelsOutlineCardLevelHelper.php',
            { get_unapproved_parallel_card_numbers: parallel_card_id },
            cb
        );
    }

    function quickApproveParallelCardNumber(parallel_card_id, parallel_card_number, cb, qaAsync) {
        var async = (typeof qaAsync === 'undefined') ? true : qaAsync;
        $.ajax({
            type: "POST",
            url: 'ParallelsOutlineCardLevelHelper.php',
            data: { quickApproveParallelCardNumber: 1, parallel_card_id: parallel_card_id, parallel_card_number: parallel_card_number, user_id: user.id },
            success: cb,
            dataType: 'json',
            async: async
        });
    }
</script>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
<script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
<script type="text/javascript" src="../script/moment2.min.js"></script>
<?php include('../includes/footer.php'); ?>