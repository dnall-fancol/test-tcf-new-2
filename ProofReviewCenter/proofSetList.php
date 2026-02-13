<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProofArchiveFunctions.php');

$projectCode = null;
$subsetName = null;
$sideToShow = null;
$typeToShow = null;
$pcUserId = null;
$rejectionStatus = null;
$agFilterUrl = "proofSetArchiveFetch.php?";
$rejectionStatuses = array('with_rejections', 'without_rejections');

if (isset($_GET['Filter'])) {
    $agFilterUrl .= "&Filter={$_GET['Filter']}";

    if (isset($_GET['project']) && $_GET['project'] != '') {
        $projectCode = $_GET['project'];
        $agFilterUrl .= "&project={$projectCode}";
    }

    if (isset($_GET['subset']) && $_GET['subset'] != '') {
        $subsetName = $_GET['subset'];
        $agFilterUrl .= "&subset={$subsetName}";
    }

    if (isset($_GET['side']) && $_GET['side'] != 'Side' && $_GET['side'] != '') {
        $sideToShow = $_GET['side'];
        $agFilterUrl .= "&side={$sideToShow}";
    }

    if (isset($_GET['type']) && $_GET['type'] != '') {
        $typeToShow = (int)$_GET['type'];
        $agFilterUrl .= "&type={$typeToShow}";
    }

    if (!empty($_GET['pcUserId'])) {
        $pcUserId = (int)$_GET['pcUserId'];
        $agFilterUrl .= "&pcUserId={$pcUserId}";
    }

    if (!empty($_GET['rejectionStatus'])
        && in_array($_GET['rejectionStatus'], $rejectionStatuses, true)) {
        $rejectionStatus = $_GET['rejectionStatus'];
        $agFilterUrl .= "&rejectionStatus={$rejectionStatus}";
    }
}

$typeCategoryRes = mysql_query("SELECT id, name FROM proof_set_types WHERE name IN ('subset', 'board', 'imposed')");
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Proof Set Archive</title>
        <link href="../css/styles.css" rel="stylesheet" media="all" type="text/css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-grid.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-theme-alpine.css"/>

        <style type="text/css">
            #content {
                padding-top: 0;
            }

            #main_content, #content {
                width: 99% !important;
            }

            #top_nav_main {
                width: 99.8%;
            }

            #activeListGrid {
                height: 600px;
                width: 98%;
            }

            .ag-theme-alpine {
                --ag-grid-size: 3px;
                --ag-list-item-height: 23px;
            }

            div.ag-theme-alpine div.ag-row {
                font-size: 12px !important;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php require_once('../includes/header.php'); ?>
<?php require_once('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content_noUse">
            <div id="proof_top_info">
                <div class="left">
                    <form id="filter_form" action="proofSetList.php" method="get" style="margin-bottom: 15px;">
                        <select name="project" id="projectSelect">
                            <?php
                            echo "<option value=''>Project</option>";

                            $resProjSel = mysql_query("SELECT projects.code AS project_code
                                                    FROM projects
                                                    WHERE EXISTS (select 1 from proof_set_pages where proof_set_pages.project_code = projects.code limit 1)
                                                    ORDER BY projects.code");

                            while ($rowProjSel = mysql_fetch_assoc($resProjSel)) {
                                $selProjSel = ($rowProjSel['project_code'] === $projectCode) ? 'selected' : '';
                                echo "<option {$selProjSel} value='{$rowProjSel['project_code']}'>{$rowProjSel['project_code']}</option>";
                            }
                            ?>
                        </select>

                        <select style='max-width: 160px;' name="subset" id="subsetSelect"></select>

                        <select name="side" id="side">
                            <option value="">Side</option>
                            <option <?php if ($sideToShow == 'F') echo 'selected'; ?> value="F">F</option>
                            <option <?php if ($sideToShow == 'B') echo 'selected'; ?> value="B">B</option>
                        </select>

                        <select name="type" id="type">
                            <option value=''>Type</option>
                            <?php while ($type = mysql_fetch_assoc($typeCategoryRes)) { ?>
                                <option <?php echo ($typeToShow == $type['id']) ? 'selected' : ''; ?>
                                        value='<?php echo $type['id'] ?>'><?php echo ucwords($type['name']); ?></option>
                            <?php } ?>
                        </select>

                        <select name="pcUserId" id="pcUserIdSelect">
                            <?php
                            echo "<option value=''>PC</option>";

                            $resPCSel = mysql_query("SELECT DISTINCT users.id, users.username
                                                    FROM users
                                                    INNER JOIN projects ON users.id = projects.production_coordinator
                                                    ORDER BY users.username");

                            while ($rowPCSel = mysql_fetch_assoc($resPCSel)) {
                                $selPCSel = ((int)$rowPCSel['id'] === $pcUserId) ? 'selected' : '';
                                echo "<option {$selPCSel} value='{$rowPCSel['id']}'>{$rowPCSel['username']}</option>";
                            }
                            ?>
                        </select>

                        <select name="rejectionStatus" id="rejectionStatusSelect">
                            <?php
                            echo "<option value=''>Any Status</option>";

                            foreach ($rejectionStatuses as $_rejectionStatus) {
                                $_rejectionStatusFormatted = ucwords(str_replace('_', ' ', $_rejectionStatus));
                                $selRejSel = ($rejectionStatus === $_rejectionStatus) ? 'selected' : '';
                                echo "<option {$selRejSel} value='{$_rejectionStatus}'>{$_rejectionStatusFormatted}</option>";
                            }
                            ?>
                        </select>

                        <input class="button2" style="display: inline;" type="submit" name="Filter" value="Filter"/>

                        <a href="proofSetList.php" class="button2"
                           style="display: inline; margin-right: 10px; float: right;">Reset
                            Filters</a>
                    </form>
                </div>
            </div>

            <div id="activeListGrid" class="ag-theme-alpine"></div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js" type="text/javascript"></script>
    <script src="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_dist_ag-grid-enterprise.noStyle.js"
            type="text/javascript"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript">
        var projectCode = '<?php if ($projectCode) echo $projectCode; else echo ''; ?>';
        var subsetName = '<?php if ($subsetName) echo $subsetName; else echo ''; ?>';
        var defaultUrl = `<?php echo $agFilterUrl; ?>`;

        function initAGGrid() {
            const eGridDiv = document.getElementById("activeListGrid")
            gridOptions = defaultGridOptions()
            new agGrid.Grid(eGridDiv, gridOptions)
        }

        $(document).ready(function () {
            initAGGrid()

            $("#subsetSelect").append("<option value=''>Group</option>")

            <?php if ($projectCode) { ?>
            renderSubsetsSel($("#subsetSelect"), <?php ProofArchiveFunctions::getGroupsWithPublishedProofsFromProject($projectCode); ?>)
            <?php } ?>

            $("#projectSelect").bind("change", function () {
                getSubsets();
            });
        });

        function getSubsets() {
            var projectCode = $("#projectSelect").val();
            let $subsetSelect = $("#subsetSelect")
            $subsetSelect.empty()

            $.ajax({
                type: "POST",
                url: "../includes/class.ProofArchiveFunctions.php",
                data: `getGroupsWithProofs=${projectCode}`,
                dataType: "json",
                cache: true,
                success: function (json) {
                    renderSubsetsSel($subsetSelect, json)
                }
            });
        }

        function renderSubsetsSel($subsetSelect, json) {
            $subsetSelect.empty();
            $subsetSelect.append("<option value=''>Group</option>")

            for (const groupName in json) {
                let groupNameUpper = groupName.charAt(0).toUpperCase() + groupName.slice(1)
                let $optGroup = $(`<optgroup label="${groupNameUpper}"/>`)

                $.each(json[groupName], function () {
                    let sel = ''
                    let idWithGroup = `${groupName}_${this.id}`

                    if (idWithGroup == subsetName) {
                        sel = 'selected'
                    }

                    $optGroup.append(`<option ${sel} value="${idWithGroup}">${this.name}</option>`);
                });

                $subsetSelect.append($optGroup);
            }
        }

        function defaultGridOptions() {
            let htmlRenderer = function (params) {
                return params.value
            }

            return {
                columnDefs: [
                    {
                        headerName: 'ID',
                        field: 'id',
                        width: 85,
                        cellRenderer: (params) => {
                            if (params.value !== undefined) {
                                return params.value;
                            } else {
                                return '<img src="../images/spinner.gif">';
                            }
                        },
                    },
                    {field: "Ret At", width: 150,},
                    {field: "Archive", cellRenderer: htmlRenderer, width: 45,},
                    {field: "Anno", cellRenderer: htmlRenderer, width: 45,},
                    {field: "JobJacket", cellRenderer: htmlRenderer, width: 45,},
                    {field: "File Name", cellRenderer: htmlRenderer, width: 360,},
                    {field: "Total", width: 70,},
                    {field: "Approved", width: 95,},
                    {field: "Rejected", width: 90,},
                    {field: "Ret By", width: 100,},
                    {field: "PC", width: 100,},
                    {field: "Notes", width: 300,},
                ],
                /*sideBar: {
                    toolPanels: [
                        {
                            id: 'columns',
                            labelDefault: 'Columns',
                            labelKey: 'columns',
                            iconKey: 'columns',
                            toolPanel: 'agColumnsToolPanel',
                        },
                        {
                            id: 'filters',
                            labelDefault: 'Filters',
                            labelKey: 'filters',
                            iconKey: 'filter',
                            toolPanel: 'agFiltersToolPanel',
                        },
                    ],
                    position: 'left',
                    rowGroupPanelShow: 'onlyWhenGrouping',
                },*/
                rowBuffer: 0,
                rowSelection: 'multiple',
                rowModelType: 'infinite',
                cacheBlockSize: 200,
                cacheOverflowSize: 2,
                maxConcurrentDatasourceRequests: 1,
                infiniteInitialRowCount: 1000,
                maxBlocksInCache: 10,
                animateRows: true,
                onGridReady() {
                    const datasource = createServerSideDatasource();
                    gridOptions.api.setDatasource(datasource);
                },
                getRowId: function (params) {
                    return params.data.id.toString()
                },
            }
        }

        var totalLoaded = 0;

        function createServerSideDatasource() {
            return {
                rowCount: undefined,
                getRows: (params) => {
                    fetch(`${defaultUrl}&startRow=${params.startRow}&endRow=${params.endRow}`)
                        .then(response => response.json())
                        .then(rowsThisPage => {
                            let lastRow = -1;
                            let totalReq = params.endRow - params.startRow
                            let numRows = rowsThisPage.length
                            totalLoaded += numRows

                            if (totalLoaded === 0) {
                                lastRow = 0
                            } else if (numRows < totalReq) {
                                lastRow = totalLoaded
                            }

                            params.successCallback(rowsThisPage, lastRow);
                        })
                },
            };
        }
    </script>
<?php include('../includes/footer.php'); ?>