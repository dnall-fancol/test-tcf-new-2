$(document).ready(function () {
    if(project) {
        $.tablesorter.addParser({
            id: 'designschedulesubsetcol',
            is: function(s) {
                return false;
            },
            format: function(s, table, cell) {
                return $(cell).find('.sub-nm').text();
            },
            type: 'text'
        });

        $.tablesorter.addParser({
            id: 'designscheduledate',
            is: function(s) {
                return false;
            },
            format: function(s, table, cell) {
                var $td = $(cell);
                var ts = $td.data('timestamp');
                if(!ts) {
                    return '';
                }
                return +ts;
            },
            type: 'numeric'
        });

        $.tablesorter.addParser({
            id: 'designschedulecheck',
            is: function(s) {
                return false;
            },
            format: function(s, table, cell) {
                var $td = $(cell);
                var $check = $td.find('input[type=checkbox]').first();
                if($check.length) {
                    if($check.is(':checked')) {
                        return 0;
                    }
                    return 1;
                } else {
                    if($td.text() == 'Y') {
                        return 0;
                    }
                    return 1;
                }
            },
            type: 'numeric'
        });

        $('.design_schedule_manager').each(function() {
            var $manager_tbl = $(this);
            var manager_headers = get_table_headers($manager_tbl);
            var subset_col_i = $manager_tbl.find('thead').find('th.subset-col').index();

            $manager_tbl.tablesorter({
                sortList: [[subset_col_i,0]],
                widgets: ["zebra"],
                headers: manager_headers,
                emptyTo: 'bottom'
            });
        });

        $('.design_schedule').each(function() {
            var $ds_tbl = $(this);
            var ds_headers = get_table_headers($ds_tbl);
            var subset_col_i = $ds_tbl.find('thead').find('th.subset-col').index();

            $ds_tbl.tablesorter({
                sortList: [[subset_col_i,0]],
                widgets: ["zebra"],
                headers: ds_headers,
                emptyTo: 'bottom'
            });
        });
    }

    $('#project_select').change(function (e) {
        e.preventDefault();
        var $that = $(this);
        var project_id = $that.val();
        window.location = page_file+'?project_id=' + project_id;
        return false;
    });
});

function get_table_headers($tbl) {
    var headers = {};
    $tbl.find('thead').find('th').each(function() {
        var $th = $(this);
        if($th.hasClass('no-sort')) {
            headers[$th.index()] = { sorter: false };
        } else if($th.hasClass('date-sort')) {
            headers[$th.index()] = { sorter: 'designscheduledate', empty : 'bottom' };
        } else if($th.hasClass('check-sort')) {
            headers[$th.index()] = { sorter: 'designschedulecheck', empty : 'bottom' };
        } else if($th.hasClass('subset-col')) {
            headers[$th.index()] = { sorter: 'designschedulesubsetcol', empty : 'bottom' };
        }
    });
    return headers;
}