function get_card_variables_for_psp(proof_set_page_id, callback) {
    $.getJSON('textUpdateHelper.php', { 'get_card_variables_for_psp': proof_set_page_id }, callback);
}

$('body').delegate('a.show_edit_variables', 'click', function(e) {
    e.preventDefault();
    var that = $(this);
    var proof_set_page_id = that.attr('id').split('_').pop();
    get_card_variables_for_psp(proof_set_page_id, function(card_variables) {
        var html = $('<div class="card-variable-edit-main-wrap" id="cveditpsp_'+proof_set_page_id+'"/>');

        $.each(card_variables, function(cvK, card_variable) {
            var cvWrap = $('<div class="card-variable-edit-wrap" />');
            var input = $('<textarea class="cv_editable" id="cvedit_'+card_variable.id+'"></textarea>');
            input.text(card_variable.variable_value);
            cvWrap.append('<h6>'+card_variable.subset_variable.name+'</h6>');
            cvWrap.append(input);
            html.append(cvWrap);
        });

        var menu_wrap = $('<div class="card-variable-edit-menu-wrap" />');
        menu_wrap.append('<a id="verify_card_variables_edit" href="javascript:;" class="button2">Verify</a>');
        menu_wrap.append('<a id="cancel_card_variables_edit" href="javascript:;" class="button2">Cancel</a>');

        html.append(menu_wrap);

        $.fancybox(
            $('<div/>').append(html).html(),
            {
                'autoDimensions'	: false,
                'width'         	: 600,
                'height'        	: 500,
                'disableNavButtons' : true,
                onComplete: function() {
                    $('#cancel_card_variables_edit').click(function(e) {
                        e.preventDefault();
                        //var psp_id = get_proof_set_page_id_for_current_cv_edit();
                        $.fancybox.close();
                        // maybe make it so that the annotation box reappears after this closes
                        return false;
                    });

                    $('.cv_editable').change(function() {
                        $(this).addClass('cv-updated');
                    });

                    $('#verify_card_variables_edit').click(function(e) {
                        e.preventDefault();
                        if(!$('.cv_editable.cv-updated').length) {
                            alert('Please update at least one variable.');
                            return false;
                        }
                        var that = $(this);
                        var psp_id = get_proof_set_page_id_for_current_cv_edit();
                        var main_wrap = $('div.card-variable-edit-main-wrap');
                        that.remove();
                        var cv_wraps = get_card_variable_edit_wraps(psp_id);

                        $.post(
                            'textUpdateHelper.php',
                            {
                                check_for_updates: 1,
                                proof_set_page_id: psp_id,
                                card_variable_wraps: cv_wraps
                            },
                            function(response) {
                                $('div.card-variable-edit-wrap').hide();
                                var main_cv_wrap = $('div.card-variable-edit-main-wrap');
                                var updates_wrap = $('<table/>');

                                $.each(response, function() {
                                    $.each(this.annotations, function() {
                                        updates_wrap.append('<tr><td>'+this+'</td></tr>');
                                    });
                                });

                                main_cv_wrap.prepend(updates_wrap);
                                main_cv_wrap.prepend('<h6>The following annotations will be added and card variables will be updated</h6>');
                                main_wrap.find('div.card-variable-edit-menu-wrap').prepend('<a id="save_card_variables_edit" href="javascript:;" class="button2">Save</a>');

                                $('#save_card_variables_edit').click(function(e) {
                                    e.preventDefault();
                                    $.post(
                                        'textUpdateHelper.php',
                                        {
                                            make_updates: 1,
                                            proof_set_page_id: psp_id,
                                            card_variable_wraps: cv_wraps,
                                            user_id: userID
                                        },
                                        function(response) {
                                            let forceRejected = false

                                            if (response.annotations.length > 0) {
                                                forceRejected = true
                                            }

                                            add_annotation_to_screen(response.annotations, forceRejected);
                                            $.fancybox.close();
                                        },
                                        'json'
                                    );
                                    return false;
                                });
                            },
                            'json'
                        );

                        return false;
                    });
                }
            }
        );
    });
    return false;
});

function get_card_variable_edit_wraps(psp_id) {
    var cv_wraps = [];

    $('div.card-variable-edit-wrap').each(function() {
        var that_cv_edit_wrap = $(this);
        var input = that_cv_edit_wrap.find('.cv_editable');
        if(!input.hasClass('cv-updated')) {
            return true;
        }
        var cv_editable = {};
        cv_editable.card_variable_id = input.attr('id').split('_').pop();
        cv_editable.new_variable_value = input.val();
        cv_editable.proof_set_page_id = psp_id;
        cv_wraps.push(cv_editable);
    });

    return cv_wraps;
}

function get_proof_set_page_id_for_current_cv_edit() {
    return $('div.card-variable-edit-main-wrap').attr('id').split('_').pop();
}