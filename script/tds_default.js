let debug = false;

var default_project_select = null,
    filtered_once = false,
    to_copy_user_note_id = null,
    pasteable_item_example = $('<li class="paste"><a href="#pasteNote">Paste Note</a></li>'),
    default_right_click_not_selectors = '';

var table_defs_with_custom_handlers = {
    '.project_code_td': 'rightClickProjectCodeTdMenu',
    '.front_td': 'rightClickFrontBackTdMenu',
    '.back_td': 'rightClickFrontBackTdMenu'
};

var $loading_wrap = $('#loading_wrap');
var loadings = {};

$.each(table_defs_with_custom_handlers, function (k, v) {
    createCustomHandler("#main_table_body tr td" + k, v);
    default_right_click_not_selectors += k + ',';
});

createCustomHandler("#main_table_body tr td img.mitc", "rightClickSubsetNameTdMenu", true);

default_right_click_not_selectors = default_right_click_not_selectors.substring(0, default_right_click_not_selectors.length - 1);

var right_click_main_table_body_row_td_handler = function (action, el, pos) {
    if (action == 'addNote') {
        add_note($(el));
    } else if (action == 'linkDashboard') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details.group_type === 'Subset') {
                //window.open('../Dashboard/DashSubsetDetails.php?subsetId=' + details.subset_id, '_blank');
                window.open('../Dashboard/DashProjectDetails.php?projectId=' + details.project_id + "&dashboardViewName=" + encodeURIComponent("My View"), '_blank');
            } else if (details.group_type === 'Imposition') {
                window.open('../Dashboard/DashProjectDetails.php?projectId=' + details.project_id + '&dashboardView=&showByImposition=1', '_blank');
            } else if (details.group_type === 'Board') {
                window.open('../Dashboard/DashSubsetDetails.php?boardId=' + details.board + '&projectId=' + details.project_id + '&showByBoard=1', '_blank');
            }
        });
    } else if (action === 'linkSchedule') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details) {
                if (details.group_type === 'Subset' || details.group_type === 'Board') {
                    window.open(
                        '../Scheduling/projectScheduleStatus.php?projectID=' + details.project_id + '&btnSubmit=Show+Status&rows=',
                        '_blank'
                    );
                } else if (details.group_type === 'Imposition') {
                    alert('Impositions do not have schedules.');
                } else {
                    alert('No link found.');
                }
            }
        });
    } else if (action === 'linkDesignMaster') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details) {
                if (details.group_type === 'Subset') {
                    window.open(
                        '../Scheduling/projectScheduleStatus.php?projectID=' + details.project_id + '&btnSubmit=Show+Status&rows=',
                        '_blank'
                    );
                } else if (details.group_type === 'Board') {
                    alert('Boards to not have design masters.');
                } else if (details.group_type === 'Imposition') {
                    alert('Impositions do not have schedules.');
                } else {
                    alert('No link found.');
                }
            }
        });
    } else if (action === 'linkDataRepository') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details) {
                if (details.group_type === 'Subset') {
                    window.open(
                        `../DataRepository/dataRepositoryReport.php?project=${details.project_id}&component=${details.component_id}-${details.subset_id}&type=&sort_by=cardid&include_xml=true&btnSubmit=Show+Status`,
                        '_blank'
                    );
                } else if (details.group_type === 'Board') {
                    window.open(
                        `../DataRepository/dataRepositoryReport.php?project=${details.project_id}&component=board_${details.board}&type=&sort_by=cardid&include_xml=true&btnSubmit=Show+Status`,
                        '_blank'
                    );
                } else {
                    alert('Data repo link is only enabled for subsets and boards.');
                }
            }
        });
    } else if (action === 'linkOSLE') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details) {
                if (details.group_type === 'Subset') {
                    window.open(
                        '../Dashboard/SubjectListView.php?subsetId=' + details.subset_id,
                        '_blank'
                    );
                } else if (details.group_type === 'Board') {
                    window.open(
                        `../Dashboard/SubjectListView_printable.php?project_id=${details.project_id}&board=${details.board}`,
                        '_blank'
                    );
                } else {
                    alert('OSLE links do not work for impositions.');
                }
            }
        });
    } else if (action == 'linkImageReport') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details.group_type === 'Subset')
                window.open('../Dashboard/SubsetImagesInfo.php?subset_id=' + details.subset_id, '_blank');
            else if (details.group_type === 'Board')
                window.open(`../Dashboard/SubsetImagesInfo.php?viewType=board&project_id=${details.project_id}&board=${details.board}`, '_blank');
            else
                alert('Impositions  do not have image reports.');
        });
    } else if (action === 'linkJJ') {
        window.open('forwardToJobJacket.php?tdsRowId=' + $(el).closest('tr').attr('id').split('_').pop(), '_blank');
    } else if (action == 'linkAnnotationCenter') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details.group_type === 'Subset') {
                window.open(
                    '../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id=' + details.project_id +
                    '&component_id=' + details.component_id +
                    '&group_type=subset&group_type_unique=' + details.subset_id,
                    '_blank'
                );
            } else if (details.group_type === 'Board') {
                window.open(
                    '../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id=' + details.project_id +
                    '&component_id=' + details.component_id + '&group_type=board&group_type_unique=' + details.board,
                    '_blank'
                );
            } else if (details.group_type === 'Imposition') {
                if (details.imposition_id) {
                    window.open(
                        '../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id=' + details.project_id +
                        '&display_by=imposition&imposition_id=' + details.imposition_id,
                        '_blank'
                    );
                } else {
                    alert('Please link this row to an imposition to use this feature.');
                }
            }
        });
    } else if (action == 'getDesignMaster') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details.group_type === 'Subset') {
                var show_dm = new show_dm_images_for_subset(details.subset_id, '', false);
            } else if (details.group_type === 'Board') {
                alert('No design masters for boards.')
            } else if (details.group_type === 'Imposition') {
                alert('No design masters for impositions.');
            }
        });
    } else if (action == 'linkToImpo') {
        var selectedRow = $(el).closest('tr');
        var selectedRowId = selectedRow.attr('id').split('_').pop();
        get_row_research_details(selectedRow, function (details) {
            if (details.group_type === 'Subset' || details.group_type === 'Board') {
                alert('Subsets and boards cannot be linked to impositions');
            } else {
                if (parseInt(details.imposition_id)) {
                    if (confirm("This row has already been linked to an imposition. Do you want to unlink it?")) {
                        $.ajax({
                            type: "GET",
                            url: "API_Row.php",
                            data: "unlinkRowToImposition=" + details.id,
                            dataType: "html",
                            success: function (newRow) {
                                replace_row(newRow);
                            }
                        });
                    }
                    return;
                }
                $.ajax({
                    type: "GET",
                    url: "API_Row.php",
                    data: "getPossibleImpositionLinksForRow=" + selectedRowId,
                    dataType: "json",
                    success: function (impoRows) {
                        var selImpo = $('<div/>');
                        var selImpoTable = $('<table style="width: 350px; height: auto;"><tr><td>Impo</td><td>Link</td></tr></table>');
                        var selImpoTableBody = $('<tbody/>');
                        $.each(impoRows, function () {
                            selImpoTableBody.append('<tr id="linktoimporow_' + selectedRowId + '_' + this.imposition_id + '"><td>' + this.name + '</td><td ><a class="link-to-impo" href="#">Link</a></td></tr>');
                        });
                        selImpoTable.append(selImpoTableBody);
                        selImpo.append(selImpoTable);
                        $.fancybox(
                            selImpo.html(),
                            {
                                'autoDimensions': true,
                                'onComplete': function () {
                                    $('.link-to-impo').click(function () {
                                        var selectedRowIdSplit = $(this).closest('tr').attr('id').split('_');
                                        var selImpoId = selectedRowIdSplit.pop();
                                        var selRowId = selectedRowIdSplit.pop();
                                        $.fancybox.close();
                                        $.ajax({
                                            type: "GET",
                                            url: "API_Row.php",
                                            data: "linkRowToImposition=" + selRowId + "&imposition_id=" + selImpoId,
                                            dataType: "html",
                                            success: function (newRow) {
                                                replace_row(newRow);
                                            }
                                        });
                                    });
                                }
                            }
                        );
                    }
                });
            }
        });
    } else if (action == 'getGroupHistory') {
        var closestRow = $(el).closest('tr');
        $.ajax({
            type: "GET",
            url: "API_UIHelper.php",
            data: "getRowHistoryTable=" + closestRow.attr('id').split('_').pop(),
            dataType: "html",
            success: function (table) {
                $.fancybox(
                    $(table).html(),
                    {
                        'autoDimensions': true,
                        'onComplete': function () {
                            $('span.uhnote').click(function () {
                                var that = $(this);
                                var note_wrap = that.closest('div.uspc');
                                $.get(
                                    'API_Note.php',
                                    {unhide_note: note_wrap.attr('id').split('_').pop()},
                                    function () {
                                        updateRow(closestRow);
                                    }
                                );
                                that.remove();
                            });
                        }
                    }
                );
            }
        });
    } else if (action == 'manuallyGreenRow') {
        var closestRow = $(el).closest('tr');
        $.post(
            'API_Row.php',
            {manually_green_row: closestRow.attr('id').split('_').pop(), userId: user.id},
            function (newRow) {
                replace_row(newRow);
            }
        );
    } else if (action == 'hideRow') {
        var closestRow = $(el).closest('tr');
        $.ajax({
            type: "GET",
            url: "API_Row.php",
            data: "manuallyHideRow=" + closestRow.attr('id').split('_').pop() + "&userId=" + user.id,
            dataType: "text",
            success: function (result) {
                closestRow.remove();
            }
        });
    } else if (action == 'forceShowAfterImpo') {
        var closestRow = $(el).closest('tr');
        $.ajax({
            type: "GET",
            url: "API_Row.php",
            data: "forceShowAfterImpo=" + closestRow.attr('id').split('_').pop() + "&userId=" + user.id,
            dataType: "text",
            success: function (result) {

            }
        });
    } else if (action == 'updateGroupPriority') {
        var row__ = $(el).closest('tr');
        get_row_research_details(row__, function (row_research_details) {
            var priority_row_id = row__.attr('id').split('_').pop();
            var update_row_wrap = $('<div/>');
            var select_priority = $('<select class="update_row_priority" id="priorityrowid_' + priority_row_id + '"/>');
            var selected_ = (parseInt(row_research_details.priority) === 0) ? "selected='selected'" : '';
            select_priority.append('<option ' + selected_ + ' value="0">White</option>');
            selected_ = (parseInt(row_research_details.priority) === 1) ? "selected='selected'" : '';
            select_priority.append('<option ' + selected_ + ' value="1">Green</option>');
            selected_ = (parseInt(row_research_details.priority) === 2) ? "selected='selected'" : '';
            select_priority.append('<option ' + selected_ + ' value="2">Yellow</option>');
            selected_ = (parseInt(row_research_details.priority) === 3) ? "selected='selected'" : '';
            select_priority.append('<option ' + selected_ + ' value="3">Red</option>');
            update_row_wrap.append(select_priority);
            var update_row_div = $('<div/>').append(update_row_wrap);
            $.fancybox(
                $(update_row_div).html(),
                {
                    'autoDimensions': true,
                    'onComplete': function () {

                    }
                }
            );
        });
    } else if (action == 'updateProjectCodeBackground') {
        var row_id = $(el).closest('tr').attr('id').split('_').pop();
        var project_code_background_wrap = $("<div style='padding: 0 15px 15px 15px; margin: 0 15px 15px 15px;'/>");
        $.each(project_code_td_background_choices, function (k, v) {
            var img_picker = $('<div style="background-color: #' + v.background + '; color: #' + v.text + ';" class="possible-bg-color possible-project-bg-color">' + k + '</div>');
            project_code_background_wrap.append(img_picker);
        });
        var update_pr_bg = $('<div/>').append(project_code_background_wrap);
        $.fancybox(
            update_pr_bg.html(),
            {
                autoDimensions: true,
                'onComplete': function () {
                    $('.possible-project-bg-color').click(function () {
                        var color_key = $(this).text();
                        var color_ = project_code_td_background_choices[color_key];
                        show_spinner_modal('Reloading filters.', function () {
                            $.ajax({
                                type: "GET",
                                url: "API_Row.php",
                                data: "set_project_code_cells_background_color=" + row_id + "&background_color_user_assigned=" + color_.background + "&text_color_user_assigned=" + color_.text,
                                dataType: "html",
                                success: function () {
                                    $('#filter_submit').trigger('click');
                                }
                            });
                        });
                    });
                }
            }
        );
    } else if (action == 'updateBackground') {
        var cellId = qgId($(el));
        var background_wrap = $("<div style='padding: 15px; margin: 15px;'/>");
        var cell_color_choices = {
            'White': {background: 'ffffff'},
            'Yellow': {background: 'f6f8be'},
            'Gray': {background: 'eaf0f1'},
            'Green': {background: 'ddf2e0'},
            'Lt Blue': {background: 'd0f1f8'},
            'Lt Pink': {background: 'facade'}
        };
        $.each(cell_color_choices, function (k, v) {
            var img_picker = $('<div style="background-color: #' + v.background + ';" class="possible-bg-color possible-cell-bg-color">' + k + '</div>');
            background_wrap.append(img_picker);
        });
        var update_pr_bg = $('<div/>').append(background_wrap);
        $.fancybox(
            update_pr_bg.html(),
            {
                autoDimensions: true,
                'onComplete': function () {
                    $('.possible-cell-bg-color').click(function () {
                        var color_key = $(this).text();
                        var color_ = cell_color_choices[color_key];
                        show_spinner_modal('Reloading filters.', function () {
                            $.ajax({
                                type: "GET",
                                url: "API_Row.php",
                                data: "set_background_color=" + cellId + "&background_color_user_assigned=" + color_.background,
                                success: function () {
                                    $('#filter_submit').trigger('click');
                                }
                            });
                        });
                    });
                }
            }
        );
    } else if (action == 'removeBackground') {
        var cell_wrap = $(el);
        if (!cell_wrap.hasClass('bcua')) {
            alert('This cell does not have a user defined background.');
            return;
        }
        var cellId = qgId(cell_wrap);
        show_spinner_modal('Reloading filters.', function () {
            $.ajax({
                type: "GET",
                url: "API_Row.php",
                data: "remove_background_color=" + cellId,
                success: function () {
                    $('#filter_submit').trigger('click');
                }
            });
        });
    } else if (action == 'pasteNote') {
        if (to_copy_user_note_id === null) {
            alert('Nothing has been copied.');
            return;
        }
        var cellId = qgId($(el));
        $.ajax({
            type: "GET",
            url: "API_Note.php",
            data: "another_cell_id=" + cellId + "&copy_user_note_to_another_cell=" + to_copy_user_note_id,
            success: function (new_row_html) {
                replace_row(new_row_html);
            }
        });
    } else if (action === 'linkPU') {
        get_row_research_details($(el).closest('tr'), function (details) {
            if (details) {
                if (details.group_type === 'Subset') {
                    window.open(
                        '../Dashboard/Pickup.php?read=1&project_id=' + details.project_id + "&subset_id=" + details.subset_id,
                        '_blank'
                    );
                } else if (details.group_type === 'Board') {
                    window.open(
                        '../Dashboard/Pickup.php?read=1&project_id=' + details.project_id + "&board_id=" + details.board,
                        '_blank'
                    );
                }
            }
        });
    }
};

function createCustomHandler(selector, menu, openOnAnyClick) {
    if (typeof (openOnAnyClick) === 'undefined') openOnAnyClick = false;
    $(selector)
        .live(
            'mouseenter', function () {
                var that_td = $(this);
                that_td.contextMenu(
                    {menu: menu, openOnAnyClick: openOnAnyClick}, right_click_main_table_body_row_td_handler
                );
            }
        )
        .live(
            'mouseleave', function () {
                $(this).destroyContextMenu();
            }
        );
}

function parseFormateDateInput(that_input, pfdiCb) {
    var async = true, cb;
    if (typeof pfdiCb === 'undefined') {
        async = false;
        cb = function (date_) {
            that_input.val(date_);
        }
    } else {
        cb = pfdiCb;
    }
    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "parseFormatDate=" + that_input.val() + "&format=m/d/y",
        dataType: "text",
        async: async,
        success: cb
    });
}

function updateTableSorter(resort) {
    var mainTable_ = $("#main_table");
    mainTable_.trigger("update");

    if (typeof resort !== 'undefined' && resort === true) {
        mainTable_.trigger("sorton", [mainTable_.get(0).config.sortList])
            .trigger("appendCache")
            .trigger("applyWidgets");
    }
}

function get_row_research_details(row_object, callback) {
    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "getRowResearchDetails=" + row_object.attr('id').split('_').pop(),
        dataType: "json",
        success: callback
    });
}

function destroyAndSetupRightClickNote() {
    destroyRightClickNote();
    setupRightClickNote();
}

function replace_row(new_row_html) {
    var new_row = $(new_row_html);
    var old_row = $('#' + new_row.attr('id'));
    old_row.replaceWith(new_row);
    destroyAndSetupRightClickNote();
    updateTableSorter(false);
}

function hide_user_cell_part(cell_part_id, row_id, requireConfirmation) {
    if (typeof (requireConfirmation) === 'undefined') requireConfirmation = true;

    $.ajax({
        type: "GET",
        url: "API_Note.php",
        data: "hide_note=" + cell_part_id + "&row_id=" + row_id + "&hidden_by_user_id=" + user.id,
        dataType: "html",
        success: function (new_row_html) {
            if (requireConfirmation) {
                replace_row(new_row_html);
            }
        }
    });
}

function destroyRightClickNote() {
    $('tr td span.upct.has-cm').destroyContextMenu();
    $('tr td span.sypc.has-cm').destroyContextMenu();
}

function hideNoteFromEle(el, requireConfirmation) {
    if (typeof (requireConfirmation) === 'undefined') requireConfirmation = true;
    var that_note_wrap = $(el).closest('.uspc');
    hide_user_cell_part(qgId(that_note_wrap), qgId(that_note_wrap.closest('tr')), requireConfirmation);
}

function get_cell_part_related_id_from_td(that_td) {
    var cell_part_related_id = 0;
    var system_parts = that_td.find('.sypc');
    if (system_parts.length > 0)
        cell_part_related_id = qgId(system_parts.first());
    return cell_part_related_id;
}

function validate_new_note(input, new_note) {
    if (!new_note) {
        if (input.hasClass('date_input_parse') || input.hasClass('iefidf')) {
            // date inputs can have no note and they will just be hidden instead of adding a blank note
            return true;
        } else {
            alert('Please provide text for the note.');
            return false;
        }
    }
    return true;
}

function qgId(ele) {
    return ele.attr('id').split('_').pop();
}

function updateRow(row) {
    $.ajax({
        type: "GET",
        url: "API_Row.php",
        data: "getRowDisplay=" + qgId(row),
        dataType: "html",
        success: function (newRow) {
            replace_row(newRow);
        }
    });
}

function submitInlineEditableField(input, new_note, cell, row, replace_row_after_update) {
    if (validate_new_note(input, new_note) === false) {
        return;
    }

    if (cell.hasClass('due_at_printer_td')) {
        get_row_research_details(row, function (details) {
            if (details.group_type === 'Subset') {
                var popunder = window.open("../Scheduling/manageProjectSchedule.php?projectID=" + details.project_id + "&btnSubmit=Show Schedule&updateFTPGroup=" + details.subset_id + "&updateFTPEstimate=" + new_note);
                popunder.blur();
                window.focus();
                self.focus();
            } else {
                alert('Only subsets can currently be updated from the TDS. If necessary, please ask dev to include other proof group types.');
            }
        });
    } else if (cell.hasClass('date_due_td')) {
        updateDateDue(row, new_note, 'F')
    } else if (cell.hasClass('date_due_back_td')) {
        updateDateDue(row, new_note, 'B')
    } else {
        var cell_part_related_id = get_cell_part_related_id_from_td(cell);

        if ((!new_note) && (input.hasClass('date_input_parse') || input.hasClass('iefidf'))) {
            // if a date input field is cleared the previous date should be hidden instead of adding a blank note
            hideNoteFromEle(input, false);
        } else {
            submit_new_note(qgId(cell), new_note, cell_part_related_id, qgId(row), '', '', replace_row_after_update);
        }
    }
}

function updateDateDue(row, new_note, side) {
    if (new_note) {
        let tdsRowId = +qgId(row)

        if (tdsRowId) {
            add_loading('proof_due_update', 'Saving Proof Due');

            $.post(
                'API_JobJacketProofDueSave.php',
                {
                    tdsRowId: tdsRowId,
                    proofDueDate: new_note,
                    side: side
                },
                function (new_row_html) {
                    if (new_row_html) {
                        replace_row(new_row_html);
                    }

                    remove_loading('proof_due_update');
                }
            );
        } else {
            alert("No row found to udpate.")
        }
    } else {
        alert("No date provided.")
    }
}

function add_note(that_td) {
    var cell_id = that_td.attr('id').split('_').pop();
    var new_note_display_template = $('.new_note_display_template').clone();
    new_note_display_template.removeClass('display_template').removeClass('new_note_display_template');
    new_note_display_template.find('.cell_id_input').val(cell_id);
    new_note_display_template.find('.row_id_input').val(that_td.closest('tr').attr('id').split('_').pop());
    var cell_part_related_id = get_cell_part_related_id_from_td(that_td);
    if (that_td.hasClass('idf')) {
        new_note_display_template.find('.new_note_text').addClass('date_input_parse');
    }
    new_note_display_template.find('.cell_part_related_id_input').val(cell_part_related_id);
    var temp_div = $('<div/>').append(new_note_display_template);

    $.fancybox(
        temp_div.html(),
        {
            'autoDimensions': false,
            'width': 500,
            'height': 500,
            'speedIn': 0,
            'speedOut': 0,
            'onComplete': function () {
                $('.inner_display_template').css({'padding-top': '0px'});
                $('.add_new_note').click(function () {
                    var that_click_button = $(this);
                    var wrap_display_template = that_click_button.closest('.inner_display_template');
                    var input = wrap_display_template.find('.new_note_text');
                    var new_note = $.trim(input.val());
                    if (validate_new_note(input, new_note) === false) return;
                    var cell_id = wrap_display_template.find('.cell_id_input').val();
                    var cell_part_related_id = wrap_display_template.find('.cell_part_related_id_input').val();
                    var row_id = wrap_display_template.find('.row_id_input').val();
                    var hex_color_user_assigned = wrap_display_template.find('input[name="add_new_note_color_picker"]:checked').val();
                    var hex_color_user_assigned_bg = wrap_display_template.find('input[name="add_new_note_color_picker_bg"]:checked').val();
                    var add_new_note_persist_through_system_updates = (wrap_display_template.find('input[name="add_new_note_persist_through_system_updates"]').is(':checked')) ? 1 : 0;

                    submit_new_note(cell_id, new_note, cell_part_related_id, row_id, hex_color_user_assigned, hex_color_user_assigned_bg, true, function (new_row_html) {

                    }, add_new_note_persist_through_system_updates);

                    $.fancybox.close();
                });
                setTimeout(function () {
                    $('div.inner_display_template').find('textarea.new_note_text:visible').focus();
                }, 50);
            }
        }
    );
}

function submit_new_note(cell_id, new_note, cell_part_related_id, row_id, text_color_user_assigned_,
                         hex_color_user_assigned_bg, replace_row_after_update, onComplete, persist_through_system_updates) {

    replace_row_after_update = (typeof replace_row_after_update === 'undefined') ? true : replace_row_after_update;
    onComplete = (typeof onComplete === 'undefined') ? function (new_row_html) {
    } : onComplete;
    persist_through_system_updates = (typeof persist_through_system_updates === 'undefined') ? 0 : persist_through_system_updates;

    var note = {
        'cell_id': cell_id,
        'value': new_note,
        'created_by_user_id': user.id,
        'cell_part_related_id': cell_part_related_id,
        'text_color_user_assigned': text_color_user_assigned_,
        'persist_through_system_updates': persist_through_system_updates
    };

    note = encodeURIComponent(JSON.stringify(note));
    add_loading('submit_new_note_func', 'Creating note');
    $.ajax({
        type: "GET",
        url: "API_Note.php",
        data: "submit_note=" + note + "&row_id=" + row_id + "&hex_color_user_assigned_bg=" + hex_color_user_assigned_bg,
        dataType: "html",
        success: function (new_row_html) {
            if (replace_row_after_update) {
                replace_row(new_row_html);
            }

            onComplete(new_row_html);
            remove_loading('submit_new_note_func');
        }
    });
}

function setupRightClickNote() {
    if (debug) {
        console.debug("Start setup right click note")
    }

    main_table_body.find('tr td span.upct:not(.has-cm)').mouseenter(function (e) {
        let $note = $(this)

        if (!$note.hasClass('has-cm')) {
            $note.addClass('has-cm')

            $note.contextMenu({
                    menu: 'rightClickUserNote'
                },
                function (action, el, pos) {
                    if (action == 'deleteNote') {
                        hideNoteFromEle(el);
                    } else if (action == 'addNote') {
                        add_note($(el).closest('td'));
                    } else if (action == 'copyNote') {
                        var that_note_wrap = $(el).closest('.uspc');
                        var to_copy_note_id = qgId(that_note_wrap);
                        to_copy_user_note_id = to_copy_note_id;
                    } else if (action == 'editNote') {
                        var that_note_wrap = $(el).closest('.uspc');
                        var edit_note_id = qgId(that_note_wrap);
                        var that_td = that_note_wrap.closest('td');
                        var new_note_display_template = $('.edit_note_display_template').clone();
                        new_note_display_template.removeClass('display_template').removeClass('edit_note_display_template');
                        new_note_display_template.find('.edit_note_id').val(edit_note_id);
                        new_note_display_template.find('.edit_note_row_id').val(qgId(that_td.closest('tr')));
                        var upct = that_note_wrap.find('.upct:first');
                        new_note_display_template.find('.edit_note_text').text(upct.text());
                        if (that_td.hasClass('idf')) {
                            new_note_display_template.find('.edit_note_text').addClass('date_input_parse');
                        }
                        var temp_div = $('<div/>').append(new_note_display_template);

                        $.fancybox(
                            temp_div.html(),
                            {
                                'autoDimensions': false,
                                'width': 500,
                                'height': 500,
                                'speedIn': 0,
                                'centerOnScroll': true,
                                'speedOut': 0,
                                'onComplete': function () {
                                    $('.inner_display_template').css({'padding-top': '0px'});
                                    $('.edit_note').click(function () {
                                        var that_click_button = $(this);
                                        that_click_button.attr('disabled', true);
                                        var wrap_display_template = that_click_button.closest('.inner_display_template');
                                        var input = wrap_display_template.find('.edit_note_text');
                                        var new_note = $.trim(input.val());
                                        if (validate_new_note(input, new_note) === false) {
                                            that_click_button.attr('disabled', false);
                                            return;
                                        }
                                        var id = wrap_display_template.find('.edit_note_id').val();
                                        var row_id = wrap_display_template.find('.edit_note_row_id').val();

                                        var hex_color_user_assigned = wrap_display_template.find('input[name="edit_note_color_picker"]:checked').val();

                                        var post = {
                                            'row_id': row_id,
                                            'edit_note': {
                                                'id': id,
                                                'value': new_note,
                                                'raw_value': new_note,
                                                'text_color_user_assigned': hex_color_user_assigned
                                            }
                                        };
                                        $.ajax({
                                            type: "POST",
                                            url: "API_Note.php",
                                            data: post,
                                            dataType: "html",
                                            success: function (new_row_html) {
                                                replace_row(new_row_html);
                                            }
                                        });

                                        $.fancybox.close();
                                    });
                                    $('.edit_note_text:visible').focus();
                                }
                            }
                        );
                    }
                })
        }
    });

    main_table_body.find('tr td span.sypc:not(.has-cm)').mouseenter(function (e) {
        let $note = $(this)

        if (!$note.hasClass('has-cm')) {
            $note.addClass('has-cm')

            $note.contextMenu({
                    menu: 'rightClickSystemNote'
                },
                function (action, el, pos) {
                    if (action == 'deleteNote') {
                        var that_system_wrap = $(el);
                        hide_user_cell_part(qgId(that_system_wrap), qgId(that_system_wrap.closest('tr')));
                    }
                })
        }
    })

    if (debug) {
        console.debug("End setup right click note")
    }
}

function show_spinner_modal(message, cb) {
    cb = typeof cb !== 'undefined' ? cb : function () {
    };
    var temp_div = $('<div><div><img style="width: 16px;" src="../images/spinner.gif"/> ' + message + '</div></div>');
    $.fancybox(
        temp_div.html(),
        {
            'autoDimensions': true,
            'modal': true,
            'transitionIn': 'none',
            'speedIn': 0,
            'speedOut': 0,
            'changeSpeed': 0,
            'onComplete': function () {
                cb();
            }
        }
    );
}

let lastShowByProject = null

$('#filter_submit').click(function () {
    var those_filter_buttons = $('.filter_item');
    those_filter_buttons.attr('disabled', 'disabled');
    $('#no_data_found_from_filters').remove();
    $('#add_imposition_wrap').hide();
    $('#clear_project_wrap').hide();
    var filter_errors = [];
    let show_by_priorities_ = (show_by_priorities.is(':checked')) ? 1 : 0;
    var show_by_user_projects_ = show_by_user_projects.val();
    var show_by_project_ = show_by_project.val();
    $('#job_bag_sticker_link').hide();
    $('#file_folder_link').hide();

    if (!show_by_project_ && !show_by_user_projects_ && !show_by_priorities_) {
        filter_errors.push('Please select a coordinator or a project.');
    }

    var req = '';

    if (show_by_project_) {
        req += "&show_by_project=" + show_by_project_;
        $('#add_imposition_wrap').show();
        $('#clear_project_wrap').show();
        $('#job_bag_sticker_link').show();
        $('#file_folder_link').show();
    } else if (show_by_user_projects_) {
        req += "&show_by_user_projects=" + show_by_user_projects_;
    }

    let updateTeam = true

    if (!show_by_project_ || !lastShowByProject || lastShowByProject !== show_by_project_) {
        team_mode.empty()
        team_mode.hide()
    }

    if (!show_by_project_ || lastShowByProject === show_by_project_) {
        updateTeam = false
    }

    let teamName = (show_by_project_ && lastShowByProject === show_by_project_) ? team_mode.val() : ''

    if (show_by_project_) {
        lastShowByProject = show_by_project_
    }

    var row_filters = [];
    $('.row_filter').each(function () {
        var that_row_filter = $(this);
        var value_to_match = that_row_filter.val();
        var column_name = that_row_filter.attr('id').split('_');
        column_name.shift();
        column_name = column_name.join('_');
        var override_method = false;
        var filter_type = (that_row_filter.hasClass('user_filter_type')) ? 'user' : 'system';
        var row_filter = {
            'column_name': column_name,
            'override_method': override_method,
            'value_to_match': value_to_match,
            'filter_type': filter_type
        };
        if (that_row_filter.hasClass('override_method')) {
            if (that_row_filter.hasClass('date_range')) {
                row_filter.override_method = 'ToppsDailyScheduleRowFilterDateRange';
                row_filter.value_to_match2 = that_row_filter
                    .closest('.date_range_wrap')
                    .find('.range_value2')
                    .val();

                if ((row_filter.value_to_match2 && !value_to_match) ||
                    !row_filter.value_to_match2 && value_to_match) {
                    filter_errors.push('Please provide a date range.');
                }
            }
        }
        if (value_to_match)
            row_filters.push(row_filter);
    });

    if (filter_errors.length > 0) {
        alert(filter_errors.shift());
        those_filter_buttons.attr('disabled', false);
        return;
    }

    row_filters = encodeURIComponent(JSON.stringify(row_filters));
    var include_manually_hidden = '';

    if ($('#include_manually_hidden').is(':checked')) {
        include_manually_hidden = '&include_manually_hidden=1';
    }

    var front_back_impo_complete = '';

    if ($('#front_back_impo_complete').is(':checked')) {
        front_back_impo_complete = '&front_back_impo_complete=1';
    }

    add_loading('filters_submitted', 'Loading data');

    if (debug) {
        console.debug("Starting server req")
    }

    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "filter_submit=1" + req + "&row_filters=" + row_filters + include_manually_hidden + front_back_impo_complete + "&show_by_priorities=" + show_by_priorities_ + `&team_name=${encodeURIComponent(teamName)}`,
        dataType: "html",
        success: function (table_body) {
            if (debug) {
                console.debug("End server req")
            }

            main_table_body.html(table_body);
            let mainTable_ = $("#main_table");

            if (debug) {
                console.debug("End table body insert")
            }

            if (main_table_body.find('tr').length > 0) {
                if (filtered_once === true) {
                    updateTableSorter(true);
                    destroyRightClickNote();

                    if (debug) {
                        console.debug("End filtered table sort")
                    }
                } else {
                    let sortList;

                    if (show_by_priorities_) {
                        sortList = [
                            [main_table_column_index.priority, 0],
                        ];
                    } else {
                        sortList = [
                            [main_table_column_index.priority, 1],
                            [main_table_column_index.project_code, 0],
                            [main_table_column_index.part, 0],
                        ];
                    }

                    mainTable_.tablesorter({
                        sortList: sortList,
                        textExtraction: function (node) {
                            let node_ = $(node);
                            let system_vals = node_.find('.sypc');
                            let sysValHasContent = false;
                            let sysElement = null;

                            if (system_vals.length > 0) {
                                if ($.trim(system_vals.text())) {
                                    sysValHasContent = true;
                                } else {
                                    sysElement = system_vals.find('.inedf');

                                    if (sysElement.length > 0
                                        && sysElement.val()) {
                                        sysValHasContent = true;
                                    }
                                }
                            }

                            if (sysValHasContent) {
                                var priority_part = system_vals.first().find('.priority-num-no-display');

                                if (priority_part.length > 0) {
                                    return $.trim(priority_part.html());
                                } else {
                                    if (node.classList.contains('priority_td')) {
                                        return '0';
                                    } else {
                                        if (sysElement === null) {
                                            sysElement = system_vals.find('.inedf');
                                        }

                                        let sysVal = null;

                                        if (sysElement.length > 0) {
                                            let sysV = sysElement.val();
                                            sysVal = $.trim(sysV);
                                        }

                                        if (sysVal) {
                                            return sysVal;
                                        } else {
                                            return $.trim(node_.find('.spw').text());
                                        }
                                    }
                                }
                            } else if (node.classList.contains('priority_td') && node.classList.contains('prepress_priority')) {
                                return node_.text();
                            } else if (node.classList.contains('priority_td')) {
                                return '0';
                            } else if (node_.find('.uspc').length > 0) {
                                let user_part_wrap = node_.find('.upw');
                                let userEle = user_part_wrap.find('.inedf');

                                if (userEle.length > 0
                                    && userEle.val()) {
                                    return $.trim(userEle.val());
                                } else {
                                    return $.trim(user_part_wrap.text());
                                }
                            }

                            return '';
                        }
                    });

                    if (debug) {
                        console.debug("End new table sort")
                    }

                    filtered_once = true;
                }

                if (editable) {
                    $('.muh').click(function () {
                        var that_unhide_extra_wrap = $(this).closest('.ecdw');
                        $.ajax({
                            type: "GET",
                            url: "API_Row.php",
                            data: "manuallyUnhideHideRow=" + qgId(that_unhide_extra_wrap.closest('tr')) + "&userId=" + user.id,
                            success: function () {
                                that_unhide_extra_wrap.remove();
                            }
                        });
                    });

                    if (debug) {
                        console.debug("End setup muh click")
                    }
                }
            } else {
                $('#filter_submit').after('<span id="no_data_found_from_filters">Nothing found</span>');
            }

            mainTable_.show();
            remove_loading('filters_submitted');
            those_filter_buttons.attr('disabled', false);
            $.fancybox.close();

            var effect_names_in_project = $('#effect_names_in_project');
            effect_names_in_project.empty().hide();

            var epace_info_in_project = $('#project_info_table');
            epace_info_in_project.empty().hide();

            if ($('#show_by_project').val()) {
                epace_info_in_project.show();
                var epace_info_tr = $('<span/>');
                epace_info_in_project.append(epace_info_tr);

                //let projectNotesReq = prep_project_notes_disp();

                $.getJSON(
                    'API_AdditionalProjectData.php',
                    {
                        load_epace: $('#show_by_project').val(),
                        project_id: $('#show_by_project').val(),
                        load_effects: $('#show_by_project').val(),
                        hidden: 0,
                    },
                    function (data) {
                        if (data && data.hasOwnProperty('CapRouting') && data.CapRouting) {
                            epace_info_tr.append('<span class="tbl_label cap-routing-flag"><b>CAP Routing</b></span>');
                        }

                        if (data && data.hasOwnProperty('Name') && data.Name) {
                            epace_info_tr.append('<span class="tbl_label"><b>Project Name</b></span><span class="tbl_val">' + data.Name + '</span>');
                        }

                        if (data && data.hasOwnProperty('EpaceJob') && data.EpaceJob) {
                            epace_info_tr.append('<span class="tbl_label"><b>Epace Job</b></span><span class="tbl_val">' + data.EpaceJob + '</span>');
                        }

                        if (data && data.hasOwnProperty('Printer') && data.Printer) {
                            epace_info_tr.append('<span class="tbl_label"><b>Printer</b></span><span class="tbl_val">' + data.Printer.company + '</span>');
                        }

                        if (data && data.hasOwnProperty('Retoucher') && data.Retoucher) {
                            epace_info_tr.append('<span class="tbl_label"><b>Retoucher</b></span><span class="tbl_val">' + data.Retoucher.company + '</span>');
                        }

                        if (data && data.hasOwnProperty('Tier')) {
                            epace_info_tr.append('<span class="tbl_label"><b>Tier</b></span><span class="tbl_val">' + data.Tier + '</span>');
                        }

                        if (data && data.hasOwnProperty('ProjectEffect') && data.ProjectEffect) {
                            let effect_names = [];

                            $.each(data.ProjectEffect, function () {
                                effect_names.push(this.name);
                            });

                            if (effect_names.length > 0) {
                                effect_names_in_project.append('<span class="tbl_label">Effects</span> ' + effect_names.join(' / '));
                                effect_names_in_project.show();
                            }
                        }

                        if (data && data.hasOwnProperty('ProjectNote') && data.ProjectNote) {
                            $('#project_notes_rows').empty()
                            $('select#pnr_hidden_filter').val('uhhidden_only')
                            render_project_notes_disp(data.ProjectNote);
                        }

                        if (data && data.hasOwnProperty('Managers')) {
                            renderManagersDisplay(data.Managers)
                        }

                        if (updateTeam) {
                            if (data && data.hasOwnProperty('TeamMode') && data.TeamMode && data.TeamMode.teams.length) {
                                team_mode.empty()
                                team_mode.append('<option value="">Teams</option>')

                                $.each(data.TeamMode.teams, function () {
                                    team_mode.append(`<option value="${this}">${this}</option>`)
                                });

                                team_mode.show()
                            } else {
                                team_mode.hide()
                            }
                        }
                    }
                );
            } else {
                $('#project_notes_wrap').hide();
            }

            setupRightClickNote();

            /*setTimeout(() => {
                setupRightClickNote();
            }, 100);*/

            if (debug) {
                console.debug("End ajax handler")
            }
        }
    });

    $('#clear_project').click(function (e) {
        e.preventDefault();
        $('#clear_project').hide();
        $.post(
            'API_Row.php',
            {'userId': user.id, 'hideAllProjectRows': show_by_project.val()},
            function () {
                $('#filter_submit').click();
                $('#clear_project').show();
            }
        );
    });
});

function renderManagersDisplay(managers) {
    let $projectManagersWrap = $('#project_managers_wrap')
    $projectManagersWrap.empty()
    let $pmTbl = $('<table class="tbl_project_managers"/>')
    let $pmTbody = $('<tbody/>')
    let $managerRow = $('<tr/>')
    let lastManagerType = null

    for (let [managerType, managerName] of Object.entries(managers)) {
        if (lastManagerType === 'ABM' || lastManagerType === 'Editor') {
            $pmTbody.append($managerRow)
            $pmTbl.append($pmTbody)
            $managerRow = $('<tr/>')
        }

        $managerRow.append($('<td class="project_managers_wrap_desc_cell"/>').append(`<b>${managerType}</b>`))
        $managerRow.append($('<td/>').append(managerName))
        lastManagerType = managerType
    }

    $pmTbody.append($managerRow)
    $pmTbl.append($pmTbody)
    $projectManagersWrap.append($pmTbl)
}

$('#job_bag_sticker_link').click(function () {
    $(this).attr('href', '../Dashboard/GetJobBagSticker.php?project_id=' + show_by_project.val());
    return true;
});

$('#file_folder_link').click(function () {
    $(this).attr('href', '../Dashboard/GetFileFolderLabel.php?project_id=' + show_by_project.val());
    return true;
});

$("#main_table_body tr td:not(" + default_right_click_not_selectors + ")")
    .live(
        'mouseenter', function () {
            var that_td = $(this);
            that_td.contextMenu(
                {menu: 'rightClickTdMenu'}, right_click_main_table_body_row_td_handler
            );
        }
    )
    .live(
        'mouseleave', function () {
            $(this).destroyContextMenu();
        }
    );

$('td.priority_td .uspc input.inedf').live('change', function () {
    if (editable) {
        var priorityNum = parseInt($(this).val());
        if (priorityNum < 0 || priorityNum > 3) {
            alert('Priority should be a number 0, 1, 2, or 3. 0 being normal priority.');
        }
    } else {
        alert('This value is only editable by Rex coordinators.');
    }
});

$('.override_card_type_no_back_has_back').live('click', function () {
    if (editable) {
        add_loading('override_card_type_no_back', 'Updating card type');
        $.post(
            'API_Row.php',
            {override_card_type_no_back_has_back: $(this).closest('tr').attr('id').split('_').pop(), userId: user.id},
            function (new_row_html) {
                replace_row(new_row_html);
                remove_loading('override_card_type_no_back');
            }
        );
    } else {
        alert('This is only editable by Rex Coordinators');
    }
});

$('.update_row_priority').live('change', function () {
    if (editable) {
        var that_select_priority = $(this);
        $.ajax({
            type: "GET",
            url: "API_UIHelper.php",
            data: "updateRowPriority=" + that_select_priority.attr('id').split('_').pop() + "&updateRowPriorityNum=" + that_select_priority.val() + "&userId=" + user.id,
            dataType: "html",
            success: function (new_row_html) {
                replace_row(new_row_html);
                $.fancybox.close();
            }
        });
        that_select_priority.replaceWith($('<img class="spinner-display" src="../images/spinner.gif"/>'));
    } else {
        alert('This is only editable by Rex Coordinators');
    }
});

if (editable) {
    $(".row-priority").live('click', function () {
        var that_select_priority = $(this);
        $.ajax({
            type: "GET",
            url: "API_UIHelper.php",
            data: "toggleRowPriority=" + that_select_priority.closest('tr').attr('id').split('_').pop() + "&userId=" + user.id,
            dataType: "html",
            success: function (new_row_html) {
                replace_row(new_row_html);
            }
        });
    });
}

$('#show_by_user_projects').change(function () {
    var that_select = $(this);
    var user_id = that_select.val();
    if (user_id) {
        $.ajax({
            type: "GET",
            url: "API_UIHelper.php",
            data: "getUserProjects=" + user_id,
            dataType: "json",
            success: function (projects) {
                show_by_project.empty();
                show_by_project.append($('<option value="">Project</option>'));
                $.each(projects, function () {
                    show_by_project.append($('<option value="' + this.id + '">' + this.code + '</option>'));
                });
            }
        });
    } else {
        $('#show_by_project').replaceWith(default_project_select.clone());
        show_by_project = $('#show_by_project');
    }
});

$(document).ready(function () {
    default_project_select = show_by_project.clone();
});

if (editable) {
    $(".date_input_parse").live('change', function () {
        parseFormateDateInput($(this));
    });

    $(".inedf").live('change', function () {
        var input = $(this);
        var cell = input.closest('td');
        var row = cell.closest('tr');
        var new_note = input.val();
        if (input.hasClass('iefidf')) {
            parseFormateDateInput(input, function (date_) {
                input.val(date_);
                var refresh_row_on_submit = false;

                if (cell.hasClass('due_at_printer_td')) {
                    refresh_row_on_submit = true;
                }

                submitInlineEditableField(input, date_, cell, row, refresh_row_on_submit);
            });
        } else if (input.hasClass('iefrs')) {
            var conf = confirm("Do you want to change the retoucher for all subsets in this project?");
            var update_all_subsets = '';
            if (!new_note) {
                alert('Error: No retoucher selected.');
                return;
            }
            if (conf == true) {
                update_all_subsets = '&update_all_subsets_in_project=1';
            }
            show_spinner_modal('Updating retoucher.', function () {
                $.ajax({
                    type: "GET",
                    url: "API_Note.php",
                    data: "setRetoucher=" + qgId(row) + "&vendor_id=" + new_note + update_all_subsets,
                    dataType: "json",
                    success: function (updatedRowIds) {
                        if (update_all_subsets !== '') {
                            $.each(updatedRowIds, function () {
                                var row = $('#ri_' + this);
                                if (row.length > 0) {
                                    var retoucherSel = row.find('select.iefrs:visible');
                                    if (retoucherSel.length > 0) {
                                        retoucherSel.val('' + new_note);
                                    }
                                }
                            });
                        }

                        $.get('API_Note.php', {run_tds_updater_list: updatedRowIds});
                        $.fancybox.close();
                    }
                });
            });
            return;
        } else {
            submitInlineEditableField(input, new_note, cell, row, true);
        }
    });

    $('.user_cpa_hide').live('click', function () {
        var user_part_cell_part = $(this).closest('.uspc');
        hide_user_cell_part(qgId(user_part_cell_part), qgId(user_part_cell_part.closest('tr')));
    });
}

$('#newimposition_submit').click(function () {
    var that_button = $(this);
    var add_impo_wrap = $('#add_imposition_wrap');
    that_button.hide();
    add_impo_wrap.find('.date_input_parse_submit').each(function () {
        parseFormateDateInput($(this));
    });
    var new_imposition_name = $.trim($('#newimposition_imposition_name').val());
    if (!new_imposition_name) {
        alert('Please provide an imposition name.');
        return;
    }
    var project_id = $("#show_by_project").val();
    var new_impo_row = {
        'project_id': project_id,
        'imposition_name': new_imposition_name,
        'user_notes': []
    };
    add_impo_wrap.find('.new_note_text').each(function () {
        var that_new_note_input = $(this);
        new_impo_row.user_notes.push({
            'column_name': that_new_note_input.attr('id'),
            'value': $.trim(that_new_note_input.val()),
            'created_by_user_id': user.id
        });
    });
    add_loading('new_imposition_sub', 'Creating imposition');
    $.ajax({
        type: "POST",
        url: "API_Row.php",
        data: {
            add_imposition_row: JSON.stringify(new_impo_row),
        },
        dataType: 'json',
        success: function (res) {
            if (res && res.hasOwnProperty('error') && res.error) {
                alert(res.message);
            }

            $('#filter_submit').trigger('click');
            that_button.show();
            $('#newimposition_imposition_name').val('');
            add_impo_wrap.find('.new_note_text').val('');
            remove_loading('new_imposition_sub');
        }
    });
});

$('#show-extra-filters').click(function () {
    $('#extra-filters').css({'display': 'inline'});
    $(this).hide();
    $('#hide-extra-filters').show();
});

$('#hide-extra-filters').click(function () {
    $('#extra-filters').css({'display': 'none'});
    $(this).hide();
    $('#show-extra-filters').show();
});

show_by_project.change(function () {
    $('#filter_submit').click();
});

if (editable) {
    $('.innf').live('focus', function () {
        var thatInput = $(this);
        thatInput.addClass('active_tab');
        thatInput.removeClass('inta');
    }).live('blur', function () {
        var thatInput = $(this);
        thatInput.removeClass('active_tab');
        thatInput.addClass('inta');
    }).live('keydown', function (e) {
        if (e.which == 13) {
            var thatInput = $(this);
            var cell = thatInput.closest('td');
            var row = cell.closest('tr');
            var cell_part_related_id = get_cell_part_related_id_from_td(cell);
            var new_note_text_ = $.trim(thatInput.val());
            submit_new_note(qgId(cell), new_note_text_, cell_part_related_id, qgId(row), '', '', false, function (new_row_html) {
                cell.replaceWith($(new_row_html).find('#' + cell.attr('id')));
                destroyAndSetupRightClickNote();
            });
            thatInput.val('');

            // tab to next
            var inputs = $("input[tabindex='0']:visible");
            inputs.eq(inputs.index(thatInput) + 1).focus();
        }
    });
}

function add_loading(identifier, message) {
    if (loadings.hasOwnProperty(identifier)) return;
    var loading = {};
    loading.element = $('<div class="loading_wrap" id="loading_' + identifier + '"><img src="../images/spinner.gif" /> ' + message + '</div>');

    $loading_wrap.append(loading.element);
    loadings[identifier] = loading;
}

function remove_loading(identifier) {
    if (loadings.hasOwnProperty(identifier)) {
        loadings[identifier].element.remove();
        delete loadings[identifier];
    }
}

function showSubsetListPopup(projectId, board) {
    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "getSubsetListForBoard=1&projectId=" + projectId + "&board=" + board,
        dataType: "json",
        success: function (res) {
            var selImpo = $('<div/>');
            var selImpoTable = $(`<table class="board-subset-list-table"><tr><th>${res.projectCode} Board ${res.board} Subsets</th></tr></table>`);
            var selImpoTableBody = $('<tbody/>');
            $.each(res.subsets, function () {
                selImpoTableBody.append('<tr><td>' + this.name + '</td></tr>');
            });
            selImpoTable.append(selImpoTableBody);
            selImpo.append(selImpoTable);
            $.fancybox(
                selImpo.html(),
                {
                    'autoDimensions': true,
                    'onComplete': function () {

                    }
                }
            );
        }
    });
}

function showBoardListPopup(subsetId) {
    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "getBoardListForSubset=1&subsetId=" + subsetId,
        dataType: "json",
        success: function (res) {
            var selImpo = $('<div/>');
            var selImpoTable = $(`<table class="board-subset-list-table"><tr><th>${res.projectCode} ${res.subsetName} Boards</th></tr></table>`);
            var selImpoTableBody = $('<tbody/>');

            if (res.boardNumbers.length) {
                $.each(res.boardNumbers, function () {
                    selImpoTableBody.append('<tr><td>' + this + '</td></tr>');
                });
            } else {
                selImpoTableBody.append('<tr><td>Subset set to proof by board,<br/>but no boards are assigned.</td></tr>');
            }

            selImpoTable.append(selImpoTableBody);
            selImpo.append(selImpoTable);
            $.fancybox(
                selImpo.html(),
                {
                    'autoDimensions': true,
                    'onComplete': function () {

                    }
                }
            );
        }
    });
}

function showTeamListPopup(subsetId) {
    $.ajax({
        type: "GET",
        url: "API_UIHelper.php",
        data: "getTeamListForSubset=1&subsetId=" + subsetId,
        dataType: "json",
        success: function (res) {
            var selImpo = $('<div/>');
            var selImpoTable = $(`<table class="board-subset-list-table"><tr><th>${res.projectCode} ${res.subsetName} Teams</th></tr></table>`);
            var selImpoTableBody = $('<tbody/>');

            if (res.teams.length) {
                res.teams.forEach(function (team) {
                    if (team) {
                        selImpoTableBody.append('<tr><td>' + team + '</td></tr>');
                    }
                })
            } else {
                selImpoTableBody.append('<tr><td>No teams assigned to subset.</td></tr>');
            }

            selImpoTable.append(selImpoTableBody);
            selImpo.append(selImpoTable);
            $.fancybox(
                selImpo.html(),
                {
                    'autoDimensions': true,
                    'onComplete': function () {

                    }
                }
            );
        }
    });
}
