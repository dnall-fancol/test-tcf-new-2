$(document).ready(function() {
    var $f_project_id = $('#f_project_id');
    var mainTable;

    $f_project_id.change(function() {
        load_subsets($f_project_id.val(), function() {});
    });

    load_subsets($f_project_id.val(), function() {
        $.fn.dataTable.moment('MM/DD/YY');

        mainTable = $('#main-table').dataTable({
            "sPaginationType": "full_numbers",
            "aaSorting": [[2, 'asc']],
            "iDisplayLength": +f.numToShowEntries,
            "columns": [
                { "name": "check" },
                { "name": "view" },
                { "name": "created_at", "type": "date" },
                { "name": "due_on", "type": "date" },
                { "name": "cut_bait_due_on", "type": "date" },
                { "name": "status_last_updated_at", "type": "date" },
                { "name": "status" },
                { "name": "project" },
                { "name": "change_type" },
                { "name": "priority" },
                { "name": "subset" }
            ],
            "aoColumnDefs": [
                {
                    "bSortable": false,
                    "aTargets": [0]
                },
                {
                    "bSortable": false,
                    "aTargets": [1]
                },
                {
                    "bSortable": false,
                    "aTargets": [10]
                }
            ],
            "processing": true,
            "serverSide": true,
            "ajax": {
                "url": "indexRequestHelper.php",
                "type": "POST",
                "data": function ( d ) {
                    return $.extend( {}, d, {
                        "f": f
                    } );
                }
            },
            "orderMulti": false
        });

        $('#main-table_length').find('select[name="main-table_length"]').change(function () {
            $('#numToShowEntries').val(+$(this).val());
        });
    });
});

function load_subsets(project_id, cb) {
    if(project_id) {
        $.getJSON(
            'requestHelper.php',
            { subsets_for_project_used: project_id },
            function(subsets) {
                var $subset_wrap = $('#subset_ids_opt');
                $subset_wrap.empty();

                $.each(subsets, function() {
                    var sel = '';
                    if('subset_id_'+this.id == f.f_subset_id) {
                        sel = 'selected="selected"';
                    }
                    $subset_wrap.append('<option '+sel+' value="subset_id_'+this.id+'">'+this.name+'</option>');
                });

                cb();
            }
        )
    } else {
        cb();
    }
}