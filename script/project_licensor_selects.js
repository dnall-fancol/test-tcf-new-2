function get_projects() {
    $('#project_select').empty();
    // console.log('ddd');
    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "getProjects=1&with_only_code=1",
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#project_select').empty();
            $('#project_select').append('<option value="0">Project</option>');
            $('#project_select').append(r);
        }
    });
}

$(document).ready(function () {
    $('#project_licensor_select').change(function () {
        $('#component_select').empty();
        // checkExistBoard($(this).val());

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "existBoardbyProject=" + $(this).val(),
            dataType: "text",
            cache: true,
            success: function (r) {
                if (r > 0) {
                    $('#select_subset_board').removeClass('d-none');
                    $('#select_subset_board u').text('(Show Subsets Instead)');
                    $('#component_select_label_wrap').text('Board');
                    getBoards();
                } else {
                    $('#select_subset_board').addClass('d-none');
                    $('#select_subset_board u').text('(Show Boards Instead)');
                    $('#component_select_label_wrap').text('Subset');
                    let withTeams = ((window.hasOwnProperty('load_by') && window.load_by === 'team') || (window.hasOwnProperty('project_is_team_mode') && window.project_is_team_mode)) ? 1 : 0;
                    getSubsets(withTeams);
                }
            }
        });
    });
})

function getSubsets(withTeams = 0) {
    var project_id_ = $('#project_licensor_select').val();
    if (project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: {
            projectLicensor: project_id_,
            withTeams: withTeams,
        },
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#component_select').empty().append(r);

            if (_subset_board_id != '') {
                $('#component_select option[value=' + _subset_board_id + ']').attr('selected', 'selected');
                $('#component_select').change();
            }

            $('#component_select_label_wrap').text('Subset');
        }
    });
}

function getBoards() {
    var project_id_ = $('#project_licensor_select').val();
    if (project_id_ == 0) return;

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "boardLicensor=" + project_id_,
        dataType: "text",
        cache: true,
        success: function (r) {
            $('#component_select').empty().append(r);

            if (_subset_board_id != '') {
                $('#component_select option[value=' + _subset_board_id + ']').attr('selected', 'selected');
                $('#component_select').change();
            }

            $('#component_select_label_wrap').text('Board');
        }
    });
}