var schedule_cell = function(content, style) {
    this.content = $.trim(content);
    this.style = $.trim(style);
};

$('#export_schedule_to_excel, .export_schedule_to_excel').click(function() {
    var irow = 0;
    var icolumn = 0;
    var schedule = {};
    var $that = $(this);
    var table_selector = '#anyid';
    var tableident = $that.attr('data-tableident');

    if(typeof tableident !== typeof undefined && tableident !== false) {
        table_selector = '#'+tableident;
    }

    $(table_selector).find('tr').filter(':visible').each(function() {
        schedule[irow] = {};
        icolumn = 0;
        var row = $(this);
        var to_find = (irow == 0) ? 'th' : 'td';
        var append_as_new_col = row.find('.excel-export-append-new-col');
        append_as_new_col.remove();

        row.find(to_find).filter(':visible').each(function() {
            var td = $(this);

            if(irow == 0) {
                schedule[irow][icolumn] = new schedule_cell(td.text(), '');
            } else {
                var style = '';
                var font = td.find('font:visible');
                if(font.length === 0) {
                    font = td.find('span:visible');
                }
                if(font.length === 0) {
                    font = td;
                }

                if(font.hasClass('achieved') || font.hasClass('design-task-completed'))
                    style = 'achieved';
                else if(font.hasClass('past_due') || font.hasClass('design-task-incomplete-late'))
                    style = 'past_due';
                else if(font.hasClass('default_text') || font.hasClass('design-task-incomplete-not-late'))
                    style = 'default_text';

                schedule[irow][icolumn] = new schedule_cell(font.text(), style);
            }

            icolumn++;
        });

        append_as_new_col.each(function() {
            var $new_col = $(this);
            schedule[irow][icolumn] = new schedule_cell($new_col.text(), '');
            icolumn++;
        });

        irow++;
    });

    if(typeof excel_create_top_row_for_values !== 'undefined') {
        var newSchedule = {0:{}};
        for(var ii=0;ii<icolumn;ii++) {
            if(excel_create_top_row_for_values.hasOwnProperty(ii)) {
                newSchedule[0][ii] = new schedule_cell(excel_create_top_row_for_values[ii], '');
            }
        }
        var startRow = 1;
        $.each(schedule, function() {
            newSchedule[startRow] = this;
            startRow++;
        });
        schedule = newSchedule;
    }

    schedule = encodeURIComponent(JSON.stringify(schedule));

    $.ajax({
        type: "POST",
        url: "../Scheduling/class.ExportScheduleToExcel.php",
        data: "ajax_request=1&export_project_schedule="+schedule,
        dataType: "text",
        success: function(data) {
            window.location = data;
        }
    });
});