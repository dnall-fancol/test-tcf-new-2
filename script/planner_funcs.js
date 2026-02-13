$('#pu_image_fr').change(function() {
    if($(this).is(':checked')) {
        $('#pu_crop_fr').attr('disabled', '');
    } else {
        $('#pu_crop_fr').attr('disabled', 'disabled');
        $('#pu_crop_fr').attr('checked', '');
    }
});

$('#pu_image_bk').change(function() {
    if($(this).is(':checked')) {
        $('#pu_crop_bk').attr('disabled', '');
    } else {
        $('#pu_crop_bk').attr('disabled', 'disabled');
        $('#pu_crop_bk').attr('checked', '');
    }
});

Object.size = function(obj) {
    var size = 0, key;
    for (key in obj) {
        if (obj.hasOwnProperty(key)) size++;
    }
    return size;
};

$('#select_all_subs').click(function() {
    $('.select_subject').attr('checked', 'checked');
});

$('#projects').change(function() {
    var id = $(this).val();
    if(id == 0) { return; }

    $('#components').empty();
    get_components();
});

function get_components() {
    var project_id_ = $('#projects').val();
    if(project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "projectId="+project_id_,
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#components').empty().append('<option value="0">Component</option>'+r);
            check_if_can_submit();
        }
    });
}

function get_subjects() {
    $('#subjects_holder').hide();
    $('#subjects_wrapper tbody').empty();
    var subset_id = $('#subsets').val().split('_').pop();
    $.ajax({
        type: "POST",
        url: "class.SubjectPlanningHelper.php",
        data: "get_subjects=1&subset_id="+subset_id+"&panel_code="+$('#panels').val(),
        dataType: "json",
        cache: true,
        success: function(r) {
            //console.log(r);
            available_subjects = [];
            $.each(r, function() {
                available_subjects[this.id] = this;
                $('#subjects_wrapper tbody').append('<tr id="subject_'+this.id+'"><td>'+this.first_name+' '+this.last_name+'</td><td><input type="checkbox" class="select_subject"/></td></tr>');
            });

            $('#subjects_holder').show();
        }
    });
}

function get_target_subsets() {
    $('#target_subsets').hide();
    $('#target_subsets').empty();
    $('#target_subsets').append('<option value="0">Select Target Subset</option>');
    var project_id = $('#projects').val().split('_').pop();
    $.ajax({
        type: "POST",
        url: "class.SubjectPlanningHelper.php",
        data: "get_target_subsets=1&project_id="+project_id,
        dataType: "json",
        cache: true,
        success: function(r) {
            //console.log(r);
            $.each(r, function() {
                 $('#target_subsets').append('<option value="subset_'+this.id+'">'+this.name+'</option>');
            });
            $('#target_subsets').show();
        }
    });
}

function get_target_panels() {
    $('#target_panels').hide();
    $('#target_panels').empty();
    var target_subset_id = $('#target_subsets').val().split('_').pop();
    $.ajax({
        type: "POST",
        url: "class.SubjectPlanningHelper.php",
        data: "get_target_panels=1&target_subset_id="+target_subset_id,
        dataType: "json",
        cache: true,
        success: function(r) {
            //console.log(r);
            $.each(r, function() {
                 $('#target_panels').append('<option value="subsetpanel_'+this.id+'">'+this.panel_code+'</option>');
            });
            $('#target_panels').show();
            $('#input_info').show();
        }
    });
}

$('#target_subsets').change(function() {
    get_target_panels();
});

$('#submit_top_filters').click(function() {
    get_subjects();
    get_target_subsets();
});

function get_selected_subjects() {
    selected_subjects = {};
    $('.select_subject:checked').each(function() {
        var subject_id = $(this).parent().parent().attr('id').split('_').pop();
        selected_subjects[subject_id] = available_subjects[subject_id];
    });
}