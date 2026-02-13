<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Vendors.php');
require_once('../includes/class.ToppsDailyScheduleColumns.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.JobBagSticker.php');

$editable = $User->has_perm('Topps Daily Schedule', 'update');

$usersClass = new Users();
$projectsClass = new Projects();
$vendorsClass = new Vendors();
$milestonesClass = new Milestones();

$rex_coordinators = $usersClass->getUsersByRoleName('Rex Coordinator');
$dailyScheduleColumnsClass = new ToppsDailyScheduleColumns();
$mainTableColumns = $dailyScheduleColumnsClass->fetchCols();
$mainTableColIndex = array();

$projects = $projectsClass->fetchActiveAndNotShipped('code ASC');
$vendors = $vendorsClass->fetchAll(null, 'company ASC');
$milestones = $milestonesClass->fetchAll(null, 'sequence_no ASC');
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Topps Daily Schedule</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.4.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <script type="text/javascript"
                src="../ProofReviewCenter/js/jquery.tablesorter.combined.min.2.31.13.js"></script>
        <script type="text/javascript"
                src="../ProofReviewCenter/js/jquery.tablesorter.2.31.3.parser-date-two-digit-year.min.js"></script>
        <script type="text/javascript"
                src="../ProofReviewCenter/js/jquery.tablesorter.2.31.3.parser-date.min.js"></script>
        <script src="../script/jquery.contextMenu/jquery.contextMenu.js" type="text/javascript"></script>
        <link href="../script/jquery.contextMenu/jquery.contextMenu.css?v=5" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/topps_daily_schedule.css?v12=12"/>

        <style type="text/css">
            #main_table_body tr td.front_td:has(div.upw div.uspc > span.upct[style="color: #0000EE;"] > b) .tds_job_jacket_department_name {
                display: none;
            }

            #main_table_body tr td.back_td:has(div.upw div.uspc > span.upct[style="color: #0000EE;"] > b) .tds_job_jacket_department_name {
                display: none;
            }

            #main_table_body tr td.front_td:has(div.upw div.uspc > span.upct[style="color: #f33;"] > b) .tds_job_jacket_on_hold {
                display: none;
            }

            #main_table_body tr td.back_td:has(div.upw div.uspc > span.upct[style="color: #f33;"] > b) .tds_job_jacket_on_hold {
                display: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="loading_wrap"></div>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="top_filters">
                <select class="filter_item right10" id="show_by_user_projects">
                    <option value=''>Coordinator</option>
                    <?php
                    foreach ($rex_coordinators as $rex_coordinator) {
                        echo "
                            <option value='{$rex_coordinator->id}'>
                                {$rex_coordinator->getFirstInitialLastName()}
                            </option>";
                    }
                    ?>
                </select>
                <select class="filter_item right10" id="show_by_project">
                    <option value=''>Project</option>
                    <?php
                    foreach ($projects as $project) {
                        echo "
                            <option value='{$project->id}'>
                                {$project->code}
                            </option>";
                    }
                    ?>
                </select>
                <span class="right10" title="">
                    <b>Show by priorities</b>
                    <input type="checkbox" class="filter_item right10 left5" id="show_by_priorities"/>
                </span>
                <!--<select class="filter_item right10 row_filter" id="rowfilter_front">
                    <option value=''>Front Status</option>
                    <?php
                foreach ($milestones as $milestone) {
                    echo "
                            <option value='{$milestone->name}'>
                                {$milestone->name}
                            </option>";
                }
                ?>
                </select>
                <select class="filter_item right10 row_filter" id="rowfilter_back">
                    <option value=''>Back Status</option>
                    <?php
                foreach ($milestones as $milestone) {
                    echo "
                            <option value='{$milestone->name}'>
                                {$milestone->name}
                            </option>";
                }
                ?>
                </select>-->
                <span class="right10">
                    <b class="right10">Due at Printer:</b>
                    <span class="date_range_wrap">
                        <input type="text" class="filter_item row_filter override_method date_range date_input_parse"
                               id="rowfilter_due_at_printer"/>
                        <b>-</b>
                        <input type="text" class="filter_item right10 date_range date_input_parse range_value2"/>
                    </span>
                </span>
                <span class="right10">
                    <b class="right10">Date Due:</b>
                    <span class="date_range_wrap">
                        <input type="text"
                               class="filter_item user_filter_type row_filter override_method date_range date_input_parse"
                               id="rowfilter_date_due"/>
                        <b>-</b>
                        <input type="text" class="filter_item right10 date_range date_input_parse range_value2"/>
                    </span>
                </span>

                <select class="right10" id="team_mode"></select>

                <div id="extra-filters">
                    <select class="filter_item right10 row_filter" id="rowfilter_image_retoucher">
                        <option value=''>Retoucher</option>
                        <?php
                        foreach ($vendors as $vendor) {
                            echo "
                            <option value='{$vendor->company}'>
                                {$vendor->company}
                            </option>";
                        }
                        ?>
                    </select>
                    <span class="right10" title="Include rows that have been manually hidden?">
                        <b>Manually Hidden?</b>
                        <input type="checkbox" class="filter_item right10 left5" id="include_manually_hidden"/>
                    </span>
                    <span class="right10" title="Include rows where all cps have been shown on an imposition">
                        <b>All CPS Imposed?</b>
                        <input type="checkbox" class="filter_item right10 left5" id="front_back_impo_complete"/>
                    </span>
                </div>
                <a href="javascript:void(0)" id="show-extra-filters">More</a>
                <a href="javascript:void(0)" id="hide-extra-filters">Less</a>
                <?php if ($User->is_rex_user()) { ?>
                    <a href='#' target='_blank' style="display: none; text-decoration: none;" id="job_bag_sticker_link">
                        <img style="width: 16px; height: 16px;" title='Print Job Bag' src="../images/job_bag.png"/>
                    </a>
                    <a href='#' target='_blank' style="display: none; text-decoration: none;" id="file_folder_link">
                        <img style="width: 16px; height: 16px;" title='File Folder Labels' src="../images/folder.png"/>
                    </a>
                <?php } ?>
                <button class="filter_item right10" id="filter_submit">Submit</button>
            </div>
            <div id="effect_names_in_project"></div>
            <div id="project_info_table"></div>
            <div class="clearfix"></div>
            <div id="project_managers_wrap"></div>
            <div id="project_notes_wrap">
                <div>
                    <h5>Project Notes</h5>
                    <?php if ($editable) { ?>
                        <span class="spoof_link show_pnr_create">Add new</span>
                    <?php } ?>
                    <select id="pnr_hidden_filter">
                        <option selected="selected" value="unhidden_only">Unhidden</option>
                        <option value="hidden_only">Hidden</option>
                        <option value="both">Both</option>
                    </select>
                </div>
                <div id="pnr_create_wrap">
                    <form id="project_note_form">
                        <div><label>Note</label><input type="text" name="note"/></div>
                        <div>
                            <label>Text Color</label>

                            <div class="pnf_color_list">
                                <span><input checked="checked" type="radio" name="custom_text_color" value=""/> Default</span>
                                <span><input type="radio" name="custom_text_color" value="4A7023"/> Dark Green</span>
                                <span><input type="radio" name="custom_text_color" value="7CFC00"/> Light Green</span>
                                <span><input type="radio" name="custom_text_color" value="6B4226"/> Brown</span>
                                <span><input type="radio" name="custom_text_color" value="00688B"/> Dark Blue</span>
                                <span><input type="radio" name="custom_text_color" value="BFEFFF"/> Light Blue</span>
                                <span><input type="radio" name="custom_text_color" value="9A32CD"/> Purple</span>
                                <span><input type="radio" name="custom_text_color" value="ff0000"/> Red</span>
                                <span><input type="radio" name="custom_text_color" value="f63f79"/> Hot Pink</span>
                                <span><input type="radio" name="custom_text_color" value="FF6103"/> Orange</span>
                            </div>
                        </div>
                        <div>
                            <label>BG Color</label>

                            <div class="pnf_color_list">
                        <span><input checked="checked" type="radio" name="custom_background_color"
                                     value=""/> Default</span>
                                <span><input type="radio" name="custom_background_color" value="f6f8be"/> Yellow</span>
                                <span><input type="radio" name="custom_background_color" value="eaf0f1"/> Gray</span>
                                <span><input type="radio" name="custom_background_color" value="ddf2e0"/> Green</span>
                                <span><input type="radio" name="custom_background_color"
                                             value="d0f1f8"/> Light Blue</span>
                                <span><input type="radio" name="custom_background_color" value="facade"/> Pink</span>
                            </div>
                        </div>

                        <input type="submit" value="Add"/>
                    </form>
                </div>
                <div>
                    <table id="project_notes_table">
                        <thead>
                        <tr>
                            <th>Note</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Hidden</th>
                        </tr>
                        </thead>
                        <tbody id="project_notes_rows"></tbody>
                    </table>
                </div>
            </div>
            <div class="clearfix"></div>
            <table id="main_table" class="tableWithFloatingHeader">
                <thead>
                <tr>
                    <?php
                    $red_table_headers = array('date_due', 'date_due_back');
                    $width_table_header_map = array('priority' => 30);

                    foreach ($mainTableColumns as $colIndex => $mainTableColumn) {
                        $th_classes = array();
                        $width = '';

                        if ($mainTableColumn->hide_from_tds_main_ui) {
                            $th_classes[] = 'hfv';
                        }

                        if ($mainTableColumn->is_date_format || $mainTableColumn->name === 'prepress_r1_due') {
                            $th_classes[] = 'sorter-mmddyy';
                        }

                        if (in_array($mainTableColumn->name, $red_table_headers)) {
                            $th_classes[] = 'red-caps-header';
                        }

                        if (isset($width_table_header_map[$mainTableColumn->name])) {
                            $width = "width='{$width_table_header_map[$mainTableColumn->name]}'";
                        }

                        $th_classes[] = $mainTableColumn->name . '_th';
                        echo "<th {$width} class='" . implode(' ', $th_classes) . "'>{$mainTableColumn->name_display}</th>";
                        $mainTableColIndex[$mainTableColumn->name] = $colIndex;
                    }
                    ?>
                </tr>
                </thead>
                <tbody id="main_table_body"></tbody>
            </table>
            <?php if ($editable) { ?>
                <div id="add_imposition_wrap">
                    <label class="right10"><b>New Imposition Name</b></label>
                    <input type="text" class="right10" id="newimposition_imposition_name"/>
                    <?php
                    $columnsForUserNotes = array('due_at_printer', 'component', 'printer');
                    foreach ($columnsForUserNotes as $columnForUserNote) {
                        $colForUNote = $dailyScheduleColumnsClass->fetchByName($columnForUserNote);
                        echo '<label class="right10"><b>' . $colForUNote->name_display . '</b></label>';
                        $uNotesClasses = array();
                        if ($colForUNote->is_date_format) {
                            $uNotesClasses[] = 'date_input_parse_submit';
                        }
                        echo '<input type="text" id="' . $colForUNote->name . '" class="new_note_text ' . implode(' ', $uNotesClasses) . '" />';
                    }
                    ?>

                    <a href="javascript:void(0);" id="newimposition_submit">Add</a>
                </div>
                <div id="clear_project_wrap" style="display: none; margin-top: 15px;">
                    <label class="right10"><b>Hide All Project Rows</b></label>
                    <a href="javascript:void(0);" id="clear_project">Hide All</a>
                </div>
            <?php } ?>
        </div>
    </div>
    <div class="new_note_display_template display_template inner_display_template">
        <div style="margin-bottom: 15px;">
            <label>Note</label>
            <input type="hidden" class="cell_id_input"/>
            <input type="hidden" class="cell_part_related_id_input"/>
            <input type="hidden" class="row_id_input"/>
            <textarea class="new_note_text" style="margin-top: 0;"></textarea>
        </div>

        <label>Text Color</label>
        <input type='radio' checked="checked" name="add_new_note_color_picker" value="000000"/>

        <div title="Black" class="color-selector-list-item" style="background-color: #000000;"></div>
        <input type='radio' name="add_new_note_color_picker" value="6B4226"/>

        <div title="Brown" class="color-selector-list-item" style="background-color: #6B4226;"></div>
        <input type='radio' name="add_new_note_color_picker" value="00688B"/>

        <div title="Dark Blue" class="color-selector-list-item" style="background-color: #00688B;"></div>
        <input type='radio' name="add_new_note_color_picker" value="BFEFFF"/>

        <div title="Light Blue" class="color-selector-list-item" style="background-color: #BFEFFF;"></div>
        <input type='radio' name="add_new_note_color_picker" value="9A32CD"/>

        <div title="Purple" class="color-selector-list-item" style="background-color: #9A32CD;"></div>
        <br/>
        <input type='radio' name="add_new_note_color_picker" value="4A7023"/>

        <div title="Dark Green" class="color-selector-list-item" style="background-color: #4A7023;"></div>
        <input type='radio' name="add_new_note_color_picker" value="7CFC00"/>

        <div title="Light Green" class="color-selector-list-item" style="background-color: #7CFC00;"></div>
        <input type='radio' name="add_new_note_color_picker" value="ff0000"/>

        <div title="Red" class="color-selector-list-item" style="background-color: #ff0000;"></div>
        <input type='radio' name="add_new_note_color_picker" value="f63f79"/>

        <div title="Hot Pink" class="color-selector-list-item" style="background-color: #f63f79;"></div>
        <input type='radio' name="add_new_note_color_picker" value="FF6103"/>

        <div title="Orange" class="color-selector-list-item" style="background-color: #FF6103;"></div>

        <label style="margin-top: 15px;">Background Color</label>
        <input type='radio' checked="checked" name="add_new_note_color_picker_bg" value=""/> System
        <input type='radio' name="add_new_note_color_picker_bg" value="f6f8be"/>

        <div title="Yellow" class="color-selector-list-item" style="background-color: #f6f8be;"></div>
        <input type='radio' name="add_new_note_color_picker_bg" value="eaf0f1"/>

        <div title="Gray" class="color-selector-list-item" style="background-color: #eaf0f1;"></div>
        <input type='radio' name="add_new_note_color_picker_bg" value="ddf2e0"/>

        <div title="Green" class="color-selector-list-item" style="background-color: #ddf2e0;"></div>
        <input type='radio' name="add_new_note_color_picker_bg" value="d0f1f8"/>

        <div title="Lt Blue" class="color-selector-list-item" style="background-color: #d0f1f8;"></div>
        <br/>
        <input type='radio' name="add_new_note_color_picker_bg" value="facade"/>

        <div title="Lt Pink" class="color-selector-list-item" style="background-color: #facade;"></div>
        <input type='radio' name="add_new_note_color_picker_bg" value="ffffff"/>

        <div title="White" class="color-selector-list-item" style="background-color: #ffffff;"></div>

        <div style="margin-top: 15px;">
            <input type="checkbox" name="add_new_note_persist_through_system_updates"/>
            <label style="display: inline;">Never Automatically Hide</label>
        </div>

        <div style="margin-top: 15px;">
            <button class="add_new_note submit_it">Add Note</button>
        </div>
    </div>
    <div class="edit_note_display_template display_template inner_display_template">
        <label>Note</label>
        <input type="hidden" class="edit_note_id"/>
        <input type="hidden" class="edit_note_row_id"/>
        <textarea class="edit_note_text" style="margin-bottom: 10px;"></textarea>

        <label>Text Color</label>
        <input type='radio' checked="checked" name="edit_note_color_picker" value="000000"/>

        <div title="Black" class="color-selector-list-item" style="background-color: #000000;"></div>
        <input type='radio' name="edit_note_color_picker" value="6B4226"/>

        <div title="Brown" class="color-selector-list-item" style="background-color: #6B4226;"></div>
        <input type='radio' name="edit_note_color_picker" value="00688B"/>

        <div title="Dark Blue" class="color-selector-list-item" style="background-color: #00688B;"></div>
        <input type='radio' name="edit_note_color_picker" value="BFEFFF"/>

        <div title="Light Blue" class="color-selector-list-item" style="background-color: #BFEFFF;"></div>
        <input type='radio' name="edit_note_color_picker" value="9A32CD"/>

        <div title="Purple" class="color-selector-list-item" style="background-color: #9A32CD;"></div>
        <br/>
        <input type='radio' name="edit_note_color_picker" value="4A7023"/>

        <div title="Dark Green" class="color-selector-list-item" style="background-color: #4A7023;"></div>
        <input type='radio' name="edit_note_color_picker" value="7CFC00"/>

        <div title="Light Green" class="color-selector-list-item" style="background-color: #7CFC00;"></div>
        <input type='radio' name="edit_note_color_picker" value="FF0000"/>

        <div title="Red" class="color-selector-list-item" style="background-color: #ff0000;"></div>
        <input type='radio' name="edit_note_color_picker" value="F63F79"/>

        <div title="Hot Pink" class="color-selector-list-item" style="background-color: #f63f79;"></div>
        <input type='radio' name="edit_note_color_picker" value="FF6103"/>

        <div title="Orange" class="color-selector-list-item" style="background-color: #FF6103;"></div>

        <button class="edit_note submit_it">Edit Note</button>
    </div>
    <ul id="rightClickTdMenu" class="contextMenu">
        <?php if ($editable) { ?>
            <li class="add"><a href="#addNote">Add New Note</a></li>
        <?php } ?>
    </ul>
    <ul id="rightClickProjectCodeTdMenu" class="contextMenu">
        <?php if ($editable) { ?>
            <li class="add"><a href="#addNote">Add New Note</a></li>
            <li class="updateBackground"><a href="#updateProjectCodeBackground">Background</a></li>
        <?php } ?>
    </ul>
    <ul id="rightClickFrontBackTdMenu" class="contextMenu">
        <?php if ($editable) { ?>
            <li class="add"><a href="#addNote">Add New Note</a></li>
            <li class="updateBackground"><a href="#updateBackground">Background</a></li>
            <li class="updateBackground"><a href="#removeBackground">Remove BG</a></li>
        <?php } ?>
    </ul>
    <ul id="rightClickSubsetNameTdMenu" class="contextMenu">
        <li class="linkDashboard"><a href="#linkDashboard">Dashboard</a></li>
        <li class="linkOSLE"><a href="#linkOSLE">OSLE</a></li>
        <li class="linkImageReport"><a href="#linkImageReport">Image Report</a></li>
        <li class="linkAnnotationCenter"><a href="#linkAnnotationCenter">Anno Center</a></li>
        <li class="linkSchedule"><a href="#linkSchedule">Schedule</a></li>
        <?php if ($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?>
            <li class="linkDataRepository"><a href="#linkDataRepository">Data Repo</a></li>
        <?php } ?>
        <?php if ($editable) { ?>
            <li class="linkToImpo"><a href="#linkToImpo">Link to Impo</a></li>
            <li class="getGroupHistory"><a href="#getGroupHistory">Group History</a></li>
        <?php } ?>
        <!--<li class="updateBackground"><a href="#manuallyGreenRow">Green Row</a></li>-->
        <li class="linkJJ"><a href="#linkJJ">Job Jacket</a></li>
        <?php if ($editable) { ?>
            <li class="delete"><a href="#hideRow">Hide Row</a></li>
            <li class="forceShowAfterImpo"><a href="#forceShowAfterImpo">Ignore Impo</a></li>
        <?php } ?>
        <li class="getDesignMaster"><a href="#getDesignMaster">Design Master</a></li>
        <li class="linkPU"><a href="#linkPU">Pickup</a></li>
    </ul>
    <ul id="rightClickUserNote" class="contextMenu">
        <?php if ($editable) { ?>
            <li class="copy-blue"><a href="#copyNote">Copy</a></li>
            <li class="add"><a href="#addNote">Add New Note</a></li>
            <li class="delete"><a href="#deleteNote">Hide Note</a></li>
            <li class="edit"><a href="#editNote">Edit</a></li>
        <?php } ?>
    </ul>
    <ul id="rightClickSystemNote" class="contextMenu">
        <?php if ($editable) { ?>
            <li class="delete"><a href="#deleteNote">Hide Note</a></li>
        <?php } ?>
    </ul>
    <script type="text/javascript">
        var main_table_body = $('#main_table_body'),
            show_by_user_projects = $('#show_by_user_projects'),
            show_by_priorities = $('#show_by_priorities'),
            show_by_project = $('#show_by_project'),
            team_mode = $('#team_mode'),
            page_name_title = "ToppsDailySchedule",
            user = <?php echo json_encode($User->toArray()); ?>,
            main_table_column_index = <?php echo json_encode($mainTableColIndex); ?>,
            project_code_td_background_choices = <?php echo json_encode(JobBagSticker::$job_bag_sticker_background_choice_map); ?>,
            editable = <?php if ($editable) echo 'true'; else echo 'false'; ?>;
    </script>
    <script type="text/javascript" src="../script/tds_default.js?v16=16"></script>
    <script type="text/javascript" src="../script/floating_table_header.js"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript" src="js/project_notes.js?v=4"></script>
    <script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
    <script type="text/javascript">
        hide_tcf_headers_listeners.push(function () {
            $('.priority_th, .priority_td, .job_number_th, .job_number_td').hide();
            $('.inedf').each(function () {
                var that = $(this);
                if (that.attr('type').toLowerCase() === 'text') {
                    that.replaceWith('<span>' + that.val() + '</span>');
                } else if (that.attr('tagName').toLowerCase() === 'select') {
                    that.replaceWith('<span>' + that.find('option:selected').text() + '</span>');
                }
            });
            $('#add_imposition_wrap').hide();
            $('#clear_project_wrap').hide();
        });

        team_mode.hide()
    </script>
<?php include('../includes/footer.php'); ?>