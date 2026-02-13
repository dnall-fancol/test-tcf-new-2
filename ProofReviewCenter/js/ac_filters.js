function filter_annotations_on_page() {
    var temp_id = $('#new_anno_temp_filter').val();
    var cat_id = $('#new_anno_cat_filter').val();
    var cps_wraps = $('.card_panel_side_wrapper');
    
    let retouching_dept = [
        '6', '16', '19', '23', '25', '27', '28', '30', '31', '33', '34', '35',
        '59', '60', '61', '62', '63', '64',
        '72',
    ];

    cps_wraps.each(function () {
        var cps_wrap = $(this);
        var id_ = cps_wrap.attr('id');
        if (!id_) {
            return true;
        }
        var unique_str_of_div = id_;
        var current_cps = anno_center.card_panel_sides[unique_str_of_div];
        var cps_num_visible_annotations = 0;
        var cps_rejected = false;
        var isDoNotProof = false;

        if (cps_wrap.find('.card_do_not_proof').length > 0) {
            isDoNotProof = true;
        }
        
        cps_wrap.find('.annotation').each(function () {
            var anno_wrap = $(this);
            var current_anno_id = anno_wrap.attr('id').split('_').pop();
            var current_anno = current_cps.get_anno_by_id(current_anno_id);
            var anno_show_it = false;
           
            if (!current_anno) {
                return;
            }

            if (_open === true && current_anno.status === 'open') {
                anno_show_it = true;
            }

            if (_closed === true && current_anno.status === 'closed') {
                anno_show_it = true;
            }

            if ((temp_id && current_anno.template_id != temp_id)
                || (cat_id && current_anno.category_id != cat_id)) {
                anno_show_it = false;
            }

            //DEV
            if($.inArray(current_anno.category_id, retouching_dept)!=-1 && cat_id == 99 && current_anno.status === 'open'){                
                anno_show_it = true;
            }

            if (anno_show_it === true) {
                anno_wrap.show();
                cps_num_visible_annotations++;
            } else {
                anno_wrap.hide();
            }


        });

        // DEV
        cps_wrap.find('.cps_proof_status').each(function () {
            var proof_wrap = $(this).attr('class').split(' ').pop();
            if(proof_wrap == 'R'){
                cps_rejected = true;
                // console.log(proof_wrap);
                
            }
        });
        // console.log(cps_rejected);
        
        var hide_it = false;

        if (current_cps.card_active === false && !show_inactive) {
            hide_it = true;
        }

        if (current_cps.composed === false && !show_never_composed) {
            hide_it = true;
        }

        if (isDoNotProof && !show_do_not_proof_filter) {
            hide_it = true;
        }

        if (current_cps.has_open_annotations === false
            && show_annotated_only === true) {
            if ((show_never_composed && current_cps.composed === false) || (show_out_for_proof && current_cps.composed === true && current_cps.status === 'P')) {

            } else {
                hide_it = true;
            }
        }

        if (show_visible_annotated_only === true
            && cps_num_visible_annotations < 1) {
            hide_it = true;
        }

        // DEV
        var card_active_status = cps_wrap.find('.card_active_status').text();
        
        if (show_annotated_only_never_proof === true && current_cps.composed === false /*&& cps_rejected === false*/ && card_active_status != "Inactive") {
            hide_it = false;         
            // if(cps_num_visible_annotations == 0 && cps_rejected === true)  {
            //     hide_it = true;
            // }
                
            // console.log(cps_rejected);
            // console.log(cps_num_visible_annotations);
        }
        if ((show_annotated_only_never_proof || cat_id == 99) && cps_num_visible_annotations == 0 && cps_rejected === true){
            hide_it = true;
        }
        // if (show_annotated_only_never_proof === true /*&& cps_rejected === true*/ && card_active_status != "Inactive") {
        //     hide_it = true;
        // }

        if (hide_it === true) {
            cps_wrap.hide();
        } else {
            cps_wrap.show();
        }
    });
}

$('.group_selector').live('click', function () {
    var group_str = $(this).attr('id').split('_');
    group_str.shift();
    group_str = group_str.join('_');

    $('.cps_chk').attr('checked', '');
    $('.' + group_str).find('.cps_chk:visible').attr('checked', 'checked');
});

$('.display_select_filter').click(function () {
    var type = $(this).attr('id');
    var class_to_add = 'hidden_by_select_filter';

    if (type == 'show_selected_filter') {
        var to_hide_cps_select_checkboxes = $('.cps_chk:visible').not(':checked');
    } else if (type == 'hide_selected_filter') {
        var to_hide_cps_select_checkboxes = $('.cps_chk:visible:checked');
    }

    to_hide_cps_select_checkboxes.each(function () {
        $(this).parent().parent().addClass(class_to_add).hide();
        $(this).attr('checked', '');
    });

    $('#clear_select_filters').show();
});

$('#clear_select_filters').click(function () {
    $('.hidden_by_select_filter').show().removeClass('hidden_by_select_filter');
    $(this).hide();
});

$('#panels').change(function () {
    check_if_can_submit();
});

$('#sides').change(function () {
    check_if_can_submit();
});

$('#submit_top_filters').click(function () {
    $('#top_filters_loading').css({display: 'inline'}).show();
    $(this).hide();
    get_card_panel_sides_and_annos();
});

$('#show_comments').change(function () {
    if ($(this).is(':checked')) {
        $('.comments').show();
        $('#show_system_comments').attr('checked', 'checked');
    } else {
        $('.comments').hide();
        $('#show_system_comments').attr('checked', '');
    }

    $('#show_system_comments').trigger('change');
});

$('#show_system_comments').change(function () {
    if ($(this).is(':checked'))
        $('.system_comment').show();
    else
        $('.system_comment').hide();
});

$('#show_never_composed').change(function () {
    if ($(this).is(':checked'))
        show_never_composed = true;
    else
        show_never_composed = false;

    filter_annotations_on_page();
});

$('#show_out_for_proof').change(function () {
    if ($(this).is(':checked'))
        show_out_for_proof = true;
    else
        show_out_for_proof = false;

    filter_annotations_on_page();
});

$('#show_do_not_proof_filter').change(function () {
    if ($(this).is(':checked'))
        show_do_not_proof_filter = true;
    else
        show_do_not_proof_filter = false;

    filter_annotations_on_page();
});

$('#show_annotated_only').change(function () {
    if ($(this).is(':checked'))
        show_annotated_only = true;
    else
        show_annotated_only = false;

    filter_annotations_on_page();
});

$('#show_visible_annotated_only').change(function () {
    if ($(this).is(':checked'))
        show_visible_annotated_only = true;
    else
        show_visible_annotated_only = false;

    filter_annotations_on_page();
});
//DEV
$('#show_annotated_only_never_proof').change(function () {
    if ($(this).is(':checked'))
        show_annotated_only_never_proof = true;
    else
        show_annotated_only_never_proof = false;

    filter_annotations_on_page();
});

$('#annotation_display_filter').change(function () {

    if ($(this).val() == 'all') {
        _open = true;
        _closed = true;
    } else {
        if ($(this).val() == 'open')
            _open = true;
        else
            _open = false;

        if ($(this).val() == 'closed')
            _closed = true;
        else
            _closed = false;
    }

    filter_annotations_on_page();
});


// These two status change event handlers are depricated in favor of the one above
$('#anno_status_open').change(function () {
    if ($(this).is(':checked'))
        _open = true;
    else
        _open = false;

    filter_annotations_on_page();
});

$('#anno_status_closed').change(function () {
    if ($(this).is(':checked'))
        _closed = true;
    else
        _closed = false;

    filter_annotations_on_page();
});
// End depricated

$('.selection_filters_cps a').click(function () {
    var sel_id = $(this).attr('id');
    $('.cps_chk').attr('checked', '');
    var search_for_status = true;
    var search_for_inactive = false;
    var search_for_correct = null;
    var search_for_proof_partial = null;
    var to_search_status = null;

    if (sel_id == 'select_all_cps') {
        $('.cps_chk:visible').attr('checked', 'checked');
        return;
    } else if (sel_id == 'select_none_cps') {
        $('.cps_chk').attr('checked', '');
        return;
    } else if (sel_id == 'select_undecided_cps') {
        to_search_status = 'P';
    } else if (sel_id == 'select_rejected_cps') {
        to_search_status = 'R';
    } else if (sel_id == 'select_approved_cps') {
        to_search_status = 'A';
    } else if (sel_id == 'select_never_proofed_cps') {
        to_search_status = 'NP';
    } else if (sel_id == 'select_inactive_cps') {
        search_for_inactive = true;
        search_for_status = false;
    } else if (sel_id == 'select_incorrect') {
        search_for_correct = 0;
        search_for_status = false;
    } else if (sel_id == 'select_correct') {
        search_for_correct = 1;
        search_for_status = false;
    } else if (sel_id == 'select_partial_proof') {
        search_for_proof_partial = 1;
        search_for_status = false;
    }     
    
    $('.card_panel_side_wrapper:visible').each(function () {
        var id_ = $(this).attr('id'); 
        var this_ = $(this);
        if (!id_) {
            return true;
        }
        console.log(id_);
        var cps_id = id_;
        var cps_obj = anno_center.card_panel_sides[cps_id];

        if (search_for_status === true && cps_obj.status == to_search_status) {
            $(this).find('.cps_chk').attr('checked', 'checked');
        } else if (search_for_inactive === true && !cps_obj.card_active) {
            $(this).find('.cps_chk').attr('checked', 'checked');
        } else if (cps_obj.status != 'NP') {
            if(cps_obj.comments.length > 0){
                $.each(cps_obj.comments, function (ind, elem) { 
                    if (search_for_correct === 1 && elem.is_corrected == 1) {
                        this_.find('.cps_chk').attr('checked', 'checked');
                    } else if (search_for_correct === 0 && elem.is_corrected == 0) {
                        this_.find('.cps_chk').attr('checked', 'checked');
                    }
                });                
            }

            if(cps_obj.annotations.length > 0){
                $.each(cps_obj.annotations, function (ind, elem) { 
                    if(elem.status != 'closed'){
                        if (search_for_correct === 1 && elem.is_corrected == 1) {
                            this_.find('.cps_chk').attr('checked', 'checked');
                        } else if (search_for_correct === 0 && elem.is_corrected == 0) {
                            this_.find('.cps_chk').attr('checked', 'checked');
                        }
                    }
                });
            }            
        }

        
            // DEV
            if (search_for_proof_partial === 1) {console.log('dddd');
                if(this_.find('.partial_proof_subsets').length > 0){
                    this_.find('.cps_chk').attr('checked', 'checked');
                }else{
                    this_.find('.cps_chk').attr('checked', '');
                }
            }
    });
});

// DEV 
$('#select_pu_cps').click(function () {

    // DEV 
        var _cps_select_checkboxes = $('.cps_chk:visible:checked');
        var html_for_pu_wrapper = $('<div class="pu_wrapper " id="pu_wrapper"/>');
        var html_for_pu_inner = $('<div class="pu_wrapper pu_wrapper_multiple" id="pu_wrapper_inner_" style="height: 90%;"/>');
        html_for_pu_inner.append('<h3>Confirm Add in Queue</h3>');
        html_for_pu_inner.append('<p>Are you sure you want to add the image from the pickup Queue?</p><br/>');
        // html_for_pu_inner.append('<ol class="pu_script_">');
        var card_panel = '';
        var img_name = '';
        var img_pu = '';
        _cps_select_checkboxes.each(function () {
            var this_ = $(this);
            var id_img = this_.parent().parent().children('.cps_licensor').children('img').attr('id');
            var source_info = "";
            var image_pu_name = "";
            var position = 2;

            if(this_.parent().parent().children('.source_info').length > 0){

                // console.log(source_info.indexOf("1:"));
                source_info = this_.parent().parent().children('.source_info').html();
                image_pu_name = this_.parent().parent().children('.source_info').children('.image_pu_name').html();
                if(source_info.indexOf("1:") >= 0){
                    position = 1;
                }

                var method_select = '';
                if(image_pu_name.slice(14, 16)=='**'){
                    method_select = '<option value="PU:RM">PU:RM</option><option value="PU:CROP">PU:PIP</option><option value="PU:SE" selected="selected">PU:SE</option>';
                }else if(image_pu_name.slice(14, 16)=='*'){
                    method_select = '<option value="PU:RM" selected="selected">PU:RM</option><option value="PU:CROP">PU:PIP</option><option value="PU:SE">PU:SE</option>';
                }else{
                    method_select = '<option value="PU:RM">PU:RM</option><option value="PU:CROP"  selected="selected">PU:PIP</option><option value="PU:SE">PU:SE</option>';
                }
                var img = $('#projects option:selected').text()+'_'+this_.parent().parent().children('.topps_card_id').html()+this_.parent().parent().children('.card_panel_code').html()+this_.parent().parent().children('.card_panel_side').html()+position;

                console.log(img);
                console.log(image_pu_name);
                img_name = img_name+img+' || ';
                img_pu = img_pu+image_pu_name+' || ';
                card_panel+='<li style="margin-top: 20px;" class="img_pus img_'+id_img+'"><div><label class="main_label" style="margin-right: 5px;"><b>Images:</b></label><input class="pu_image" name="pu_image" style="margin-right: 10px;" value="'+img+'"/><label class="main_label" style="margin-right: 5px;"><b>Source Images:</b></label><input class="source_image" name="source_image" style="margin-right: 10px;" value="'+image_pu_name.replace("*", "")+'"/> <label class="main_label" style="margin-right: 5px;"><b>Method</b></label><select class="image_filter_input method_select" style="margin-right: 10px;" id="method_select"><option value="">Method</option>'+method_select+'</select></div></li>';
    
            }else{
                card_panel+='<li style="margin-top: 20px;" class="img_'+id_img+'"> Images '+id_img+' No PU Info</li>';
    
            }
        
        });
        
        html_for_pu_inner.append('<ol class="pu_script_">'+card_panel+'</ol');
        img_pu = img_pu.replace(/\*/g, '').slice(0,-3);
        html_for_pu_inner.append('<div style="margin-top: 20px; text-align: center;"><label class="main_label" style="margin-right: 5px;">Image Names:</label><input id="record_names" name="record_names" style="margin-right: 10px; width: 300px;" value="'+img_name+img_pu+'"/></div>');
        html_for_pu_inner.append('<a class="button2" onclick="copyPu()" style="position: absolute; bottom: 0px; right: 110px; padding: 5px 15px;">Copy</a><a class="button2" onclick="addPUMultiScript()" style="position: absolute; bottom: 0px; right: 0px; padding: 5px 15px;">Add in Queue</a>');
        html_for_pu_wrapper.append(html_for_pu_inner);

        $.fancybox(
            html_for_pu_wrapper.html(),
            {
                'autoDimensions'	: false,
                'width'         	: 750,
                'height'        	: 300,
                'onComplete': function(){
                    // append the handler on the top-left corner of fancybox
                     $("#fancybox-wrap").append("<image id='handler' src='../images/drag_drop.png'/>");
                    // set the handler using the handler's element ID
                     $("#fancybox-wrap").setHandler('handler');
                  },
                  'onClosed'		: function() {
                    $("#fancybox-wrap #handler").remove();
                  }
            }
        );
        
        $("#fancybox-wrap").easydrag();

});



$('.selection_filters_anno a').click(function () {
    var sel_id = $(this).attr('id');

    if (sel_id == 'select_all_anno') {
        $('.annotation_chk').attr('checked', '');
        $('.annotation_chk:visible').attr('checked', 'checked');
        return;
    } else if (sel_id == 'select_none_anno') {
        $('.annotation_chk').attr('checked', '');
        $('.annotation_chk:visible').attr('checked', '');
        return;
    } else if (sel_id == 'select_similar') {
        var annos_chked = $('.annotation_chk:checked');
        if (annos_chked.length != 1) {
            alert('Please select one annotation.');
            return;
        }
        var anno_row = annos_chked.parent();
        var anno_text = anno_row.children('.annotation_txt').text();
        $('.annotation_chk').attr('checked', '');
        $('li.annotation:visible').each(function () {
            var that_li_anno = $(this);
            if (that_li_anno.children('.annotation_txt').text() == anno_text) {
                that_li_anno.find('.annotation_chk').attr('checked', 'checked');
            }
        });
    }
});

$('.show_wrapper').click(function () {
    var id = $(this).attr('id');

    if (id == 'show_annotations_wrapper')
        $('#add_annotations_wrapper').show();
    else if (id == 'show_comments_wrapper')
        $('#add_comments_wrapper').show();
    else if (id == 'show_stets_wrapper')
        $('#add_stets_wrapper').show();
    else if (id == 'show_verify_annos_wrapper')
        $('#verify_annotations_wrapper').show();

    $(this).hide();
});

$('#show_inactive').change(function () {
    if ($(this).is(':checked'))
        show_inactive = true;
    else
        show_inactive = false;

    filter_annotations_on_page();
});

function check_if_can_submit() {

    if (display_by == 'imposition') {
        if ($('#projects').val() != 0
            && $('#impositions').val() != 0
            && $('#sides').val() != 0) {
            $('#submit_top_filters').css({display: 'inline'}).show();
            if (preload) {
                preload = false;
                if (all_parameters_provided)
                    $('#submit_top_filters').click();
            }
        } else {
            $('#submit_top_filters').hide();
        }
    } else if (display_by == 'scatter') {
        if ($('#projects').val() != 0
            && $('#scatters').val() != 0
            && $('#sides').val() != 0) {
            $('#submit_top_filters').css({display: 'inline'}).show();
            if (preload) {
                preload = false;
                if (all_parameters_provided)
                    $('#submit_top_filters').click();
            }
        } else {
            $('#submit_top_filters').hide();
        }
    } else {
        if ($('#projects').val() != 0
            && $('#components').val() != 0
            && $('#subsets_boards').val() != 0
            && $('#panels').val() != 0
            && $('#sides').val() != 0) {
            $('#submit_top_filters').css({display: 'inline'}).show();
            if (preload && all_parameters_provided) {
                preload = false;
                if (all_parameters_provided)
                    $('#submit_top_filters').click();
            }
        } else {
            $('#submit_top_filters').hide();
        }
    }
}

function set_ui_display() {
    if (display_by == 'imposition') {
        $('#subset_board_specific_filters').hide();
        $('#imposition_specific_filters').show();
        $('#scatter_specific_filters').hide();
    } else if (display_by == 'scatter') {
        $('#subset_board_specific_filters').hide();
        $('#scatter_specific_filters').show();
        $('#imposition_specific_filters').hide();
    } else {
        $('#subset_board_specific_filters').show();
        $('#imposition_specific_filters').hide();
        $('#scatter_specific_filters').hide();
    }
}

var lastSourceList = null;

$('#hide_sources').click(hideSources);
$('#show_sources').click(showSources);

function hideSources() {
    $('.source_info').remove();
    $('#hide_sources').hide();
    $('#show_sources').show();
}

function showSources(cb = null) {
    var cps_poster = [];

    $.each(anno_center.card_panel_sides, function (k_cps, cps) {
        cps_poster.push({
            card_panel_id: cps.card_panel_id,
            side: cps.card_panel_side
        });
    });

    if (cps_poster.length < 1) {
        if (cb) {
            cb();
        }

        return;
    }

    display_loading_popup('Loading sources...');

    $.post(
        '_get_cps_sources.php',
        {
            card_panel_sides: cps_poster,
            project_code: anno_center.project_code
        },
        function (source_list) {
            lastSourceList = source_list;
            sourceListDisplay(source_list);
            remove_loading_popup();

            if (cb) {
                cb();
            }
        },
        'json'
    );
}

function sourceListDisplay(source_list) {
    $.each(source_list, function (k, v) {
        if (v['images'].length === 0) {
            $('#' + k + ' .popup_img_PU').css("display", "none");
        }
        var $cps_wrap = $('#' + k);

        if ($cps_wrap.length) {
            var $card_active_status = $cps_wrap.find('span.card_active_status');

            if ($card_active_status.length) {
                var $sourceInfoExisting = $cps_wrap.find('span.source_info');

                if ($sourceInfoExisting.length) {
                    $sourceInfoExisting.remove();
                }

                var $source_info = $('<span class="source_info" />');
                var pickup_categories = [];
                var source_image_str = 'Source Images: ';
                var image_mapped = [];

                $.each(v.images, function (k_, v_) {
                    let pu = v_.split(' ');
                    let puName = pu[0]
                    let puNameEle = '<span class="image_pu_name" style="display:none">' + puName + '</span>';

                    if (v_.includes('(') && v_.includes(')')) {
                        const startIndex = v_.indexOf('(')
                        const endIndex = v_.indexOf(')')

                        if (startIndex && endIndex) {
                            const between = v_.substring(startIndex + 1, endIndex)

                            if (between) {
                                if (between.includes('SE')) {
                                    puNameEle = '<span class="image_pu_name" style="display:none">' + puName.replaceAll('*', '') + '**' + '</span>';
                                } else if (between.includes('RM')) {
                                    puNameEle = '<span class="image_pu_name" style="display:none">' + puName.replaceAll('*', '') + '*' + '</span>';
                                }
                            }
                        }
                    }

                    image_mapped.push(k_ + ': ' + v_ + puNameEle);
                });

                if (image_mapped.length) {
                    source_image_str += image_mapped.join(', ');
                    pickup_categories.push(source_image_str);
                }

                if (v.cards.length) {
                    source_image_str = 'Source Cards: ';
                    source_image_str += v.cards.join(', ');
                    pickup_categories.push(source_image_str);
                }

                if (v.vars.length) {
                    source_image_str = 'Source Vars: ';
                    source_image_str += v.vars.join(', ');
                    pickup_categories.push(source_image_str);
                }

                if (pickup_categories.length) {
                    let puCatsJoined = pickup_categories.join(' | ')

                    if (puCatsJoined.includes('CONFLICT')) {
                        $source_info.addClass('source_info_conflict')
                    }

                    $source_info.append(puCatsJoined);
                    $card_active_status.after($source_info);
                }
            }
        }
    });

    $('#hide_sources').show();
    $('#show_sources').hide();
}

$('#set_do_not_print').click(function () {
    var annos_chked = $('.annotation_chk:checked:visible');

    if (annos_chked.length == 0) {
        alert('Please select the annotations you want to update.');
        return;
    }

    var anno_id_comma_str = get_checked_annotations_id_str(annos_chked);

    display_loading_popup();

    $.post(
        'class.MiscProof.php',
        {
            set_do_not_print: anno_id_comma_str
        },
        function (updated_annotations) {
            $.each(annos_chked, function () {
                var that_anno_chked = $(this);
                var that_anno_wrap = that_anno_chked.parent();
                var cur_anno = updated_annotations[parseInt(that_anno_wrap.attr('id').split('_').pop())];
                if (cur_anno) {
                    if (!parseInt(cur_anno.do_not_print)) {
                        that_anno_wrap.removeClass('anno-dnp');
                    } else {
                        that_anno_wrap.addClass('anno-dnp');
                    }
                }
            });
            annos_chked.attr('checked', false);
            remove_loading_popup();
        },
        'json'
    );
});


$('#set_do_not_proof').click(function () {
    var cps = $('.cps_chk:checked:visible');

    if (cps.length === 0) {
        alert('Please select the card panel sides you want to update.');
        return;
    }

    let customMessage = $('#do_not_proof_custom_message').val().trim();
    let cpsList = []

    cps.each(function () {
        let cpsId = $(this).parent().parent().attr('id').split('-')

        let cpsItem = {
            side: cpsId.pop(),
            cardPanelId: cpsId.pop(),
        }

        cpsList.push(cpsItem);
    });

    display_loading_popup();

    $.post(
        '_doNotProof.php',
        {
            setDoNotProof: 1,
            cardPanelSides: cpsList,
            customMessage: customMessage,
        },
        function () {
            cps.attr('checked', false);
            remove_loading_popup();
            $('#submit_top_filters').click();
        },
        'json'
    );
});

$('#unset_do_not_proof').click(function () {
    var cps = $('.cps_chk:checked:visible');

    if (cps.length === 0) {
        alert('Please select the card panel sides you want to update.');
        return;
    }

    let ids = []

    cps.each(function () {
        let cpsElemCDNP = $(this).parent().parent().find('.card_do_not_proof')

        if (cpsElemCDNP.length > 0) {
            let existingDNPId = +cpsElemCDNP.attr('data-card-do-not-proof')

            if (existingDNPId) {
                ids.push(existingDNPId)
            }
        }
    });

    if (ids.length === 0) {
        alert('No CPS with existing Do Not Proof flags have been selected.')
        return
    }

    display_loading_popup();

    $.post(
        '_doNotProof.php',
        {
            unsetDoNotProof: 1,
            existingDNPIds: ids,
        },
        function () {
            cps.attr('checked', false);
            remove_loading_popup();
            $('#submit_top_filters').click();
        },
        'json'
    );
});