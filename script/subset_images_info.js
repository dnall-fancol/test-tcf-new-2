let page_name_title = 'SubsetImagesInfo',
    $main_table,
    $image_filters,
    $images_wrap,
    $card_id_filter,
    $images_num_wrap,
    $tpia_pu_status_filter_wrap,
    $tpia_pu_status_filter,
    $images_rows

$(document).ready(function () {
    $main_table = $('#main_table')
    $image_filters = $('#image_filters')
    $images_wrap = $('#images_wrap')
    $card_id_filter = $('#card_id_filter')
    $images_num_wrap = $('#images_num_wrap')
    $tpia_pu_status_filter_wrap = $('#tpia_pu_status_filter_wrap')
    $tpia_pu_status_filter = $('#tpia_pu_status_filter')
    $images_rows = $images_wrap.find('tr')
})

let updateRows = function () {
    $images_rows.show();
    let filter_statuses = {};
    let card_id_search = $.trim($card_id_filter.val());
    let tpia_pu_status = $tpia_pu_status_filter.val();

    $('.image_filter_input').each(function () {
        let $that_input = $(this);
        filter_statuses[$that_input.attr('id')] = $that_input.is(':checked');
    });

    $images_rows.each(function () {
        var $image_row = $(this);
        var ir_tcid = $image_row.attr('data-toppscardid');
        var ir_tpia_put_status = $image_row.attr('data-tpiapustatus');
        var panel = $image_row.attr('data-panel');
        var side = $image_row.attr('data-side');
        var position = $image_row.attr('data-position');
        var board = +$image_row.attr('data-board');

        if (!filter_statuses['pilp_' + panel]
            || !filter_statuses['pil_' + side]
            || !filter_statuses['pilpo_' + position]
            || (board && !filter_statuses['pilpb_' + board])) {
            $image_row.hide();
            console.log('hidden pil')
        }

        if (card_id_search
            && ir_tcid.substring(0, card_id_search.length) != card_id_search) {
            $image_row.hide();
            console.log('hidden card id')
        }

        if (tpia_pu_status
            && ir_tpia_put_status != tpia_pu_status) {
            $image_row.hide();
            console.log('hidden tpia')
        }
    });

    $main_table.trigger('update');
    update_num_images();
};

$(document).ready(function () {
    if (load_images) {
        var $panel_filter_wrap = $('<div><label class="main_label">Panels</label></div>');
        var $side_filter_wrap = $('<div><label class="main_label">Sides</label></div>');
        var $position_filter_wrap = $('<div><label class="main_label">Positions</label></div>');
        var $board_filter_wrap = $('<div><label class="main_label">Boards</label><button id="board_toggle">toggle</button></div>');

        $.each(panels_in_list, function () {
            $panel_filter_wrap.append('<span><label for="pilp_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilp_' + this + '" value="' + this + '"/></span>');
        });

        $.each(sides_in_list, function () {
            $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pil_' + this + '" value="' + this + '"/></span>');
        });

        $.each(positions_in_list, function () {
            $position_filter_wrap.append('<span><label for="pilpo_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilpo_' + this + '" value="' + this + '"/></span>');
        });

        $.each(boards_in_list, function () {
            $board_filter_wrap.append('<span><label for="pilpb_' + this + '">' + this + '</label><input class="image_filter_input board_checkbox" type="checkbox" checked="checked" id="pilpb_' + this + '" value="' + this + '"/></span>');
        });

        $image_filters.append($panel_filter_wrap).append($side_filter_wrap).append($position_filter_wrap);

        if (boards_in_list.length) {
            $image_filters.append($board_filter_wrap);

            $('#board_toggle').click(function () {
                toggle_all_boards();
            });

            if (boards_in_list.length < 2) {
                $board_filter_wrap.hide();
            }
        }

        $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter').change(updateRows);
    }

    if (preload_component) {
        $('#project_select').change();
    }

    $main_table.tablesorter({
        widgets: ['zebra']
    });

    update_num_images();
    setup_tpia_pu_status_filter();
});

function toggle_all_boards() {
    var $boardCheckboxes = $('.board_checkbox');
    var total = $boardCheckboxes.length;
    var checked = $boardCheckboxes.filter(':checked').length;
    var unchecked = $boardCheckboxes.filter(':not(:checked)').length;

    if (total) {
        if (unchecked) {
            $boardCheckboxes.prop('checked', true);
            updateRows();
        } else if (checked >= total) {
            $boardCheckboxes.prop('checked', false);
            updateRows();
        }
    }
}

function update_num_images() {
    if (load_images) {
        var total_images = $images_rows.length;
        var showing_images = $images_rows.not(':hidden').length;
        $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
    }
}

function setup_tpia_pu_status_filter() {
    var $rows_with_pu_status = $images_rows.filter('.has_tpia_pickup_status');

    if ($rows_with_pu_status.length) {
        var status_map = {};

        $rows_with_pu_status.each(function () {
            var status = $(this).attr('data-tpiapustatus');

            if (status) {
                if (status_map.hasOwnProperty(status)) {
                    status_map[status]++;
                } else {
                    status_map[status] = 1;
                }
            }
        });

        var has_status_maps = false;

        $.each(status_map, function (k, v) {
            $tpia_pu_status_filter.append('<option value="' + k + '">' + k + ' (' + v + ')' + '</option>');
            has_status_maps = true;
        });

        if (!has_status_maps) {
            $tpia_pu_status_filter_wrap.hide();
        }
    }
}

$(document).ready(function () {
    $('#subset_select').change(function () {
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        window.location = "SubsetImagesInfo.php?subset_id=" + $(this).val();
    });

    $('#board_select').change(function () {
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        let board = $(this).val()
        let project_id = $('#project_select').val()
        let url = `SubsetImagesInfo.php?viewType=board&project_id=${project_id}`

        if (board) {
            url += `&board=${board}`
        }

        window.location = url;
    });

    if (link_id_root) {
        $('#rex_image_view_printable_csv').click(function () {
            table_to_csv($('#main_table'), link_id_root, "ImageOutput", link_id_disp);
        });
    }
})
