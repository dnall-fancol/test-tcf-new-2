var lastUpdatedRDCol;
var mainTable = $('#main_table');
var mainTableBody = $('#main_table_body');

function replaceRow(row) {
    var row = $(row);
    $('#'+row.attr('id')).replaceWith(row);
}

$('#main_table_body').on("click", ".dvNote", function() {
    var thatClick = $(this);
    var noteId = thatClick.attr('id').split('_').pop();
    var hideNoteDialog = $("#hide_note_dialog");
    var form = hideNoteDialog.find('form');
    form.find('input[name=id]').val(noteId);
    form.find('input[name=requestUserId]').val(user.id);
    hideNoteDialog.dialog("open");
});

$('#rd_dialog_mark_complete_button').click(function() {
    $.post(
        "DesignerMainViewHandler.php",
        {
            method: 'completeRD',
            requestUserId: user.id,
            id: lastUpdatedRDCol.attr('id').split('_').pop()
        },
        function(designerViewRound) {
            lastUpdatedRDCol.empty().append(designerViewRound.statusDisplay);
            $('#rd_dialog').dialog("close");
        },
        'json'
    );
});

$(document).ready(function() {
    getTableData();

    $("#rd_dialog").dialog({
        autoOpen: false,
        resizable: false,
        modal: true
    });

    $("#show-hidden-notes").click(function() {
        $('.dvNoteHidden').show();
        $(this).hide();
        $("#hide-hidden-notes").show();
    });

    $("#hide-hidden-notes").click(function() {
        $('.dvNoteHidden').hide();
        $(this).hide();
        $("#show-hidden-notes").show();
    });

    $('#rd_create_estimate').datepicker({
        changeMonth: true,
        changeYear: true
    });

    $("#add_note_dialog").dialog({
        autoOpen: false,
        modal: true,
        buttons: {
            "Add Note": function() {
                var addNoteDialog = $("#add_note_dialog");
                var form = addNoteDialog.find('form');
                var note = $.trim(form.find('textarea[name=note]').val());
                if(note) {
                    $(this).dialog("close");
                    $.post(handler, form.serialize(), function(row) {
                        replaceRow(row);
                    });
                } else {
                    alert('Please enter a note.');
                }
            }
        }
    });

    $("#hide_note_dialog").dialog({
        autoOpen: false,
        resizable: false,
        height:140,
        modal: true,
        buttons: {
            "Hide Note": function() {
                var hideNoteDialog = $("#hide_note_dialog");
                var form = hideNoteDialog.find('form');
                $(this).dialog("close");
                $.post(handler, form.serialize(), function(row) {
                    replaceRow(row);
                });
            },
            Cancel: function() {
                $(this).dialog("close");
            }
        }
    });

    $('#create_new_date_rd').submit(function() {
        var dateEstimate = $('#rd_create_estimate').val();
        if(!dateEstimate) {
            alert('Please provide an estimate date.');
            return false;
        }
        $.post(handler, $("#create_new_date_rd").serialize(), function(designerViewRound) {
            lastUpdatedRDCol.empty().append(designerViewRound.statusDisplay);
            lastUpdatedRDCol.attr('id', 'dvrid_'+designerViewRound.id);
            $('#rd_dialog').dialog("close");
        }, 'json');
        return false;
    });
});