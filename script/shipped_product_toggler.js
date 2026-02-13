var show_shipped = false;

$('#hide_shipped_chk').change(function() {
    var that = $(this);

    if(that.is(':checked')) {
        show_shipped = false;
    } else {
        show_shipped = true;
    }

    show_or_hide_shipped();
});

function show_or_hide_shipped() {
    if(show_shipped) {
        $('.shipped_product').show();
    } else {
        $('.shipped_product').hide();
    }
}