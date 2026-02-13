$('#new_anno_temp').live('change', function() {
    var temp_id = $('#new_anno_temp').val();

    if(current_page_name && current_page_name == 'annotation_center')
        filter_annotations_on_page();

    if(!temp_id) { return; }
    var temp = find_anno_temp(temp_id);
    if(temp)
        $('#new_anno_cat').val(''+temp.category_id);

    show_example_annotation_text();
    $(this).hide();
    $('#new_anno_cat').hide();
    $('.annotation_enter_label').text('Add optional annotation details');
    $('#new_anno_popup').addClass('template_already_selected');
});

$('#new_anno_cat').live('change', function() {
    $('#new_anno_temp').empty();
    var cat_txt = $(this).find('option:selected').text();

    if(!$(this).val())
        cat_txt = 'All';

    var category_id = $(this).val();
    var category = find_anno_cat(category_id);
    show_hide_retouch_vendor(category);

    if(anno_temps) {
        var temps = [];
        $.each(anno_temps, function() {
            if(this.category_id == category_id) {
                temps.push(this);
                return true;
            }
        });
        setup_template_select(cat_txt, temps);
    } else {
        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "get_anno_templates_from_category="+category_id,
            dataType: "json",
            success: function(data) {
                setup_template_select(cat_txt, data);
            }
        });
    }
});

$('#new_anno_temp_filter').live('change', function() {
    var temp_filter = $(this);
    var temp_id = temp_filter.val();

    if(temp_id) {
        var temp = find_anno_temp(temp_id);
        $('#new_anno_cat_filter').val(''+temp.category_id);
    } else {
        $('#new_anno_cat_filter').find('option').first().attr('selected', 'selected');
    }

    filter_annotations_on_page();
});

$('#new_anno_cat_filter').live('change', function() {
    var cat_filter = $(this);
    var cat_id = cat_filter.val();
    var temps_filter = $('#new_anno_temp_filter');
    temps_filter.hide();
    var specific_cat = false;
    var templates_shown = 0;
    temps_filter.empty();
    var cat_filter_text = cat_filter.find('option:selected').text();

    if(cat_id) {
        specific_cat = cat_id;
    }

    $.each(annotation_templates_used_in_group, function(k,v) {
        var temp = find_anno_temp(k);
        if(temp && (!specific_cat || specific_cat && specific_cat == temp.category_id)) {
            temps_filter.append('<option value="'+temp.id+'">'+temp.name+'</option>');
            templates_shown++;
        }
    });

    if(templates_shown != 0) {
        if(specific_cat)
            temps_filter.prepend('<option selected="selected" value="">'+cat_filter_text+' Annos</option>');
        else
            temps_filter.prepend('<option selected="selected" value="">Standard Annos</option>');
    }

    if(cat_filter_text != 'Uncategorized')
        temps_filter.show();

    filter_annotations_on_page();
});

function setup_template_select(cat_txt, data) {
    $('#new_anno_temp').empty();
    $('#new_anno_temp').append('<option value="">'+cat_txt+' Templates</option>');
    $.each(data, function() {
        $('#new_anno_temp').append('<option value="'+this.id+'">'+this.name+'</option>');
    });

    if(current_page_name && current_page_name == 'annotation_center')
        filter_annotations_on_page();

    if(typeof force_template_choice !== 'undefined' && force_template_choice) {
        $('#new_anno_temp').val(''+force_template_choice);
        force_template_choice = false;
    }

    if(!$('#new_anno_cat').hasClass('set_by_category_keyword'))
        $('#new_anno_popup').trigger('keyup');
}

function find_anno_temp(temp_id) {
    var temp = false;
    $.each(anno_temps, function() {
        if(this.id == temp_id) {
            temp = this;
            return false;
        }
    });
    return temp;
}

function find_anno_cat(cat_id) {
    var cat = false;
    $.each(anno_cats, function() {
        if(this.id == cat_id) {
            cat = this;
            return false;
        }
    });
    return cat;
}

$('#disable_templates').click(function() {
    toggle_templates(userID, 0);
    use_template_view = false;
    $('#disable_templates').hide();
    $('#enable_templates').show();
});

$('#enable_templates').click(function() {
    toggle_templates(userID, 1);
    use_template_view = true;
    $('#disable_templates').show();
    $('#enable_templates').hide();
});

function toggle_templates(user_id, toggle) {
    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "toggle_templates_prc="+user_id+"&toggle="+toggle,
        dataType: "text",
        success: function(data) {

        }
    });
}

function filter_for_anno_cat_compare(s) {
    return s.toLowerCase().replace(/[^a-zA-Z0-9."' ]/gi,'');
}

function should_anno_have_cat(category, annotation) {
    var annotation_filtered = filter_for_anno_cat_compare(annotation);
    var keywords = [];
    keywords.push(filter_for_anno_cat_compare(category.keyword));
    keywords.push(filter_for_anno_cat_compare(category.keyword2));
    keywords.push(filter_for_anno_cat_compare(category.keyword3));
    keywords.push(filter_for_anno_cat_compare(category.keyword4));
    keywords.push(filter_for_anno_cat_compare(category.keyword5));

    var matchFound = false;

    $.each(keywords, function(k,v) {
        if(v && annotation_filtered.indexOf(v) != -1) {
            matchFound = true;
            return false;
        }
    });

    return matchFound;
}

$('#new_anno_popup').live('keyup', function (e) {
    if (typeof use_template_view === 'undefined' || !use_template_view) {
        return;
    }

    var that = $(this);
    var str = that.val();
    var str_len = str.length;
    var $new_anno_cat = $('#new_anno_cat');
    var $master_check_wrap = $('#master-checkbox-wrap');
    var temp_already_selected = that.hasClass('template_already_selected');
    var set_by_category_keyword = $new_anno_cat.hasClass('set_by_category_keyword');
    var subset_id_card = null;

    var add_anno_popup_id_a = that.parent().find('.add_anno_popup').attr('id').split('_');
    var proof_set_page_id = add_anno_popup_id_a[1];

    if (proof_set_page_id && psp_id_subset_id_map[proof_set_page_id]) {
        subset_id_card = psp_id_subset_id_map[proof_set_page_id];
    }

    show_hide_retouch_vendor(null);
    $master_check_wrap.show();

    if (!temp_already_selected) {
        if (set_by_category_keyword) {
            $new_anno_cat.removeClass('set_by_category_keyword');
            $new_anno_cat.val('1');
        }

        if (str_len > 3 && (typeof update_new_anno_popup === 'undefined' || update_new_anno_popup)) {
            search_templates_str_and_keyword(str);
        }

        $.each(anno_cats, function (k, v) {
            if (should_anno_have_cat(v, str)) {
                $new_anno_cat.val('' + v.id);
                $new_anno_cat.addClass('set_by_category_keyword');

                if (subset_id_card && subset_retouching_company_map
                    && this.keyword.toLowerCase() == 'retouch' && subset_retouching_company_map[subset_id_card]) {
                    $('#retouching_vendor_sel_message').html('<b>Project admin retoucher:</b> ' + subset_retouching_company_map[subset_id_card]['company']);
                } else {
                    $('#retouching_vendor_sel_message').html('');
                }

                /*if ($master_check.length
                    && typeof designMasterAnnoCat !== 'undefined'
                    && designMasterAnnoCat
                    && +v.id === +designMasterAnnoCat.id
                    && !$master_check.is(':checked')) {
                    $master_check.attr('checked', 'checked');
                }*/

                if ($master_check_wrap.length
                    && typeof designMasterAnnoCat !== 'undefined'
                    && designMasterAnnoCat
                    && +v.id === +designMasterAnnoCat.id) {
                    $master_check_wrap.hide();
                }

                $new_anno_cat.change();
                return false;
            }
        });
    }

    show_example_annotation_text();
    update_new_anno_popup = true;
});

function show_hide_retouch_vendor(category) {
    var vendor_sel = $('#retouching_vendor_sel_wrap');

    if(category && category.retouch_required) {
        vendor_sel.show();
    } else {
        vendor_sel.hide();
    }
}

function show_example_annotation_text() {
    $('#browse_temps_link').remove();

    var custom_text = $('#new_anno_popup').val();
    var template_text = $('#new_anno_temp').find('option:selected').text();
    var template_val = $('#new_anno_temp').val();
    var category_text = $('#new_anno_cat').find('option:selected').text();
    var category_val = $('#new_anno_cat').val();
    var retouching_vendor_name = $('#retouching_vendor_name').text();

    var displayed_example = '';

    if(category_val && category_text && category_text != 'Choose Category' && category_text != 'Normal') {
        let catDispRedClass = ''

        if (category_text === 'MASTER REVISION:') {
            catDispRedClass = 'cat_disp_red'
        }

        displayed_example += `<span class="cat_disp ${catDispRedClass}">`+category_text+'</span> ';
    }

    if(retouching_vendor_name)
        displayed_example += retouching_vendor_name+': ';

    var add_anno_popup_button = $('.add_anno_popup');
    if(add_anno_popup_button.hasClass('multi_add')) {
        var sub_info_arr = add_anno_popup_button.attr('id').split('_');
        var sub_info = $('#csid_'+sub_info_arr[2]).parent().parent();
        var sub_nm = get_abbrv_nm(sub_info.find('.multi_add_full_name').text());
        var subject_info_str = 'Sub '+sub_info.find('.multi_add_subject_num').text()+' '+sub_nm;
        displayed_example += '<span class="sub_disp">'+subject_info_str+'</span> ';
    }

    if(template_val && template_text == custom_text)
        displayed_example += '<span class="temp_disp">'+template_text+'</span>';
    else if(template_val && !custom_text)
        displayed_example += '<span class="temp_disp">'+template_text+'</span>';
    else if(template_val && template_text != custom_text)
        displayed_example += '<span class="temp_disp">'+template_text+'</span>: '+custom_text;
    else
        displayed_example += custom_text;

    displayed_example = '<span id="your_annotation_ex">Review your annotation</span>' + displayed_example;

    $('#example_annotation_output').html(displayed_example);
}

$('.search_suggestion').live('click', function() {
    var temp_id = $(this).attr('id').split('_').pop();
    update_new_anno_popup = false;
    $('#new_anno_cat').removeClass('set_by_category_keyword');
    $('#new_anno_popup').addClass('template_already_selected');
    set_template_selects(temp_id);
    $('.annotation_enter_label').text('Add optional annotation details');
    $('#new_anno_temp').hide();
    $('#new_anno_cat').hide();
    show_example_annotation_text();
});

function setup_suggestions(data) {
    $('#template_search_suggestions').empty();
    var num_suggestions = 0;
    var sorted_suggestions = {};

    $.each(data, function() {
        if(!sorted_suggestions[this.category_id])
            sorted_suggestions[this.category_id] = [];

        sorted_suggestions[this.category_id].push(this);
        num_suggestions++;
    });

    $.each(sorted_suggestions, function(k,v) {
        var cat = find_anno_cat(k);
        $('#template_search_suggestions').append('<span class="suggestion_category">'+cat.name+'</span>');
        $.each(v, function() {
            var suggestion = $('<span id="templatesuggestionid_'+this.id+'" class="search_suggestion">'+this.name+'</span>');
            $('#template_search_suggestions').append(suggestion);
        });
    });

    if(num_suggestions)
        $('#template_search_suggestions').prepend('<span id="select_standard_below">Select standard annotation below</span>');
}

function set_template_selects(temp_id) {
    var temp = find_anno_temp(temp_id);
    $('#new_anno_cat').val(''+temp.category_id);
    force_template_choice = temp_id;
    $('#new_anno_cat').change();
    $('#new_anno_popup').val('');
    $('#template_search_suggestions').empty();
}

function search_templates_str_keyword(str) {
    str = $.trim(str);
    var str_low = str.toLowerCase();

    if(anno_temps) {
        var suggestions = [];
        $.each(anno_temps, function() {
            var keywords = [];
            keywords.push(this.keyword.toLowerCase());
            keywords.push(this.keyword2.toLowerCase());
            keywords.push(this.keyword3.toLowerCase());
            keywords.push(this.keyword4.toLowerCase());
            keywords.push(this.keyword5.toLowerCase());

            if($.inArray(str_low, keywords) != -1) {
                suggestions.push(this);
            }
        });
        if(suggestions.length == 1) {
            set_template_selects(suggestions[0].id);
        } else {
            setup_suggestions(suggestions);
        }
    } else {
        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "search_template_str_keyword="+str,
            dataType: "json",
            success: function(data) {
                if(!data) return;
                set_template_selects(data.id);
            }
        });
    }
}

function search_templates_str(str) {
    str = $.trim(str);
    var str_low = str.toLowerCase();

    if(anno_temps) {
        var data = [];
        $.each(anno_temps, function() {
            var name_low = this.name.toLowerCase();

            if(name_low.toLowerCase().indexOf(str_low.toLowerCase()) != -1) {
                data.push(this);
            }
        });
        setup_suggestions(data);
    } else {
        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "search_template_str="+str,
            dataType: "json",
            success: function(data) {
                setup_suggestions(data);
            }
        });
    }
}

function search_templates_str_and_keyword(str) {
    str = $.trim(str);
    var str_low = str.toLowerCase();

    if(anno_temps) {
        var suggestions = [];
        $.each(anno_temps, function() {
            var name_low = this.name.toLowerCase();

            if(name_low.toLowerCase().indexOf(str_low.toLowerCase()) != -1) {
                suggestions.push(this);
                return true;
            }

            var keywords = [];
            keywords.push(this.keyword.toLowerCase());
            keywords.push(this.keyword2.toLowerCase());
            keywords.push(this.keyword3.toLowerCase());
            keywords.push(this.keyword4.toLowerCase());
            keywords.push(this.keyword5.toLowerCase());

            if($.inArray(str_low, keywords) != -1) {
                suggestions.push(this);
                return true;
            }
        });
        setup_suggestions(suggestions);
    } else {
        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "search_template_str_and_keyword="+str,
            dataType: "json",
            success: function(data) {
                setup_suggestions(data);
            }
        });
    }
}