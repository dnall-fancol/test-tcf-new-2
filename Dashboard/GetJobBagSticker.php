<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');

$projectsClass = new Projects();
$projects = $projectsClass->fetchActiveAndNotShipped('code ASC');

if(isset($_REQUEST['project_id']) && !empty($_REQUEST['project_id'])) {
    $project = $projectsClass->fetchById($_REQUEST['project_id']);
} else {
    die('Error loading project.');
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF :: Job Bag Stickers</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
    <style type="text/css">
        #content { width: 96.5%; padding-right: 14px; }
        select { font-size: 12px; font-family: Arial; }
        .remove_sticker_entry { width: 16px; }
        #add_sticker { width: 16px; }
        #add_sticker:hover { cursor: pointer; }
        #sticker_menu { margin-top: 10px; margin-bottom: 10px; }
        #sticker_menu select, #sticker_menu input { margin-right: 10px; }
        #print_stickers { width: 20px; display: none; }
        #print_stickers:hover { cursor: pointer; }
        #board_wrap { display: none; }
        #subset_select { max-width: 200px; }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Job Bag Stickers</h5>
            <div id="sticker_menu">
                <b>Project:</b>
                <select id="project_select">
                    <?php
                    foreach($projects as $project_) {
                        if($project_->id == $project->id) $sel = 'selected="selected"';
                        else $sel = '';
                        echo "<option {$sel} value='{$project_->id}'>{$project_->code}</option>";
                    }
                    ?>
                </select>
                <b>Subset/Impo:</b>
                <select id="subset_select"></select>
                <span id="board_wrap">
                    <b>Board:</b>
                    <select id="board_select"></select>
                </span>
                <b>Side:</b>
                <select id="side_select">
                    <option value="F">F</option>
                    <option value="B">B</option>
                    <option value="F & B">F & B</option>
                    <option value="L, R, O">L, R, O</option>
                    <option value="Impo">Impo</option>
                </select>
                <b>Additional:</b>
                <input style="width: 80px;" type="text" id="additional_text"/>
                <b>Num:</b>
                <input style="width: 20px;" type="text" id="number_stickers" value="1"/>
                <img title="Add to sticker list" src="../images/grey_plus.png" id="add_sticker"/>
            </div>
            <table id="main_table">
                <thead>
                    <tr>
                        <th>Subset/Impo</th>
                        <th>Side</th>
                        <th>Additional Text</th>
                        <th># Stickers</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="sticker_list_tbody"></tbody>
            </table>
            <img src="../images/print_big.png" id="print_stickers" title="Print stickers"/>
        </div>
    </div>
    <script type="text/javascript">
        var sticker_list = [];
        var sticker_list_tbody = $('#sticker_list_tbody');

        $(document).ready(function() {
            $('#project_select').trigger('change');
        });

        $('#add_sticker').click(function() {
            if(sticker_list.length >= 4) {
                alert('Only 4 job bag stickers can be printed at a time.');
                return;
            }
            var project_id = $('#project_select').val();
            var project_name = $('#project_select').find('option:selected').text();
            var subset_id = $('#subset_select').val();
            if(!subset_id) {
                alert('Please select a subset.');
                return;
            }
            var subset_name = $('#subset_select').find('option:selected').text();
            var side = $('#side_select').val();
            var board = $('#board_select').val();
            var number_stickers = $.trim($('#number_stickers').val());
            var additional_text = $.trim($('#additional_text').val());

            if(!project_id) {
                alert('Please select a project');
                return;
            }
            if(!subset_id) {
                alert('Please select a project');
                return;
            }
            if(!isNumber(number_stickers) || number_stickers < 1) {
                alert('Please enter the number of stickers.');
                return;
            }

            var random_ident = Math.random().toString(36).substring(7);

            sticker_list.push({
                'subset_id'         : subset_id,
                'side'              : side,
                'board'             : board,
                'additional_text'   : additional_text,
                'number_stickers'   : number_stickers,
                'random_ident'      : random_ident
            });

            var row = $('<tr id="'+random_ident+'"/>');
            var boardDisp = '';
            if(board) {
                boardDisp = ' (Board: '+board+')';
            }
            row.append('<td>'+project_name+'::'+subset_name+boardDisp+'</td>');
            row.append('<td>'+side+'</td>');
            row.append('<td>'+additional_text+'</td>');
            row.append('<td>'+number_stickers+'</td>');
            row.append('<td><img src="../images/red_x.png" class="remove_sticker_entry"/></td>');
            sticker_list_tbody.append(row);
            $('#print_stickers').show();
        });

        $('.remove_sticker_entry').live('click', function() {
            var row = $(this).closest('tr');
            var row_id = row.attr('id');
            $.each(sticker_list, function(k,v) {
                if(v.random_ident == row_id) {
                    sticker_list.remove(k);
                    row.remove();
                    return false;
                }
            });
            if(sticker_list.length < 1) {
                $('#print_stickers').hide();
            }
        });

        $('#print_stickers').click(function() {
            var encodedList = encodeURIComponent(JSON.stringify(sticker_list));
            window.open('GetJobBagStickerPrintPage.php?stickers='+encodedList);
        });

        $('#project_select').change(function() {
            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: "getSubsetsFromProject=1&buildJobBagStickerGroupSelect=1&projectId="+$(this).val(),
                dataType: "html",
                cache: false,
                success: function (options) {
                    var subSel = $('#subset_select');
                    subSel.empty().append(options);
                    var options = $('#subset_select option');
                    var arr = options.map(function(_, o) { return { t: $(o).text(), v: o.value }; }).get();
                    arr.sort(function(o1, o2) { return o1.t > o2.t ? 1 : o1.t < o2.t ? -1 : 0; });
                    options.each(function(i, o) {
                        o.value = arr[i].v;
                        $(o).text(arr[i].t);
                    });
                    subSel.prepend('<option value="">Subsets</option>');
                }
            });
        });

        $('#subset_select').change(function() {
            var subsetId = $(this).val();
            var boardWrap = $('#board_wrap');
            var boardSel = $('#board_select');
            boardSel.empty();
            boardWrap.hide();
            if(!subsetId || subsetId.indexOf('impo') !== -1) return;
            $.getJSON('../api/getBoardsInSubset.php?subsetId='+subsetId, function(boards) {
                if(boards.length > 0) {
                    boardSel.empty();
                    $.each(boards, function() {
                        boardSel.append('<option value="'+this+'">'+this+'</value>');
                    });
                    boardWrap.show();
                }
            });
        });

        function isNumber(n) {
            return !isNaN(parseFloat(n)) && isFinite(n);
        }

        Array.prototype.remove = function(from, to) {
            var rest = this.slice((to || from) + 1 || this.length);
            this.length = from < 0 ? this.length + from : from;
            return this.push.apply(this, rest);
        };
    </script>
<?php include('../includes/footer.php'); ?>