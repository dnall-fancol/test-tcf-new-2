var is_first_load = true;
var $optGroupInDefaultList = $('<optgroup label="In Default List"/>');
var $optGroupAll = $('<optgroup label="All Projects"/>');
var projectSel, lastSelectedProject;

$(document).ready(function() {
    projectSel = $('#filter_dmproject');

    if(typeof add_users_to_assignment_select === 'function')
        add_users_to_assignment_select();

    $('#design_masters_list').tablesorter({
        headers: {
            0: { sorter: false }
        }
    });

    dm_filter(function() {});
});

function dm_filter(cb) {
    var searcher = {};
    $('#design_masters_list').before('<img width="16" src="../images/spinner.gif" id="filter_loading_spinner"/>');

    $('.dm_filter').each(function() {
        var dm_ = $(this);

        var type = dm_.attr('id').split('_').pop();
        var action = dm_.val();
        dm_.attr('disabled', 'disabled');

        if(type == 'returned') {
            if(action == 'not_returned')
                searcher['filter_returned'] = 0;
            else if(action == 'returned')
                searcher['filter_returned'] = 1;
        } else if(type == 'downloaded') {
            if(action == 'not_downloaded')
                searcher['filter_downloaded'] = 'not_downloaded';
            else if(action == 'downloaded')
                searcher['filter_downloaded'] = 'downloaded';
        } else if(type == 'assigned') {
            if(action == 'not_assigned')
                searcher['filter_assigned'] = 'not_assigned';
            else if(action == 'assigned')
                searcher['filter_assigned'] = 'assigned';
            else if(action && action != 0 && is_number(action))
                searcher['filter_assigned'] = action;
        } else if(type == 'documenttypeid') {
            if(action != '0') {
                searcher['filter_document_type_id'] = action;
            }
        }
    });

    var projectCode = $('#filter_dmproject').val();
    var subsetId = $('#filter_subset').val();

    if(projectCode) {
        searcher['filter_dmproject'] = projectCode;
    }

    if(subsetId) {
        searcher['filter_subset'] = subsetId;
    }

    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.DesignMaster.php",
        data: {
            get_from_filters: searcher
        },
        dataType: "html",
        success: function(data) {
            var $totalDm = $('#bottom_stats_total_design_masters');
            var dmListTbody = $('#design_masters_list').find('tbody');
            dmListTbody.empty().append(data);
            $totalDm.text(dmListTbody.find('tr').length);

            var usersTable = $("#design_masters_list");
            //var sortList = usersTable.get(0).config.sortList;
            usersTable.trigger("update")
                //.trigger("sorton", sortList)
                //.trigger("appendCache")
                .trigger("applyWidgets");

            if(is_first_load) {
                projectSel.empty();
                projectSel.append('<option value="">Project</option>');
                var default_project_list = {};

                dmListTbody.find('tr').each(function() {
                    var tr = $(this);
                    var project = tr.attr('data-project');
                    default_project_list[project] = 1;
                });

                $.each(default_project_list, function(v,k) {
                    $optGroupInDefaultList.append('<option value="'+v+'">'+v+'</option>');
                });

                $.each(all_projects_list, function(k,v) {
                    $optGroupAll.append('<option value="'+v.code+'">'+v.code+'</option>');
                });

                projectSel.append($optGroupInDefaultList);
                projectSel.append($optGroupAll);

                populate_subset_filters();
            } else {
                set_projects_filter();
            }

            $('#filter_loading_spinner').remove();
            $('.dm_filter').attr('disabled', '');
            is_first_load = false;

            if(force_filters) {
                var ffprc = force_filters.project_code;
                var ffas = force_filters.assigned;
                force_filters = null;

                if(ffprc) {
                    $('#filter_dmproject').val(ffprc);

                }

                if(ffas) {
                    $('#filter_assigned').val(ffas);
                }

                dm_filter(function() {});
            }

            cb();
        }
    });
}

function set_projects_filter() {
    projectSel.empty();
    projectSel.append('<option value="">Project</option>');

    var dmListTbody = $('#design_masters_list').find('tbody');
    var current_project_list = {};
    var $optGroupInCurrentList = $('<optgroup label="In Current List"/>');

    dmListTbody.find('tr').each(function() {
        var tr = $(this);
        var project = tr.attr('data-project');
        current_project_list[project] = 1;
    });

    $.each(current_project_list, function(v,k) {
        $optGroupInCurrentList.append('<option value="'+v+'">'+v+'</option>');
    });

    projectSel.append($optGroupInCurrentList);
    projectSel.append($optGroupInDefaultList);
    projectSel.append($optGroupAll);

    if(lastSelectedProject) {
        projectSel.val(lastSelectedProject);
    }
}

function is_number(o) {
    return ! isNaN(o-0);
}

function populate_subset_filters() {
    $('#filter_subset').empty();
    $('#filter_subset').append('<option value="">Subset</option>');
    var subsets_in_doc = [];

    $('.dm_row:visible').find('.subset_in_doc').each(function() {
        var subset_nm = $(this).text();
        var subset_id = $(this).attr('id').split('_').pop();

        subsets_in_doc.push({
            'subset_id': subset_id,
            'subset_nm': subset_nm
        });
    });

    subsets_in_doc.sort(function(a, b) {
        var nameA = a.subset_nm.toLowerCase(), nameB = b.subset_nm.toLowerCase()

        if (nameA < nameB)
            return -1;
        if (nameA > nameB)
            return 1;

        return 0; //default return value (no sorting)
    });

    $.each(subsets_in_doc, function() {
        if($('#filter_subset option[value='+this.subset_id+']').length == 0)
            $('#filter_subset').append('<option value="'+this.subset_id+'">'+this.subset_nm+'</option>');
    });
}

$('.subs_in_doc_wrapper').live('mouseover mouseout', function(event) {
    var sub_in_doc_local = $(this).find('.subset_in_doc');
    if (event.type == 'mouseover') {
        sub_in_doc_local.css({display: 'block'});
        $(this).find('.extra_subs').hide();
    } else {
        sub_in_doc_local.hide();
        sub_in_doc_local.first().css({display: 'inline'});
        $(this).find('.extra_subs').show();
    }
});

$('.dm_filter').change(function() {
    dm_filter(function() {});
});

$('#filter_dmproject').change(function() {
    $('#filter_subset').val('');
    lastSelectedProject = $(this).val();
    dm_filter(function() {
        populate_subset_filters();
    });
});

$('#filter_subset').change(function() {
    dm_filter(function() {});
});

