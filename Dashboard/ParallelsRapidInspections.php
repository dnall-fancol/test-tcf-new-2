<?php
require_once '../login/loginChecker.php';
require_once '../includes/class.Projects.php';

$projectsT = new Projects();

$projects_with_parallels = array();
foreach ($projectsT->fetchWithParallelSubsets() as $proj_with_parallels) {
    $projects_with_parallels[] = $proj_with_parallels->code;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Parallels Rapid Inspections</title>

    <link rel="stylesheet" href="//netdna.bootstrapcdn.com/bootstrap/3.1.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="//netdna.bootstrapcdn.com/bootstrap/3.1.1/css/bootstrap-theme.min.css">
    <link rel="stylesheet" href="../css/parallels_rapid_inspections.css">
    <link rel="stylesheet" type="text/css" href="../script/jquery-combobox/jquery/css/jquery.combobox/style.css">

    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12 col-md-12">
            <div class="row filter_row">
                <div class="col-xs-3 col-sm-3">
                    <label for="project_code_filter">Project</label>
                    <input class="in_order_filter" id="project_code_filter" type="text" value="">
                </div>
                <div class="col-xs-3 col-sm-3">
                    <label for="panel_filter">Pan</label>
                    <input class="in_order_filter" disabled="disabled" id="panel_filter" type="text" value="">
                </div>
                <div class="col-xs-6 col-sm-6">
                    <label for="card_num_prefix_filter">Card #</label>
                    <input class="in_order_filter" disabled="disabled" id="card_num_prefix_filter" type="text" value="">
                    <label for="card_num_filter" id="card_num_filter_label">-</label>
                    <input class="in_order_filter" disabled="disabled" id="card_num_filter" type="text" value="">
                </div>
            </div>

            <div class="row filter_row">
                <div class="col-xs-6 col-sm-6">
                    <label for="parallel_filter">Parallel</label>
                    <input class="in_order_filter" disabled="disabled" id="parallel_filter" type="text" value="">
                </div>
                <div class="col-xs-3 col-sm-3">
                    <label for="num_inspected_filter"># Insp</label>
                    <input class="in_order_filter" disabled="disabled" id="num_inspected_filter" type="number" value="">
                </div>
                <div class="col-xs-3 col-sm-3">
                    <label for="num_rejected_filter"># Rej</label>
                    <input class="in_order_filter" disabled="disabled" id="num_rejected_filter" type="number" value="">
                </div>
            </div>

            <div class="row filter_row">
                <div class="col-xs-9 col-sm-9 note_filter_wrap">
                    <label for="note_filter">Note</label>
                    <input class="in_order_filter" disabled="disabled" id="note_filter" type="text" value="">
                </div>
                <div class="col-xs-3 col-sm-3">
                    <button disabled="disabled" class="btn btn-success btn-lg in_order_filter"
                            id="add_inspection_line_filter">Add Inspection
                    </button>
                </div>
            </div>

            <div id="inspection-table-wrap">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                        <tr id="thead_row">
                            <th>Project</th>
                            <th>Panel</th>
                            <th>Parallel</th>
                            <th>Card #</th>
                            <th># Insp</th>
                            <th># Rej</th>
                            <th>Reason</th>
                            <th>Del</th>
                        </tr>
                        </thead>
                        <tbody id="inspections_list"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>
<script src="//netdna.bootstrapcdn.com/bootstrap/3.1.1/js/bootstrap.min.js"></script>
<script type="text/javascript" src="../script/jquery-combobox/jquery/js/jquery.combobox.js"></script>
<script src="../script/parallels_rapid_inspections.js"></script>

<script type="text/javascript">
    var projects_with_parallels = <?php echo json_encode($projects_with_parallels) ?>;
    var user = <?php echo json_encode($User->toArray()); ?>;
</script>
</body>
</html>