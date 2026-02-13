function showModal(notes) {
    var html_for_notes_wrapper = $('<div class="notes_wrapper" id="notes_wrapper"/>');
    var html_for_notes_inner = $('<div class="notes_wrapper" style="height: 90%;"/>');
    html_for_notes_inner.append('<h3>List Notes</h3>');
    html_for_notes_inner.append('<div style="margin-top: 20px;">' + $('.' + notes).html() + '</div>');
    html_for_notes_wrapper.append(html_for_notes_inner);

    $.fancybox(
        html_for_notes_wrapper.html(),
        {
            'autoDimensions': false,
            'width': 800,
            'height': 500,
            'onComplete': function () {
            },
            'onClosed': function () {
                $("#fancybox-wrap #handler").remove();
            }
        }
    );
}

$(document).ready(function () {
    var timer;

    $('#content').click(function () {
        resetTimeout();
    })

    function SetWinTimeout() {
        sort = $("#sort").val();
        timer = window.setTimeout("window.location.href='assign_assitant.php?dep=" + dep + "&sort=" + sort + "'", 50000);
        // timer = window.setTimeout("window.location.href='assign_assitant.php?dep="+dep+"'",50000);
    }

    function resetTimeout() {
        clearTimeout(timer);
        SetWinTimeout();
    }

    SetWinTimeout();

    $('#sel_departments').change(function () {
        dep = this.value;
        sort = $("#sort").val();
        window.history.pushState('', '', 'assign_assitant.php?dep=' + this.value + '&sort=' + sort);
        // window.history.pushState('', '', 'assign_assitant.php?dep='+this.value);
        location.reload();
    });

    if (sort != '') {
        $("th:eq(" + sort + ")").trigger("click");
    }
});


// Sort
$('th').click(function () {
    var table = $(this).parents('table').eq(0)
    var rows = table.find('tr:gt(0)').toArray().sort(comparer($(this).index()))
    this.asc = !this.asc
    if (!this.asc) {
        rows = rows.reverse()
    }
    for (var i = 0; i < rows.length; i++) {
        table.append(rows[i])
    }

    changeURL($(this).index());
})

function changeURL(column) {

    var currentUrl = window.location.href;
    var newParameter = "sort=" + column;
    $("#sort").val(column);
    // // Check if the URL already has query parameters
    if (currentUrl.indexOf("sort") > -1) {
        window.history.pushState(null, "", "assign_assitant.php?dep=" + dep + "&sort=" + column);
    } else {
        window.history.replaceState(null, null, "assign_assitant.php?dep=" + dep + "&sort=" + column);
    }

}


function comparer(index) {
    return function (a, b) {
        var valA = getCellValue(a, index), valB = getCellValue(b, index)
        return $.isNumeric(valA) && $.isNumeric(valB) ? valA - valB : valA.toString().localeCompare(valB)
    }
}

function getCellValue(row, index) {
    return $(row).children('td').eq(index).text()
}

//End Sort

function activeForRetouch(id) {
    window.history.pushState('', '', 'assign_assitant.php?dep=' + dep + '&user_id=' + id + '&sort=' + sort);
    location.reload();
}