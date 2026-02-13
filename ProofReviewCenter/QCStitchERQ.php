<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.AGGridStates.php');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Proof Set QC</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-grid.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-theme-alpine.css"/>

        <style type="text/css">
            #psQCGrid {
                height: 600px;
                width: 98%;
            }

            #top-row {
                margin-bottom: 20px;
                width: 99%;
                clear: both;
            }

            #top-row h5 {
                float: left;
                width: 200px;
                padding-top: 0;
                margin-top: 0;
            }

            #top-row > div {
                float: left;
                width: 200px;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }

            .ag-theme-alpine {
                --ag-grid-size: 4px;
                --ag-list-item-height: 23px;
            }

            #button-options {
                margin-top: 10px;
                margin-bottom: 10px;
                display: none;
            }

            #button-options button {
                font-weight: bold;
            }

            button.approve-ps {
                color: green;
                border-color: green;
                background-color: white;
                box-shadow: none;
                text-shadow: none;
                border-style: solid;
            }

            button.reject-ps {
                color: red;
                border-color: red;
                background-color: white;
                box-shadow: none;
                text-shadow: none;
                border-style: solid;
            }

            button.download-ps {
                color: black;
                border-color: black;
                background-color: white;
                box-shadow: none;
                text-shadow: none;
                border-style: solid;
            }

            #loader_wrap {
                display: none;
                margin-bottom: 10px;
                color: black;
                font-weight: bold;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="top-row">
                <h5>Proof Set QC</h5>
            </div>

            <div class="clearfix"></div>

            <div id="button-options">

            </div>

            <div class="clearfix"></div>

            <div id="loader_wrap">
                <img src="../Messaging/images/loading.gif"/> Saving...
            </div>

            <div class="clearfix"></div>

            <div id="psQCGrid" class="ag-theme-alpine"></div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js" type="text/javascript"></script>
    <script src="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_dist_ag-grid-enterprise.noStyle.js"
            type="text/javascript"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript">
        function defaultGridOptions() {
            let naturalComparer = (valueA, valueB, nodeA, nodeB, isDescending) => valueA.localeCompare(valueB, undefined, {
                numeric: true,
                sensitivity: 'base'
            });

            let colAutoResizer = (params) => params.columnApi.autoSizeAllColumns();

            return {
                columnDefs: [
                    {
                        field: "id",
                        headerName: "ID",
                        hide: true,
                    },
                    {
                        colId: "download",
                        headerName: "Download",
                        cellRenderer: function (params) {
                            return (params.data.id) ? `<button class="download-ps" onclick='download(${params.data.id})'>Download</button>` : ''
                        },
                        sortable: false,
                    },
                    {
                        field: "file_name",
                        headerName: "File Name",
                        comparator: naturalComparer,
                        filter: true,
                    },
                    {
                        field: "num_proof_set_pages",
                        headerName: "Num Pages",
                    },
                    {
                        colId: "approve",
                        headerName: "Approve",
                        cellRenderer: function (params) {
                            return (params.data.id && !params.data.error) ? `<button class="approve-ps" onclick='approve(${params.data.id})'>Approve</button>` : ''
                        },
                        sortable: false,
                    },
                    {
                        colId: "reject",
                        headerName: "Reject",
                        cellRenderer: function (params) {
                            return (params.data.id) ? `<button class="reject-ps" onclick='reject(${params.data.id})'>Reject</button>` : ''
                        },
                        sortable: false,
                    },
                    {
                        field: "created_at",
                        headerName: "Stitch Created",
                        filter: false,
                    },
                    {
                        field: "created_by",
                        headerName: "Stitch By",
                        comparator: naturalComparer,
                        filter: true,
                    },
                    {
                        field: "status",
                        headerName: "Stitch Status",
                        comparator: naturalComparer,
                        filter: true,
                    },
                    {
                        field: "error",
                        headerName: "Message",
                        comparator: naturalComparer,
                        filter: false,
                        sortable: false,
                    },
                ],
                defaultColDef: {sortable: true, filter: false, group: false},
                onRowGroupOpened: colAutoResizer,
                onFirstDataRendered: colAutoResizer,
                onColumnRowGroupChanged: colAutoResizer,
                onExpandOrCollapseAll: colAutoResizer,
                suppressAggFuncInHeader: true,
                animateRows: true,
                sideBar: {
                    toolPanels: [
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
                },
                getRowStyle: function (params) {
                    if (!params.data.id) {
                        return {'background-color': '#d4e0df'}
                    }

                    return null;
                }
            }
        }

        let gridOptions, eGridDiv, $buttonOptions, $loaderWrap

        $(document).ready(function () {
            $buttonOptions = $("#button-options")
            $loaderWrap = $("#loader_wrap")
            eGridDiv = document.getElementById("psQCGrid")
            gridOptions = defaultGridOptions()
            new agGrid.Grid(eGridDiv, gridOptions)
            reloadTable()
        })

        function reloadTable() {
            fetch("_proofSetQCFetch.php")
                .then(response => response.json())
                .then(data => {
                    gridOptions.api.setRowData(data)
                    $buttonOptions.show()
                })
        }

        let ajaxRunning = [];

        function approve(psId) {
            if (ajaxRunning.length) return;
            ajaxRunning.push(psId);
            showLoaderIfNecessary()

            $.post(
                "_updateProofSetERQQCStatus.php",
                {
                    id: psId,
                    status: 'A',
                },
                function (data) {
                    removeFromAjaxRunning(psId)
                    showLoaderIfNecessary()
                    reloadTable()
                },
                'json',
            )
        }

        function reject(psId) {
            if (ajaxRunning.length) return;
            ajaxRunning.push(psId);
            showLoaderIfNecessary()

            $.post(
                "_updateProofSetERQQCStatus.php",
                {
                    id: psId,
                    status: 'R',
                },
                function (data) {
                    removeFromAjaxRunning(psId)
                    showLoaderIfNecessary()
                    reloadTable()

                    if (confirm('Would you like to restitch?')) {
                        window.open(`../Dashboard/routing.php?goto_anno_center_from_ps_id=${psId}&auto_select_cps=1`, '_blank')
                    }
                },
                'json',
            )
        }

        function download(psId) {
            window.open(`downloadProofSetERQ.php?proofSetId=${psId}`, '_blank')
        }

        function showLoaderIfNecessary() {
            if (ajaxRunning.length) {
                $loaderWrap.show()
            } else {
                $loaderWrap.hide()
            }
        }

        function removeFromAjaxRunning(item) {
            var index = ajaxRunning.indexOf(item);

            if (index !== -1) {
                ajaxRunning.splice(index, 1);
            }
        }
    </script>
<?php include('../includes/footer.php'); ?>