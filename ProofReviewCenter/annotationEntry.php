<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('class.CardPanelSideAnnotationCategory.php');
require_once('AnnotationCategoryLevelOrganizer.php');
require_once('../includes/class.AnnotationRootCauses.php');

/**
 * @var User $User
 */

$projectsTable = new Projects();
$projects = $projectsTable->fetchActiveAndNotShipped('code', null, true);

if ($User->getUserCompanyType() === 'rex') {
    $toppsUser = false;
} else {
    $toppsUser = true;
}

$annoLevelOrganizer = new AnnotationCategoryLevelOrganizer();

$timeSCache = time();

$annRootCausesT = new AnnotationRootCauses();
$annotationRootCauses = $annRootCausesT->fetchAllUserSelectable();
$userIsLicensingCoordinator = $User->hasRole('Licensing Coordinator');


?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Annotation Entry</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../script/json2.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css?v=<?php echo $timeSCache; ?>"/>
        <script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
        <link rel="stylesheet" type="text/css" href="../css/annotation_entry.css?v=<?php echo $timeSCache; ?>"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php');
include('../includes/menu.php'); ?>
    <div id="content">
        <div class="secondary_content">
            <p>Select the annotation type</p>

            <input type="radio" class="annotation_type" name="annotation_type" value="instant"/> <label>Instant
                Annotations</label>
            <br/>
            <input type="radio" class="annotation_type" name="annotation_type" value="subset"/> <label>Subset
                Annotations</label>
            <br/><br/>

            <input type="radio" class="annotation_type" name="annotation_type" value="imposed"/> <label>Imposed
                Annotations</label>
            <br/>
            <input type="radio" class="annotation_type" name="annotation_type" value="imposed_subset"/> <label>Imposed
                Subset Annotations</label>

            <br/>
            <br/>

            <input type="radio" class="annotation_type" name="annotation_type" value="licensor" /> <label>Licensor
                Annotations</label>

            <br/>
            <br/>
            <br/>

            <select id="project_select">
                <option value="">Project</option>
                <?php
                foreach ($projects as $project) {
                    echo "<option value=\"{$project['id']}\">{$project['code']}</option>";
                }
                ?>
            </select>

            <select style='display: none; max-width: 200px;' id="select_subset"></select>
        </div>
        <div id="main_content">
            <div id="top_filters">
                <div class="filter-group">
                    <span id="topps_card_id_disp"><b>Card ID</b> <input type="text" id="topps_card_id" value="Card ID"
                                                                        tabindex="1"/></span>
                    <b>Panel</b> <input type="text" id="panel_code" value="Panel" tabindex="2"/>
                    <b>Side</b> <input type="text" id="panel_side" value="Side" tabindex="3"/>
                </div>

                <div class="filter-group">
                    <b>Anno</b> <input type="text" id="annotation_text" value="Enter annotation text here"
                                       tabindex="4"/>

                    <div id="master-checkbox-wrap-entry">
                        <b class="master-q">Does this apply to the master?</b>

                        <input type="radio" name="anno_master_check_entry" value="1" id="anno_master_check_entry_yes"/>
                        <label for="anno_master_check_entry_yes">Yes</label>

                        <input type="radio" name="anno_master_check_entry" value="0" id="anno_master_check_entry_no"/>
                        <label for="anno_master_check_entry_no">No</label>
                    </div>

                    <div id="anno-cat-wrap-entry">
                        <div id="anno_cat_level_wrap"></div>
                    </div>

                    <div id="root_cause_sel_wrap">
                        <b class="root-cause-q">Where did this annotation originate?</b>

                        <div>
                            <select id="root_cause_sel">
                                <option value=""></option>

                                <?php
                                foreach ($annotationRootCauses as $rootCause) {
                                    $selText = $rootCause['name'];

                                    if ($rootCause['description']) {
                                        $selText .= ' (' . $rootCause['description'] . ')';
                                    }

                                    echo '<option value="' . $rootCause['id'] . '">' . $selText . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div id="explanation_inp_wrap">
                        <b class="explanation-q">Why is this annotation being submitted after Round 3?</b>

                        <div>
                            <input type="text" id="explanation_inp" maxlength="500" />
                        </div>
                    </div>

                    <a id="add_annotation" href="javascript:;" title="Add Annotation">Add</a>
                </div>

                <div class="filter-group">
                    <select id="card_subject"></select>
                </div>
            </div>
            <div id="card_info">
                <p>
                    <span id="card_info_card_id"></span>-<span id="card_info_card_panel"></span>-<span
                            id="card_info_card_side"></span>
                    <span id="card_info_subset"></span>
                    <span id="card_info_name"></span>
                </p>
            </div>
            <span id="not_found_info"></span>
            <div id="table_results">
                <table id="table_res">
                    <thead>
                    <tr>
                        <th width="45">Card ID</th>
                        <th width="65">Panel-Side</th>
                        <!--<th class="status_row" width="65">Status</th>-->
                        <th width="80">Subject</th>
                        <th>Annotations</th>
                        <th width="15"></th>
                    </tr>
                    </thead>
                    <tbody id="rowsContainer">

                    </tbody>
                </table>
            </div>
            <div id="bottom_filters">
                <a id="delete_annotation" class="button2" href="javascript:;" title="">Delete</a>
                <a id="expand_all" class="button2" href="javascript:;" title="">Expand</a>
                <a id="collapse_all" class="button2" href="javascript:;" title="">Collapse</a>
                <div id="submit_area">
                    <b style="float: right; margin-right: 3px; margin-bottom: 5px;">Comments</b><br/><textarea
                            id="proof_comments"></textarea><br/>
                    <a id="submit" class="button2" href="javascript:;">Submit to Sports</a>
                    <a id="force_anno_queue" class="button2" href="javascript:;"
                       title="Selecting this will add your annotation to the next round proofset when Rex QC publishes it"
                       alt="Selecting this will add your annotation to the next round proofset when Rex QC publishes it">Submit to Queue</a>
                </div>
            </div>
        </div>
    </div>
    <script src="../script/licensor_source_builder_v2.js" type="text/javascript"></script>
    <script src="js/multi_level_category_selector.js?v=<?php echo $timeSCache; ?>"></script>
    <script type="text/javascript">
        var annoCategoriesByParent = <?php echo json_encode($annoLevelOrganizer->getCategoriesByParent()); ?>;
        var annoCategories = <?php echo json_encode($annoLevelOrganizer->getCategories()); ?>;
        let explanationWrap, explanationInput, rootCauseWrap,
            explanationRequiredLastResult = false, categoryRequiresExplanations = false,
            userIsLicensingCoordinator = <?php echo json_encode($userIsLicensingCoordinator); ?>;

        $(document).ready(function () {
            var annotations = [];
            var annotation_page_type = '';
            var project_id_page;
            var subset_id_page;
            var show_only_latest_anno = true;
            var force_anno_queue = false;
            var has_saved = false;
            var is_subset_annotation_type = false;
            var subset_selected = false;
            var cs_o = $('#card_subject');
            rootCauseWrap = $('#root_cause_sel_wrap')
            explanationWrap = $('#explanation_inp_wrap')
            explanationInput = $('#explanation_inp')

            renderAnnoCategoriesCurrentSelect()

            $('input').live("focus", function () {
                var value = $(this).val();
                if (value === 'Card ID' || value === 'Panel' || value === 'Side' || value === 'Enter annotation text here') {
                    $(this).val('');
                }
            });

            var annotation = function (cc) {
                this.topps_card_id = cc.card_info_card_id;
                this.panel = cc.card_info_card_panel.toUpperCase();
                this.side = cc.card_info_card_side.toUpperCase();
                this.project_id = cc.card_info_project_id;
                this.subset_panel_id = cc.subset_panel_id;
                this.licensor_version = cc.licensor_version;
                this.annotation_text = cc.card_info_annotation_text;
                this.unique_row_str = this.topps_card_id + '_' + this.panel + '_' + this.side;
                this.player_name = cc.card_info_name;
                this.unique_anno_row_str = this.topps_card_id + '_' + this.panel + '_' + this.side + Math.floor(Math.random() * 5000);
                this.status = '';
                this.card_subject_id = cc.card_subject_id;

                if (cc.hasOwnProperty('category_id')) {
                    this.category_id = cc.category_id
                } else {
                    this.category_id = ''
                }

                if (cc.hasOwnProperty('category_name')) {
                    this.category_name = cc.category_name
                } else {
                    this.category_name = ''
                }

                this.is_master = (cc.hasOwnProperty('is_master') && cc.is_master) ? 1 : 0
                this.is_licensor = (cc.hasOwnProperty('is_licensor') && cc.is_licensor) ? 1 : 0
                this.root_cause_id = (cc.hasOwnProperty('root_cause_id') && cc.root_cause_id) ? cc.root_cause_id : 1
                this.explanation = (cc.hasOwnProperty('explanation') && cc.explanation.length) ? cc.explanation : ''

                if (this.card_subject_id)
                    this.unique_row_str += '_' + this.card_subject_id;

                this.does_row_exist = function () {
                    return ($('#rowsContainer').find("#cps_" + this.unique_row_str).length > 0) ? true : false;
                };
                this.get_same_cps_status = function () {
                    var tcid_ = this.topps_card_id;
                    var pan_ = this.panel;
                    var side_ = this.side;
                    var new_status = '';
                    $.each(annotations, function () {
                        if (this.topps_card_id == tcid_ && this.panel == pan_ && this.side == side_) {
                            new_status = this.status;
                        }
                    });
                    this.status = new_status;
                };
                this.add_annotation_to_table = function () {
                    this.get_same_cps_status();
                    let annoText = this.annotation_text

                    if (this.hasOwnProperty('category_name') && this.category_name) {
                        let catClass = '';

                        if (this.category_name === 'MASTER REVISION:') {
                            catClass = 'cat_disp_red';
                        }

                        annoText = `<b class="cat_disp ${catClass}">${this.category_name}</b> ${annoText}`
                    }

                    if (this.hasOwnProperty('is_licensor') && this.is_licensor) {
                        annoText = `<b class="is_licensor_anno">LICENSOR</b> ${annoText}`
                    }

                    if (this.hasOwnProperty('is_master') && this.is_master) {
                        annoText = `<b class="is_master_anno">MASTER</b> ${annoText}`
                    }

                    if (this.does_row_exist()) {
                        $('#rowsContainer').find("#cps_" + this.unique_row_str + " .annos_holder")
                            .append("<span><input id='" + this.unique_anno_row_str + "' type='checkbox' class='annotation_check'/>" + annoText + "</span>");

                        if (show_only_latest_anno) {
                            $('#rowsContainer').find("#cps_" + this.unique_row_str + " .annos_holder")
                                .find("span").not(":last").hide();
                        }
                    } else {
                        var pending_sel = '', accepted_sel = '', rejected_sel = '', status_display_select = '';
                        if (this.status == 'Approved') {
                            accepted_sel = 'selected';
                        } else if (this.status == 'Rejected') {
                            rejected_sel = 'selected';
                        } else {
                            pending_sel = 'selected';
                            this.status = 'Pending';
                        }

                        status_display_select = "<select class='status_select'><option " + pending_sel + " value='Pending'>Pending</option><option " + accepted_sel + " value='Approved'>Approved</option><option " + rejected_sel + " value='Rejected'>Rejected</option></select>";
                        var display_status = '';
                        if (annotation_page_type == 'licensor') {
                            display_status = " style='display: none' ";
                        }

                        var cside_disp = (this.side == 'F' || this.side == 'FR') ? 'FR' : 'BK';
                        var lb = new licensor_source_builder($('#project_select option:selected').text(), this.topps_card_id, this.panel, this.side, this.licensor_version, false);
                        var td_licensor = $('<td/>');
                        td_licensor.append(lb.get_fancy_box_tags_with_eye());

                        var new_row = $("<tr id='cps_" + this.unique_row_str + "'></tr>")
                            .append("<td class='topps_card_id_col'>" + this.topps_card_id + "</td>")
                            .append("<td class='panel_side_col'>" + this.panel + '-' + this.side + "</td>")
                            //.append("<td "+display_status+" class='status_row'>"+status_display_select+"</td>")
                            .append("<td>" + this.player_name + "</td>")
                            .append("<td class='annos_holder'><span><input id='" + this.unique_anno_row_str + "' type='checkbox' class='annotation_check'/>" + annoText + "</span></td>")
                            .append(td_licensor);

                        $('#rowsContainer').prepend(new_row);
                        $("a.grouped_elements").fancybox({'type': 'image'});
                    }
                };
            }

            $("select.status_select").live("change", function () {
                var tcid_ = $(this).parent().parent().children('.topps_card_id_col').text();
                var pan_side_ = $(this).parent().parent().children('.panel_side_col').text();
                var pan_side_arr_ = pan_side_.split('-');
                var pan_ = pan_side_arr_[0];
                var side_ = pan_side_arr_[1];
                var status_ = $(this).val();

                $.each(annotations, function () {
                    if (this.topps_card_id == tcid_ && this.panel == pan_ && this.side == side_) {
                        this.status = status_;
                    }
                });
            });

            function show_only_last_annotation() {
                var all_cps = $('#rowsContainer').find("tr");
                var all_annos = all_cps.find(".annos_holder");
                all_annos.each(function () {
                    var span_num = $(this).find("span").length;
                    if (span_num > 1) {
                        $(this).find("span").each(function (index) {
                            if (index + 1 !== span_num) {
                                $(this).fadeOut();
                            }
                        });
                    }
                });
                show_only_latest_anno = true;
            }

            $("#topps_card_id").keypress(function (e) {
                enter_add(e);
            });

            $("#panel_code").keypress(function (e) {
                enter_add(e);
            });

            $("#panel_side").keypress(function (e) {
                enter_add(e);
            });

            $("#annotation_text").keypress(function (e) {
                enter_add(e);
            });

            function enter_add(e) {
                var code = (e.keyCode ? e.keyCode : e.which);
                if (code == 13) {
                    if (check_if_inputs_filled()) {
                        $("#add_annotation").click();
                        $("#topps_card_id").focus();
                    }
                }
            }

            function show_all_annotations() {
                $(".annos_holder").find("span").each(function () {
                    $(this).fadeIn();
                });
                show_only_latest_anno = false;
            }

            $('#expand_all').click(function () {
                $(this).hide();
                $('#collapse_all').show();
                show_all_annotations();
            });

            $('#collapse_all').click(function () {
                $(this).hide();
                $('#expand_all').show();
                show_only_last_annotation();
            });

            $('#delete_annotation').click(function () {
                var table_def;
                var unique_anno_str_to_del;
                $(".annotation_check:checked").each(function () {
                    table_def = $(this).parent().parent();
                    unique_anno_str_to_del = $(this).attr('id');
                    $.each(annotations, function (k, v) {
                        if (v.unique_anno_row_str == unique_anno_str_to_del) {
                            annotations.remove(k);
                            return false;
                        }
                    });
                    if ($(table_def).find("span").length == 1) {
                        $(table_def).parent().remove();
                    } else {
                        $(this).parent().remove();
                        $(table_def).find("span").last().fadeIn();
                    }
                });
            });

            function build_query_string() {
                var query_string = '&annotation_objects=[';
                $.each(annotations, function () {
                    //console.log(this);
                    query_string += encodeURIComponent(JSON.stringify(this)) + ',';
                });
                query_string = query_string.slice(0, -1) + ']';
                return query_string;
            }

            $("#force_anno_queue").click(function () {
                force_anno_queue = true;
                $('#submit').click();
            });

            $("#submit").click(function () {
                //console.log(annotations);
                var all_annos_str = build_query_string();
                if (annotations.length == 0) {
                    alert('Please add annotations.');
                    return;
                }
                var proof_comments = $("#proof_comments").val();
                var force_anno = '';
                var is_sub_type = '';

                if (force_anno_queue)
                    force_anno = '&force_anno_queue=1';

                if (is_subset_annotation_type)
                    is_sub_type = '&is_subset_annotation_type=1';

                var url_req = annotation_page_type + "=1&proof_comments=" + encodeURIComponent(proof_comments) + "&project_id=" + project_id_page + all_annos_str + force_anno + is_sub_type;

                $.ajax({
                    type: "POST",
                    url: "class.AnnotationEntries.php",
                    data: url_req,
                    dataType: "text",
                    success: function (response) {
                        console.log(response); return;
                        has_saved = true;
                        $('#content').empty();
                        if (annotation_page_type == 'instant') {
                            var response_str = '<ul>';
                            $.each(response, function (key, val) {
                                response_str += '<li>' + val + '</li>';
                            });
                            response_str += '</ul>';
                            response_str += '<br/><br/>Adding of annotations completed. <a href=\'annotationEntry.php\'>Add more annotations</a>';
                            $('#content').html(response_str);
                        } else {
                            window.location = 'annotationEntry.php?submitted=1';
                        }
                    }
                });
                has_saved = true;
                $("#submit").replaceWith('You will receive a notification email when the saving process is complete. You can now navigate away from this page.');
                $("#force_anno_queue").hide();
            });

            var current_anno_card_info = {
                card_info_card_id: '',
                card_info_card_panel: '',
                card_info_card_side: '',
                card_info_subset: '',
                card_info_name: '',
                card_info_project_id: '',
                card_info_annotation_text: '',
                card_info_status: '',
                subset_panel_id: '',
                licensor_version: '',
                card_subject_id: '',
                category_id: '',
                is_master: 0,
                is_licensor: 0,
                root_cause_id: 1,
                explanation: '',
                category_name: '',
                proof_set_round: 0,
                subjects: [],
                set_card_info: function () {
                    if (!is_subset_annotation_type) {
                        this.display_card_info_page();
                    }
                    var new_anno = new annotation(this);
                    new_anno.add_annotation_to_table();
                    annotations.push(new_anno);
                    explanationInput.val('')
                    explanationWrap.hide()
                    explanationRequiredLastResult = false
                },
                display_card_info_page: function () {
                    $('#card_info_card_id').html(this.card_info_card_id);
                    $('#card_info_card_panel').html(this.card_info_card_panel);
                    $('#card_info_card_side').html(this.card_info_card_side);
                    $('#card_info_subset').html(this.card_info_subset);
                    $('#card_info_name').html(this.card_info_name);
                    $("#card_info").fadeIn();

                    cs_o.empty();
                    cs_o.append('<option value="">Subjects</option>');

                    if (this.subjects.length > 1) {
                        $.each(this.subjects, function () {
                            cs_o.append('<option value="' + this.id + '">' + this.name + '</option>');
                        });

                        cs_o.show();
                    } else {
                        cs_o.hide();
                    }
                }
            };

            $('#card_subject').change(function () {
                var that = $(this);
                if (that.val()) {
                    var nm = that.find('option:selected').text();
                    $('#card_info_name').html(nm);
                }
            });

            function check_if_inputs_filled() {
                var inputs = [$("#topps_card_id").val(), $("#panel_code").val(), $("#panel_side").val(), $("#annotation_text").val()];
                $.each(inputs, function () {
                    if (this == 'Card ID' || this == 'Panel' || this == 'Side' || this == 'Enter annotation text here' || this == '') {
                        return false;
                    }
                });
                return true;
            }

            $('.annotation_type').live('change', function () {
                if ($('#project_select').val() != '' && $(this).val() != '') {
                    annotation_page_type = $('input[name=annotation_type]:checked').val();
                    fade_in_main_window();
                }
            });

            $('#project_select').live('change', function () {
                if ($('input[name=annotation_type]:checked').length > 0 && $(this).val() != '') {
                    annotation_page_type = $('input[name=annotation_type]:checked').val();
                    fade_in_main_window();
                }
            });

            function fade_in_main_window() {
                $('#project_select').attr('disabled', 'disabled');
                let $submit = $("#submit")

                $('.annotation_type').each(function () {
                    $(this).attr('disabled', 'disabled');
                });

                $.getJSON(
                    `_annotationEntryProjectDetail.php`,
                    {
                        projectId: $('#project_select').val(),
                    },
                    function(projectData) {
                        if (projectData
                            && projectData.project_category_name === 'NBA') {
                            categoryRequiresExplanations = true
                        } else {
                            categoryRequiresExplanations = false
                        }

                        if (categoryRequiresExplanations) {
                            rootCauseWrap.show()

                            if (annotation_page_type === 'licensor'
                                && categoryRequiresExplanations
                                && !userIsLicensingCoordinator) {
                                alert('The Licensing Coordinator role is required to enter licensor annotations for this project.')
                                return
                            }
                        } else {
                            rootCauseWrap.hide()
                        }

                        let $masterCheckRadios = $('input:radio[name=anno_master_check_entry]');
                        $masterCheckRadios.attr('checked', '');

                        $("#main_content").fadeIn('fast');

                        if (annotation_page_type === 'licensor') {
                            $(".status_row").hide();
                            $("#force_anno_queue").hide();
                        } else if (annotation_page_type === 'imposed' || annotation_page_type === 'imposed_subset') {
                            if (annotation_page_type === 'imposed_subset') {
                                project_id_page = $('#project_select').val();
                                annotation_page_type = 'imposed';
                                is_subset_annotation_type = true;
                                $('#topps_card_id_disp').hide();
                                get_subsets();
                            }

                            $(".status_row").hide();
                            $("#force_anno_queue").hide();

                            $submit.text("Submit Now");
                            $submit.attr("title", "Selecting this will add your annotation to a previous proofset or create a new proofset depending on the individual card status");
                        } else if (annotation_page_type === 'instant' || annotation_page_type === 'subset') {
                            if (annotation_page_type === 'subset') {
                                project_id_page = $('#project_select').val();
                                annotation_page_type = 'instant';
                                is_subset_annotation_type = true;
                                $('#topps_card_id_disp').hide();
                                get_subsets();
                            } else if (annotation_page_type === 'instant') {
                                $masterCheckRadios.filter('[value=0]').attr('checked', 'checked');
                            }

                            $submit.text("Submit Now");
                            $submit.attr("title", "Selecting this will add your annotation to a previous proofset or create a new proofset depending on the individual card status");

                            $("#force_anno_queue").hide();
                        }

                        $("#collapse_all").hide();
                    }
                )
            }

            $("#add_annotation").live("click", function () {
                project_id_page = $('#project_select').val();
                if (project_id_page == '') {
                    alert("Please select a project.");
                    return;
                }
                var topps_card_id = $('#topps_card_id').val();
                var card_panel_code = $('#panel_code').val();
                var annotation_text = $('#annotation_text').val();
                var card_subject_id = cs_o.val();

                if ($('input:radio[name=anno_master_check_entry]:checked').length === 0) {
                    alert('Select if this annotation applies to the master.');
                    return;
                }

                if (is_subset_annotation_type && !subset_selected) {
                    alert("Please select a subset.");
                    return;
                }

                if (!is_subset_annotation_type && (topps_card_id == '' || topps_card_id == 'Card ID')) {
                    alert('Please enter a Card ID.');
                    return;
                }

                let rootCauseId = +$('#root_cause_sel').val()

                if (categoryRequiresExplanations) {
                    if (!rootCauseId || rootCauseId === 1) {
                        alert('Please select where this annotation originated.');
                        return;
                    }
                }

                let explanation = ''

                if (categoryRequiresExplanations) {
                    if (explanationInput.length && explanationWrap.is(':visible')) {
                        explanation = explanationInput.val().trim()
                    }
                }

                if (card_panel_code == '' || card_panel_code == 'Panel') {
                    card_panel_code = 'A';
                    $('#panel_code').val(card_panel_code);
                }

                var card_panel_side = $('#panel_side').val().toUpperCase();

                if (card_panel_side == 'BK' || card_panel_side == 'BACK' || card_panel_side == 'B') {
                    card_panel_side = 'B';
                } else {
                    card_panel_side = 'F';
                }

                $('#panel_side').val(card_panel_side);

                if (topps_card_id.length != 4) {
                    topps_card_id = topps_card_id.substring(0, 4);
                    $('#topps_card_id').val(topps_card_id);
                }

                if (card_panel_code.length != 1) {
                    card_panel_code = card_panel_code.substring(0, 1);
                    $('#panel_code').val(card_panel_code);
                }

                if (annotation_text == '' || annotation_text == 'Enter annotation text here') {
                    alert('Please enter an annotation.');
                    return;
                }

                if (card_panel_side == 'B' && (card_panel_code == 'L' || card_panel_code == 'R' || card_panel_code == 'O')) {
                    alert('You cannot enter annotations for the back of panel ' + card_panel_code + '.');
                    return;
                }

                let category_id = +annoCategoriesCurrentParent

                if (!category_id) {
                    alert("Please select a category.")
                    return
                }

                let selectedCategory = null

                if (category_id && annoCategories.hasOwnProperty(category_id)) {
                    selectedCategory = annoCategories[category_id]

                    if (selectedCategory.name === 'Normal') {
                        alert("Please select a category.")
                        return
                    }
                }

                if (category_id && annoCategoriesByParent.hasOwnProperty(category_id)) {
                    alert("Please select a lower level category.")
                    return
                }

                if (!card_subject_id) {
                    card_subject_id = null;
                    var subject_name = '';
                } else {
                    var subject_name = cs_o.find('option:selected').text();
                }

                if (is_subset_annotation_type) {
                    $('#not_found_info').hide();

                    if (annotation_page_type === 'imposed' || annotation_page_type === 'imposed_subset') {
                        get_all_subsets_cps_with_imposed(card_panel_code, card_panel_side, annotation_text, selectedCategory);
                    } else {
                        get_all_subsets_cps(card_panel_code, card_panel_side, annotation_text, selectedCategory);
                    }
                } else {
                    explanationRequiredLastResult = false

                    $.ajax({
                        type: "POST",
                        url: "../Dashboard/DashMiscInfo.php",
                        data: "CPScardSearch=1&topps_card_id=" + topps_card_id + "&card_panel_code=" + card_panel_code + "&card_panel_side=" +
                            card_panel_side + "&projectId=" + project_id_page,
                        dataType: "json",
                        success: function (json) {
                            if (json.error == 'none') {
                                $('#not_found_info').text('Cannot locate card in project.').show();
                                $('#card_info').hide();
                            } else if (json.error == 'inactive') {
                                $('#not_found_info').text('Card is inactive.').show();
                                $('#card_info').hide();
                            } else if (json.error == 'not_proofed') {
                                $('#not_found_info').text('Instant annotations cannot be added for card panel sides that have never been proofed. Please make any necessary changes to the master, subject list, images, text or contact the Rex Prod. Coordinator.').show();
                                $('#card_info').hide();
                            } else if (json.error == 'card_is_dnc') {
                                $('#not_found_info').text('Card is marked do not compose. You cannot add annotations for it.').show();
                                $('#card_info').hide();
                            } else if (json.error == 'last_on_imposed_shipped' && annotation_page_type != 'imposed') {
                                $('#not_found_info').text('Card last shown on a SHIPPED imposition. Instant annotations must be added from imposition view.').show();
                                $('#card_info').hide();
                            } else if (json.error == 'last_on_imposed' && annotation_page_type != 'imposed') {
                                $('#not_found_info').text('Card last shown on imposition. Instant annotations must be added from imposition view.').show();
                                $('#card_info').hide();
                            } else if (annotation_page_type == 'imposed' && json.error != 'last_on_imposed' && json.error != 'last_on_imposed_shipped') {
                                $('#not_found_info').text('Card was not last shown on an imposition. You must enter instant annotations for it.').show();
                                $('#card_info').hide();
                            } else if (json.error === 'ps_round_explanation_required'
                                && categoryRequiresExplanations
                                && explanationInput.length
                                && explanationInput.val().trim() === ''
                                ) {
                                explanationRequiredLastResult = true
                                $('#not_found_info').text('Please enter why this annotation is being submitted after Round 3.').show();
                                $('#card_info').hide();
                                explanationWrap.show()
                            } else {
                                $('#not_found_info').hide();

                                if (annotation_page_type == 'imposed' && json.error == 'last_on_imposed_shipped') {
                                    var c = confirm('This card panel is currently on an imposition that has SHIPPED to a print vendor. Are you sure you want to annotate it?');

                                    if (c !== true) {
                                        $('#card_info').hide();
                                        return;
                                    }
                                }

                                current_anno_card_info.card_info_card_id = topps_card_id;
                                current_anno_card_info.card_info_card_panel = card_panel_code;
                                current_anno_card_info.card_info_card_side = card_panel_side;
                                current_anno_card_info.card_subject_id = card_subject_id;
                                current_anno_card_info.card_info_subset = json.subset;

                                if (subject_name)
                                    current_anno_card_info.card_info_name = subject_name;
                                else
                                    current_anno_card_info.card_info_name = json.name;

                                current_anno_card_info.subset_panel_id = json.subset_panel_id;
                                current_anno_card_info.licensor_version = json.licensor_version;
                                current_anno_card_info.proof_set_round = json.proof_set_round;
                                current_anno_card_info.card_info_project_id = project_id_page;
                                current_anno_card_info.card_info_annotation_text = annotation_text;
                                current_anno_card_info.category_id = selectedCategory.id
                                current_anno_card_info.category_name = selectedCategory.name
                                current_anno_card_info.is_master = 0
                                current_anno_card_info.is_licensor = 0
                                current_anno_card_info.root_cause_id = rootCauseId
                                current_anno_card_info.explanation = explanation

                                let $masterCheck = $('input:radio[name=anno_master_check_entry]:checked')

                                if ($masterCheck.length && +$masterCheck.val() === 1) {
                                    current_anno_card_info.is_master = 1
                                }

                                if (annotation_page_type === 'licensor') {
                                    current_anno_card_info.is_licensor = 1
                                }

                                current_anno_card_info.set_card_info();
                            }
                        }
                    });
                }
            });

            Array.prototype.remove = function (from, to) {
                var rest = this.slice((to || from) + 1 || this.length);
                this.length = from < 0 ? this.length + from : from;
                return this.push.apply(this, rest);
            };

            window.onbeforeunload = function () {
                if (!has_saved && annotations.length > 0) {
                    var txt = "Your annotations have not been saved. Do you want to stay on this page?";
                    var c = confirm(txt);
                    if (c) {
                        return txt;
                    }
                }
            };

            function get_all_subsets_cps(panel_code, card_panel_side, annotation_text, selectedCategory) {
                explanationRequiredLastResult = false

                $.ajax({
                    type: "POST",
                    url: "../Dashboard/DashMiscInfo.php",
                    data: "get_all_subset_cards=1&subset_id=" + subset_id_page.id + "&card_panel_code=" + panel_code + "&card_panel_side=" + card_panel_side,
                    dataType: "json",
                    success: function (json) {
                        $('#not_found_info').hide();

                        if (json.hasOwnProperty('error') && json.error) {
                            if (json.error === 'no_panel_code_exists') {
                                $('#not_found_info').text('Cannot locate panel code in subset.').show();
                                $('#card_info').hide();
                                return;
                            } else if (json.error === 'last_on_imposed_shipped') {
                                $('#not_found_info').text('Cards in this subset have been SHIPPED on an imposition. You must use a combination of instant and imposed annotations.').show();
                                $('#card_info').hide();
                                return;
                            } else if (json.error === 'last_on_imposed') {
                                $('#not_found_info').text('Cards in this subset have been last shown on an imposition. You must use a combination of instant and imposed annotations.').show();
                                $('#card_info').hide();
                                return;
                            } else if (json.error === 'not_proofed') {
                                $('#not_found_info').text('Annotations cannot be added for card panel sides that have never been proofed. Please make any necessary changes to the master, subject list, images, text or contact the Rex Prod. Coordinator.').show();
                                $('#card_info').hide();
                                return;
                            } else if (json.error === 'ps_round_explanation_required'
                                && categoryRequiresExplanations
                                && explanationInput.length
                                && explanationInput.val().trim() === ''
                                ) {
                                explanationRequiredLastResult = true
                                $('#not_found_info').text('Please enter why this annotation is being submitted after Round 3.').show();
                                $('#card_info').hide();
                                explanationWrap.show()
                                return;
                            }
                        }

                        if (json.hasOwnProperty('error')) {
                            delete json.error
                        }

                        if (json.length === 0) {
                            $('#not_found_info').text('No proofed card panel sides found. If they are imposed, please use Imposed Subset Annotations.').show();
                            return
                        }

                        let flagMasterAnno = false
                        let $masterCheck = $('input:radio[name=anno_master_check_entry]:checked')

                        if ($masterCheck.length && +$masterCheck.val() === 1) {
                            flagMasterAnno = true
                        }

                        let flagLicensorAnno = false
                        let rootCauseId = 1
                        let explanation = ''

                        let $rootCause = $('#root_cause_sel')

                        if ($rootCause.length) {
                            let rcVal = +$rootCause.val()

                            if (rcVal) {
                                rootCauseId = rcVal
                            }
                        }

                        if (explanationInput.length && explanationWrap.is(':visible')) {
                            let expVal = explanationInput.val().trim()

                            if (expVal.length) {
                                explanation = expVal
                            }
                        }

                        $.each(json, function () {
                            current_anno_card_info.card_info_card_id = this.topps_card_id;
                            current_anno_card_info.card_info_card_panel = this.card_panel_code;
                            current_anno_card_info.card_info_card_side = card_panel_side;
                            current_anno_card_info.card_info_subset = this.subset;
                            current_anno_card_info.card_info_name = this.name;
                            current_anno_card_info.subset_panel_id = this.subset_panel_id;
                            current_anno_card_info.licensor_version = this.licensor_version;
                            current_anno_card_info.proof_set_round = this.proof_set_round;
                            current_anno_card_info.card_info_project_id = project_id_page;
                            current_anno_card_info.card_info_annotation_text = annotation_text;
                            current_anno_card_info.category_id = selectedCategory.id
                            current_anno_card_info.category_name = selectedCategory.name
                            current_anno_card_info.is_master = 0
                            current_anno_card_info.is_licensor = 0
                            current_anno_card_info.root_cause_id = rootCauseId
                            current_anno_card_info.explanation = explanation

                            if (flagMasterAnno) {
                                current_anno_card_info.is_master = 1
                            }

                            if (flagLicensorAnno) {
                                current_anno_card_info.is_licensor = 1
                            }

                            current_anno_card_info.set_card_info();
                        });
                    }
                });
            }

            function get_all_subsets_cps_with_imposed(panel_code, card_panel_side, annotation_text, selectedCategory) {
                explanationRequiredLastResult = false

                $.ajax({
                    type: "POST",
                    url: "../Dashboard/DashMiscInfo.php",
                    data: "get_all_subset_cards_with_imposed=1&subset_id=" + subset_id_page.id + "&card_panel_code=" + panel_code + "&card_panel_side=" + card_panel_side,
                    dataType: "json",
                    success: function (json) {
                        $('#not_found_info').hide();

                        if (json.hasOwnProperty('error') && json.error) {
                            if (json.error === 'ps_round_explanation_required'
                                && categoryRequiresExplanations
                                && explanationInput.length
                                && explanationInput.val().trim() === ''
                                ) {
                                $('#not_found_info').text('Please enter why this annotation is being submitted after Round 3.').show();
                                $('#card_info').hide();
                                explanationRequiredLastResult = true
                                explanationWrap.show()
                                return;
                            }
                        }

                        if (json.hasOwnProperty('error')) {
                            delete json.error
                        }

                        if (json.length === 0) {
                            $('#not_found_info').text('No imposition proofed card panel sides found to annotate.').show();
                            return
                        }

                        let flagMasterAnno = false

                        let $masterCheck = $('input:radio[name=anno_master_check_entry]:checked')

                        if ($masterCheck.length && +$masterCheck.val() === 1) {
                            flagMasterAnno = true
                        }

                        let flagLicensorAnno = false
                        let rootCauseId = 1
                        let explanation = ''

                        let $rootCause = $('#root_cause_sel')

                        if ($rootCause.length) {
                            let rcVal = +$rootCause.val()

                            if (rcVal) {
                                rootCauseId = rcVal
                            }
                        }

                        if (explanationInput.length && explanationWrap.is(':visible')) {
                            let expVal = explanationInput.val().trim()

                            if (expVal.length) {
                                explanation = expVal
                            }
                        }

                        $.each(json, function () {
                            current_anno_card_info.card_info_card_id = this.topps_card_id;
                            current_anno_card_info.card_info_card_panel = this.card_panel_code;
                            current_anno_card_info.card_info_card_side = card_panel_side;
                            current_anno_card_info.card_info_subset = this.subset;
                            current_anno_card_info.card_info_name = this.name;
                            current_anno_card_info.subset_panel_id = this.subset_panel_id;
                            current_anno_card_info.licensor_version = this.licensor_version;
                            current_anno_card_info.proof_set_round = this.proof_set_round;
                            current_anno_card_info.card_info_project_id = project_id_page;
                            current_anno_card_info.card_info_annotation_text = annotation_text;
                            current_anno_card_info.category_id = selectedCategory.id;
                            current_anno_card_info.category_name = selectedCategory.name;
                            current_anno_card_info.is_master = 0
                            current_anno_card_info.is_licensor = 0
                            current_anno_card_info.root_cause_id = rootCauseId
                            current_anno_card_info.explanation = explanation

                            if (flagMasterAnno) {
                                current_anno_card_info.is_master = 1
                            }

                            if (flagLicensorAnno) {
                                current_anno_card_info.is_licensor = 1
                            }

                            current_anno_card_info.set_card_info();
                        });
                    }
                });
            }

            $('#select_subset').live('change', function () {
                subset_selected = true;
                subset_id_page = {id: $(this).val(), name: $(this).find("option:selected").text()}
            });

            function get_subsets() {
                $.ajax({
                    type: "POST",
                    url: "../Dashboard/DashMiscInfo.php",
                    data: "get_subs_from_proj=1&project_id=" + project_id_page,
                    dataType: "json",
                    success: function (json) {
                        //console.log(json);
                        $('#select_subset').empty();
                        $('#select_subset').append('<option value="0">SELECT SUBSET</option>');
                        $.each(json, function () {
                            $('#select_subset').append('<option value="' + this.id + '">' + this.name + '</option>');
                        });
                        $('#select_subset').show();
                    }
                });
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>