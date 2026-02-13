<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN""http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Select Proof Set | Active</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="js/jquery-ui-1.8.1.custom.min.js"></script>
    <script src="js/attention_box-min.js"></script>
    <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <link href="../css/styles.css" rel="stylesheet" media="all" type="text/css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <link href="css/attention_box.css" media="screen" rel="stylesheet"/>
    <style type="text/css">
        #proofListTable {
            width: auto;
        }

        #proofListTable a {
            text-decoration: none;
        }

        #proofListTable a:hover {
            text-decoration: underline;
        }

        .review {
            color: #000 !important;
        }

        .viewAnnotations {
            color: #067EBD !important;
        }

        .checkOut {
            color: red !important;
        }

        .checkOut:hover {
            text-decoration: underline;
            cursor: pointer;
        }

        select {
            margin-right: 10px !important;
        }

        .viewCardList {
            border-bottom: none;
            color: #067EBD;
            text-decoration: none;
        }

        .viewCardList:hover {
            border-bottom: 1px dotted #067EBD;
            text-decoration: none !important;
        }

        #subsetSelect {
            max-width: 200px;
        }

        .blue-text {
            color: #067EBD;
            text-decoration: none;
        }

        .proof_subs {
            position: absolute;
            display: inline;
            float: right;
            color: #067EBD;
            text-decoration: none;
            bottom: 15px;
            right: 25px;
        }

        .proof_subs:hover {
            border-bottom: 1px dotted #067EBD;
        }

        h2 {
            margin-bottom: 0;
            display: block;
            text-transform: none;
            font-size: 14px;
            margin-top: 0px;
        }

        #load_previous_filters {
            display: none;
            color: #aaa;
            text-decoration: none;
        }

        #load_previous_filters:hover {
            text-decoration: underline;
        }

        #table_results {
            margin-top: 10px;
        }

        .cap-routing-flag { font-weight: 900; color: red; display: block; }
    </style>
</head>
<body>
<div id="contatiner">
    <?php
    require_once('../includes/header.php');
    require_once('class.ProofDisplayHelper.php');
    require_once('../ProofReviewCenter/class.DesignMaster.php');

    $proofHelper = new ProofDisplayHelper();

    if (isset($_REQUEST['project']) && $_REQUEST['project'] != 'Project')
        $projectToShow = $_REQUEST['project'];
    else
        $projectToShow = null;

    if (isset($_REQUEST['subset']) && $_REQUEST['subset'] != 'Subset')
        $subsetToShow = $_REQUEST['subset'];
    else
        $subsetToShow = null;

    if (isset($_REQUEST['side']) && $_REQUEST['side'] != 'Side')
        $sideToShow = $_REQUEST['side'];
    else
        $sideToShow = null;

    if (isset($_REQUEST['status']) && $_REQUEST['status'] != 'Status')
        $statusToShow = $_REQUEST['status'];
    else
        $statusToShow = null;

    if (isset($_REQUEST['sport']) && $_REQUEST['sport'] != 'Sport')
        $sportToShow = $_REQUEST['sport'];
    else
        $sportToShow = null;

    if (isset($_REQUEST['division']) && $_REQUEST['division'] != 'Division')
        $divisionToShow = $_REQUEST['division'];
    else
        $divisionToShow = null;

    if (isset($_REQUEST['type']) && $_REQUEST['type'] != 'Type')
        $typeToShow = $_REQUEST['type'];
    else
        $typeToShow = null;

    if (isset($_REQUEST['assignmentUser']) && $_REQUEST['assignmentUser'] !== 'Assignment')
        $assignmentUser = (int)$_REQUEST['assignmentUser'];
    else
        $assignmentUser = null;

    $filter_options = array(
        'projectToShow' => $projectToShow,
        'subsetToShow' => $subsetToShow,
        'sideToShow' => $sideToShow,
        'sportToShow' => $sportToShow,
        'divisionToShow' => $divisionToShow,
        'typeToShow' => $typeToShow,
        'statusToShow' => $statusToShow,
        'assignmentUser' => $assignmentUser,
    );

    $projectCodeOptions = array();
    $subsetsBeingShown = array();
    $projectsInProofSet = array();
    $centerRes = $proofHelper->format_for_prc($projectCodeOptions, $filter_options, $subsetsBeingShown, $projectsInProofSet);
    $design_masters = DesignMaster::get_out_for_proof($projectCodeOptions, $filter_options, $subsetsBeingShown, $projectsInProofSet);
    natsort($subsetsBeingShown);

    $centerRes = array_merge($centerRes, $design_masters);
    $downloadLink = null;

    if (!empty($_REQUEST['exportDoc'])) {
        require_once('function.exportSelectPSToDoc.php');

        if (count($centerRes)) {
            $downloadLink = exportSelectPSToDoc($centerRes);
        } else {
            die('No rows found to export.');
        }
    }

    $sportCategoryRes = mysql_query("SELECT id, name FROM project_categories");
    $divisionCategoryRes = mysql_query("SELECT id, name FROM project_divisions");
    $typeCategoryRes = mysql_query("SELECT id, name FROM proof_set_types WHERE name <> 'design master'");
    $documentTypeCategoryRes = mysql_query("SELECT id, name FROM document_types");
    $usersWithProofRole = $Login->getAllUsersWithProofRole();
    ?>
    <?php include('../includes/menu.php'); ?>

    <div id="content">
        <div id="main_content_noUse">

            <div id="proof_top_info">
                <div class="left">
                    <h2 style="margin-bottom: 10px;">Active Proof Sets</h2>

                    <form id="filter_form" style="display: block; margin-bottom: 15px;" action="" method="get">
                        &nbsp;&nbsp;&nbsp;<select name="project" id="projectSelect">
                            <option <?php echo ($projectToShow == null) ? 'selected' : ''; ?> value='Project'>Project
                            </option>
                        </select>
                        &nbsp;&nbsp;&nbsp;<select name="side" id="side">
                            <option <?php echo ($sideToShow == null) ? 'selected' : ''; ?> value='Side'>Side</option>
                            <option <?php echo ($sideToShow == 'FR') ? 'selected' : ''; ?> value='FR'>FR</option>
                            <option <?php echo ($sideToShow == 'BK') ? 'selected' : ''; ?> value='BK'>BK</option>
                        </select>
                        &nbsp;&nbsp;&nbsp;<select style='max-width: 100px;' name="status" id="status">
                            <option <?php echo ($statusToShow == null) ? 'selected' : ''; ?> value='Status'>Status
                            </option>
                            <option <?php echo ($statusToShow == 'Checked out') ? 'selected' : ''; ?>
                                    value='Checked out'>Checked out
                            </option>
                            <option <?php echo ($statusToShow == 'Not checked out') ? 'selected' : ''; ?>
                                    value='Not checked out'>Not checked out
                            </option>
                        </select>
                        &nbsp;&nbsp;&nbsp;<select style='width: 90px;' name="type" id="type">
                            <option value='Type'>Type</option>
                            <?php while ($type = mysql_fetch_assoc($typeCategoryRes)) { ?>
                                <option <?php echo ($typeToShow == $type['id']) ? 'selected' : ''; ?>
                                        value='<?php echo $type['id'] ?>'><?php echo ucwords($type['name']); ?></option>
                            <?php } ?>
                            <?php while ($docType = mysql_fetch_assoc($documentTypeCategoryRes)) { ?>
                                <option <?php echo ($typeToShow == 'dmtype_' . $docType['id']) ? 'selected' : ''; ?>
                                        value='<?php echo 'dmtype_' . $docType['id'] ?>'><?php echo $docType['name']; ?></option>
                            <?php } ?>
                        </select>
                        <br/>
                        &nbsp;&nbsp;&nbsp;<select name="sport" id="sport">
                            <option value='Sport'>Sport</option>
                            <?php while ($sport = mysql_fetch_assoc($sportCategoryRes)) { ?>
                                <option <?php echo ($sportToShow == $sport['id']) ? 'selected' : ''; ?>
                                        value='<?php echo $sport['id'] ?>'><?php echo $sport['name'] ?></option>
                            <?php } ?>
                        </select>
                        &nbsp;&nbsp;&nbsp;<select name="division" id="division">
                            <option value='Division'>Division</option>
                            <?php while ($division = mysql_fetch_assoc($divisionCategoryRes)) { ?>
                                <option <?php echo ($divisionToShow == $division['id']) ? 'selected' : ''; ?>
                                        value='<?php echo $division['id'] ?>'><?php echo $division['name'] ?></option>
                            <?php } ?>
                        </select>
                        &nbsp;&nbsp;&nbsp;<select name="assignmentUser" id="assignmentUser">
                            <option value='Assignment'>Assignment</option>
                        </select>
                        <span style="margin-right: 10px; margin-left: 5px;">
                            <input type="checkbox" name="exportDoc" value="1"/> Export
                            <?php if ($downloadLink) { ?>
                                <a href="<?php echo $downloadLink; ?>" target="_blank" style="margin-left: 5px;">Download Export</a>
                            <?php } ?>
                        </span>
                        <input class="button2" style="display: inline;" type="submit" value="Filter"/>
                        <?php if ($projectToShow != null || $subsetToShow != null || $sideToShow != null || $statusToShow != null) echo '<a href="selectProofSet.php" class="button2" style="display: inline; margin-left: 20px;">Reset</a>'; ?>
                    </form>

                    <a href="javascript:;" id="load_previous_filters">Load previous filters</a>
                </div>
            </div>
            <?php
            if (count($centerRes) > 0) {
                ?>
                <div id="table_results">

                    <table id="proofListTable" class="tableWithFloatingHeader">
                        <thead>
                        <tr>
                            <th scope="col">View</th>
                            <th scope="col">File Name</th>
                            <th scope="col" width="60">Printer / Prepro</th>
                            <th scope="col" width="100">Assignment</th>
                            <th scope="col" width="55" title="Date Proof Posted">Published</th>
                            <th scope="col" width="55" title="Date Proof Last Assigned">Assigned</th>
                            <th scope="col" width="25">CPS</th>
                            <th scope="col" width="30" title="First Card">First</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $i = 0;

                        foreach ($centerRes as $proofSet) {
                            $row_class = ($i & 1) ? "odd" : "";
                            echo "<tr id='{$proofSet['id']}' class='{$row_class}'>";
                            echo "<td id='{$proofSet['file_name_url']}'>{$proofSet['link']}</td>";

                            echo "<td>";
                            echo $proofSet['file_name'];

                            $capRoutingFlags = array();

                            if (isset($proofSet['tier'])) {
                                $capRoutingFlags[] = "Tier {$proofSet['tier']}";
                            }

                            if (!empty($proofSet['clean_proofing'])) {
                                $capRoutingFlags[] = "CAP ROUTING";
                            }

                            if (count($capRoutingFlags)) {
                                echo "<span class='cap-routing-flag'>" . implode(' | ', $capRoutingFlags) . "</span>";
                            }

                            echo "</td>";

                            echo "<td>{$proofSet['files_to_printer_date']}</td>";
                            echo "<td>";
                            echo '<span class="assign_to_holder"><select class="assign_proof_to">';
                            if ($proofSet['assigned_to_full_name'])
                                echo "<option value='{$proofSet['assigned_to']}'>{$proofSet['assigned_to_full_name']}</option>";
                            else
                                echo "<option value='0'>Route to:</option>";

                            while ($proofUserRow = mysql_fetch_assoc($usersWithProofRole)) {
                                if ($proofUserRow['user_id'] != $proofSet['assigned_to'])
                                    echo "<option value='{$proofUserRow['user_id']}'>{$proofUserRow['first_name']} {$proofUserRow['last_name']}</option>";
                            }

                            mysql_data_seek($usersWithProofRole, 0);

                            echo '</select></span>';
                            echo "</td>";
                            echo "<td>{$proofSet['date_published']}</td>";
                            echo "<td>{$proofSet['date_assigned']}</td>";
                            echo "<td>{$proofSet['card_panel_sides_num']}</td>";
                            echo "<td>{$proofSet['first_card_in_proof_link']}</td>";
                            echo "</tr>";
                            $i++;
                        }

                        ?>
                        </tbody>
                    </table>
                </div>
                <?php
            } else {
                ?>
                <div id="proof_top_info">
                    <div class="left">
                        <h2>There are currently no proof sets under review.</h2>
                    </div>
                </div>
                <?php
            }
            if (isset($projectCodeOptions)) {
                $projectCodeOptions = array_unique($projectCodeOptions);
                sort($projectCodeOptions);
                foreach ($projectCodeOptions as $option) {
                    echo "<script type=\"text/javascript\">";

                    if ($projectToShow == $option)
                        echo "$(\"#projectSelect\").append(\"<option selected value='{$option}'>{$option}</option>\")";
                    else
                        echo "$(\"#projectSelect\").append(\"<option value='{$option}'>{$option}</option>\")";

                    echo "</script>";
                }
            }
            ?>
            <a class="proof_subs" href="../Messaging/proof_subscriptions.php">Proof Subscriptions</a>
        </div>
    </div>
    <script type="text/javascript" src="js/last_used_proof_list_filters.js"></script>
    <script type="text/javascript">
        var page_origin = 'active_proofs';
        var projectCode = '<?php if ($projectToShow) echo $projectToShow; else echo ''; ?>';
        var subsetName = '<?php if ($subsetToShow) echo $subsetToShow; else echo ''; ?>';
        var loaded_from_filters = <?php echo ($projectToShow || $subsetToShow || $typeToShow || $sideToShow || $sportToShow || $divisionToShow || $statusToShow) ? 'true' : 'false'; ?>;
        var subsetsBeingShown = <?php echo json_encode($subsetsBeingShown); ?>;
        let assignmentUserId = <?php echo json_encode($assignmentUser); ?>;

        $(document).ready(function () {

            var file_path = '';
            var file_name = '';

            var subsetSelector = $("<select name='subset' id='subsetSelect'><option value='Subset'>Subset</option></select>");

            var current_proof_opening = '0';

            function show_error_message() {
                AttentionBox.showMessage("Please refresh this page and try again. If the file does not download, please submit a <a class='blue-text'  href='../Messaging/message_send.php?filterToBugMessageType=1&pageURL=aHR0cDovL3RvcHBzY2FyZGZhY3RvcnkucmV4My5jb20vUHJvb2ZSZXZpZXdDZW50ZXIvc2VsZWN0UHJvb2ZTZXQucGhw'>support ticket</a>.",
                    {
                        modal: true,
                        buttons:
                            [
                                {caption: "Okay"}
                            ]
                    });
            }

            function set_checked_out(ps_id) {
                $.ajax({
                    type: "POST",
                    async: false,
                    url: "class.ProofReview.php",
                    data: "setProofCheckedOut=" + ps_id + "",
                    dataType: "html",
                    success: function () {
                        window.location = "proofReviewCenter.php?id=" + ps_id + "";
                    }
                });
            }

            function when_window_dl_closed(ps_id) {
                AttentionBox.showMessage("Please wait while we prepare the proof. <br/><br/> If you are experiencing problems and using Google Chrome, please view <a target='_blank' href='_download_chrome_support.php'>this page</a>. <br/><br/> Did the download complete successfully?",
                    {
                        modal: true,
                        buttons:
                            [
                                {caption: "No", cancel: true, important: true},
                                {caption: "Yes"}
                            ],
                        callback: function (action, inputs) {
                            if (action != "CANCELLED") {
                                set_checked_out(ps_id);
                            } else {
                                show_error_message();
                            }
                        }
                    });
            }

            $(".download_proof_set_confirm").click(function () {
                when_window_dl_closed($(this).attr('id').split('_').pop());
                return true;
            });

            $(".set_checked_out").click(function () {
                set_checked_out($(this).attr('id').split('_').pop());
                return true;
            });

            <?php

            $jsonProjects = json_encode($projectsInProofSet);
            echo "var jsonProjects = $jsonProjects;";

            ?>

            $('#projectSelect').bind('change', function () {

                if (loaded_from_filters) {
                    getSubsets();
                } else {
                    $("#subsetSelect").empty();
                    var projectCodeSelected = $(this).val();
                    $('#subsetSelect').append("<option value='Subset'></option>");
                    var subs = [];
                    $.each(jsonProjects, function (Index, val) {
                        var Indexi = Index.split('~');
                        var projCo = Indexi[1];

                        if (projCo == projectCodeSelected) {
                            var valSplit = val.split('~');
                            if (valSplit[1] != '') {
                                if ($.inArray(valSplit[0], subs) === -1) {
                                    $('#subsetSelect').append("<option value='" + valSplit[0] + "'>" + valSplit[1] + "</option>");
                                    subs.push(valSplit[0]);
                                }
                            }
                        }
                    });
                }
            });

            for (const subKey in subsetsBeingShown) {
                let subSel = (subsetName && subsetName == subKey) ? 'selected' : ''
                subsetSelector.append(`<option ${subSel} value="${subKey}">${subsetsBeingShown[subKey]}</option>`)
            }

            subsetSelector.insertAfter("#projectSelect");

            $("#proofListTable").tablesorter({
                sortList: [[1, 0]],
                dateFormat: 'dd/mm/yy',
                headers: {
                    2: {
                        sorter: 'shortDate'
                    }
                }
            });

            $("tr").hover(
                function () {
                    $(this).children().addClass("hover");
                },
                function () {
                    $(this).children().removeClass("hover");
                }
            );

            $('.assign_proof_to').bind('change', function () {

                var assignToUserId = $(this).val();
                var proofSetIdRow = $(this).parent().parent().parent().attr('id');

                if (assignToUserId != "0") {
                    if (proofSetIdRow.indexOf('dm') != -1) {
                        var proofSetIdRow = proofSetIdRow.split('_').pop();
                        var script_str = "class.DesignMaster.php";
                        var assigned_str = "new_assignment_id=" + assignToUserId + "&change_assignment=" + proofSetIdRow;
                    } else {
                        var script_str = "class.ProofReview.php";
                        var assigned_str = "assignProof=1&userID=" + assignToUserId + "&proofSetID=" + proofSetIdRow;
                    }

                    $.ajax({
                        type: "POST",
                        async: false,
                        url: script_str,
                        data: assigned_str,
                        dataType: "html",
                        success: function () {
                            getUsersAssignedToProofs();
                        }
                    });

                    $(this).parent().append("<img class='checkConfirm' src='../images/green_check.gif' width='13'/>");
                    $('.checkConfirm').fadeOut({duration: 1300});
                }
            });

            $('body').delegate(".viewCardList", "click", function () {

                var proofSetId = $(this).attr('id');

                var width = 800;
                var height = 725;
                var left = parseInt((screen.availWidth / 2) - (width / 2));
                var top = parseInt((screen.availHeight / 2) - (height / 2));
                var windowFeatures = "width=" + width + ",height=" + height + ",menubar=yes,toolbar=no,scrollbars=yes,resizable=yes,left=" + left + ",top=" + top + "screenX=" + left + ",screenY=" + top;

                child3 = window.open("showCardsInProof.php?proofSetId=" + proofSetId + "", "Card in Proof Set", windowFeatures);
            });

            if (has_previous_filters_set()) {
                $('#load_previous_filters').show();
            }

            getUsersAssignedToProofs();
        });

        function getUsersAssignedToProofs() {
            $.getJSON("_getUsersAssignedToProofs.php", function (data) {
                var assignmentUserSelect = $("#assignmentUser");
                assignmentUserSelect.empty();
                assignmentUserSelect.append("<option value='Assignment'>Assignment</option>");

                for (const [key, user] of Object.entries(data)) {
                    var sel = (assignmentUserId && parseInt(assignmentUserId) === parseInt(user.id)) ? "selected='selected'" : '';
                    assignmentUserSelect.append("<option value='" + user.id + "' " + sel + ">" + user.username + "</option>");
                }
            });
        }

        function getSubsets() {
            var projectCode = $("#projectSelect").val();

            $.ajax({
                type: "POST",
                url: "../includes/class.ProofArchiveFunctions.php",
                data: "getSubsetsWithProofs=" + projectCode + "",
                dataType: "json",
                cache: true,
                success: function (json) {
                    $("#subsetSelect").empty();
                    $("#subsetSelect").append("<option value=''>Subset</option>");
                    var i = 0;
                    $.each(json, function () {

                        if (this.id == subsetName) {
                            $("#subsetSelect").append("<option selected value=\"" + this.id + "\">" + this.name + "</option>");
                        } else {
                            $("#subsetSelect").append("<option value='" + this.id + "'>" + this.name + "</option>");
                        }
                        i++;
                    });

                    if (i == 0) {
                        $("#subsetSelect").append("<option value='' selected>No subsets found</option>");
                    }
                }
            });
        }
    </script>
    <script type="text/javascript" src="../script/floating_table_header.js"></script>

<?php include('../includes/footer.php'); ?>