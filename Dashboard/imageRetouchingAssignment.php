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
        <title>Image Retouching Assignment</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-grid.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-theme-alpine.css"/>

        <style type="text/css">
            #imageRetouchingAssignmentGrid {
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
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="top-row">
                <h5>Image Retouching Assignment</h5>
            </div>

            <div class="clearfix"></div>

            <div id="button-options">
                <button onclick="onBtExport()">
                    Export to Excel
                </button>
            </div>

            <div class="clearfix"></div>

            <div id="imageRetouchingAssignmentGrid" class="ag-theme-alpine"></div>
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
            let dateFormatter = (params) => params.value ? (new Date(params.value)).toLocaleDateString() : '';

            let dateFilterParams = {
                comparator: (filterLocalDateAtMidnight, cellValue) => {
                    const dateAsString = cellValue;
                    if (!dateAsString) return -1;
                    let cellDate = new Date(dateAsString);

                    if (filterLocalDateAtMidnight.toLocaleDateString() === cellDate.toLocaleDateString()) {
                        return 0;
                    }

                    if (cellDate < filterLocalDateAtMidnight) {
                        return -1;
                    }

                    if (cellDate > filterLocalDateAtMidnight) {
                        return 1;
                    }
                },
                browserDatePicker: true,
                minValidYear: 2010,
                maxValidYear: 2030,
                inRangeInclusive: true,
            }

            return {
                columnDefs: [
                    {
                        field: "Retouch Vendor",
                        comparator: naturalComparer,
                        rowGroup: true,
                        enableRowGroup: true,
                        enablePivot: true,
                        aggFunc: 'list',
                        hide: true,
                    },
                    {
                        field: "Project",
                        comparator: naturalComparer,
                        rowGroup: true,
                        enableRowGroup: true,
                        enablePivot: true,
                        aggFunc: 'list',
                        hide: true,
                    },
                    {
                        field: "Component",
                        rowGroup: true,
                        enableRowGroup: true,
                        enablePivot: true,
                        aggFunc: 'list',
                        hide: true,
                    },
                    {
                        field: "Subset",
                        rowGroup: true,
                        enableRowGroup: true,
                        enablePivot: true,
                        aggFunc: 'list',
                        hide: true,
                    },
                    {
                        field: "Sched Img Est",
                        valueFormatter: dateFormatter,
                        aggFunc: 'dateMin',
                        filter: 'agDateColumnFilter',
                        filterParams: dateFilterParams,
                    },
                    {
                        field: "Sched R1 Est",
                        valueFormatter: dateFormatter,
                        aggFunc: 'dateMin',
                        filter: 'agDateColumnFilter',
                        filterParams: dateFilterParams,
                    },
                    {
                        field: "Sched F2P Est",
                        valueFormatter: dateFormatter,
                        aggFunc: 'dateMin',
                        filter: 'agDateColumnFilter',
                        filterParams: dateFilterParams,
                    },
                    {
                        field: "Num Images",
                        aggFunc: 'count',
                    },
                    {
                        field: "Image Name",
                        comparator: naturalComparer,
                    },
                ],
                defaultColDef: {sortable: true, filter: true},
                onRowGroupOpened: colAutoResizer,
                onFirstDataRendered: colAutoResizer,
                onColumnRowGroupChanged: colAutoResizer,
                onExpandOrCollapseAll: colAutoResizer,
                isGroupOpenByDefault: params => {
					return false
                    //let numRowGroups = params.columnApi.columnModel.rowGroupColumns.length - 1
                    //return (params.level < numRowGroups)
                },
                autoGroupColumnDef: {
                    pinned: 'left',
                    cellRendererParams: {
                        suppressCount: true,
                    },
                },
                suppressAggFuncInHeader: true,
                groupDisplayType: 'multipleColumns',
                groupRowsSticky: true,
                rowSelection: 'multiple',
                animateRows: true,
                suppressCsvExport: true,
                defaultExcelExportParams: {
                    processCellCallback: function (params) {
                        let dateColNames = [
                            "Sched Img Est",
                            "Sched R1 Est",
                            "Sched F2P Est",
                        ]

                        if (params.value && dateColNames.includes(params.column.getColId())) {
                            let cellDate = new Date(params.value)
                            return cellDate.toLocaleDateString()
                        } else {
                            return params.value
                        }
                    }
                },
                sideBar: {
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
                },
                aggFuncs: {
                    'dateMax': params => {
                        let max = '';

                        params.values.forEach(element => {
                            if (element && (!max || element > max)) {
                                max = element
                            }
                        })

                        return max;
                    },
                    'dateMin': params => {
                        let min = '';

                        params.values.forEach(element => {
                            if (element && (!min || element < min)) {
                                min = element
                            }
                        })

                        return min;
                    },
                    'list': params => {
                        let filtered = params.values.filter(n => n);

                        if (filtered.length > 0) {
                            return [...new Set(filtered)].join(',')
                        }

                        return ''
                    }
                },
            }
        }

        let gridOptions, eGridDiv, $buttonOptions

        $(document).ready(function () {
            $buttonOptions = $("#button-options")
            eGridDiv = document.getElementById("imageRetouchingAssignmentGrid")
            gridOptions = defaultGridOptions()
            new agGrid.Grid(eGridDiv, gridOptions)

            fetch("imageRetouchingAssignmentFetch.php")
                .then(response => response.json())
                .then(data => {
                    gridOptions.api.setRowData(data)
                    $buttonOptions.show()
                })
        })

        function onBtExport() {
            gridOptions.api.exportDataAsExcel()
        }
    </script>
<?php include('../includes/footer.php'); ?>