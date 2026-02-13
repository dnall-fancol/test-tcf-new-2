$(document).ready(function () {
    if (window.location.hash.indexOf('load_hash') != -1)
        window.location = 'AnnotationCenter.php?' + window.location.hash.substring(1, window.location.hash.length);

    if (preload) {
        preload_();
    }
    $('#undo_annotations_confirm_launcher').fancybox();
    $('#undo_comments_confirm_launcher').fancybox();
    $('#undo_stets_confirm_launcher').fancybox();

    $('#to_cstaged').click(confirmStaged);
    $('#to_ccrs').click(selectCCRS);

    setLeftFiltersHeight()
    renderAnnoCategoriesCurrentSelect()
});

function setLeftFiltersHeight() {
    const LEFT_FILTERS_BOTTOM_OFFSET = 40;
    const $leftFilters = $('#left_filters');

    if (!$leftFilters.length) {
        return;
    }

    const viewportHeight = $(window).height();

    // Distance from the top of the viewport to the top of #left_filters
    const filtersTop = $leftFilters.offset().top - $(window).scrollTop();

    // Height available from the top of #left_filters to the bottom of the viewport
    const availableHeight = viewportHeight - filtersTop - LEFT_FILTERS_BOTTOM_OFFSET;
    const maxHeight = `${Math.max(availableHeight, 0)}px`;

    $leftFilters
        .css('max-height', maxHeight)
        .css('overflow-y', 'auto');
}

function selectCCRS() {
    var textarea = $('#to_ccrs_text');
    var ccrsNum = $('#to_ccrs_num');
    textarea.val('');
    ccrsNum.text('');
    textarea.hide();
    ccrsNum.hide();

    var $checkedCps = $('.cps_chk:checked');
    var $checkedAnnos = $('.annotation_chk:checked');

    if ($checkedAnnos.length === 0 && $checkedCps.length === 0) {
        alert('No cards or annotations selected.');
        return;
    }

    var toppsCardIds = new Set();

    $checkedCps.each(function () {
        var $chkA = $(this);
        var $cps = $chkA.closest('.card_panel_side_wrapper');
        var $tcid = $cps.find('span.topps_card_id');

        if ($tcid.length) {
            toppsCardIds.add($tcid.text());
        }
    });

    $checkedAnnos.each(function () {
        var $chkA = $(this);
        var $anno = $chkA.parent();
        var $annoCardSubject = $anno.find('span.anno_card_subject');
        var $cps = $chkA.closest('.card_panel_side_wrapper');
        var $tcid = $cps.find('span.topps_card_id');
        var foundForSubAnno = false;

        if ($annoCardSubject.length) {
            var subjectInfo = $annoCardSubject.text();
            var splitSubjectInfo = subjectInfo.split(' ');

            if (splitSubjectInfo.length >= 2) {
                var subjectNum = +splitSubjectInfo[1].trim();

                if (subjectNum) {
                    var $cpc = $cps.find('span.card_panel_code');
                    var $cpanelSide = $cps.find('span.card_panel_side');

                    if ($tcid.length && $cpc.length && $cpanelSide.length) {
                        toppsCardIds.add($tcid.text() + $cpc.text() + $cpanelSide.text() + subjectNum);
                        foundForSubAnno = true;
                    }
                }
            }
        }

        if (!foundForSubAnno && $tcid.length) {
            toppsCardIds.add($tcid.text());
        }
    });

    var toppsCardIdsStr = Array.from(toppsCardIds).join(' ');

    textarea.show();
    ccrsNum.show();
    textarea.val(toppsCardIdsStr);
    ccrsNum.text(toppsCardIds.size + " selected");
    textarea.select();
}


function get_card_panel_sides_and_annos() {
    $('#annotation_queue_wrapper').empty();
    $('#refresh_licensors').hide();
    $('#schedule_dates_wrap').hide();
    $('#link_OSLE').hide();

    if (display_by == 'imposition') {
        var dt_str = "get_card_panel_sides_and_annos=1&imposition_id=" + $('#impositions').val() + "&side=" + $('#sides').val();
        var url = "class.AnnotationcenterImposition.php";
        var hash = "preload=1&project_id=" + $('#projects').val() + "&display_by=imposition&imposition_id=" + $('#impositions').val() + "&panel_side=" + $('#sides').val();
    } else if (display_by == 'scatter') {
        var dt_str = "get_card_panel_sides_and_annos=1&scatter_id=" + $('#scatters').val() + "&side=" + $('#sides').val();
        var url = "class.AnnotationcenterScatter.php";
        var hash = "preload=1&project_id=" + $('#projects').val() + "&display_by=scatter&scatter_id=" + $('#scatters').val() + "&panel_side=" + $('#sides').val();
    } else {
        var dt_str = "get_card_panel_sides_and_annos=1&project_id=" + $('#projects').val() + "&component_id=" + $('#components').val() + "&subset_board_str=" + $('#subsets_boards').val() + "&panel_code=" + $('#panels').val() + "&panel_side=" + $('#sides').val();
        var url = "class.AnnotationCenter.php";
        var group_arr_ = $('#subsets_boards').val().split('_');
        var group_type_str_ = group_arr_[0];
        var group_type_unq_ = group_arr_[1];
        // DEV
        var jj = $('#jj').val();
        var hash = "preload=1&project_id=" + $('#projects').val() + "&component_id=" + $('#components').val() + "&panel_code=" + $('#panels').val() + "&panel_side=" + $('#sides').val() + "&group_type=" + group_type_str_ + "&group_type_unique=" + group_type_unq_ + "&jj=" + jj;
    }

    link_to_url_msg = 'load_hash=1&' + hash;
    window.location.hash = link_to_url_msg;
    link_to_url_msg = uri_ + '?' + link_to_url_msg;

    $.ajax({
        type: "POST",
        url: url,
        data: dt_str,
        dataType: "json",
        success: function (anno_center_) {
            $('#top_filters_loading').hide();
            $('#proof_sets_wrapper').hide();
            anno_center = anno_center_;
            setup_anno_center();

            $('#total_cps_disp').text('(' + anno_center.num_panel_sides + ')');
            $('#undecided_disp').text('(' + anno_center.num_pending + ')');
            $('#approved_disp').text('(' + anno_center.num_approved + ')');
            $('#rejected_disp').text('(' + anno_center.num_rejected + ')');
            $('#never_proofed_disp').text('(' + anno_center.num_never_proofed + ')');
            $('#inactive_disp').text('(' + anno_center.num_inactive + ')');

            $('.group_selector_label').remove();
            $('.group_selector').remove();
            var add_requests_wrap = $('#additionalRequestsListings');

            add_requests_wrap.hide();
            add_requests_wrap.empty();

            $('#refresh_licensors').show();

            if (display_by == 'imposition') {
                $('#group_selection_filters_cps').append('<span class="sidebar_label group_selector_label">Group Selectors</span>');
                $.each(anno_center_.imposition.proof_groups_in_imposition_no_sp[$('#sides').val()], function (k, v) {
                    var grp_disp_name = (k.length > 10) ? k.substring(0, 10) : k;
                    $('#group_selection_filters_cps').append('<a title="' + k + '" id="group_' + k + '" class="button2 group_selector" href="javascript:;" title="">' + grp_disp_name + ' <span>(' + v.length + ')</span></a>');
                });

                if (anno_center.imposition_annotations && anno_center.imposition_annotations.length) {
                    var add_req_lists = $('<div><h5>Imposition Annotations</h5></div>');
                    var req_table = $('<table><thead><tr><th>User</th><th>Date</th><th>Annotation</th><th>Address</th></tr></thead></table>');
                    var req_tbody = $('<tbody/>');

                    $.each(anno_center.imposition_annotations, function () {
                        req_tbody.append(
                            $('<tr class="additional_request" id="additionalRequest_' + this.id + '"/>')
                                .append('<td>' + this.updated_by_user.username + '</td>')
                                .append('<td>' + this.dt_updated_str + '</td>')
                                .append('<td>' + this.request + '</td>')
                                .append('<td><input title="Address this imposition annotation" class="additional_request_checkbox from_anno_center" type="checkbox"/></td>')
                        );
                    });

                    req_table.append(req_tbody);
                    add_req_lists.append(req_table);
                    add_requests_wrap.append(add_req_lists);
                    add_requests_wrap.show();
                }
            } else if (display_by == 'scatter') {
                $('#group_selection_filters_cps').append('<span class="sidebar_label group_selector_label">Group Selectors</span>');
                if (anno_center_.scatter.proof_groups_in_scatter_no_sp) {
                    $.each(anno_center_.scatter.proof_groups_in_scatter_no_sp[$('#sides').val()], function (k, v) {
                        var grp_disp_name = (k.length > 10) ? k.substring(0, 10) : k;
                        $('#group_selection_filters_cps').append('<a title="' + k + '" id="group_' + k + '" class="button2 group_selector" href="javascript:;" title="">' + grp_disp_name + ' <span>(' + v.length + ')</span></a>');
                    });
                } else {
                    $('.group_selector_label').hide();
                }
                $('#refresh_licensors').hide();
            }

            getExtraGroupData();

            if (auto_select_cps && auto_select_cps.length > 0) {
                selectCardPanelSides(auto_select_cps)
                auto_select_cps = []
            }

            displayProjectFlags()
        }
    });
}

function displayProjectFlags() {
    let $wrap = $('#project_flags_wrap')
    let $capRoutingXmpFlag = $('#cap_routing_xmp_flag')
    $wrap.hide()
    $capRoutingXmpFlag.hide()
    $wrap.empty()
    $capRoutingXmpFlag.empty()
    let hasItemsToDisplay = false
    let flags = []

    if (anno_center.hasOwnProperty('tier')
        && anno_center.tier !== null) {
        flags.push(`Tier ${anno_center.tier}`)
        hasItemsToDisplay = true
    }

    if (anno_center.hasOwnProperty('clean_support')
        && anno_center.clean_support === true) {
        flags.push('CAP Routing')
        $capRoutingXmpFlag.append(`<span class="cap-routing-flag">CAP ROUTING</span>`)
        $capRoutingXmpFlag.show()
        hasItemsToDisplay = true
    }

    if (hasItemsToDisplay) {
        $wrap.append(`<span class="cap-routing-flag">${flags.join(' | ')}</span>`)
        $wrap.show().css({display: 'block'})
    }
}

function selectCardPanelSides(selectCPSs) {
    if (selectCPSs) {
        selectCPSs.forEach(function (c) {
            let $cpsWrapper = $(`#${c.card_panel_id}-${c.card_panel_side}:visible`)
            let $chk = $cpsWrapper.find('span.cps_info > input.cps_chk:visible');
            $chk.attr('checked', 'checked');
        })
    }
}

function getExtraGroupData() {
    showSources(() => {
        get_and_display_queued_annotations_for_group(() => {
            get_project_schedule_dates(() => {

            })
        })
    })
}

function get_project_schedule_dates(cb = null) {
    if (display_by === 'subset_board') {
        var group_info = get_subset_board_group_info();

        if (group_info.group_type_str !== 'team') {
            group_info.api_req = 1;
            group_info.get_schedule_dates_group_arr = 1;

            if (group_info.group_type_str === 'subset' || group_info.group_type_str === 'board') {
                $('#link_OSLE').show();
            }

            $.getJSON('../Scheduling/class.ScheduleAPI.php', group_info, function (schedule) {
                var scheduleDatesWrap = $('#schedule_dates_wrap');
                scheduleDatesWrap.show().css({display: 'inline'});
                var r1_disp = '', r2_disp = '', printer_disp = '';

                if (schedule.hasOwnProperty('is_subset_with_boards') && schedule.is_subset_with_boards == 1) {
                    scheduleDatesWrap.addClass('subset_summary_schedule_board');
                } else {
                    scheduleDatesWrap.removeClass('subset_summary_schedule_board');
                }

                if (schedule.dates['R1 Proofs']) {
                    r1_disp = schedule.dates['R1 Proofs'].estimated_date_disp;
                }

                if (schedule.dates['R2 Proofs']) {
                    r2_disp = schedule.dates['R2 Proofs'].estimated_date_disp;
                }

                if (schedule.dates['Files to Printer']) {
                    printer_disp = schedule.dates['Files to Printer'].estimated_date_disp;
                }

                $('#schedule_dates_r1_result').html(r1_disp);
                $('#schedule_dates_r2_result').html(r2_disp);
                $('#schedule_dates_printer_result').html(printer_disp);

                if (cb) {
                    cb();
                }
            });
        } else {
            if (cb) {
                cb();
            }
        }
    } else {
        if (cb) {
            cb();
        }
    }
}

function get_and_display_queued_annotations_for_group(cb = null) {
    var subset_board_str = $('#subsets_boards').val();
    var sb_a = subset_board_str.split('_');
    var req = "get_queued_annos_for_group=1&api_req=1&project_code=" + $('#projects').find('option:selected').text() + '&group_type=' + sb_a[0] + '&group_type_ident=' + sb_a[1] + '&card_panel_code=' + $('#panels').val() + '&card_panel_side=' + $('#sides').val();

    $.ajax({
        type: "POST",
        url: "../includes/class.QueuedAnnotation.php",
        data: req,
        dataType: "json",
        success: function (data) {
            var aq_wrap = $('#annotation_queue_wrapper');
            aq_wrap.empty();

            if (data.length === 0) {
                if (cb) {
                    cb();
                }

                return;
            }

            aq_wrap.append('<h5>Queued Annotations <img id="minimize_annotation_queue" class="expand_anno_queue_table anno_queue_option" src="../images/maximize.png"/> <img class="anno_queue_option" src="../images/spinner.gif" id="loading_spinner_anno_queue"/>  <img class="anno_queue_option" title="Create robot proof set from selected queued annotations" src="../images/icons/review.png" id="instant_checked"/> <img class="anno_queue_option" title="STET selected queued annotations" src="../images/paper_x.png" id="stet_checked"/></h5>');

            var main_q_tbl = $('<table id="anno_queue_table"></table>')
                .append('<thead><tr><th><span class="select_all_queued_annotations">Sel</span></th><th>Card</th><th>Pan</th><th>Sd</th><th>Name</th><th>Lic</th><th>Status</th><th>STET?</th><th>Anno</th><th>User</th></tr></thead>');

            var main_q_tbl_body = $('<tbody></tbody>');

            $.each(data, function () {
                var row = $('<tr id="anno_q_id_' + this.id + '" />');

                if (this.cps_o.card_active == false)
                    var sel_cps = $('<input class="anno_queue_chk" disabled="disabled" type="checkbox"/>');
                else
                    var sel_cps = $('<input class="anno_queue_chk" type="checkbox"/>');

                row.append($('<td/>').append(sel_cps.clone()));
                row.append('<td>' + this.topps_card_id + '</td>');
                row.append('<td>' + this.card_panel_code + '</td>');
                row.append('<td>' + this.card_panel_side + '</td>');
                row.append('<td>' + this.display_name + '</td>');
                var cpDispLic = (this.card_panel_code == 'A') ? '' : this.card_panel_code;
                row.append('<td><a class="view_licensor" href="../Dashboard/ShowLicensor.php?name=' + this.project_code + '_' + this.topps_card_id + cpDispLic + '_' + this.card_panel_side_two + '"><img class="view_licensor_img" title="View licensor" width="12" height="12" src="../images/eye2.png"></a></td>');
                row.append('<td class="cps_status_str_">' + this.status_str + '</td>');

                if (this.is_stetted && this.is_stetted == 1)
                    var stet_yes_no = 'Yes';
                else
                    var stet_yes_no = 'No';

                row.append('<td>' + stet_yes_no + '</td>');
                row.append('<td>' + this.annotation + '</td>');

                if (this.user_arr && this.user_arr.username)
                    row.append('<td>' + this.user_arr.username + '</td>');
                else
                    row.append('<td></td>');

                main_q_tbl_body.append(row);
            });

            main_q_tbl.append(main_q_tbl_body);
            aq_wrap.append(main_q_tbl);

            $('.select_all_queued_annotations').click(function () {
                var checkboxes = $('.anno_queue_chk:visible');
                if (checkboxes.first().is(':checked')) {
                    checkboxes.attr('checked', '');
                } else {
                    checkboxes.attr('checked', 'checked');
                }
            });

            if (cb) {
                cb();
            }
        }
    });
}

function preload_() {
    if (_panel_side)
        all_parameters_provided = true;

    set_ui_display();
    $('#projects option[value=' + _project_id + ']').attr('selected', 'selected');
    $('#display_by_selector option[value=' + display_by + ']').attr('selected', 'selected');
    $('#projects').change();
}

function get_impositions() {
    var project_id_ = $('#projects').val();
    if (project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "get_impos=1&projectId=" + project_id_,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#impositions').empty().append('<option value="0">Imposition</option>' + r);

            if (preload) {
                $('#impositions option[value=' + _imposition_id + ']').attr('selected', 'selected');
                $('#sides option[value=' + _panel_side + ']').attr('selected', 'selected');
                $('#impositions').change();
            } else {
                check_if_can_submit();
            }
        }
    });
}

function get_scatters() {
    var project_id_ = $('#projects').val();
    if (project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "get_scatters=1&projectId=" + project_id_,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#scatters').empty().append('<option value="0">Scatter</option>' + r);

            if (preload) {
                $('#scatters option[value=' + _scatter_id + ']').attr('selected', 'selected');
                $('#sides option[value=' + _panel_side + ']').attr('selected', 'selected');
                $('#scatters').change();
            } else {
                check_if_can_submit();
            }
        }
    });
}

function get_components() {
    var project_id_ = $('#projects').val();
    if (project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "projectId=" + project_id_,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#components').empty().append('<option value="0">Component</option>' + r);

            if (preload) {
                $('#components option[value=' + _component_id + ']').attr('selected', 'selected');
                $('#components').change();
            } else {
                check_if_can_submit();
            }
        }
    });
}

$('.process_print').click(function () {
    var annos_to_show_on_list = [];
    var never_proofed_to_show_on_list = [];
    var all_cps_rows = $('.card_panel_side_wrapper');
    var type_print = ($(this).attr('id') == 'csv_visible') ? 'csv' : 'print';
    var additional_requests_to_show_on_list = $('.additional_request:visible');
    var card_panel_source_map = {};
    var doNotProofCPSs = [];

    all_cps_rows.each(function () {
        var that_cps_row = $(this);
        var visible_annos = that_cps_row.find('.annotation:visible:not(.anno-dnp)');
        var unique_str_of_div = that_cps_row.attr('id');

        if (visible_annos.length == 0) {
            if (!unique_str_of_div) return true; // to do hack for is common
            // if it has no visible annos and has never been proofed, we need to show it always
            // unless the status is to see the common card
            if (that_cps_row.find('.cps_proof_status').text().toLowerCase().indexOf('common') >= 0) return true;
            var current_cps = anno_center.card_panel_sides[unique_str_of_div];
            if (!current_cps.composed && current_cps.card_active == true) {
                never_proofed_to_show_on_list.push(current_cps.topps_card_id + "-" + current_cps.card_panel_code + "-" + current_cps.card_panel_side + "-" + current_cps.card_panel_id);
            }
        }

        visible_annos.each(function () {
            var anno_id = $(this).attr('id').split('_').pop();
            annos_to_show_on_list.push(anno_id);
        });

        var source_info = that_cps_row.find('span.source_info');
        if (source_info.length && source_info.text()) {
            card_panel_source_map[that_cps_row.attr('id')] = source_info.text();
        }

        if (that_cps_row.find('.card_do_not_proof').length > 0) {
            if (unique_str_of_div) {
                let current_cps = anno_center.card_panel_sides[unique_str_of_div];

                if (current_cps) {
                    doNotProofCPSs.push(`${current_cps.topps_card_id}-${current_cps.card_panel_code}-${current_cps.card_panel_side}`)
                }
            }
        }
    });

    if (annos_to_show_on_list.length == 0 && never_proofed_to_show_on_list.length == 0 && additional_requests_to_show_on_list.length == 0) {
        alert('No annotations viewable and zero never proofed cps to print.');
        return;
    }

    var annos_json = JSON.stringify(annos_to_show_on_list);
    var never_proofed_json = JSON.stringify(never_proofed_to_show_on_list);
    var do_not_proof_json = JSON.stringify(doNotProofCPSs);
    var stats = JSON.stringify({
        num_rejected: anno_center.num_rejected,
        current_proof_round: anno_center.current_proof_round,
        num_never_proofed: anno_center.num_never_proofed
    });
    var card_panel_source_info_json = JSON.stringify(card_panel_source_map);

    var type_print_ex = '';
    if (type_print == 'csv')
        type_print_ex = '&csv=1';

    var site;

    if (display_by == 'imposition')
        site = encodeURI("AnnotationCenter_printable.php?project_id=" + anno_center.project_id + "&imposition_id=" + anno_center.imposition_id + "&card_panel_code=&card_panel_side=" + anno_center.side + "&proofed_by_type=imposition&proofed_by_ident=" + anno_center.imposition.name + "&num_cps_in_group=" + anno_center.num_panel_sides + "&anno_json_arr=" + annos_json + "&never_proofed_json_arr=" + never_proofed_json + "&stats=" + stats + type_print_ex + "&doNotProofCPS=" + do_not_proof_json);
    else if (display_by == 'scatter')
        site = encodeURI("AnnotationCenter_printable.php?project_id=" + anno_center.project_id + "&card_panel_code=&card_panel_side=" + anno_center.side + "&proofed_by_type=scatter&proofed_by_ident=" + anno_center.scatter.job_name + "&anno_json_arr=" + annos_json + "&never_proofed_json_arr=" + never_proofed_json + "&stats=" + stats + type_print_ex + "&doNotProofCPS=" + do_not_proof_json);
    else
        site = encodeURI("AnnotationCenter_printable.php?project_id=" + anno_center.project_id + "&card_panel_code=" + anno_center.panel_code + "&card_panel_side=" + anno_center.side + "&proofed_by_type=" + anno_center.group_type + "&proofed_by_ident=" + anno_center.unique_group_type + "&anno_json_arr=" + annos_json + "&never_proofed_json_arr=" + never_proofed_json + "&stats=" + stats + type_print_ex + "&doNotProofCPS=" + do_not_proof_json);

    var $form = $('<form method="post" action="' + site + '"/>');
    var $sourcePanelInput = $('<input type="hidden" name="card_panel_source_info_json" />');
    $sourcePanelInput.val(card_panel_source_info_json);
    $form.append($sourcePanelInput);
    $form.append($('<input id="submit_printable_form" type="submit" name="submit" value="Submit" />'));
    $('body').append($form);
    $('#submit_printable_form').trigger('click');
});

$('#components').change(function () {
    var id = $(this).val();
    $('#subsets_boards').empty();
    if (id == 0) {
        return;
    }

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "componentId=" + id,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#subsets_boards').empty().append('<option value="0">Subset & Board</option>' + r);

            if (preload) {
                $('#subsets_boards option[value=' + _group_type_and_group_type_unique + ']').attr('selected', 'selected');
                $('#subsets_boards').change();
            } else {
                check_if_can_submit();
            }
        }
    });
});

$('#subsets_boards').change(function () {
    var group_str = $(this).val();
    var component_id = $('#components').val();
    $('#panels').empty();

    if (group_str == 0 || component_id == 0) {
        return;
    }

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "panelSelectGroupId=" + group_str + "&buildPanelSelectAnyComponent=" + component_id,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#panels').empty().append('' + r);

            if (preload) {
                $('#panels option[value=' + _panel_code + ']').attr('selected', 'selected');
                $('#sides option[value=' + _panel_side + ']').attr('selected', 'selected');
            }

            check_if_can_submit();
        }
    });
});

$('.anno_verification').live('change', function () {
    var verify = 0;
    var id = $(this).parent().attr('id').split('_').pop();
    if ($(this).is(':checked')) verify = 1;

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "verify_annotation=" + id + "&verified_by=" + userID + "&verify=" + verify,
        dataType: "json",
        success: function (data) {
            refresh_cpsides_and_replace(data);
            filter_annotations_on_page();
        }
    });
});

$('#add_stets').click(function () {
    var comment_txt = $('#stet_text').val().trim();
    var anno_ids = "";
    var annos_chked = $('.annotation_chk:checked');

    if (!comment_txt) {
        alert('Please enter a stet reason.');
        return;
    }

    if (!annos_chked.length) {
        alert('Please select annotations to stet.');
        return;
    }

    history_latest_stets_added = [];
    $('#undo_stets').hide();

    annos_chked.each(function () {
        anno_ids += $(this).parent().attr('id').split('_').pop() + ",";
    });

    anno_ids = anno_ids.substr(0, anno_ids.length - 1);
    comment_txt = encodeURIComponent(comment_txt);

    display_loading_popup();

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "add_batch_stet=" + anno_ids + "&user_id=" + userID + "&comment_text=" + comment_txt,
        dataType: "json",
        success: function (data) {
            remove_loading_popup();
            refresh_cpsides_and_replace(data.new_cps_arr);
            history_latest_stets_added = data.new_stets_arr;

            if (history_latest_stets_added.length > 0) $('#undo_stets').show();

            filter_annotations_on_page();
        }
    });
});

$('#add_comments').click(function () {
    var comment_txt = $('#comment_text').val();
    var annos_chked = $('.annotation_chk:checked:visible');
    var cps_chked = $('.cps_chk:checked:visible');
    var has_error = false;

    $('#undo_comments').hide();
    history_latest_coms_added = [];

    if (comment_txt == "" && annos_chked.length == 0 && cps_chked.length == 0) {
        alert('Please select annotations to comment');
        return;
    }

    /* SETUP COMMENTS FOR ANNOTATIONS */
    var anno_ids = get_checked_annotations_id_str(annos_chked);
    /* END SETUP FOR ANNOTATIONS */

    /* SETUP COMMENTS FOR CARD PANEL SIDES */
    var for_cps = [];
    cps_chked.each(function () {
        var cps_wrap_id_arr = $(this).parent().parent().attr('id').split('-');
        for_cps.push({'card_panel_id': cps_wrap_id_arr[0], 'card_panel_side': cps_wrap_id_arr[1]});
        var this_cps = find_cps(cps_wrap_id_arr[0], cps_wrap_id_arr[1]);
        if (!this_cps || this_cps.status != 'NP') {
            alert('Error: Card panels sides can only be commented on if they have never been proofed. Changes NOT saved.');
            has_error = true;
            return false;
        }
    });
    /* END SET FOR CARD PANEL SIDES */

    if (has_error) {
        return;
    }

    var anno_ids_ = JSON.stringify({'for_annotations': anno_ids, 'for_card_panel_sides': for_cps});
    anno_ids_ = encodeURIComponent(anno_ids_);
    comment_txt = encodeURIComponent(comment_txt);

    display_loading_popup();

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "add_batch_comment=" + anno_ids_ + "&user_id=" + userID + "&comment_text=" + comment_txt,
        dataType: "json",
        success: function (data) {
            refresh_after_dependent_add(data.for_annotations, 'comment');

            filter_annotations_on_page();

            $.each(data.for_card_panel_sides, function () {
                var new_ = $.extend({}, new card_panel_side_comment(), this);
                $('#' + new_.card_panel_id + '-' + new_.card_panel_side).find('.cps_comments').append(new_.get_row());
            });

            remove_loading_popup();

            annos_chked.attr('checked', false);
            cps_chked.attr('checked', false);
        }
    });
});

$('#display_by_selector').change(function () {
    display_by = $(this).val();

    if (display_by == 'imposition') {
        get_impositions();
    } else if (display_by == 'scatter') {
        get_scatters();
    } else {
        get_components();
    }

    set_ui_display();
});

$('#undo_comments').click(function () {
    var holder = $('<div><b>Comments to be deleted</b> <br/></div>');
    var items = $('<ul/>');
    $.each(history_latest_coms_added, function () {
        items.append('<li>' + this.comment + '</li>');
    });

    holder.append(items);

    $('#undo_comments_confirm_wrapper').append(holder).append('<a id="undo_comments_confirm" class="button2" href="javascript:;" title="">Undo comments</a>');
    $('#undo_comments_confirm_launcher').trigger('click');
});

$('.delete_annotation_comment').live('click', function () {
    delete_comment($(this).closest('.comment').attr('id').split('_').pop());
});

$('.delete_cps_comment').live('click', function () {
    if (confirm('Are you sure?')) {
        var cps_comment_id = $(this).closest('.cps_comment').attr('id').split('_').pop();
        $.post(
            'class.MiscProof.php',
            {delete_cps_comment: cps_comment_id},
            function (result) {
                $('#cpscomment_' + cps_comment_id).remove();
            }
        )
    }
});

$('#undo_stets').click(function () {
    var holder = $('<div><b>Stets to be deleted</b> <br/></div>');
    var items = $('<ul/>');
    $.each(history_latest_stets_added, function () {
        items.append('<li>' + this.note + '</li>');
    });

    holder.append(items);

    $('#undo_stets_confirm_wrapper').append(holder).append('<a id="undo_stets_confirm" class="button2" href="javascript:;" title="">Undo stets</a>');
    $('#undo_stets_confirm_launcher').trigger('click');
});

$('#undo_stets_confirm').live('click', function () {

    var his_anno = JSON.stringify(history_latest_stets_added);

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "undo_batch_stets_anno_center=" + his_anno,
        dataType: "json",
        success: function (data) {
            //console.log(data); return;
            refresh_cpsides_and_replace(data.new_cps_arr);
            filter_annotations_on_page();

            history_latest_stets_added = [];
            $('#undo_stets').hide();
            $('#undo_stets_confirm_wrapper').empty().append('Stets deleted');
        }
    });
});

$('.annotation').live('mouseover mouseout', function (event) {
    if (event.type == 'mouseover') {
        $(this).find('.anno_notifiers').show();
    } else {
        $(this).find('.anno_notifiers').hide();
    }
});

$('#minimize_annotation_queue').live('click', function () {
    $('#anno_queue_table').fadeOut();
    $('#stet_checked').fadeOut();
    $('#instant_checked').fadeOut();
    $(this).attr('id', 'maximize_annotation_queue');
});

$('#maximize_annotation_queue').live('click', function () {
    $('#anno_queue_table').fadeIn();
    $('#stet_checked').fadeIn();
    $('#instant_checked').fadeIn();
    $(this).attr('id', 'minimize_annotation_queue');
});

$('#subset_details_link').click(function () {
    if (anno_center && anno_center.details_link)
        window.open(anno_center.details_link);
});

$('#refresh_licensors').click(function () {
    var that_button = $(this);

    if (display_by == 'imposition' || display_by == 'subset_board') {
        var that_button_old_src = that_button.attr('src');
        that_button.attr('src', '../images/spinner.gif');
        var proof_ids = [];
        $('.ps_list_row').each(function () {
            proof_ids.push($(this).attr('id').split('_').pop());
        });
        $.get(
            "../includes/class.LicensorHelper.php",
            {api_req: 1, refresh_all_in_proofs: proof_ids.join(',')},
            function () {
                that_button.attr('src', that_button_old_src);
            }
        );
    } else {
        alert('This can only be used on subset, board, or imposition proofs.');
        return;
    }
});

$('#impositions').change(function () {
    check_if_can_submit();
});

$('#scatters').change(function () {
    check_if_can_submit();
});

$('#projects').change(function () {
    var id = $(this).val();
    if (id == 0) {
        return;
    }

    if (display_by == 'imposition') {
        $('#impositions').empty();
        get_impositions();
    } else if (display_by == 'scatter') {
        $('#scatters').empty();
        get_scatters();
    } else {
        $('#components').empty();
        get_components();
    }
});

$('#undo_comments_confirm').live('click', function () {
    var his_anno = JSON.stringify(history_latest_coms_added);

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "undo_batch_comments_anno_center=" + his_anno,
        dataType: "json",
        success: function (data) {
            refresh_cpsides_and_replace(data.new_cps_arr);
            filter_annotations_on_page();

            history_latest_coms_added = [];
            $('#undo_comments').hide();
            $('#undo_comments_confirm_wrapper').empty().append('Comments deleted');
        }
    });
});

$('#undo_annotations_confirm').live('click', function () {
    var his_anno = JSON.stringify(history_latest_annos_added);

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "undo_batch_annotations_anno_center=" + his_anno,
        dataType: "json",
        success: function (data) {
            refresh_cpsides_and_replace(data.new_cps_arr);
            filter_annotations_on_page();

            history_latest_annos_added = [];
            $('#undo_annotations').hide();
            $('#undo_annotations_confirm_wrapper').empty().append('Annotations deleted');
        }
    });
});

$('#undo_annotations').click(function () {
    var holder = $('<div><b>Annotations to be deleted</b> <br/></div>');
    var items = $('<ul/>');
    $.each(history_latest_annos_added, function () {
        items.append('<li>' + this.annotation + '</li>');
    });

    holder.append(items);

    $('#undo_annotations_confirm_wrapper').append(holder).append('<a id="undo_annotations_confirm" class="button2" href="javascript:;" title="">Undo annotations</a>');
    $('#undo_annotations_confirm_launcher').trigger('click');
});

$('#verify_annotations').click(function () {
    var cc = confirm('You believe that these annotations have been executed and re-ripped and your cards have been corrected. THIS IS NOT A STET.');
    if (cc !== true) return;

    var note_txt = $.trim($('#verify_anno_note').val());
    var annos_chked = $('.annotation_chk:checked:visible');

    if (!annos_chked.length) {
        alert('Please select annotations to verify.');
        return;
    }

    if (!note_txt) {
        alert('Please provide a note stating why these annotations are being verified.');
        return;
    }

    var anno_ids = get_checked_annotations_id_str(annos_chked).split(',');

    var anno_ids_ = JSON.stringify(anno_ids);
    anno_ids_ = encodeURIComponent(anno_ids_);
    note_txt = encodeURIComponent(note_txt);

    display_loading_popup();

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "from_ac=1&verify_selected_annotations_admin=" + anno_ids_ + "&note_text=" + note_txt,
        dataType: "json",
        success: function (data) {
            remove_loading_popup();
            refresh_cpsides_and_replace(data['card_panel_sides']);
            filter_annotations_on_page();

            if (data.hasOwnProperty('messages')
                && data.messages
                && data.messages.length) {
                alert(data.messages.join('\n'));
            }
        }
    });
});

function setIsMaster(isMaster) {
    let annos_chked = $('.annotation_chk:checked:visible')

    if (!annos_chked.length) {
        alert('Please select the annotations you want the master flag applied to.')
        return
    }

    let anno_ids = get_checked_annotations_ids(annos_chked)
    display_loading_popup()

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: {
            set_is_master_on_annotations: isMaster,
            annotation_ids: anno_ids,
        },
        dataType: "json",
        success: function (updated_annotations) {
            $.each(annos_chked, function () {
                var that_anno_chked = $(this);
                var that_anno_wrap = that_anno_chked.parent();
                var that_anno_id = that_anno_wrap.attr('id').split('_').pop();

                var $cps_wrap = that_anno_wrap.closest('.card_panel_side_wrapper');
                var cps_ident = $cps_wrap.attr('id').split('-');
                var cps_side = cps_ident.pop();
                var cps_id = cps_ident.pop();
                var cps = find_cps(cps_id, cps_side);

                var cps_anno = cps.get_anno_by_id(that_anno_id)
                cps_anno.update_annotation_with_details_with_master(isMaster)

                that_anno_wrap.find('.is_master_anno').remove()
                let $annoCat = that_anno_wrap.find('.anno_category')

                if (isMaster) {
                    $(`<b class="is_master_anno with_spacer">MASTER</b>`).insertBefore($annoCat)
                }

                that_anno_chked.attr('checked', false);

                if (updated_annotations.hasOwnProperty(that_anno_id)) {
                    that_anno_wrap.find('.annotation_txt').not('.comment_txt').text(updated_annotations[that_anno_id]['annotation']);
                }
            });

            remove_loading_popup();
        }
    });
}

$('#set_is_master').click(function () {
    setIsMaster(1)
});

$('#set_is_not_master').click(function () {
    setIsMaster(0)
});

$('#set_category').click(function () {
    var selected_category = +annoCategoriesCurrentParent;

    let errors = []

    if (!selected_category) {
        errors.push('Please select a category.')
    }

    if (selected_category && annoCategories.hasOwnProperty(selected_category)) {
        selectedCategory = annoCategories[selected_category]

        if (selectedCategory.name === 'Normal') {
            errors.push("Please select a category.")
        }
    }

    if (selected_category && annoCategoriesByParent.hasOwnProperty(selected_category)) {
        errors.push("Please select a lower level category.")
    }

    var annos_chked = $('.annotation_chk:checked:visible');

    if (!annos_chked.length) {
        errors.push('Please select the annotations you want the category applied to.')
    }

    if (errors.length) {
        alert(errors.join('\n'))
        return
    }

    let selected_category_name = ''

    if (annoCategories.hasOwnProperty(selected_category)) {
        selected_category_name =  annoCategories[selected_category].name

        if (annoCategories[selected_category].hasOwnProperty('full_path_name')) {
            selected_category_name =  annoCategories[selected_category].full_path_name
        }
    }

    if (selected_category_name === 'Normal') {
        selected_category_name = '';
    }

    var anno_id_comma_str = get_checked_annotations_id_str(annos_chked);
    anno_id_comma_str = encodeURIComponent(anno_id_comma_str);
    display_loading_popup();

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "set_category_on_annotations=" + anno_id_comma_str + "&user_id=" + userID + "&selected_category=" + selected_category,
        dataType: "json",
        success: function (updated_annotations) {
            $.each(annos_chked, function () {
                var that_anno_chked = $(this);
                var that_anno_wrap = that_anno_chked.parent();
                var that_anno_id = that_anno_wrap.attr('id').split('_').pop();

                var $cps_wrap = that_anno_wrap.closest('.card_panel_side_wrapper');
                var cps_ident = $cps_wrap.attr('id').split('-');
                var cps_side = cps_ident.pop();
                var cps_id = cps_ident.pop();
                var cps = find_cps(cps_id, cps_side);

                var cps_anno = cps.get_anno_by_id(that_anno_id);
                cps_anno.update_annotation_with_details_with_category(selected_category, selected_category_name);

                that_anno_wrap.find('.anno_category').text(selected_category_name);

                that_anno_chked.attr('checked', false);
                if (updated_annotations.hasOwnProperty(that_anno_id)) {
                    that_anno_wrap.find('.annotation_txt').not('.comment_txt').text(updated_annotations[that_anno_id]['annotation']);
                }
            });

            onRemoveAnnoCategory()
            remove_loading_popup()
        }
    });
});

$('#add_annotations').click(function () {
    var anno_xt = $('#annotation_text').val();
    var cps_chked = $('.cps_chk:checked');
    var cps_ = [];
    history_latest_annos_added = [];
    $('#undo_annotations').hide();

    if (anno_xt == "" || cps_chked.length == 0) {
        alert('Please select card panel sides to annotate');
        return;
    }

    var never_proofed_selected = [];

    cps_chked.each(function () {
        var that_ = $(this);
        var a = that_.parent().parent().attr('id').split('-');
        cps_.push({project_code: anno_center.project_code, card_panel_id: a[0], card_panel_side: a[1]});
        var cps_wrap = that_.closest('.card_panel_side_wrapper');
        var status_ = cps_wrap.find('.cps_proof_status');
        if (status_.hasClass('NP')) {
            never_proofed_selected.push(that_);
        }
    });

    /*if (never_proofed_selected.length > 0) {
        alert('You cannot add annotations to never proofed card panel sides from the Annotation Center. Please use the Annotation Entry screen.');
        return;
    }*/

    var cps_str = JSON.stringify(cps_);
    anno_xt = encodeURIComponent(anno_xt);

    display_loading_popup();

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "add_batch_annotations_anno_center=" + cps_str + "&user_id=" + userID + "&annotation_text=" + anno_xt,
        dataType: "json",
        success: function (data) {
            remove_loading_popup();
            refresh_cpsides_and_replace(data.new_cps_arr);
            history_latest_annos_added = data.new_annotations_arr;

            if (history_latest_annos_added.length > 0)
                $('#undo_annotations').show();

            filter_annotations_on_page();
        }
    });
});

$("#instant_checked").live('click', function () {
    hide_options();

    var checked = $('.anno_queue_chk:checked:visible');

    if (!$(checked).length) {
        alert('Error: No queued annotations selected');
        show_options();
        return;
    }

    var cps_arr = {
        'is_anno_queue_id_arr': true,
        'anno_queue_id_arr': []
    };

    var error = false;

    $(checked).each(function () {
        var that_checkbox = $(this);
        var that_row = that_checkbox.closest('tr');
        var status_str_td = that_row.find('.cps_status_str_');

        if (status_str_td.length > 0 && status_str_td.text().toLowerCase().indexOf('never proofed') != -1)
            error = true;

        cps_arr.anno_queue_id_arr.push(that_row.attr('id').split('_').pop());
    });

    if (error) {
        alert('Error: Never proofed CPS cannot be placed into a robot proof set.');
        show_options();
        return;
    }

    var query_str = JSON.stringify(cps_arr);

    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.MiscProof.php",
        data: "create_robot_from_cps_list=" + query_str,
        dataType: "text",
        success: function (data) {
            window.location.reload();
        }
    });
});

$("#stet_checked").live('click', function () {
    hide_options();

    var checked = $('.anno_queue_chk:checked:visible');

    if (!$(checked).length) {
        alert('Error: No queued annotations selected');
        show_options();
        return;
    }

    var anno_q_id_arr = [];

    $(checked).each(function () {
        anno_q_id_arr.push($(this).closest('tr').attr('id').split('_').pop());
    });

    var query_str = JSON.stringify(anno_q_id_arr);

    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.MiscProof.php",
        data: "stet_annos_in_queue=" + query_str + '&user_id=' + userID,
        dataType: "text",
        success: function (data) {
            window.location.reload();
        }
    });
});

$("#open_pickup_source_report").click(function () {
    let toppsCardIds = []

    $('div.card_panel_side_wrapper > span.cps_info > input.cps_chk:checked:visible').each(function() {
        let $thatCheck = $(this)
        let $thisCPSWrapper = $thatCheck.parent().parent()
        let tcid = $thisCPSWrapper.find('span.topps_card_id').text().trim()
        toppsCardIds.push(tcid)
    })

    let toppsCardIdsText = toppsCardIds.join(',')
    window.open(`pickupSourceReport.php?projectId=${anno_center.project_id}&groupSourcesBy=Single+List&sourceStatus=any&pickupStatus=any&includeToppsCardID=${toppsCardIdsText}&submit=Load+Project`)
});

function setup_anno_center() {
    $('#card_panel_sides').empty();
    $('#proof_sets_table tbody').empty();
    annotation_templates_used_in_group = {};
    categories_used_in_group = {};

    var cat_filter = $('#new_anno_cat_filter');
    cat_filter.hide();
    cat_filter.empty();

    var temps_filter = $('#new_anno_temp_filter');
    temps_filter.hide();
    temps_filter.empty();

    //DEV
    var images_name = [];
    var side_disp = 'FR';
    var subset_name = '';

    $.each(anno_center.card_panel_sides, function (k, v) {
        add_or_replace_cps(k, v, 'add');
        //DEV
        if(v.card_panel_side != 'BK'){
            subset_name = v.project_code+'_'+v.topps_card_id+'_'+side_disp, v.subset_name;
            images_name.push(v.project_code+'_'+v.topps_card_id+'_'+side_disp);
        }
    });

    if(images_name.length > 0){confirmNeverProof( images_name, subset_name); } //DEV


    var ps_shown = 0;

    $.each(anno_center.proof_sets, function (k, v) {
        var tbody_tr = $('<tr class="ps_list_row" id="psid_' + v.id + '"></tr>')
            .append('<td class="view_in_archive"><a target="_blank" href="getProofSetAnnotations.php?id=' + v.id + '"><img width="16" title="View Proofset in Archive" src="../images/arrow_curve.png"></a></td>')
            .append('<td>' + v.file_name + '</td>')
            .append('<td class="cps_in_proof">' + v.num_cps + '</td>')
            .append('<td class="dt_checked_in_str">' + v.date_time_checked_in_str + '</td>')
            .append('<td class="checked_in_by_str">' + v.checked_in_by_str + '</td>');

        $('#proof_sets_table tbody').append(tbody_tr);

        ps_shown++;
    });

    filter_annotations_on_page();

    if (ps_shown > 0)
        $('#proof_sets_wrapper').css({display: 'inline'});

    display_cats_and_temps(cat_filter, temps_filter);

    var cat_options = cat_filter.find('option');
    var last_option = cat_options.last();
    if (cat_options.length == 2 && last_option.text() == 'Uncategorized')
        last_option.attr('selected', 'selected');
}

function display_cats_and_temps(cat_filter, temps_filter) {
    var cats_shown = 0;
    var templates_shown = 0;

    $.each(categories_used_in_group, function (k, v) {
        var cat = find_anno_cat(k);
        if (cat) {
            var nm = (cat.name == 'Normal') ? 'Uncategorized' : cat.name;
            cat_filter.append('<option value="' + cat.id + '">' + nm + '</option>');
            cats_shown++;
        }
    });

    cat_filter.append('<option value="99">RETOUCHING ALL:</option>');
    cats_shown++;

    if (cats_shown != 0) {
        cat_filter.prepend('<option selected="selected" value="">Categories</option>');
        cat_filter.show();
    }

    $.each(annotation_templates_used_in_group, function (k, v) {
        var temp = find_anno_temp(k);
        if (temp) {
            temps_filter.append('<option value="' + temp.id + '">' + temp.name + '</option>');
            templates_shown++;
        }
    });

    if (templates_shown != 0) {
        temps_filter.prepend('<option selected="selected" value="">Standard Annos</option>');
        temps_filter.show();
    }
}

function get_commons_for_proof_sets(cb = null) {
    if (anno_center.group_type != 'subset') {
        if (cb) {
            cb();
        }

        return;
    }

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "get_commons_for_proof_sets=1&subset_id=" + anno_center.unique_group_type + "&panel_code=" + anno_center.panel_code + "&panel_side=" + anno_center.side,
        dataType: "json",
        success: function (common_card_panel_sides_arr) {
            var last_common = null;
            $.each(common_card_panel_sides_arr, function () {
                var cps_ = $('<div class="card_panel_side_wrapper" style="background-color: #fde8e3;"><span class="cps_info"><input disabled="disabled" type="checkbox"></span><span class="topps_card_id">' + this.topps_card_id + '</span><span class="card_panel_code">' + this.card_panel_code + '</span><span class="card_panel_side">' + this.card_panel_side + '</span><span class="cps_proof_status">' + this.cps_status_str + '</span></div>');
                var annotations_ = $('<ol class="annotations"></ol>');
                $.each(this.annotations, function () {
                    annotations_.append('<li id="annotation_' + this.id + '" class="annotation "><input type="checkbox" disabled="disabled"><span class="anno_prefix_notifiers"></span><span class="anno_dt_added"></span> <span class="anno_updated_by"></span> <span class="annotation_txt">' + this.annotation + '</span></li>');
                });
                cps_.append(annotations_);
                $('#card_panel_sides').prepend(cps_);
                last_common = this.topps_card_id;
            });
            if (last_common != null) {
                $('.card_panel_side_wrapper').each(function () {
                    var that_wrap = $(this);
                    var cps_status_wrap = that_wrap.find('.cps_proof_status');
                    if (cps_status_wrap.length && cps_status_wrap.hasClass('NP')) {
                        cps_status_wrap.text('See common card ' + last_common);
                    }
                });
            }

            if (cb) {
                cb();
            }
        }
    });
}

function display_loading_popup(message) {
    var loading_message = message || "Loading...";

    var popup_html = $('<div/>')
        .append('<img style="width: 16px;" id="prc_loading" src="../images/spinner.gif"/>')
        .append("&nbsp;&nbsp;<b>" + loading_message + "</b>");

    $.fancybox(
        popup_html.html(),
        {
            'autoDimensions': false,
            'width': 175,
            'height': 45,
            'modal': true
        }
    );
}

function remove_loading_popup() {
    setTimeout(function () {
        $.fancybox.close();
    }, 200);
}

function hide_options() {
    $('#anno_checked').hide();
    $('#instant_checked').hide();
    $('#loading_spinner_anno_queue').show();
    $('#stet_checked').hide();
}

function show_options() {
    $('#anno_checked').show();
    $('#instant_checked').show();
    $('#stet_checked').show();
    $('#loading_spinner_anno_queue').hide();
}

function get_checked_annotations_id_str(annos_chked) {
    var anno_ids = "";

    annos_chked.each(function () {
        anno_ids += $(this).parent().attr('id').split('_').pop() + ",";
    });

    anno_ids = anno_ids.substr(0, anno_ids.length - 1);
    return anno_ids;
}

function get_checked_annotations_ids(annos_chked) {
    let anno_ids = []

    annos_chked.each(function () {
        anno_ids.push(+$(this).parent().attr('id').split('_').pop())
    });

    return anno_ids
}

function refresh_after_dependent_add(data, type) {
    $.each(data, function () {
        refresh_after_dependent_add_single(this, type);
    });

    if (lastSourceList) {
        sourceListDisplay(lastSourceList);
    } else {
        showSources();
    }
}

function refresh_after_dependent_add_single(com_this, type) {
    $.each(anno_center.card_panel_sides, function (k, v) {
        $.each(this.annotations, function () {
            if (this.id == com_this.annotation_id) {

                if (type == 'comment') {
                    this.add_comment(com_this);
                    this.has_comments = true;
                } else if (type == 'stet') {
                    this.is_stetted = true;
                    this.add_stet(com_this);
                }

                refresh_cps(k);
                return false;
            }
        });
    });
}

function find_cps(card_panel_id, card_panel_side) {
    var cps = null;

    $.each(anno_center.card_panel_sides, function () {
        if (this.card_panel_id == card_panel_id
            && this.card_panel_side == card_panel_side) {
            cps = this;
            return false;
        }
    });

    return cps;
}

function refresh_cpsides_and_replace(cpsides) {
    $.each(cpsides, function () {
        var new_cps_this = this;
        $.each(anno_center.card_panel_sides, function (k, v) {
            if (v.card_panel_id == new_cps_this.card_panel_id && v.card_panel_side == new_cps_this.card_panel_side) {
                add_or_replace_cps(k, new_cps_this, 'replace');
            }
        });
    });
}

function refresh_cps(cps_key) {
    var cps_obj = anno_center.card_panel_sides[cps_key];
    $('#' + cps_obj.card_panel_id + '-' + cps_obj.card_panel_side).replaceWith(cps_obj.get_cps_display_row());
}

function add_or_replace_cps(cps_key, new_cps, type) {
    anno_center.card_panel_sides[cps_key] = $.extend({}, new card_panel_side(), new_cps);
    anno_center.card_panel_sides[cps_key].unique_str = cps_key;
    anno_center.card_panel_sides[cps_key].add_annotations();
    anno_center.card_panel_sides[cps_key].add_comments();

    if (type === 'replace') {
        $('#' + new_cps.card_panel_id + '-' + new_cps.card_panel_side).replaceWith(anno_center.card_panel_sides[cps_key].get_cps_display_row());
    } else {
        $('#card_panel_sides').append(anno_center.card_panel_sides[cps_key].get_cps_display_row());
    }
}

function get_subset_board_group_info() {
    var group_arr_ = $('#subsets_boards').val().split('_');

    return {
        'project_id': $('#projects').val(),
        'component_id': $('#components').val(),
        'panel_code': $('#panels').val(),
        'side': $('#sides').val(),
        'group_type_str': group_arr_[0],
        'group_ident': group_arr_[1]
    };
}

function delete_comment(comment_id) {
    if (confirm('Are you sure?')) {
        $.post(
            'class.MiscProof.php',
            {delete_annotation_comment: comment_id},
            function (result) {
                if (result.hasOwnProperty('error') && result.error) {
                    alert(result.error);
                } else {
                    $('#comment_' + comment_id).remove();

                    $.each(anno_center.card_panel_sides, function (k, v) {
                        var found_comm_in_cps = false;
                        $.each(this.annotations, function () {
                            var comm_k = null;
                            $.each(this.comments, function (c_k, c_v) {
                                if (this.id == comment_id) {
                                    comm_k = c_k;
                                    return false;
                                }
                            });
                            if (comm_k !== null) {
                                this.comments.splice(comm_k, 1);

                                if (this.comments.length > 0) {
                                    this.has_comments = true;
                                } else {
                                    this.has_comments = false;
                                }

                                found_comm_in_cps = true;
                                return false;
                            }
                        });
                        if (found_comm_in_cps) return false;
                    });
                }
            },
            'json'
        )
    }
}


function confirmStaged() {


    var textarea = $('#to_confirm_staged_text');
    var confirmStaged = $('#to_confirm_staged');
    var textareaS = $('#to_staged_text');
    var confirmStagedS = $('#to_staged');
    textarea.val('');
    confirmStaged.text('');
    textarea.hide();
    confirmStaged.hide();

    textareaS.val('');
    confirmStagedS.text('');
    textareaS.hide();
    confirmStagedS.hide();

    var $checkedCps = $('.cps_chk:checked');
    var $checkedAnnos = $('.annotation_chk:checked');

    if ($checkedAnnos.length === 0 && $checkedCps.length === 0) {
        alert('No cards or annotations selected.');
        return;
    }else{
        swal({
            title: "Checking!",
            text: "Please wait.",
            type: "info",
            timer: 90000,
            showConfirmButton: false
            }, function(){
                $('.sweet-alert fieldset textarea').remove();
        });
    }

    var toppsCardIds = new Set();

    $checkedCps.each(function () {
        var $chkA = $(this);
        var $cps = $chkA.closest('.card_panel_side_wrapper');
        var $tcid = $cps.find('span.topps_card_id');

        if ($tcid.length) {
            toppsCardIds.add($tcid.text());
        }
    });


    $checkedAnnos.each(function () {
        var $chkA = $(this);
        var $anno = $chkA.parent();
        var $annoCardSubject = $anno.find('span.anno_card_subject');
        var $cps = $chkA.closest('.card_panel_side_wrapper');
        var $tcid = $cps.find('span.topps_card_id');
        var foundForSubAnno = false;

        if ($annoCardSubject.length) {
            var subjectInfo = $annoCardSubject.text();
            var splitSubjectInfo = subjectInfo.split(' ');

            if (splitSubjectInfo.length >= 2) {
                var subjectNum = +splitSubjectInfo[1].trim();

                if (subjectNum) {
                    var $cpc = $cps.find('span.card_panel_code');
                    var $cpanelSide = $cps.find('span.card_panel_side');

                    if ($tcid.length && $cpc.length && $cpanelSide.length) {
                        toppsCardIds.add($tcid.text() + $cpc.text() + $cpanelSide.text() + subjectNum);
                        foundForSubAnno = true;
                    }
                }
            }
        }

        if (!foundForSubAnno && $tcid.length) {
            if($tcid.text().length <= 4){
                toppsCardIds.add($tcid.text());
            }else{
                toppsCardIds.add($tcid.text());
            }
        }
    });



    var toppsCardIdsStr = Array.from(toppsCardIds).join(',');
    var project = $("#projects option:selected").text();
    var side = $("#sides option:selected").val();
    var panel = $("#panels option:selected").val();
    var subset = $("#subsets_boards option:selected").val();


    if (toppsCardIdsStr.length) {

        $('.sweet-alert fieldset textarea').remove();
        $('.sweet-alert fieldset .edr_links').remove();
        $.ajax({
            type: "GET",
            async: true,
            url: "_actionConfirmStaged.php",
            data: "project="+project+"&id="+toppsCardIdsStr+"&panel="+panel+"&side="+side+"&subset="+subset,
            dataType: "json",
            success: function(msg) {
                if(msg['data'] == ""){

                    swal({
                        title: "Success All Staged!",
                        type: "success",
                        timer: 8000,
                        showConfirmButton: false,
                        showCancelButton: true,
                        }, function(){
                            swal.close();
                    });
                }else{

                    // percent = msg['countP']*100/msg['countT'];
                    percent = msg['countS']*100/msg['totalS'];
                    swal({
                        title: "File(s) Need Attention!",
                        text: msg['count'] + " Not Staged ",// + percent +"%"

                        type: "error",
                        timer: 100,
                        showConfirmButton: false,
                        showCancelButton: true,

                        inputType: 'textarea',
                        inputPlaceholder: '',
                        inputValue: '',
                        }, function(){

                            $('.sweet-alert fieldset textarea').remove();
                            $('.sweet-alert fieldset').append('<textarea id="not_staged_result" name="not_staged_result_class" rows="5" cols="33">'+msg['data']+'</textarea>');
                            $('.sweet-alert p').append('<sapn class="R">'+Math.round(percent)+'%</span>');

                    });

                }
            },error: function (msg) {
                swal({
                    title: "Something happened!",
                    type: "error",
                    text: "Please contact the developers",
                    timer: 8000,
                    showConfirmButton: false,
                    showCancelButton: true,
                    }, function(){
                        $('.sweet-alert fieldset textarea').remove();
                        swal.close();
                });
            }
        });
    }

}

//DEV
$('#show_EDR').click(function (event) {

    var project = $('#projects option:selected').html();
    var subset = $('#subsets_boards option:selected').html();
    var subset_v = $('#subsets_boards option:selected').val();

    $.ajax({
        type: "GET",
        async: true,
        url: "_actionConfirmFileExist.php",
        data: "project="+project+"&subset="+subset_v,
        dataType: "json",
        success: function(msg) {
            if(msg['file'] != ''){
                var  directory = msg['file'];
                window.open(directory,'_blank');
            }else if(msg['files'] != ''){
                swal({
                    title: "Sorry",
                    text: " The EDRs was not found. ",
                    type: "error",
                    timer: 100,
                    showConfirmButton: false,
                    showCancelButton: true,

                    inputType: 'textarea',
                    inputPlaceholder: '',
                    inputValue: '',
                    }, function(){

                        $('.sweet-alert fieldset textarea').remove();
                        $('.sweet-alert fieldset .edr_links').remove();
                        var strappend = '<div class="edr_links"><br/><ul>';
                        $.each( msg['files'], function( key, value ) {
                            if(value.includes('.pdf') == true){
                                strappend+='<li><a href="http://170.55.134.215/'+project+'/'+project+'_EDRs/'+value+'" download="" target="_blank">'+value+'</a><li>';
                            }
                          });
                        strappend += '</ul></div>';
                        $('.sweet-alert fieldset').append(strappend);
                });
            }else{
                swal({
                    title: "Error!",
                    text: "The EDRs not exist.",
                    type: "error",
                    timer: 3000,
                    showConfirmButton: false
                    }, function(){
                        swal.close();
                });
            }

        },error: function (msg) {
            swal({
                title: "Error!",
                text: "The EDRs not exist.",
                type: "error",
                timer: 3000,
                showConfirmButton: false
                }, function(){
                    swal.close();
            });
        }
    });

})

$('#link_OSLE').click(function () {
    let $subsetBoards = $('#subsets_boards')
    let subBoardStr = $subsetBoards.val()

    if (subBoardStr) {
        let subBoardSplit = subBoardStr.split('_')

        if (subBoardSplit.length === 2 && subBoardSplit[0] === 'subset') {
            window.open(`../Dashboard/SubjectListView.php?subsetId=${subBoardSplit[1]}`)
            return
        } else if (subBoardSplit.length === 2 && subBoardSplit[0] === 'board') {
            let $projects = $('#projects')
            let projectId = $projects.val()

            if (projectId) {
                window.open(`../Dashboard/SubjectListView_printable.php?project_id=${projectId}&board=${subBoardSplit[1]}`)
                return
            }
        }
    }

    alert('Only subsets and boards can open in the OSLE.')
})

//DEV
function confirmNeverProof(images, component) {

    var project = $('#projects option:selected').html();

    $.ajax({
        type: "GET",
        async: true,
        url: "_actionConfirmNeverProof.php",
        data: "project="+project+"&component="+component+"&image="+images,
        dataType: "json",
        success: function(msg) {
            $.each(msg, function (index, value) {
                $('.ram_'+value).attr('checked','checked');
            });
        }
    });
}