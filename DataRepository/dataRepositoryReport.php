<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.DataRepository.php');
require_once('../includes/class.XmlTeamsServer.php');
require_once('../includes/class.Board.php');

$projectsClass = new Projects();
$dataRepositoryClass = new DataRepository();
$projects = $projectsClass->fetchActiveAndNotShipped();
$project_array = array();
$noti_color_xml = '';
$include_xml = false;

if (isset($_GET['include_xml'])) {
    $include_xml = true;
}

foreach ($projects as $project) {
    $project_array[$project->id] = $project->code . " - " . $project->name;
}

asort($project_array);
$selected_component = "";
$selected_subset = "";

if (!empty($_REQUEST["component"])) {
    $selected_component = $_REQUEST["component"];
}

if (!empty($_REQUEST["subset"])) {
    $selected_subset = $_REQUEST["subset"];
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <script type="text/javascript">
        var selected_component = "<?php echo $selected_component;?>";
        var selected_subset = "<?php echo $selected_subset;?>";
    </script>
    <style type="text/css">
        tr td table {
            margin: 0px !important;
        }

        td! > table {
            padding: 0px !important;
        }
    </style>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script type="text/javascript" src="../script/script.js"></script>
    <script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
    <script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
    <script type="text/javascript" src="../script/alertBox.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

    <link rel="stylesheet" type="text/css" media="all" href="../css/data_repo.css?v=<?php echo strtotime('now'); ?>"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <script type="text/javascript"
            src="../script/view_data_repository_set.js?v=<?php echo strtotime('now'); ?>"></script>
    <link rel="stylesheet" type="text/css" href="../script/shadowbox/shadowbox.css">
    <script type="text/javascript" src="../script/shadowbox/shadowbox.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <script type="text/javascript">
        Shadowbox.init({skipSetup: true});
    </script>

    <title>Data Repository Report</title>
</head>
<body onload="fetchDataCardVariableRepoReport('component_with_boards');">
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <form name="frmVariableRepositoryReport" method="get" action="" class="basic_filter">
            <label>Project</label>
            <select name="project" id="project" onchange="fetchDataCardVariableRepoReport('component_with_boards');">
                <option value="">Select Project</option>
                <?php
                foreach ($project_array as $project_id => $project_name) {
                    echo "<option value=\"" . $project_id . "\"";
                    if (isset($_REQUEST) && !empty($_REQUEST) && $_REQUEST["project"] == $project_id) {
                        echo " selected";
                    }
                    echo ">" . $project_name . "</option>";
                }
                ?>
            </select>
            <label>Subset</label>
            <div id="component_div">
                <select name="component" id="component">
                    <option value="">Select Component</option>
                </select>
            </div>
            <label>Type</label>
            <select name="type" id="type">
                <option value="">Select Type</option>
                <?php
                $temp_class = new DataRepository();
                $variableTypes = $temp_class->fetchVariableTypes();
                foreach ($variableTypes as $variableType) {
                    echo "<option value=\"" . $variableType->id . "\"";
                    if (isset($_REQUEST["type"]) && $_REQUEST["type"] == $variableType->id) {
                        echo " selected";
                    }
                    echo ">" . $variableType->name . "</option>";
                }
                ?>
            </select>
            <label>Sort By</label>
            <select name="sort_by">
                <option value="">Sorting Criteria</option>
                <option
                    value="type" <?php if (isset($_REQUEST["sort_by"]) && $_REQUEST["sort_by"] === "type") echo "selected"; ?>>
                    Type
                </option>
                <option
                    value="dateUploaded" <?php if (isset($_REQUEST["sort_by"]) && $_REQUEST["sort_by"] === "dateUploaded") echo "selected"; ?>>
                    Date Uploaded
                </option>
                <option
                    value="cardid" <?php if (empty($_REQUEST["sort_by"]) || $_REQUEST["sort_by"] === "cardid") echo "selected"; ?>>
                    Card ID
                </option>
            </select>
            <label>Include XML</label>
            <input type="checkbox" name="include_xml"
                   value="true" <?php if (isset($_GET['include_xml'])) echo 'checked'; ?>/>
            <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Status"
                   name="btnSubmit" id="btnSubmit" class="button2"
                   onclick="return validateFrmVariableRepositoryReport();"/>
        </form>
        <?php
        if (!empty($_REQUEST["btnSubmit"])) {
            $project_id = (int)$_REQUEST["project"];
            $variable_type = $_REQUEST["type"];
            $subset_id = null;
            $board_number = null;

            if (strpos($_REQUEST['component'], 'board') === 0) {
                $exploded_pair = explode("_", $_REQUEST['component']);
                $board_number = (int)$exploded_pair[1];
            } else {
                $exploded_pair = explode("-", $_REQUEST["component"]);
                $subset_id = (int)$exploded_pair[1];
            }

            $subsetsClass = new Subsets();
            $subsets = array();

            if ($board_number) {
                $board = new Board($project_id, $board_number);
                $subsetsInBoard = $board->get_subsets();

                foreach ($subsetsInBoard as $subsetInBoard) {
                    $subsets[] = $subsetInBoard;
                }
            } else {
                $subset_o = $subsetsClass->fetchById($subset_id);
                $subsets[] = $subset_o;
            }

            if (!count($subsets)) {
                die('No subsets to display.');
            }

            $cardsClass = new Cards();
            $subsetVariablesClass = new SubsetVariables();
            $dataRepositoryClass = new DataRepository();
            $variableTypesClass = new VariableTypes();
            $total_cards_in_subset = null;
            $dnc_status_str = '';
            $xmlDataCount = 0;
            $xmlError = false;

            if ($include_xml) {
                $xmlClass = new XmlTeamsServer();

                if ($board_number) {
                    $cardsWithoutXmlData = $xmlClass->searchForDataByBoard($board, true);
                } else {
                    $cardsWithoutXmlData = $xmlClass->searchForDataBySubsetId($subset_id, true);
                }

                if ($cardsWithoutXmlData != 'missing'
                    && $cardsWithoutXmlData != 'invalid') {
                    $xmlDataCount = count($cardsWithoutXmlData);
                } else {
                    $xmlError = true;
                }
            }

            if ($board_number) {
                $dnc_status_str = $board->get_dnc_status_str();

                if (!empty($dnc_status_str)) {
                    $dnc_status_str = "<span class='dnc_status_str'>{$dnc_status_str}</span>";
                }
            } else {
                $dnc_status_str = $subset_o->get_dnc_status_str();

                if (!empty($dnc_status_str)) {
                    $dnc_status_str = "<span class='dnc_status_str'>{$dnc_status_str}</span>";
                }

                if ($subset_o->has_design_master())
                    echo '<img id="subsetiddm_' . $subset_o->id . '" title="View design master preview" src="../images/eye.png" class="show_lightbox_dm_images"/>';
                else
                    echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>';
            }

            $query_string = "";
            $html_string = $dnc_status_str;
            $html_string .= "<table id='repo_data_table' style=\"width:100%;\">";
            $html_string .= "<tr><th>Card ID</th><th>Type</th><th>Value</th><th>Note</th><th>Date Uploaded</th><th>Set</th></tr>";
            $card_ids = "";
            $cardsArrOnList = array();
            $andStr = '';

            if ($board_number) {
                $cards = $cardsClass->fetchByBoard($project_id, $board_number, TRUE);
            } else {
                $cards = $cardsClass->fetchBySubsetRes($subset_id, TRUE);
            }

            $total_cards_in_subset = mysql_num_rows($cards);
            $total_cards_by_subset = array();
            $dataOfEachType = array();

            if ($board_number) {
                foreach ($subsets as $subset) {
                    $cardsBySubAndBoard = $cardsClass->fetchBySubsetAndBoard($subset->id, $project_id, $board_number, TRUE);
                    $total_cards_by_subset[$subset->name] = mysql_num_rows($cardsBySubAndBoard);
                }
            } else {
                $total_cards_by_subset[$subset_o->name] = $total_cards_in_subset;
            }

            /**
             * @param SubsetVariables $subsetVariablesClass
             * @param array $dataOfEachType
             * @param string $typeName
             * @param int $typeId
             * @param Subset $subset
             */
            function addDefaultDataOfType($subsetVariablesClass, &$dataOfEachType, $typeName, $typeId, $subset)
            {
                if (!isset($dataOfEachType[$typeName][$subset->name])) {
                    $dataOfEachType[$typeName][$subset->name] = array(
                        'cards' => array(),
                        'required' => false,
                    );
                }

                $subsetVariablesForType = $subsetVariablesClass->fetchBySubsetAndVariableType($subset->id, $typeId);

                if (count($subsetVariablesForType)) {
                    $dataOfEachType[$typeName][$subset->name]['required'] = true;
                }
            }

            function getSubsetForTCID($projectId, $toppsCardId)
            {
                $subsetsT = new Subsets();
                return $subsetsT->fetchByProjectIdAndToppsCardId($projectId, $toppsCardId, true);
            }

            function array_sort($array, $on, $order = SORT_ASC)
            {
                $new_array = array();
                $sortable_array = array();

                if (count($array) > 0) {
                    foreach ($array as $k => $v) {
                        if (is_array($v)) {
                            foreach ($v as $k2 => $v2) {
                                if ($k2 == $on) {
                                    $sortable_array[$k] = $v2;
                                }
                            }
                        } else {
                            $sortable_array[$k] = $v;
                        }
                    }

                    switch ($order) {
                        case SORT_ASC:
                            asort($sortable_array);
                            break;
                        case SORT_DESC:
                            arsort($sortable_array);
                            break;
                    }

                    foreach ($sortable_array as $k => $v) {
                        $new_array[$k] = $array[$k];
                    }
                }

                return $new_array;
            }

            if (trim($variable_type) == "") {
                foreach ($dataRepositoryClass->fetchVariableTypes() as $varType_) {
                    foreach ($subsets as $subset) {
                        addDefaultDataOfType($subsetVariablesClass, $dataOfEachType, $varType_->name, $varType_->id, $subset);
                    }
                }
            } else {
                $selectedVariableType = $variableTypesClass->fetchById($variable_type, true);

                if ($selectedVariableType) {
                    foreach ($subsets as $subset) {
                        addDefaultDataOfType($subsetVariablesClass, $dataOfEachType, $selectedVariableType->name, $selectedVariableType->id, $subset);
                    }
                }
            }

            if (!isset($_REQUEST['specificCards'])) {
                while ($cardRow = mysql_fetch_assoc($cards)) {
                    $card_ids .= $cardRow['topps_card_id'] . ",";
                }
            } else {
                $card_ids .= $_REQUEST['specificCards'];
                $andStr .= " AND id IN (" . $_REQUEST['specificCardIds'] . ")";
            }

            $card_ids = substr($card_ids, 0, -1);

            if ($card_ids != "") {
                $sql_string = "SELECT id, topps_card_id, variable_type_id, data_format, variable_value, note, data_repository_set_id, DATE_FORMAT(dt_uploaded, '%m-%d-%Y') as date ";
                $sql_string .= "FROM data_repository ";
                $sql_string .= "WHERE project_id=" . $project_id;
                $sql_string .= "  AND topps_card_id IN (" . $card_ids . ")";
                $sql_string .= " {$andStr} ";

                if (trim($variable_type) != "") {
                    $sql_string .= " AND variable_type_id=" . $variable_type;
                }

                if (!empty($_REQUEST["sort_by"]) && $_REQUEST["sort_by"] === "type") {
                    $sql_string .= " ORDER BY variable_type_id, topps_card_id";
                } else if (!empty($_REQUEST["sort_by"]) && $_REQUEST["sort_by"] === "dateUploaded") {
                    $sql_string .= " ORDER BY dt_uploaded DESC, topps_card_id";
                } else {
                    $sql_string .= " ORDER BY topps_card_id, variable_type_id";
                }

                $resultSet = mysql_query($sql_string);

                if ($board_number) {
                    $subsetSqlWhere = " components.project_id = {$project_id} AND card_panels.board = {$board_number} ";
                } else {
                    $subsetSqlWhere = " subsets.id = {$subset_id} ";
                }

                $sql_string_sl = "select * from (
                                SELECT 
                                    cards.topps_card_id, 
                                    card_subjects.pickup_variable_front as pickup_var_side
                                    from card_subjects
                                    inner join card_panels on card_panels.id = card_subjects.card_panel_id
                                    inner join cards on cards.id = card_panels.card_id
                                    inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
                                    inner join subsets on subsets.id = subset_panels.subset_id	
                                    inner join components on subsets.component_id = components.id
                                    WHERE 
                                        subset_panels.subset_id      = subsets.id AND
                                        subset_panels.id            = card_panels.subset_panel_id  AND
                                        card_subjects.card_panel_id  = card_panels.id AND
                                        card_subjects.inactive  NOT LIKE '1' AND
                                        (card_subjects.pickup_variable_front !='') AND
                                        {$subsetSqlWhere}
                            UNION                                                    
                                 SELECT 
                                    cards.topps_card_id, 
                                    card_subjects.pickup_variable_back as pickup_var_side
                                    from card_subjects
                                    inner join card_panels on card_panels.id = card_subjects.card_panel_id
                                    inner join cards on cards.id = card_panels.card_id
                                    inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
                                    inner join subsets on subsets.id = subset_panels.subset_id
                                    inner join components on subsets.component_id = components.id
                                    WHERE 
                                        subset_panels.subset_id      = subsets.id AND
                                        subset_panels.id            = card_panels.subset_panel_id  AND
                                        card_subjects.card_panel_id  = card_panels.id AND
                                        card_subjects.inactive  NOT LIKE '1' AND
                                        (card_subjects.pickup_variable_back !='') AND
                                        {$subsetSqlWhere}
                                ) a
                                order by topps_card_id";

                $resultSL = mysql_query($sql_string_sl);
                $rows = array();

                if ((mysql_num_rows($resultSet) > 0) || (mysql_num_rows($resultSL) > 0)) {
                    while ($row = mysql_fetch_assoc($resultSet)) {
                        $rows[$row['topps_card_id']][] = $row;
                    }

                    $dataR = array();

                    while ($row = mysql_fetch_assoc($resultSL)) {
                        $rowSL[] = $row;

                        if (strpos($row['pickup_var_side'], "_") === false) {
                            $project = $project_id;
                            $topp_car = $row['pickup_var_side'];
                        } else {
                            $exp = explode("_", $row['pickup_var_side']);
                            $str_project = "SELECT id FROM projects WHERE code = '" . $exp[0] . "'";
                            $resultP = mysql_query($str_project);
                            $resultP = mysql_fetch_row($resultP);
                            $project = $resultP[0];
                            $topp_car = $exp[1];
                        }

                        if (!isset($dataR[$topp_car])) {
                            topp_car:

                            $str_line = "SELECT id, " . $row['topps_card_id'] . " as topps_card_id, variable_type_id, data_format, variable_value, note, data_repository_set_id,  DATE_FORMAT(dt_uploaded, '%m-%d-%Y') as date
                                        FROM data_repository
                                        WHERE project_id =  " . $project . "
                                        AND topps_card_id = " . $topp_car . "
                                        ORDER BY topps_card_id, variable_type_id";

                            $resultLine = mysql_query($str_line);

                            while ($rowl = mysql_fetch_assoc($resultLine)) {
                                $rows[$row['topps_card_id']][] = $rowl;

                            }

                            $dataR[$row['topps_card_id']] = $project . '_' . $topp_car;
                        } else {
                            $exp = explode("_", $dataR[$topp_car]);
                            $project = $exp[0];
                            $topp_car = $exp[1];
                            goto topp_car;
                        }
                    }

                    ksort($rows);

                    foreach ($rows as $row0) {
                        foreach ($row0 as $row) {
                            $variableType = $variableTypesClass->fetchById($row["variable_type_id"], true);

                            if ($board_number) {
                                $cardSubset = getSubsetForTCID($project_id, $row['topps_card_id']);
                            } else {
                                $cardSubset = $subset_o;
                            }

                            if ($cardSubset) {
                                if (!isset($dataOfEachType[$variableType->name][$cardSubset->name])) {
                                    addDefaultDataOfType($subsetVariablesClass, $dataOfEachType, $variableType->name, $variableType->id, $cardSubset);
                                }

                                if (!in_array($row['topps_card_id'], $dataOfEachType[$variableType->name][$cardSubset->name]['cards'])) {
                                    $dataOfEachType[$variableType->name][$cardSubset->name]['cards'][] = $row['topps_card_id'];
                                }
                            }

                            if (!in_array($row["topps_card_id"], $cardsArrOnList)) {
                                $html_string .= "<tr id=\"{$row["topps_card_id"]}\">";
                            } else {
                                $html_string .= "<tr>";
                            }

                            $color = '';
                            if (isset($dataR[$row['topps_card_id']])) {
                                $color = '#f5f2d0';
                            }

                            $html_string .= "<td style='background:" . $color . "'>" . $row["topps_card_id"] . "</td>";
                            $html_string .= "<td style='background:" . $color . "'>" . $variableType["name"] . "</td>";

                            if ($row["data_format"] !== "plain") {
                                $value_array = DataParsersSupport:: parseCSV2Array($row["variable_value"]);
                                foreach ($value_array as $csv_array) {
                                    $header_row = "<tr>";
                                    $value_row = "<tr>";
                                    foreach ($csv_array as $header => $value) {
                                        $header_row .= "<td>" . $header . "</td>";
                                        $value_row .= "<td>" . $value . "</td>";
                                    }
                                    $header_row .= "</tr>";
                                    $value_row .= "</tr>";
                                }
                                $html_string .= "<td><table cellspacing=\"0\" cellpadding=\"0\">" . $header_row . $value_row . "</table></td>";
                            } else {
                                $html_string .= "<td>" . $row["variable_value"] . "</td>";
                            }

                            $html_string .= "<td>" . $row["note"] . "</td>";
                            $html_string .= "<td>" . $row["date"] . "</td>";

                            if ($row['data_repository_set_id']) {
                                $html_string .= "<td>
                                                    <a onclick='dr_set_popup_handler(this.id)' href='javascript:;'
                                                    class='popup_dr_set' id='drsetid_{$row['id']}_{$row['data_repository_set_id']}'
                                                    title='View raw set data'>
                                                        {$row['data_repository_set_id']}
                                                    </a>
                                                </td>";
                            } else {
                                $html_string .= "<td></td>";
                            }

                            $html_string .= "</tr>";
                            $cardsArrOnList[] = $row["topps_card_id"];
                        }
                    }
                } else {
                    $html_string .= "<tr><td align=\"center\" colspan=\"6\"><font color=\"#FF0000\"><strong>No result matching search criteria</strong></font></td></tr>";
                }
            } else {
                $html_string .= "<tr><td align=\"center\" colspan=\"6\"><font color=\"#FF0000\"><strong>No result matching search criteria</strong></font></td></tr>";
            }

            $html_string .= "</table>";
            echo $html_string;

            if ($xmlDataCount > 0) {
                $noti_color_xml = 'style="color:red"';
            } else {
                $noti_color_xml = 'style="color:#66C466"';
            }

            echo "<div style='font-weight:bold;font-size:14px' id='total_cards_info'>";

            if ($board_number) {
                $groupTypeName = 'board';
            } else {
                $groupTypeName = 'subset';
            }

            foreach ($dataOfEachType as $dataOfEachTypeName => $dataOfEachTypeSubInfo) {
                ksort($dataOfEachTypeSubInfo);

                foreach ($dataOfEachTypeSubInfo as $dataOfEachTypeSubsetName => $dataOfEachTypeInfo) {
                    if (isset($total_cards_by_subset[$dataOfEachTypeSubsetName])) {
                        $numEachTypeCardIds = count($dataOfEachTypeInfo['cards']);

                        if ($numEachTypeCardIds < $total_cards_by_subset[$dataOfEachTypeSubsetName]) {
                            $numTypeColor = 'style="color:red"';
                        } else {
                            $numTypeColor = 'style="color:#66C466"';
                        }

                        if ($board_number) {
                            $inName = "Board {$board_number} - $dataOfEachTypeSubsetName";
                        } else {
                            $inName = $dataOfEachTypeSubsetName;
                        }

                        echo "There is {$dataOfEachTypeName} data in TCF for <span {$numTypeColor}>{$numEachTypeCardIds}</span> of {$total_cards_by_subset[$dataOfEachTypeSubsetName]} cards in {$inName}.<br/>";
                    }
                }
            }

            if ($include_xml) {
                if ($xmlError) {
                    if ($cardsWithoutXmlData === "invalid") {
                        echo "<br/>XML Teams has no folder created for this year of this project. Unable to search for Stats/Vitals.</div>";
                    } else if ($cardsWithoutXmlData === "missing") {
                        echo "<br/>The XML Teams directory for this project is unknown. Unable to search for Stats/Vitals.</div>";
                    }
                } else {
                    echo "<br/>There is XML Teams data for <span {$noti_color_xml}>" . ($total_cards_in_subset - $xmlDataCount) . "</span> of {$total_cards_in_subset} cards in this {$groupTypeName}.</div>";
                }
            } else {
                echo "</div>";
            }

            if (count($cardsArrOnList)) {
                $cardsArrOnList = array_unique($cardsArrOnList);

                if ($board_number) {
                    $resCardsNotInList = mysql_query("SELECT DISTINCT ca.topps_card_id
                                    FROM projects pr
                                        INNER JOIN components co ON pr.id = co.project_id
                                        INNER JOIN subsets su ON co.id = su.component_id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        INNER JOIN card_panels cp ON ca.id = cp.card_id
                                    WHERE 
                                        pr.id={$project_id} 
                                        AND cp.board={$board_number} 
                                        AND ca.active
                                        AND ca.topps_card_id NOT IN (" . implode(",", $cardsArrOnList) . ")
                                    ORDER BY ca.topps_card_id");
                } else {
                    $resCardsNotInList = mysql_query("SELECT topps_card_id
                                    FROM cards
                                    WHERE active
                                    AND subset_id = {$subset_id}
                                    AND topps_card_id NOT IN (" . implode(",", $cardsArrOnList) . ")
                                    ORDER BY topps_card_id");
                }

                if (mysql_num_rows($resCardsNotInList) > 0) {
                    echo "<h5>Cards with no data in TCF</h5>";
                    echo "<table style='width: auto;'>";
                    echo "<thead><tr><th>Card ID</th></tr></thead>";
                    echo "<tbody>";

                    while ($cardNotInListRow = mysql_fetch_assoc($resCardsNotInList)) {
                        echo "<tr>";
                        echo "<td>{$cardNotInListRow['topps_card_id']}</td>";
                        echo "</tr>";
                    }

                    echo "</tbody>";
                    echo "</table>";
                }
            }

            foreach ($subsets as $subset_o_) {
                echo '<div id="dmsubset_holder_' . $subset_o_['id'] . '"></div>';
            }

            if ($include_xml && !$xmlError && $xmlDataCount > 0) {
                echo "<h5>Cards not found on XML Teams Server</h5>";
                echo "<table style='width: auto;'>";
                echo "<thead><tr><th>Card ID</th></tr></thead>";
                echo "<tbody>";
                foreach ($cardsWithoutXmlData as $tcId) {
                    echo "<tr>";
                    echo "<td>{$tcId}</td>";
                    echo "</tr>";
                }
                echo "</tbody>";
                echo "</table>";
            }
        }
        ?>
    </div>
</div>
<?php include('../includes/footer.php'); ?>
</body>
<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
<script type="text/javascript">
    var page_name_title = 'DataRepoReport';
    $.noConflict();

    jQuery(document).ready(function ($) {
        let total_cards_div = $("#total_cards_info");

        if (total_cards_div.length > 0) {
            total_cards_div.remove();
            total_cards_div.insertBefore($('#repo_data_table'));
        }

        $("td:has(table)").attr("style", "padding:0px !important;margin:0px !important;");
    });

    function fetchDataCardVariableRepoReport(fetch) {
        document.getElementById('btnSubmit').disabled = true;

        var obj = {
            method: 'get',
            url: 'requestHandler.php',
            onSuccess: callBackFuncRepoReport
        }

        var myRequest = new Request(obj);
        var id = document.getElementById('project').value;
        myRequest.send('fetch=' + fetch + '&id=' + id);		//send AJAX request
    }

    function callBackFuncRepoReport(responseText, responseXML) {
        var response = trim(unescape(responseText));

        if (response != "") {
            var component_array = response.split("|");
            //create HTML string which will creat drop down menu
            var html_string = '<select name="component" id="component"><option value="" selected>Select</option>';

            //loop though all the elements of response and attach them as an option to drop down menu
            for (var i = 0; i < component_array.length; i++) {
                var pair_array = component_array[i].split("~");
                html_string += '<option value="' + pair_array[0] + '"';

                if (pair_array[0] == selected_component) {
                    html_string += ' selected';
                }

                html_string += '>' + pair_array[1] + '</option>';
            }

            html_string += '</select>';											//attach end of drop down menu
            document.getElementById('component_div').innerHTML = html_string;		//put drop down menu at proper place on HTML form
        }

        document.getElementById('btnSubmit').disabled = false;					//enable the submit button
    }
</script>
<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
<script type="text/javascript" src="../script/show_dm_images_for_subset.js?v=<?php echo strtotime("now"); ?>"></script>
</html>