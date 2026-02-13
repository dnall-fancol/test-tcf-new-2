$(document).ready(function () {
    var $subset_ids = $('#subset_ids');
    var $change_type_id = $('#change_type_id');
    var $project_id = $('#project_id');

    $subset_ids.chosen({
        width: "90%"
    });

    $change_type_id.chosen({
        width: "90%"
    });

    $change_type_id.change(function () {
        var $that = $(this);
        var $other_change_type_description = $('#other_change_type_description');

        if ($that.find('option:selected').text().includes('Other')) {
            $('.other-change-type-wrap').show();
            $other_change_type_description.focus();
        } else {
            $('.other-change-type-wrap').hide();
            $other_change_type_description.val('');
        }
    });

    $project_id.change(function () {
        var $that = $(this);
        var project_id = $that.val();

        load_subsets(project_id);

        load_project_details(project_id, function (project_details) {
            show_street_date(project_details);
        });
    });

    $('#form').submit(function (e) {
        var errors = [];
        var $errors = $('#errors');
        $errors.empty();

        var project_id = +$('#project_id').val();
        if (!project_id) {
            errors.push('Select a project.');
        }

        var subset_ids = $('#subset_ids').val();
        if (!subset_ids || !subset_ids.length) {
            errors.push('Select a subset.');
        }

        var $change_type_id = $('#change_type_id');
        var change_type_id = $change_type_id.val();
        if (!change_type_id || !change_type_id.length) {
            errors.push('Select a change type.');
        }

        var change_type_name = $change_type_id.find('option:selected').text();
        if (change_type_name.includes('Other') && !$('#other_change_type_description').val()) {
            errors.push('Enter a description for the other change type.');
        }

        var business_case_for_change = $.trim($('#business_case_for_change').val());
        if (!business_case_for_change) {
            errors.push('Enter a business case for the change.');
        }

        var change_requested = $.trim($('#change_requested').val());
        if (!change_requested) {
            errors.push('Enter the change description.');
        }

        var due_on = $.trim($('#due_on').val());
        if (due_on && !isValidDate(due_on)) {
            errors.push('Enter a valid due date (MM/DD/YY).');
        }

        var cut_bait_due_on = $.trim($('#cut_bait_due_on').val());

        if (!cut_bait_due_on) {
            errors.push('Enter a cut bait due date.');
        } else if (!isValidDate(cut_bait_due_on)) {
            errors.push('Enter a valid cut bait due date (MM/DD/YY).');
        }

        if (errors.length) {
            $.each(errors, function () {
                $errors.append('<li>' + this + '</li>');
            });

            return false;
        } else {
            return true;
        }
    });

    $change_type_id.trigger('change');
    load_subsets($project_id.val());
});

function isValidDate(dateStr) {
    return moment(dateStr, "MM/DD/YY", true).isValid();
}

function load_subsets(project_id) {
    if (project_id) {
        $.getJSON(
            'requestHelper.php',
            {subsets_for_project: project_id},
            function (subsets) {
                var $subset_wrap = $('#subset_ids_opt');
                $subset_wrap.empty();

                $.each(subsets, function () {
                    var sel = '';
                    if (typeof subset_ids !== "undefined" && $.inArray(this.id, subset_ids) !== -1) {
                        sel = 'selected="selected"';
                    }
                    $subset_wrap.append('<option ' + sel + ' value="subset_id_' + this.id + '">' + this.name + '</option>');
                });

                $('#subset_ids').trigger("chosen:updated");
            }
        )
    }
}

function load_project_details(project_id, cb) {
    $.getJSON(
        'requestHelper.php',
        {project_details: project_id},
        cb
    )
}

function show_street_date(project) {
    var $street_date_wrap = $('#street_date_wrap');
    if (project.street_date_formatted != '0000-00-00') {
        $street_date_wrap.text(project.street_date_formatted);
    } else {
        $street_date_wrap.empty();
        $street_date_wrap.text('Not Set');
    }
}