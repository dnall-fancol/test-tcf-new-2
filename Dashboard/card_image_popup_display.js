function card_image_popup_display(ident, type, side) {
    $.ajax({
        type: "POST",
        url: "../Dashboard/card_image_popup_display.php",
        data: "ident="+ident+"&type="+type+"&side="+side,
        dataType: "html",
        cache: true,
        success: function(data) {
            $.fancybox(
                data,
                {
                    'autoDimensions'	: false,
                    'width'         	: 750,
                    'height'        	: 600,
                    'transitionIn'		: 'none',
                    'transitionOut'		: 'none',
                    'showNavArrows'     : false
                }
            );
        }
    });
}

$('.card_image_popup_display_image_name').live('click', function() {
    var nm = $(this).attr('id').split('-').pop();
    card_image_popup_display(nm, 'image_name', '');
});

$('.card_image_popup_display_image_id').live('click', function() {
    var id_ = $(this).attr('id').split('-').pop();
    card_image_popup_display(id_, 'image_id', '');
});

$('.card_image_popup_display_panel_id').live('click', function() {
    var i = $(this).attr('id').split('-');
    var sd_ = (i.length == 3) ? i[2] : '';
    card_image_popup_display(i[1], 'panel_id', sd_);
});