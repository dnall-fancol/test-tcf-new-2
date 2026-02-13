var project_notes_rows = $('#project_notes_rows');

$('#project_note_form').submit(function(e) {
    e.preventDefault();

    var $form = $(this);
    var project_id = $('#show_by_project').val();
    var note_t = $form.find('input[name="note"]').val();
    var $create_wrap = $('#pnr_create_wrap');

    if(!project_id) {
        alert('Please select a project');
        return false;
    }

    if(!note_t) {
        alert('Please enter a note');
        return false;
    }

    add_loading('project_note_form', 'Creating project note');

    $.post(
        'API_Project_Note.php',
        {
            'project_id' : project_id,
            'created_by' : user.id,
            'note' : note_t,
            'custom_text_color' : $form.find('input[name="custom_text_color"]:checked').val(),
            'custom_background_color' : $form.find('input[name="custom_background_color"]:checked').val(),
            'create_note' : 1
        },
        function(response) {
            pn_render_row(response);
            $create_wrap.hide();
            remove_loading('project_note_form');
        },
        'json'
    );

    return false;
});

function pn_generate_row(row) {
    var o = $('<tr id="pnr_'+row.id+'"/>');
    var note_t = $('<span/>').append(row.note);
    if(row.custom_text_color) {
        note_t.css('color', '#'+row.custom_text_color);
    }
    var note_td = $('<td />').append(note_t);
    if(row.custom_background_color) {
        note_td.css('background-color', '#'+row.custom_background_color);
    }
    o.append(note_td);
    o.append($('<td/>').append(row.created_by_name));
    o.append($('<td/>').append(row.created_at_display));
    var hidden_td = $('<td/>');
    if(row.hidden == 1) {
        hidden_td.append('<span class="spoof_link pnr_unhide_note">Yes</span>');
    } else {
        hidden_td.append('<span class="spoof_link pnr_hide_note">No</span>');
    }
    o.append(hidden_td);
    return o;
}

function pn_render_row(row) {
    var existing_row = $('#pnr_'+row.id);
    var generated_row = pn_generate_row(row);

    if(existing_row.length) {
        existing_row.replaceWith(generated_row)
    } else {
        project_notes_rows.append(generated_row);
    }

    if(editable) {
        $('span.pnr_unhide_note').click(function(e) {
            e.preventDefault();
            var $that = $(this);
            var $row = $that.closest('tr');
            $.post(
                'API_Project_Note.php',
                {
                    'unhide_note' : 1,
                    'id' : $row.attr('id').split('_').pop()
                },
                function(response) {
                    pn_render_row(response);
                },
                'json'
            );
            return false;
        });

        $('span.pnr_hide_note').click(function(e) {
            e.preventDefault();
            var $that = $(this);
            var $row = $that.closest('tr');
            $.post(
                'API_Project_Note.php',
                {
                    'hide_note' : 1,
                    'id' : $row.attr('id').split('_').pop(),
                    'hidden_by' : user.id
                },
                function(response) {
                    pn_render_row(response);
                },
                'json'
            );
            return false;
        });
    }
}

function prep_project_notes_disp(project_id, hidden) {
    project_notes_rows.empty();
    var req = {
        'find' : 1,
        'project_id' : project_id
    };
    var hidden_filter = $('select#pnr_hidden_filter');
    if(hidden === 0) {
        req.hidden = hidden;
        hidden_filter.val('uhhidden_only');
    } else if(hidden === 1) {
        req.hidden = hidden;
        hidden_filter.val('hidden_only');
    } else if(hidden === null) {
        hidden_filter.val('both');
    }

    return req;
}

function render_project_notes_disp(response, cb = null) {
    $.each(response.data, function() {
        pn_render_row(this);
    });

    $('#project_notes_wrap').show();
    remove_loading('disp_project_notes');

    if(cb) {
        cb();
    }
}

function display_project_notes(project_id, hidden, cb = null) {
    let req = prep_project_notes_disp(project_id, hidden);
    add_loading('disp_project_notes', 'Fetching project notes');

    $.getJSON(
        'API_Project_Note.php',
        req,
        function(response) {
            render_project_notes_disp(response, cb);
        }
    )
}

$('span.show_pnr_create').click(function() {
    var $create_wrap = $('#pnr_create_wrap');
    if($create_wrap.is(':visible')) {
        $create_wrap.hide();
    } else {
        $create_wrap.show();
    }
});

$('select#pnr_hidden_filter').change(function() {
    var selected = $(this).val();
    var hidden = 0;
    if(selected === 'hidden_only') {
        hidden = 1;
    } else if(selected === 'both') {
        hidden = null;
    }
    display_project_notes($('#show_by_project').val(), hidden);
});