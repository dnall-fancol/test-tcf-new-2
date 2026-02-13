var editOrAddTaskPopupWindow = null;

$(document).ready(function() {
    $('td.predecessorsTaskColWrap').each(function() {
        var that = $(this);
        var predecessorTaskIds = that.data('taskpredecessoridmap').toString().split(',');
        var predecessorDisplays = [];
        $.each(predecessorTaskIds, function() {
            predecessorDisplays.push('<span class="predecessorNumWrap" title="'+taskRowMap[this]['t']+'">'+taskRowMap[this]['r']+'</span>');
        });
        that.html(predecessorDisplays.join(','));
    });

    $('td.successorsTaskColWrap').each(function() {
        var that = $(this);
        var successorTaskIds = that.data('tasksuccessoridmap').toString().split(',');
        var successorDisplays = [];
        $.each(successorTaskIds, function() {
            successorDisplays.push('<span class="successorNumWrap" title="'+taskRowMap[this]['t']+'">'+taskRowMap[this]['r']+'</span>');
        });
        that.html(successorDisplays.join(','));
    });

    $('a.addTask, a.editTask, a.editPhase, a.editCategory, a.addCategory, a.addPhase').click(function(e) {
        var that = $(this);
        editOrAddTaskPopupWindow = window.open(that.attr('href'), 'Add / Edit', 'menubar=no,location=no,resizable=yes,scrollbars=yes,status=no,width=400,height=700');
        e.preventDefault();
        if(typeof recalculateInterval != 'undefined' && recalculateInterval !== null) {
            clearInterval(recalculateInterval);
        }
        return false;
    });

    var timelineBody = $('#timelineBody');

    timelineBody.delegate('img.collapse-phase', 'click', function() {
        var that = $(this);
        var phaseId = that.closest('tr').data('ident');
        that.removeClass('collapse-phase').addClass('expand-phase').attr('src', '../images/arrow-right.png');
        $("tr[data-phase='"+phaseId+"']").each(function() {
            var that = $(this);
            that.hide();
            collapseCategory(that);
        });
        UpdateTableHeaders();
    });

    timelineBody.delegate('img.expand-phase', 'click', function() {
        var that = $(this);
        var phaseId = that.closest('tr').data('ident');
        that.removeClass('expand-phase').addClass('collapse-phase').attr('src', '../images/arrow-down.png');
        $("tr[data-phase='"+phaseId+"']").each(function() {
            var that = $(this);
            that.show();
            expandCategory(that);
        });
        UpdateTableHeaders();
    });

    timelineBody.delegate('img.collapse-category', 'click', function() {
        collapseCategory($(this).closest('tr'));
        UpdateTableHeaders();
    });

    timelineBody.delegate('img.expand-category', 'click', function() {
        expandCategory($(this).closest('tr'));
        UpdateTableHeaders();
    });

    $('a.addTask').qtip();
    $('a.editTask').qtip();
    $('a.editCategory').qtip();
    $('a.editPhase').qtip();
    $('a.deleteTask').qtip();
    $('a.addCategory').qtip();
    $('a.deletePhase').qtip();
    $('a.addPhase').qtip();
    $('a.deleteCategory').qtip();
    $('img.descriptionMarker').qtip();
    $('span.predecessorNumWrap').qtip();
    $('span.successorNumWrap').qtip();
    $('img.date-override-indicator').qtip();

    $('a.deleteConfirmationFirst').click(function() {
        return confirm('Do you want to delete this row?');
    });
});

function collapseCategory(row) {
    var ident = row.data('ident');
    $("tr[data-category='"+ident+"']").hide();
    $("tr[data-parent-category='"+ident+"']").each(function() {
        var thatNest = $(this);
        thatNest.hide();
        collapseCategory(thatNest);
    });
    row.find('.collapse-category').removeClass('collapse-category').addClass('expand-category').attr('src', '../images/arrow-right.png');
}

function expandCategory(row) {
    var ident = row.data('ident');
    $("tr[data-category='"+ident+"']").show();
    $("tr[data-parent-category='"+ident+"']").each(function() {
        var thatNest = $(this);
        thatNest.show();
        expandCategory(thatNest);
    });
    row.find('.expand-category').removeClass('expand-category').addClass('collapse-category').attr('src', '../images/arrow-down.png');
}

function getTaskRow(id) {
    return $("tr.taskWrap[data-ident='"+id+"']");
}

function startRecalculateInterval() {
    recalculateInterval = setInterval(function() {
        var url = 'view-schedule-details.php?id='+scheduleId;
        $.getJSON(url+'&is_refreshing=1', function(res) {
            if(res === false) {
                window.location = url;
            }
        });
    }, 4500);
}

var includeFloatingThClicker = false;