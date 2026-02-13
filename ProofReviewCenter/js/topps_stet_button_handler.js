$('body').delegate('.topps_stet_button', 'click', function() {
    var anno_id = $(this).parent().attr('id').split('_').pop();
    var extra_class = '';

    if($(this).hasClass('from_prc_verify_span'))
        extra_class += 'from_prc_verify_span';

    var add_stet_box_html = $('<div><h6>Please enter a STET note.</h6><br/></div>')
                    .append('<input id="topps_stet_button_text" type="text"/>')
                    .append('<a class="button2 topps_stet_button_submit '+extra_class+'" id="addstetinfoadd_'+anno_id+'_'+userID+'" href="javascript:;">Add</a>');
    
    $.fancybox(
        add_stet_box_html.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 320,
            'height'        	: 110
        }
    );
});

$('body').delegate('.topps_stet_button_submit', 'click', function() {
    var id = $(this).attr('id').split('_');
    
    if(current_page_name && current_page_name == 'topps_review') {
        add_topps_stet(id[1], id[2], $('#topps_stet_button_text').val(), $(this).hasClass('from_prc_verify_span'));
    }

    $.fancybox.close();
});

function add_topps_stet(anno_id, user_id, comment_text, return_verify) {
    var return_verify_ = '';

    if(return_verify)
        return_verify_ = '&return_verify=1';

    var query_str = "add_stet="+anno_id+"&user_id="+user_id+"&comment_text="+comment_text+return_verify_;

    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.MiscProof.php",
        data: query_str,
        dataType: "json",
        success: function(data) {
            if(return_verify) {
                display_topps_stet_verify(data);
            } else {
                var notescontainer = display_topps_stet(data);
                var add_topps_stet_button = notescontainer.parent().find('.topps_stet_button');
                add_topps_stet_button.attr('title', 'Delete STET');
                add_topps_stet_button.find('img').attr('src', '../images/paper_plus.png');
                add_topps_stet_button.removeClass('topps_stet_button').addClass('topps_stet_button_remove');
            }

            var $annoWrap = $('#annoidwrap_'+anno_id);

            if (!$annoWrap.length) {
                $annoWrap = $('#verifyannoid_'+anno_id);
            }

            if (!$annoWrap.length) {
                console.log("Error finding annotation wrapper during STET.");
            }

            var page_obj = $annoWrap.parent().parent();
            var page_img = page_obj.find('.page_status_wrapper_td').find('.image');

            if(!page_has_annotations(page_obj)
                && page_img.attr('src') !== '../images/yellow_ex.png') {
                page_img.click();
            }
        }
    });
}

function display_topps_stet(stet) {
    var notescontainer = $('#parentNotesContainer_'+stet.annotation_id);
    notescontainer.append('<span class="notesDiv stetNotesDiv">'+stet.note_with_details+'</span>');
    notescontainer.parent().addClass('STET');
    return notescontainer;

}

function display_topps_stet_verify(stet) {
    var verifyanno = $('#verifyannoid_'+stet.anno_id);
    verifyanno.replaceWith(stet.verify_str);
    return verifyanno;
}

$('body').delegate('.topps_stet_button_remove', 'click', function() {
    var anno_wrapper = $(this).parent();
    var anno_id = anno_wrapper.attr('id').split('_').pop();
    anno_wrapper.removeClass('STET');

    anno_wrapper.find('.stetNotesDiv').remove();

    var add_topps_stet_button = anno_wrapper.find('.topps_stet_button_remove');
    add_topps_stet_button.attr('title', 'Add STET');
    add_topps_stet_button.find('img').attr('src', '../images/paper_x.png');
    add_topps_stet_button.removeClass('topps_stet_button_remove').addClass('topps_stet_button');

    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.MiscProof.php",
        data: "remove_all_stets_from_anno="+anno_id,
        success: function() {
            var page_obj = $('#annoidwrap_'+anno_id).parent().parent();
            var page_img = page_obj.find('.page_status_wrapper_td').find('.image');
            if(page_has_annotations(page_obj) && page_img.attr('src') != '../images/yellow_ex.png') {
                page_img.click();
            }
        }
    });
});