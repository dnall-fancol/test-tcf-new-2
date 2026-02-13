<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Add To Licensor JPEG Queue</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }

            #add_to_queue {
                margin-top: 10px;
                margin-bottom: 10px;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Add To Licensor JPEG Queue</h5>
            </div>
            <div>
                <div class="filters">
                    <div>
                        <select id="project">
                            <option value="">Select Project</option>
                            <?php foreach ($projectsT->fetchInProofset() as $project) { ?>
                                <option value="<?php echo $project->id; ?>"><?php echo $project->code; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div>
                        <select id="subset" style="display: none;"></select>
                    </div>

                    <div>
                        <select id="side">
                            <option value="FR">FR</option>
                            <option value="BK">BK</option>
                        </select>
                    </div>

                    <div>
                        <button id="find_cards">Find Cards</button>
                    </div>
                </div>
                <div id="card_wrap" style="display: none;">
                    <table style="width: auto;">
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Card</th>
                            <th>Panel</th>
                            <th>Side</th>
                        </tr>
                        </thead>
                        <tbody id="main_table_body"></tbody>
                    </table>

                    <div>
                        <input type="checkbox" id="force_generate" />
                        <label for="force_generate">Force Generate JPEG</label>
                        (This will generate a new JPEG even if the current JPEG is newer than the PDF)
                    </div>

                    <div>
                        <button id="add_to_queue">Add To Queue</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="new.js?v=2"></script>
<?php include('../includes/footer.php'); ?>