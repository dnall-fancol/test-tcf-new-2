$('#show_full_subset_names').click(function() {
    oTable = $("#main_table").dataTable();

    if($(this).is(':checked')) {
        oTable.fnSetColumnVis( 4, false );
        oTable.fnSetColumnVis( 5, true );
    } else {
        oTable.fnSetColumnVis( 4, true );
        oTable.fnSetColumnVis( 5, false );
    }
});

$('.show_annotations_on_click').live('click', function() {
    var info = $(this).attr('id').split('_');
    var that = $(this);

    $.ajax({
        type: "POST",
        dataType: "json",
        url: "../ProofReviewCenter/class.MiscProof.php",
        data: "get_annotations_for_cps=1&card_panel_id="+info[1]+"&card_panel_side="+info[2],
        success: function(msg) {
            var popup_html = $('<div/>')
                    .append('<h4>Annotations for '+that.parent().find('.source_image_name').text()+'</h4>');

            var has_open_annos = false;

            $.each(msg.annotations, function() {
                if(this.status == 'open') {
                    popup_html.append('<div class="anno_details_pu">'+this.annotation_with_details+'</div>');
                    has_open_annos = true;
                }
            });

            if(!has_open_annos)
                popup_html.append('This cps has no open annotations. Please view the annotation center.');

            $.fancybox(
                popup_html.html(),
                {
                    'autoDimensions'	: false,
                    'width'         	: 600,
                    'height'        	: 500
                }
            );
        }
    });
});
