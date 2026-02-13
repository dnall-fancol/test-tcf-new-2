var emails_to_test = [
    'mjrothe@cartamundiusa.com',
    'ckennedy@cartamundiusa.com',
    'bwood@carlsonprint.com',
    'nbreese@cartamundiusa.com',
    'warren.brown@cardstoninc.com',
    'ljones@pbmgraphics.com',
    'bgroupe@strine.com',
    'coslin@carlsonprint.com',
    'jhenderson@cartamundiusa.com',
    'jfrank@gcpackaging.com',
    'macdept@cartamundiusa.com',
    'markb@hsrouting.com',
    'trauch@gcpackaging.com',
    'llewis@carlsonprint.com',
    'jbullock@carlsonprint.com',
    'msummers@strine.com',
    'jesse.zito@keystoneprint.com',
    'ashley.keen@keystoneprint.com',
    'garygates@performanceprinting.com',
    'dfairley@printarts.com',
    'rchauhan@printarts.com',
    'prepress@printarts.com',
    'rhicks@cartamundiusa.com',
    'aerickson@printarts.com',
    'bjones@pbmgraphics.com',
    'jbennett@pbmgraphics.com',
    'schavious@cartamundiusa.com',
    'gmiller@carlsonprint.com',
    'JPeralez@CarlsonPrint.com',
];

$.getJSON('../ObjectManagementTools/impositionShippedContacts.php', { fetchAll: 1 }, function(results) {
    emails_to_test = $.map(results, function(v) {
        return v.email.toLowerCase();
    });
});

if(is_chrome) {
    function show_imposition_shipped_create(proof_set_id) {
        var popup_html = $('<div/>')
                .append('<label class="popup_label">Add Emails <span>Comma seperated <span style="display: block;" id="default_shipped_users_list"></span></span></span></label><textarea id="extra_emails"></textarea>')
                .append('<label class="popup_label">Operator Note</label><textarea id="ship_note"></textarea>')
                .append("<a href='javascript:;' class='save_shipped_impo button2' id='markshippedps_"+proof_set_id+"'>Submit</a>");

        $.fancybox(
            popup_html.html(),
            {
                'autoDimensions'	: false,
                'width'         	: 350,
                'height'        	: 450,
                'onComplete'        : function() {
                    if(!project_code)
                        return;

                    $.ajax({
                        type: "POST",
                        url: "../ProofReviewCenter/class.MiscProof.php",
                        data: "get_users_to_send_shipped_message_to="+project_code,
                        dataType: "text",
                        success: function(data) {
                            $('#default_shipped_users_list').text(data);
                        }
                    });
                }
            }
        );
    }

    function send_imposition_shipped(proof_set_id, extra_emails, impo_shipped_img, ship_note) {
        $.ajax({
            type: "POST",
            url: "../ProofReviewCenter/class.MiscProof.php",
            data: "notify_imposition_shipped="+proof_set_id+"&extra_emails="+extra_emails+"&impo_shipped_img="+impo_shipped_img+"&ship_note="+ship_note,
            dataType: "json",
            success: function(data) {

            }
        });
    }

    $('.mark_shipped').click(function() {
        var proof_set_id = $(this).parent().parent().find('.impopsviewlink');

        if(proof_set_id.length > 0) {
            proof_set_id = proof_set_id.attr('id').split('_').pop();
        } else {
            proof_set_id = $(this).attr('id').split('_').pop();
        }

        show_imposition_shipped_create(proof_set_id);
    });

    $('.save_shipped_impo').live('click', function() {
        var ps_id = $(this).attr('id').split('_').pop();
        send_imposition_shipped(ps_id, $('#extra_emails').val(),
            '', $('#ship_note').val());

        $(this).remove();
        $.fancybox.close();
        $('#proofsetimpoview_'+ps_id).parent().parent().find('.mark_shipped').replaceWith("<img style='width: 16px;' class='shipped_check' src='../images/green_check.gif' title='Shipped'/>");
    });
} else {
    function show_imposition_shipped_create(proof_set_id) {

        var popup_html = $('<div/>');
        popup_html.append($('<form id="mark_impo_shipped_" action="_process_impo_shipped.php" method="post" enctype="multipart/form-data" name="mark_impo_shipped"></form>')
                .append('<label class="popup_label">Add Emails <span>Comma seperated <span style="display: block;" id="default_shipped_users_list"></span></span></span></label><textarea name="extra_emails" id="extra_emails"></textarea>')
                .append('<label class="popup_label">Operator Note</label><textarea name="ship_note" id="ship_note"></textarea>')
                .append('<input type="hidden" name="proof_set_id" value="'+proof_set_id+'"/>')
                .append("<button id='mark_impo_shipped_submit' style='display: block; margin-top: 15px;' type='submit'>Submit</button>"));

        $.fancybox(
            popup_html.html(),
            {
                'autoDimensions'	: false,
                'width'         	: 350,
                'height'        	: 450,
                'onComplete'        : function() {
                    if(!project_code)
                        return;

                    $.ajax({
                        type: "POST",
                        url: "../ProofReviewCenter/class.MiscProof.php",
                        data: "get_users_to_send_shipped_message_to="+project_code,
                        dataType: "text",
                        success: function(data) {
                            $('#default_shipped_users_list').text(data);
                        }
                    });
                }
            }
        );
    }

    $('.mark_shipped').click(function() {
        var proof_set_id = $(this).parent().parent().find('.impopsviewlink');

        if(proof_set_id.length > 0) {
            proof_set_id = proof_set_id.attr('id').split('_').pop();
        } else {
            proof_set_id = $(this).attr('id').split('_').pop();
        }

        show_imposition_shipped_create(proof_set_id);
    });
}

$('#mark_impo_shipped_submit').live('click', function(event){
    $(this).hide();
    $('#mark_impo_shipped_').submit();
});

$("#mark_impo_shipped_").live("keypress", function(e) {
    if (e.keyCode == 13) {
        e.preventDefault();
        return false;
    }
});

$('#extra_emails').live('keyup', function(e) {
    var code = (e.keyCode ? e.keyCode : e.which);
    e.preventDefault();

    var that = $(this);

    var input_text = that.val().toLowerCase();
    var emails = input_text.split(',');
    var latest_email = $.trim(emails.pop());

    if(code == 13) {
        var recommended_email = $('#recommended_email').text();
        $('#recommended_email').remove();
        latest_email = recommended_email+',';
        emails.push(latest_email);
        input_text = emails.join(",");
        $('#extra_emails').val(input_text);
    } else {
        var recommended_email = null;
        $('#recommended_email').remove();

        if(latest_email.length < 2)
            return;

        $.each(emails_to_test, function() {
            if(this.indexOf(latest_email) != -1 && this != latest_email) {
                recommended_email = this;
                return false;
            }
        });

        if(recommended_email) {
            that.after($('<span id="recommended_email">'+recommended_email+'</span>'));
        }
    }

    return false;
});