$(document).ready(function () {
    let mainTable;

    $.fn.dataTable.moment('YYYY-MM-DD');

    mainTable = $('#main-table').dataTable({
        "sPaginationType": "full_numbers",
        "aaSorting": [[0, 'asc']],
        "iDisplayLength": +f.numToShowEntries,
        "columns": [
            {"name": "id"},
            {"name": "created", "type": "date"},
            {"name": "project"},
            {"name": "card"},
            {"name": "panel"},
            {"name": "side"},
            {"name": "status"},
            {"name": "started", "type": "date"},
            {"name": "completed", "type": "date"},
            {"name": "force"},
            {"name": "result"}
        ],
        "aoColumnDefs": [
            {
                "bSortable": false,
                "aTargets": [1]
            },
            {
                "bSortable": false,
                "aTargets": [2]
            },
            {
                "bSortable": false,
                "aTargets": [3]
            },
            {
                "bSortable": false,
                "aTargets": [4]
            },
            {
                "bSortable": false,
                "aTargets": [5]
            },
            {
                "bSortable": false,
                "aTargets": [6]
            },
            {
                "bSortable": false,
                "aTargets": [7]
            },
            {
                "bSortable": false,
                "aTargets": [8]
            },
            {
                "bSortable": false,
                "aTargets": [9]
            },
            {
                "bSortable": false,
                "aTargets": [10]
            },
        ],
        "processing": true,
        "serverSide": true,
        "ajax": {
            "url": "indexRequestHelper.php",
            "type": "POST",
            "data": function (d) {
                return $.extend({}, d, {
                    "f": f
                });
            }
        },
        "orderMulti": false
    });

    $('#main-table_length').find('select[name="main-table_length"]').change(function () {
        $('#numToShowEntries').val(+$(this).val());
    });
});