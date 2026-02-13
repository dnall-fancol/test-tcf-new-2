$(document).ready(function () {
    var $project_code_filter = $('#project_code_filter');
    var $panel_filter = $('#panel_filter');
    var $parallel_filter = $('#parallel_filter');
    var $card_num_prefix_filter = $('#card_num_prefix_filter');
    var $card_num_filter = $('#card_num_filter');
    var $num_inspected_filter = $('#num_inspected_filter');
    var $num_rejected_filter = $('#num_rejected_filter');
    var $note_filter = $('#note_filter');
    var $add_inspection_line_filter = $('#add_inspection_line_filter');
    var $inspections_list = $('#inspections_list');

    var recently_used_reasons = [];
    var colspan_num = $('#thead_row').find('th').size();
    var last_selected_parallel = '';

    implement_combobox($project_code_filter, projects_with_parallels);
    implement_combobox($panel_filter, []);
    implement_combobox($parallel_filter, []);
    implement_combobox($card_num_prefix_filter, []);
    implement_combobox($card_num_filter, []);
    implement_combobox($note_filter, []);

    $project_code_filter.change(process_project_code_filter);
    $project_code_filter.keyup(process_project_code_filter);
    $panel_filter.change(process_panel_filter);
    $panel_filter.keyup(process_panel_filter);
    $card_num_prefix_filter.change(process_card_num_prefix_filter);
    $card_num_prefix_filter.keyup(process_card_num_prefix_filter);
    $card_num_filter.change(process_card_num_filter);
    $card_num_filter.keyup(process_card_num_filter);

    function process_project_code_filter() {
        var $that_input = $(this);
        var project_code = $that_input.val();
        last_selected_parallel = '';

        if (project_code) {
            if (project_code.length === 6) {
                $.getJSON('ParallelsRapidInspectionsHelper.php', {get_panel_filter: project_code},
                    function (results) {
                        clear_and_disable_all_subsequent_filters($that_input);
                        activate_and_set_filter($panel_filter, results);
                        $('#' + $panel_filter.attr('id') + '_combobox_button').trigger('click');
                        get_card_number_prefixes(project_code, '', function (results) {
                            activate_and_set_filter($card_num_prefix_filter, results, false);
                        });
                    }
                );
            }
        } else {
            disable_and_clear_filter($panel_filter);
        }
    }

    function process_panel_filter(e) {
        var $that_input = $(this);
        var panel = $that_input.val();
        var project_code = $project_code_filter.val();
        last_selected_parallel = '';

        var process_card_number_prefixes = function (results) {
            clear_and_disable_all_subsequent_filters($that_input);
            var focus_filter = true;
            if (e.type === 'keyup') {
                focus_filter = false;
            }
            activate_and_set_filter($card_num_prefix_filter, results, focus_filter);
            activate_and_set_filter($card_num_filter, [], false);
            if (focus_filter === true) {
                $('#' + $card_num_prefix_filter.attr('id') + '_combobox_button').trigger('click');
            }
        };

        if (panel) {
            get_card_number_prefixes(project_code, panel, function (results) {
                var card_num_prefix_val = $card_num_prefix_filter.val();
                if ($.inArray(card_num_prefix_val, results) !== -1) {
                    get_card_numbers(project_code, panel, card_num_prefix_val, function (results_cn) {
                        var card_num_filter_val = $card_num_filter.val();
                        if ($.inArray(card_num_filter_val, results_cn) !== -1) {
                            set_filter($card_num_prefix_filter, results);
                            set_filter($card_num_filter, results_cn);

                            get_parallels(project_code, panel, card_num_prefix_val, card_num_filter_val, function (results) {
                                setup_parallel_filter(false, results);
                            });
                        }
                        else {
                            process_card_number_prefixes(results);
                        }
                    });
                }
                else {
                    process_card_number_prefixes(results);
                }
            });
        }
        else {
            disable_and_clear_filter($card_num_prefix_filter);
            disable_and_clear_filter($card_num_filter);

            get_card_number_prefixes(project_code, panel, process_card_number_prefixes);
        }
    }

    function get_card_number_prefixes(project_code, panel, callback) {
        $.getJSON(
            'ParallelsRapidInspectionsHelper.php',
            {
                get_card_number_prefix_filter: 1,
                project_code: project_code,
                panel: panel
            },
            callback
        );
    }

    function process_card_num_prefix_filter(e) {
        var $that_input = $(this);
        var panel = $panel_filter.val();
        var project_code = $project_code_filter.val();
        var card_num_prefix = $that_input.val();

        if (card_num_prefix) {
            card_num_prefix = card_num_prefix.toUpperCase();
            $that_input.val(card_num_prefix);

            get_card_numbers(project_code, panel, card_num_prefix, function (results) {
                clear_and_disable_all_subsequent_filters($card_num_filter);
                var focus_filter = true;
                if (e.type === 'keyup') {
                    focus_filter = false;
                }
                activate_and_set_filter($card_num_filter, results, focus_filter);
                if (focus_filter === true) {
                    $('#' + $card_num_filter.attr('id') + '_combobox_button').trigger('click');
                }
            });
        } else {
            disable_and_clear_filter($card_num_filter);
        }
    }

    function get_card_numbers(project_code, panel, card_num_prefix, callback) {
        $.getJSON(
            'ParallelsRapidInspectionsHelper.php',
            {
                get_card_num_filter: 1,
                project_code: project_code,
                panel: panel,
                card_num_prefix: card_num_prefix
            },
            callback
        );
    }

    function setup_parallel_filter(focus_filter, results) {
        clear_and_disable_all_subsequent_filters($parallel_filter);
        activate_and_set_filter($parallel_filter, results, focus_filter);
        if (focus_filter === true) {
            if (last_selected_parallel && $.inArray(last_selected_parallel, results) !== -1) {
                $parallel_filter.val(last_selected_parallel);
                $parallel_filter.trigger('change');
            } else {
                $('#' + $parallel_filter.attr('id') + '_combobox_button').trigger('click');
            }
        }
    }

    function process_card_num_filter(e) {
        var $that_input = $(this);
        var card_num = $that_input.val();
        var panel = $panel_filter.val();
        var project_code = $project_code_filter.val();
        var card_num_prefix = $card_num_prefix_filter.val();

        if (card_num) {
            card_num = card_num.toUpperCase();
            $that_input.val(card_num);
            if (panel) {
                get_parallels(project_code, panel, card_num_prefix, card_num, function (results) {
                    var focus_filter = true;
                    if (e.type === 'keyup') {
                        focus_filter = false;
                    }
                    setup_parallel_filter(focus_filter, results);
                });
            }
            else {
                $.getJSON(
                    'ParallelsRapidInspectionsHelper.php',
                    {
                        get_panels_for_card_number: 1,
                        project_code: project_code,
                        card_num_prefix: card_num_prefix,
                        card_num: card_num
                    },
                    function (results) {
                        if (results.length === 1) {
                            $panel_filter.val(results[0]);
                            $panel_filter.trigger('change');
                        }
                        else {
                            activate_and_set_filter($panel_filter, results, true);
                            $('#' + $panel_filter.attr('id') + '_combobox_button').trigger('click');
                        }
                    }
                );
            }
        } else {
            disable_and_clear_filter($parallel_filter);
        }
    }

    function get_parallels(project_code, panel, card_num_prefix, card_num, callback) {
        $.getJSON(
            'ParallelsRapidInspectionsHelper.php',
            {
                get_parallel_filter: 1,
                project_code: project_code,
                panel: panel,
                card_num_prefix: card_num_prefix,
                card_num: card_num
            },
            callback
        );
    }

    $parallel_filter.keyup(function () {
        $num_inspected_filter.prop('disabled', false);
    });

    $parallel_filter.change(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        $num_inspected_filter.prop('disabled', false);
        $num_inspected_filter.focus();
        get_num_required_for_num_inspected_if_ready();
        last_selected_parallel = $that_input.val();
    });

    $num_inspected_filter.change(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        if ($that_input.val()) {
            $num_rejected_filter.prop('disabled', false);
            $num_rejected_filter.focus();
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    $num_inspected_filter.keyup(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        if ($that_input.val()) {
            $num_rejected_filter.prop('disabled', false);
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    $num_rejected_filter.keyup(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        enable_note_filter();
        if (!parseInt($that_input.val()) && $num_inspected_filter.val()) {
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    $num_rejected_filter.change(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        var num_rejected = parseInt($that_input.val());
        if (num_rejected) {
            enable_note_filter(true);
        } else {
            $note_filter.prop('disabled', true);
            $note_filter.val('');
        }
        if (!num_rejected && $num_inspected_filter.val()) {
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    function enable_note_filter(focus) {
        focus = typeof focus !== 'undefined' ? focus : false;
        $note_filter.prop('disabled', false);
        $.combobox.find_instance_by_id('note_filter').setSelectOptions(recently_used_reasons);
        if (focus === true) {
            $note_filter.focus();
        }
    }

    $note_filter.keyup(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        if ($that_input.val()) {
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    $note_filter.change(function () {
        var $that_input = $(this);
        clear_and_disable_all_subsequent_filters($that_input);
        if ($that_input.val()) {
            $add_inspection_line_filter.prop('disabled', false);
        }
    });

    $add_inspection_line_filter.click(function () {
        var $that_input = $(this);
        $that_input.prop('disabled', true);

        var panel = $.trim($panel_filter.val());
        var project_code = $.trim($project_code_filter.val());
        var parallel = $.trim($parallel_filter.val());
        var card_num_prefix = $.trim($card_num_prefix_filter.val());
        var card_num = $.trim($card_num_filter.val());
        var num_inspected = parseInt($num_inspected_filter.val());
        var num_rejected = parseInt($num_rejected_filter.val());
        if (!num_rejected) {
            $num_rejected_filter.val('0');
            num_rejected = 0;
        }
        var note = $.trim($note_filter.val());

        var errors = [];

        if (!project_code) errors.push('Enter a project code');
        if (!panel) errors.push('Enter a panel');
        if (!parallel) errors.push('Enter a parallel');
        if (!card_num_prefix) errors.push('Enter a card num prefix');
        if (!card_num) errors.push('Enter a card number');
        if (!num_inspected) errors.push('Enter the num inspected');
        if (!num_rejected && num_rejected !== 0) errors.push('Enter the num rejected');
        if (num_rejected && !note) errors.push('Enter a note');
        if (num_rejected > num_inspected) errors.push('Num rejected cannot be larger than num inspected');

        if (errors.length) {
            alert(errors.join('\n'));
            $that_input.prop('disabled', false);
            return false;
        }

        var argz = {
            rapid_add_inspection: 1,
            project_code: project_code,
            panel: panel,
            parallel: parallel,
            card_num_prefix: card_num_prefix,
            card_num: card_num,
            num_inspected: num_inspected,
            num_rejected: num_rejected,
            note: note,
            user_id: user.id
        };

        $.post(
            'ParallelsRapidInspectionsHelper.php',
            argz,
            function (rapid_inspection_id) {
                argz.id = rapid_inspection_id;
                add_inspection_to_display(argz);

                $num_rejected_filter.val('');
                $note_filter.val('');
                $note_filter.prop('disabled', true);
                $that_input.prop('disabled', false);
                $num_rejected_filter.focus();
            },
            'json'
        );
    });

    function load_inspections() {
        $inspections_list.empty();
        $inspections_list.append('<tr><td colspan="' + colspan_num + '"><img src="../images/spinner.gif"/></td></tr>')

        $.getJSON(
            'ParallelsRapidInspectionsHelper.php',
            {
                get_inspections: 1
            },
            function (results) {
                $inspections_list.empty();
                $.each(results, function () {
                    add_inspection_to_display(this);
                });
            }
        )
    }

    function add_inspection_to_display(inspection_data) {
        var $row = $('<tr class="pri_row" id="pri_' + inspection_data.id + '"/>');
        $row.append('<td>' + inspection_data.project_code + '</td>');
        $row.append('<td>' + inspection_data.panel + '</td>');
        $row.append('<td>' + inspection_data.parallel + '</td>');
        $row.append('<td>' + inspection_data.card_num_prefix + '-' + inspection_data.card_num + '</td>');
        $row.append('<td>' + inspection_data.num_inspected + '</td>');
        $row.append('<td>' + inspection_data.num_rejected + '</td>');
        $row.append('<td>' + inspection_data.note + '</td>');

        var del_td = $('<td/>').append('<button class="delete_pri btn btn-danger btn-sm">Del</button>');
        if (inspection_data.hasOwnProperty('process_errors') &&
            inspection_data.process_errors &&
            inspection_data.process_errors.length) {
            var pe_ul = $('<ul class="process_errors_list"/>');
            $.each($.parseJSON(inspection_data.process_errors), function () {
                pe_ul.append('<li>' + this + '</li>');
            });
        }
        del_td.append(pe_ul);
        $row.append(del_td);

        $inspections_list.prepend($row);

        if (inspection_data.note && $.inArray(inspection_data.note, recently_used_reasons) === -1) {
            recently_used_reasons.unshift(inspection_data.note);
        }
    }

    function get_num_required_for_num_inspected_if_ready() {
        var panel = $.trim($panel_filter.val());
        var project_code = $.trim($project_code_filter.val());
        var parallel = $.trim($parallel_filter.val());
        var card_num_prefix = $.trim($card_num_prefix_filter.val());
        var card_num = $.trim($card_num_filter.val());

        if (project_code && panel && parallel && card_num_prefix && card_num) {
            $.getJSON(
                'ParallelsRapidInspectionsHelper.php',
                {
                    get_number_required: 1,
                    project_code: project_code,
                    panel: panel,
                    parallel: parallel,
                    card_num_prefix: card_num_prefix,
                    card_num: card_num
                },
                function (num_required) {
                    $num_inspected_filter.prop('disabled', false);
                    if (num_required) {
                        $num_inspected_filter.val('' + num_required);
                        $num_inspected_filter.trigger('change');
                    } else {
                        $num_inspected_filter.val('');
                        $num_inspected_filter.focus();
                    }

                }
            )
        }
    }

    load_inspections();

    $inspections_list.on('click', 'button.delete_pri', function () {
        if (confirm('Are you sure you want to delete this inspection?')) {
            var $that_button = $(this);
            var $row = $that_button.closest('tr');
            var pri_id = $row.attr('id').split('_').pop();
            $that_button.prop('disabled', true);

            $.post(
                'ParallelsRapidInspectionsHelper.php',
                {
                    delete_rapid_inspection: pri_id
                },
                function (response) {
                    if (response.error) {
                        alert(response.error_message);
                        $that_button.prop('disabled', false);
                    } else {
                        $row.remove();
                    }
                },
                'json'
            )
        }
    });

    setTimeout(update_processed_inspections, 10000);
});

function update_processed_inspections() {
    var to_check = [];
    $('.pri_row').each(function () {
        to_check.push($(this).attr('id').split('_').pop());
    });
    if (to_check.length > 0) {
        $.post(
            'ParallelsRapidInspectionsHelper.php',
            {are_rapid_inspections_processed: to_check},
            function (results) {
                $.each(results, function () {
                    $('#pri_' + this).remove();
                });
            },
            'json'
        )
    }
}

function implement_combobox($input, options) {
    $input.combobox(options);
}

function activate_and_set_filter($input, options, focus_to_input) {
    focus_to_input = typeof focus_to_input !== 'undefined' ? focus_to_input : true;
    $input.val('');
    $input.prop('disabled', false);
    set_filter($input, options);
    if (focus_to_input === true) {
        $input.focus();
    }
    select_first_combobox_instance_if_solo($input);
}

function set_filter($input, options) {
    var combobox = $.combobox.find_instance_by_id($input.attr('id'));
    if (combobox) {
        combobox.setSelectOptions(options);
    }
}

function disable_and_clear_filter($input) {
    $input.val('');
    $input.prop('disabled', true);
    var combobox = $.combobox.find_instance_by_id($input.attr('id'));
    if (combobox) {
        combobox.setSelectOptions([]);
    }
}

function select_first_combobox_instance_if_solo($input) {
    var combo_instance = $.combobox.find_instance_by_id($input.attr('id'));

    if (combo_instance && combo_instance.selector.optionCount === 1) {
        combo_instance.selector.select(0);
        var selected = combo_instance.selector.getSelectedValue();
        combo_instance.setValue(selected);
    }
}

function clear_and_disable_all_subsequent_filters($input) {
    var clear_it = false;
    $('.in_order_filter').each(function () {
        var $that = $(this);
        if (clear_it === true) {
            disable_and_clear_filter($that);
        } else {
            if ($input.attr('id') === $that.attr('id')) {
                clear_it = true;
            }
        }
    });
}