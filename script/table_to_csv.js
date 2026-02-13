function table_to_csv(jq_table_element, subset_id, from, link_disp) {
    var rows = [];
    var link_disp_ = link_disp || 'subset_id';

    jq_table_element.find('tr:visible').each(function () {
        var $that_row = $(this);
        if($that_row.closest('thead').hasClass('tableFloatingHeader')) {
            return true;
        }
        var columns = [];
        var definitions_th = $that_row.find('th');
        var definitions = $that_row.find('td');

        definitions_th.each(function () {
            columns.push($.trim($(this).text()));
        });

        definitions.each(function () {
            columns.push($.trim($(this).text()));
        });

        rows.push(columns);
    });

    var rows_ = JSON.stringify(rows);
    rows_ = encodeURIComponent(rows_);

    $.ajax({
        type: "POST",
        url: "../includes/class.TableToCSV.php",
        data: "table_to_csv=" + rows_ + "&" + link_disp_ + "=" + subset_id + "&from=" + from,
        dataType: "text",
        cache: false,
        success: function (data) {
            window.location = data;
        }
    });
}

function table_to_excel(jq_table_element, subset_id, from, link_disp) {
    var rows = [];
    var link_disp_ = link_disp || 'subset_id';

    jq_table_element.find('tr:visible').each(function () {
        var row_ = {};
        var columns = [];
        var that_row = $(this);
        var definitions_th = that_row.find('th');
        var definitions = that_row.find('td');
        var row_style = '';

        if (that_row.hasClass('all_approved'))
            row_style = 'green';

        definitions_th.each(function () {
            columns.push({'value': $(this).text(), 'style': ''});
        });

        definitions.each(function () {
            var style = '';
            var that_td = $(this);

            if (that_td.hasClass('approved') || that_td.hasClass('green') || that_td.hasClass('all_approved'))
                style = 'green';

            columns.push({'value': that_td.text(), 'style': style});
        });

        row_.style = row_style;
        row_.columns = columns;
        rows.push(row_);
    });

    var rows_ = JSON.stringify(rows);
    rows_ = encodeURIComponent(rows_);

    $.ajax({
        type: "POST",
        url: "../includes/class.TableToCSV.php",
        data: "table_to_excel=" + rows_ + "&" + link_disp_ + "=" + subset_id + "&from=" + from,
        dataType: "text",
        cache: false,
        success: function (data) {
            window.location = data;
        }
    });
}