<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../ProofReviewCenter/class.CardPanelSideAnnotationCategory.php');
require_once('../ProofReviewCenter/class.CardPanelSideAnnotationTemplate.php');
require_once('../Messaging/class.userPreferences.php');
require_once('../includes/class.JobJackets.php');
require_once('AnnotationCategoryLevelOrganizer.php');

$projectsTable = new Projects();
$projects = $projectsTable->fetchActiveAndNotShipped('code ASC');
$userPrefs = new MessagingUserPreferences($User->id);
$jobJacketsT = new JobJackets();

if (stripos($User->company, 'Rex') === false)
    $user_type = 'topps';
else
    $user_type = 'rex';

$preload = false;
$project_id = 0;
$panel_code = 'A';
$component_id = 0;
$panel_side = 'F';
$group_type = '';
$group_type_unique = 0;
$imposition_id = 0;
$scatter_id = 0;
$display_by = 'subset_board';
$jj = '';

if (isset($_GET['preload'])) {
    if (isset($_GET['display_by']) && $_GET['display_by'] == 'imposition') {
        $imposition_id = $_GET['imposition_id'];
        $display_by = $_GET['display_by'];
    }
    else if (isset($_GET['display_by']) && $_GET['display_by'] == 'scatter') {
        $scatter_id = $_GET['scatter_id'];
        $display_by = $_GET['display_by'];
    }
    else {
        $panel_code = (isset($_GET['panel_code'])) ? $_GET['panel_code'] : '';
        $component_id = (isset($_GET['component_id'])) ? $_GET['component_id'] : '';

        $group_type = (isset($_GET['group_type'])) ? $_GET['group_type'] : '';
        $group_type_unique = (isset($_GET['group_type_unique'])) ? $_GET['group_type_unique'] : '';
    }

    $panel_side = (isset($_GET['panel_side'])) ? $_GET['panel_side'] : '';
    $project_id = $_GET['project_id'];
    $preload = true;

}

$anno_cats = CardPanelSideAnnotationCategory::fetch_all(true);
$anno_cats = CardPanelSideAnnotationCategory::put_normal_first($anno_cats);
$anno_temps = CardPanelSideAnnotationTemplate::fetch_all();

    if(isset($_GET['jj']) && $_GET['jj'] != ''){
        $jj = $_GET['jj'];
        $jobJacket = $jobJacketsT->fetchById($jj);
    }elseif(isset($_GET['project_id']) && isset($_GET['group_type_unique']) && $_GET['project_id'] != '' && $_GET['group_type_unique'] != ''){
        $panel_side = (isset($_GET['panel_side'])) ? $_GET['panel_side'] : 'F';
        $jobJacket = $jobJacketsT->fetchByProjectBoardSide($_GET['project_id'], $_GET['group_type_unique'], $panel_side);
        $jj =  $jobJacket["id"];
    }

    $annoLevelOrganizer = new AnnotationCategoryLevelOrganizer();

    $timeSCache = time();
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Annotation Center</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css?v=<?php echo $timeSCache; ?>"/>
        <script src="js/media/js/jquery.dataTables.js"></script>
        <script src="js/card_panel_side.js?v=<?php echo $timeSCache; ?>"></script>
        <script src="js/card_panel_side_comment.js?v=<?php echo $timeSCache; ?>"></script>
        <script src="js/card_panel_side_annotation.js?v=<?php echo $timeSCache; ?>"></script>
        <script src="js/card_panel_side_annotation_comment.js?v=<?php echo $timeSCache; ?>"></script>
        <script src="js/card_panel_side_annotation_stet.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easingdrag.js"></script>
        <link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
        <link rel="stylesheet" href="../css/annotation_center.css?v=<?php echo $timeSCache; ?>" type="text/css" media="all"/>
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.5.0/css/font-awesome.min.css" />
        <?php if ($userPrefs->stretch_project_details_to_window_size) {
            echo '<link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
                <style type="text/css">
                    #main_content, #content {  width: 99% !important; }
                    #top_nav_main { width: 99.85% !important; }
                    #left_filters { width: 13% !important; }
                    #card_panel_sides { width: 86% !important; }
                </style>';
        } ?>

    <style type="text/css">
        .txt_red{color: red;}
        .txt_green{color: green;}
        .txt_orange{color: orange;}
        .pu_wrapper .txt_red, .pu_wrapper_r .txt_red, .pu_wrapper_r .annotation_chk{display: none;}
        .d-none{ display: none;}
        .row {
            display: -ms-flexbox;
            display: flex;
            -ms-flex-wrap: wrap;
            flex-wrap: wrap;
        }
        .col-xs-2{width: 18.3%;}
        #select_correct, #select_incorrect, #select_partial_proof{height: 17px;}
        .pu_wrapper_multiple ol{list-style-type: none;}
    </style>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
    <div id="top_filters">
        <h5>Annotation Center</h5>

        <select id="display_by_selector">
            <option value="subset_board">Subset / Board</option>
            <option value="imposition">Imposition</option>
            <!--<option value="scatter">Scatter</option>-->
        </select>

        <select id="projects">
            <option value="0">Project</option>
            <?php
            foreach ($projects as $project) {
                echo "<option value='{$project['id']}'>{$project['code']}</option>";
            }
            ?>
        </select>

            <span id="subset_board_specific_filters">
                <select id="components">
                    <option value="0">Component</option>
                </select>

                <select id="subsets_boards">
                    <option value="0">Subset & Board</option>
                </select>

                <select id="panels">
                </select>
            </span>

            <span id="imposition_specific_filters">
                <select id="impositions">
                    <option value="0">Imposition</option>
                </select>
            </span>

            <span id="scatter_specific_filters">
                <select id="scatters">
                    <option value="0">Scatter</option>
                </select>
            </span>

        <select id="sides">
            <option value="F">FR</option>
            <option value="B">BK</option>
        </select>

        <a id="submit_top_filters" class="button2" href="javascript:;" title="">Submit</a>
        <img src="../images/spinner.gif" id="top_filters_loading"/>

        <div id="schedule_dates_wrap">
            <div><span>R1</span><span class="schedule_result" id="schedule_dates_r1_result"></span></div>
            <div><span>R2</span><span class="schedule_result" id="schedule_dates_r2_result"></span></div>
            <div><span>Print</span><span class="schedule_result" id="schedule_dates_printer_result"></span></div>
        </div>

        <div id="right-menu-buttons">
            <img id="csv_visible" class="process_print" title="CSV with visible annotations"
                 src="../images/blue-down-arrow.png"/>
            <img id="print_visible" class="process_print" title="Print visible annotations"
                 src="../images/print_big.png"/>
            <img id="subset_details_link" title="Subset Details" src="../images/icons/board.png"/>
            <img id="refresh_licensors" title="Refresh licensors in group"
                 src="../ObjectManagementTools/ui/refresh.png"/>
            <img id='show_EDR' class='' title='Show EDR' style="margin-bottom: -5px;"
                 width="24" height="20" src="../images/edr.png"  onclick=""/>
            <img id='link_OSLE' class='' title='View OSLE'
                 src="../images/SL_tall.png"  onclick=""/>
        </div>

        <div id="project_flags_wrap"></div>

        <input type="hidden" name="jj" id="jj" value="<?php echo $jj ?>"/>
    </div>

    <div id="left_filters">
            <span>
                <select id="annotation_display_filter">
                    <option value="open">Open Annos</option>
                    <option value="closed">Closed Annos</option>
                    <option value="all">All Annos</option>
                </select>

                <div id="proof_template_wrapper">
                    <select id='new_anno_cat_filter'></select>
                    <select id='new_anno_temp_filter'></select>
                </div>
            </span>

        <span><input type="checkbox" id="show_inactive"/> Show Inactive</span>
        <span><input type="checkbox" checked="checked" id="show_never_composed"/> Show Never Proofed</span>
        <span><input type="checkbox" checked="checked" id="show_out_for_proof"/> Show Out For Proof</span>
        <span><input type="checkbox" checked="checked" id="show_annotated_only"/> With Open Annos Only</span>
        <span><input type="checkbox" id="show_visible_annotated_only"/> With Visible Annos Only</span>
        <span><input type="checkbox" checked="checked" id="show_comments"/> Show Comments</span>
        <span><input type="checkbox" checked="checked" id="show_system_comments"/> Show System Comments</span>
        <span><input type="checkbox"  id="show_annotated_only_never_proof"/> Retouching only</span>
        <span><input type="checkbox" checked="checked" id="show_do_not_proof_filter"/> Show DN Proof</span>
        <!-- checked="checked" -->

            <span class="selection_filters_cps">
                <span class="sidebar_label">CPS Selectors</span>
                <a id="select_all_cps" class="button2" href="javascript:;" title="">All <span
                        id="total_cps_disp"></span></a>
                <a id="select_none_cps" class="button2" href="javascript:;" title="">None</a>
                <a id="select_undecided_cps" class="button2" href="javascript:;" title="">Undecided <span
                        id="undecided_disp"></span></a>
                <a id="select_approved_cps" class="button2" href="javascript:;" title="">Approved <span
                        id="approved_disp"></span></a>
                <a id="select_rejected_cps" class="button2" href="javascript:;" title="">Rejected <span
                        id="rejected_disp"></span></a>
                <a id="select_never_proofed_cps" class="button2" href="javascript:;" title="">Never Proofed <span
                        id="never_proofed_disp"></span></a>
                <a id="select_inactive_cps" class="button2" href="javascript:;" title="">Inactive <span
                        id="inactive_disp"></span></a>

                <div class="row">
                    <div class="col-xs-2">
                        <a id="select_incorrect" class="button2" href="javascript:;" title="" style="color:red !important"><i class="fa fa-square" style="margin-top: 3px;" aria-hidden="true"></i><span
                        id="incorrect_disp"></span></a>
                    </div>
                    <div class="col-xs-2" style="margin-left: 5px;">
                        <a id="select_correct" class="button2" href="javascript:;" title="" style="color:green !important"><i class="fa fa-check" style="margin-top: 3px;" aria-hidden="true"></i><span
                        id="correct_disp"></span></a>
                    </div>
                    <!-- DEV -->
                    <div class="col-xs-2" style="margin-left: 5px;">
                        <a id="select_partial_proof" class="button2" href="javascript:;" title="" ><img id="" class="partial_proof_subsets" title="Partial Proof Subset" style="margin-top: 1px;" width="16" height="14" src="../images/work.png"></i><span
                        id="partial_proof_disp"></span></a>
                    </div>
                </div>   

            </span>



                <!-- DEV -->
                <a id="select_pu_cps" class="button2" href="javascript:;" title="">Pickup Selected <span
                        id="pu_disp"></span></a>


        <span id="group_selection_filters_cps"></span>

            <span class="show_hide_select_filters">
                <span class="sidebar_label">CPS Display Filters</span>
                <a id="show_selected_filter" class="button2 display_select_filter" href="javascript:;" title="">Show
                    Selected</a>
                <a id="hide_selected_filter" class="button2 display_select_filter" href="javascript:;" title="">Hide
                    Selected</a>
                <a href='javascript:;' id="clear_select_filters">Reset Display Filters</a>
            </span>

            <span class="selection_filters_anno">
                <span class="sidebar_label">Anno Selectors</span>
                <a id="select_all_anno" class="button2" href="javascript:;" title="">All</a>
                <a id="select_none_anno" class="button2" href="javascript:;" title="">None</a>
                <a id="select_similar" class="button2" href="javascript:;" title="">Select Similar</a>
            </span>

        <span class="sidebar_label">Input Details</span>

        <?php if ($user_type == 'rex' || $User->hasRole('Prepress Supervisor')) { ?>
            <div id="add_annotations_wrapper">
                <span class="sidebar_label">Create Annotations</span>
                <textarea id="annotation_text"></textarea>
                <a id="add_annotations" class="button2" href="javascript:;" title="">Add Annotations</a>
                <span style="display: none;" id="undo_annotations">Undo Last Annotations</span>
            </div>
        <?php } ?>

        <div id="add_comments_wrapper">
            <span class="sidebar_label">Create Comments</span>
            <textarea id="comment_text"></textarea>
            <a id="add_comments" class="button2" href="javascript:;" title="">Add Comments</a>
            <span style="display: none;" id="undo_comments">Undo Last Comments</span>
        </div>

        <?php if ($user_type == 'rex' || $User->hasRole('Prepress Supervisor')) { ?>
            <div id="add_stets_wrapper">
                <span class="sidebar_label">Create Stet</span>
                <textarea id="stet_text"></textarea>
                <a id="add_stets" class="button2" href="javascript:;" title="">Add Stets</a>
                <span style="display: none;" id="undo_stets">Undo Last Stets</span>
            </div>
        <?php } ?>

        <div id="verify_annotations_wrapper">
            <span class="sidebar_label">Close &amp; Verify Annos</span>
            <textarea id="verify_anno_note"></textarea>
            <a id="verify_annotations" class="button2" href="javascript:;" title="">Close &amp; Verify</a>
        </div>

        <div id="show_input_wrapper">
            <?php if ($user_type === 'rex'
                    || $User->hasRole('Prepress Supervisor')
                    || $User->hasRole('Anno Center Annotations')) { ?>
                <a id="show_annotations_wrapper" class="button2 show_wrapper" href="javascript:;" title="">Add
                    Annotations</a>
            <?php } else { ?>
                <a class="button2 button2disabled" href="javascript:;" title="">Add Annotations</a>
            <?php } ?>

            <?php if ($user_type == 'rex' || $User->hasRole('Prepress Supervisor')) { ?>
                <a id="show_comments_wrapper" class="button2 show_wrapper" href="javascript:;" title="">Add
                    Comments</a>
                <a id="show_stets_wrapper" class="button2 show_wrapper" href="javascript:;" title="">Add Stets</a>
            <?php } else { ?>
                <a id="show_comments_wrapper" class="button2 show_wrapper" href="javascript:;" title="">Add
                    Comments</a>
                <a class="button2 button2disabled" href="javascript:;" title="">Add Stets</a>
            <?php } ?>

            <a id="show_verify_annos_wrapper" class="button2 show_wrapper" href="javascript:;" title="">Close &amp;
                Verify</a>
        </div>

        <?php if ($user_type == 'rex' || $User->hasRole('Prepress Supervisor')) { ?>
            <div id="edit_annotation_category_button_wrapper">
                <span class="sidebar_label">Set Annotation Category</span>
                <div id="anno_cat_level_wrap"></div>
                <a id="set_category" class="button2" href="javascript:;" title="">Set Category</a>
            </div>

            <div id="set_annotation_master_button_wrapper">
                <span class="sidebar_label">Flag Master Anno</span>
                <a id="set_is_master" class="button2" href="javascript:;" title="">Apply Master</a>
                <a id="set_is_not_master" class="button2" href="javascript:;" title="">Remove Master</a>
            </div>

            <div>
                <span class="sidebar_label">Do Not Print Anno</span>
                <a id="set_do_not_print" class="button2" href="javascript:;" title="">DN Print</a>
            </div>

            <div>
                <span class="sidebar_label">Do Not Proof CPS</span>
                <input type="text" id="do_not_proof_custom_message" placeholder="Optional message" />
                <a id="set_do_not_proof" class="button2" href="javascript:;" title="">DN Proof</a>
                <a id="unset_do_not_proof" class="button2" href="javascript:;" title="">Unset DNP</a>
            </div>

            <div>
                <span class="sidebar_label">Sources</span>
                <a id="show_sources" class="button2" href="javascript:;" title="">Show</a>
                <a id="hide_sources" class="button2" href="javascript:;" title="">Hide</a>
                <a id="open_pickup_source_report" class="button2" href="javascript:;" title="">Sources & Annos</a>
            </div>

            <div>
                <span class="sidebar_label">Cumulus</span>
                <a id="to_ccrs" class="button2" href="javascript:;" title="">Copy ID’s</a>
                <span id="to_ccrs_num"></span>
                <textarea id="to_ccrs_text" cols="10" rows="5"></textarea>
            </div>

            <div>
                <span class="sidebar_label">XMPieStorage</span>
                <div id="cap_routing_xmp_flag"></div>
                <a id="to_cstaged" class="button2" href="javascript:;" title="">Confirm Staged</a>
                <span id="to_confirm_staged"></span>
                <textarea id="to_confirm_staged_text" cols="10" rows="5"></textarea>

                <span id="to_staged"></span>
                <textarea id="to_staged_text" cols="10" rows="5"></textarea>
            </div>
        <?php } ?>

        <?php if ($User->hasRole('Prepress Supervisor')
            || $User->hasRole('Prepress Proof Creator')
            || $User->hasRole('System Administrator')) { ?>
            <div>
                <span class="sidebar_label">Create PS</span>
                <a id="create_proof_set" class="button2" href="javascript:;" title="">Create</a>
            </div>

            <?php if ($User->hasRole('Prepress Supervisor')
                || $User->hasRole('System Administrator')) { ?>
                <div>
                    <span class="sidebar_label">Override Folders</span>
                    <a id="override_version_folders" class="button2" href="javascript:;" title="">Override</a>
                </div>
            <?php } ?>
        <?php } ?>
    </div>

    <div id="annotation_queue_wrapper"></div>
    <div id="additionalRequestsListings"></div>
    <div id="card_panel_sides"></div>
    <div id="proof_sets_wrapper">
        <table id="proof_sets_table">
            <thead>
            <th>View</th>
            <th>File Name</th>
            <th># CPS</th>
            <th>Date</th>
            <th>User</th>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    </div>

    <a id="undo_annotations_confirm_launcher" href="#undo_annotations_confirm_wrapper"></a>

    <div style="display:none">
        <div id="undo_annotations_confirm_wrapper"></div>
    </div>

    <a id="undo_comments_confirm_launcher" href="#undo_comments_confirm_wrapper"></a>

    <div style="display:none">
        <div id="undo_comments_confirm_wrapper"></div>
    </div>

    <a id="undo_stets_confirm_launcher" href="#undo_stets_confirm_wrapper"></a>

    <div style="display:none">
        <div id="undo_stets_confirm_wrapper"></div>
    </div>
    </div>
    <script src="js/comment_thread.js?v2=2"></script>
    <script src="js/ac_filters.js?v=<?php echo $timeSCache; ?>"></script>
    <script src="js/template_category_filters.js?v=<?php echo $timeSCache; ?>"></script>
    <script type="text/javascript">
        var show_inactive = false,
            show_never_composed = true,
            show_out_for_proof = true,
            show_do_not_proof_filter = true,
            show_annotated_only = true,
            show_visible_annotated_only = false,
            show_annotated_only_never_proof = false,
            anno_center,
            show_comments = true,
            preload = <?php if($preload) echo 'true'; else echo 'false'; ?>,
            current_page_name = 'annotation_center',
            all_parameters_provided = false,
            userID = <?php echo $User->id; ?>,
            user_role = <?php echo $userPrefs->check_card; ?>, //DEV 
            display_by = '<?php echo $display_by; ?>',
            history_latest_annos_added = [],
            history_latest_coms_added = [],
            history_latest_stets_added = [],
            link_to_url_msg = '',
            anno_cats = <?php echo json_encode($anno_cats); ?>,
            anno_temps = <?php echo json_encode($anno_temps); ?>,
            auto_select_cps = <?php if (isset($_GET['auto_select_cps'])) echo $_GET['auto_select_cps']; else echo json_encode(array()); ?>,
            categories_used_in_group = {},
            annotation_templates_used_in_group = {},
            _open = true,
            _closed = false,
            _panel_side = '<?php echo $panel_side; ?>',
            _project_id = '<?php echo $project_id; ?>',
            _scatter_id = '<?php echo $scatter_id; ?>',
            _panel_code = '<?php echo $panel_code; ?>',
            _component_id = '<?php echo $component_id; ?>',
            _group_type_and_group_type_unique = '<?php echo "{$group_type}_{$group_type_unique}"; ?>',
            _imposition_id = '<?php echo $imposition_id; ?>',
            uri_ = '<?php echo "http://{$_SERVER["SERVER_NAME"]}{$_SERVER["REQUEST_URI"]}"; ?>';

            var partial_proof_subsets = '<?php if (isset($jobJacket) &&  $jobJacket) echo $jobJacket->partial_proof_subsets ?>';
            partial_proof_subsets = partial_proof_subsets.split(',');
            var annoCategoriesByParent = <?php echo json_encode($annoLevelOrganizer->getCategoriesByParent()); ?>;
            var annoCategories = <?php echo json_encode($annoLevelOrganizer->getCategories()); ?>;
    </script>
    <script src="js/multi_level_category_selector.js?v=<?php echo $timeSCache; ?>"></script>
    <script src="../script/annotation_center_general.js?v=<?php echo $timeSCache; ?>"></script>
    <script src="../script/additional-requests.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <script src="js/create_proof_set.js?v=<?php echo $timeSCache; ?>"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />
<?php include('../includes/footer.php'); ?>