$('.quick_view_printable').click(function() {
    var that_button = $(this);
    var table_id = that_button.attr('id').split('__').pop();
    var table = $('#'+table_id);

    if(!table.length) {
        alert('Error creating printable page.');
        return;
    }

    var table_div = $('<div/>').append(table.clone());
    var table_ = table_div.html();
    var max = 1000;
    var min = 1;

    var form_id = 'quick_print_form_'+Math.floor(Math.random() * (max - min + 1)) + min;

    var form = $('<form id="'+form_id+'" style="display: none;" action="../Dashboard/quickPrintable.php" method="post"/>')
                    .append('<textarea name="table">'+table_+'</textarea>')
                    .append('<input type="submit"/>');

    $('body').append(form);
    $('#'+form_id).submit();
});