<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if (empty($_GET['projectId'])) die('projectId not provided.');
$projectsT = new Projects();
$project = $projectsT->fetchById($_GET['projectId']);
if (!$project) throw new Exception('Project not found');
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Parallels Override</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            form {
                margin-bottom: 10px;
            }

            form label, form input {
                display: inline;
            }

            form label {
                margin-right: 5px;
            }

            form input {
                margin-right: 15px;
            }

            #remove {
                display: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div>
                <h5><?php echo $project->code; ?></h5>
            </div>
            <div>
                <form id="search">
                    <label>Card ID</label><input style="width: 45px;" type="text" id="topps_card_id" value=""/>
                    <label>Assembly</label><input style="width: 45px;" type="text" id="assembly" value=""/>
                    <label>Card #</label>
                    <input style="width: 50px; margin-right: 0;" type="text" id="card_num_prefix" value=""/>
                    <b>-</b>
                    <input style="width: 50px;" type="text" id="card_num" value=""/>
                    <button id="add">Search</button>
                </form>
            </div>
            <div>
                <form id="remove">
                    <button id="override">Override selected to 0 and remove any inspections</button>
                </form>
            </div>
            <div>
                <table>
                    <thead>
                    <tr>
                        <th><input id="check_all" type="checkbox"/></th>
                        <th>Card ID</th>
                        <th>Assembly</th>
                        <th>Card #</th>
                        <th>Parallel</th>
                        <th># Required</th>
                        <th># Inspections</th>
                    </tr>
                    </thead>
                    <tbody id="result_wrap"></tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>
    <script type="text/javascript">
        var projectId = <?php echo $project->id; ?>;

        $(document).ready(function() {
            var result_wrap = $('#result_wrap');

            $('#remove').on('submit', function (e) {
                e.preventDefault();
                $('#override').attr('disabled', true);
                var pcIds = [];
                var found = false;
                var chks = $('.result_chk:checked');
                chks.each(function () {
                    var $chk = $(this);
                    var $result_row = $chk.closest('tr');
                    pcIds.push($result_row.attr('id').split('_').pop());
                    found = true;
                });
                if (found === false) {
                    alert('Please select at least one result.');
                    return false;
                }
                $.get(
                    'ParallelsOutlineCardLevelHelper.php',
                    {
                        'override_parallel_cards_to_0_remove_inspections': 1,
                        'parallel_card_ids[]': pcIds
                    },
                    function () {
                        $('#override').attr('disabled', false);
                        uncheck_all();
                        $('#search').submit();
                    }
                );
                return false;
            });

            $('#search').on('submit', function (e) {
                e.preventDefault();
                var cardId = $('#topps_card_id').val();
                var assembly = $('#assembly').val();
                var card_num_prefix = $("#card_num_prefix").val();
                var card_num = $('#card_num').val();

                $('#remove').hide();

                $.getJSON(
                    'ParallelsOutlineCardLevelHelper.php',
                    {
                        'project_topps_card_id_parallel_num_search': 1,
                        'topps_card_id': cardId,
                        'assembly': assembly,
                        'project_id': projectId,
                        'card_num_prefix' : card_num_prefix,
                        'card_num' : card_num
                    },
                    function (result) {
                        result_wrap.empty();
                        $.each(result, function () {
                            var tr = $('<tr id="parallelcardid_' + this.parallel_card_id + '" />');
                            if (this.num_inspections === null) this.num_inspections = 0;
                            tr.append('<td><input type="checkbox" class="result_chk" /></td>');
                            tr.append('<td>' + this.topps_card_id + '</td>');
                            tr.append('<td>' + this.assembly_panel_code + this.plate_number + '</td>');
                            tr.append('<td>' + this.card_number + '</td>');
                            tr.append('<td>' + this.parallel_type_name + '</td>');
                            var num_parallels = this.num_parallels;
                            if(this.override_num_parallels) {
                                num_parallels = this.override_num_parallels;
                            }
                            tr.append('<td>' + num_parallels + '</td>');
                            tr.append('<td>' + this.num_inspections + '</td>');
                            result_wrap.append(tr);
                        });
                        $('#remove').show();
                        $('#override').attr('disabled', false);
                    }
                );
                return false;
            });

            $('#check_all').change(function() {
                if($(this).is(':checked')) {
                    $('.result_chk').prop('checked', true);
                } else {
                    $('.result_chk').prop('checked', false);
                }
            });
        });

        function uncheck_all() {
            var $check_all = $('#check_all');
            $check_all.prop('checked', false);
            $check_all.trigger('change');
        }

        function isInt(num) {
            if (/^\d+$/.test(num)) {
                return true;
            }
            return false;
        }
    </script>
<?php include('../includes/footer.php'); ?>