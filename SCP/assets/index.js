let projectCode, gridOptions,
    currentInterface, currentUserId, fetchUrl

function initPage(interfaceName,
                  currentFetchUrl,
                  userId) {
    currentInterface = interfaceName
    currentUserId = userId
    fetchUrl = currentFetchUrl
    initAGGrid()
}

function initAGGrid() {
    const eGridDiv = document.getElementById("SCPGrid")
    gridOptions = defaultGridOptions()
    new agGrid.Grid(eGridDiv, gridOptions)

    gridOptions.columnApi.applyColumnState({
        state: [{colId: "F2P", sort: "asc"}],
        defaultState: {sort: null},
    });

    loadData()
}

function loadData() {
    fetch(fetchUrl)
        .then(response => response.json())
        .then(data => {
            gridOptions.api.setRowData(data)
            gridOptions.columnApi.autoSizeAllColumns()
        })
}

function defaultGridOptions() {
    let naturalComparer = (valueA, valueB) => {
        return valueA.toLowerCase().localeCompare(valueB.toLowerCase(), undefined, {
            numeric: true,
            sensitivity: 'base'
        });
    };

    let numComparer = (valueA, valueB, nodeA, nodeB, isDescending) => valueA - valueB;
    let colAutoResizer = (params) => params.columnApi.autoSizeAllColumns();
    /*let dateFormatter = (params) => params.value ? (new Date(params.value)).toLocaleDateString() : '';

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
    }*/

    return {
        columnDefs: [
            {field: "ID", hide: true, filter: false,},
            {field: "Product", enableRowGroup: true, rowGroup: true, hide: true, comparator: naturalComparer,},
            {field: "Type", aggFunc: 'listCount',},
            {field: "Name", filter: false, comparator: naturalComparer,},
            {field: "CSR", aggFunc: 'list',},
            {field: "ABM", aggFunc: 'list',},
            {field: "EDT", aggFunc: 'list',},
            {field: "Current Round Notes", filter: false, editable: true,},
            {field: "FR", aggFunc: 'list',},
            {field: "BK", aggFunc: 'list',},
            {
                field: "R1 Date",
                filter: false,
                //valueFormatter: dateFormatter,
                aggFunc: 'dateRange',
                //filterParams: dateFilterParams
            },
            {
                field: "File Date",
                filter: false,
                //valueFormatter: dateFormatter,
                aggFunc: 'dateRange',
                //filterParams: dateFilterParams
            },
            {
                field: "FR ETA",
                filter: false,
                //valueFormatter: dateFormatter,
                aggFunc: 'dateRange',
                //filterParams: dateFilterParams
            },
            {
                field: "BK ETA",
                filter: false,
                //valueFormatter: dateFormatter,
                aggFunc: 'dateRange',
                //filterParams: dateFilterParams
            },
            {field: "Next Round Notes", filter: false, editable: true,},
            {field: "General Notes", filter: false, editable: true,},
            {field: "VDS FR Notes", filter: false,},
            {field: "VDS BK Notes", filter: false,},
            {field: "CSR FR Notes", filter: false,},
            {field: "CSR BK Notes", filter: false,},
        ],
        defaultColDef: {sortable: true, filter: true},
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
        onRowGroupOpened: colAutoResizer,
        onFirstDataRendered: colAutoResizer,
        onColumnRowGroupChanged: colAutoResizer,
        onExpandOrCollapseAll: colAutoResizer,
        onCellDoubleClicked: function (event) {
            //console.log(event)
            if (event.column.colId === 'VDS FR Notes'
                || event.column.colId === 'VDS BK Notes'
                || event.column.colId === 'CSR FR Notes'
                || event.column.colId === 'CSR BK Notes') {
                alert(event.value)
            }
        },
        onGridReady: function (event) {
            colAutoResizer(event)

            let defaultSortModel = [
                {colId: "Product", sort: "asc", sortIndex: 0},
                {colId: "Name", sort: "asc", sortIndex: 1},
            ];

            gridOptions.columnApi.applyColumnState({
                state: defaultSortModel,
                //applyOrder: true,
            })
        },
        onCellValueChanged: function (event) {
            let rowIDSplit = event.data.ID.split('_');
            let groupType = 'subset_id';

            if (rowIDSplit[0] === 'Board') {
                groupType = 'board';
            }

            let req = {
                'project_code': event.data.Product,
                'note_col': event.column.colId,
                'note': event.newValue,
                'group_type': groupType,
                'group_id': rowIDSplit[2],
            };

            $.ajax({
                type: "POST",
                url: "_save_note.php",
                data: req,
                dataType: "json"
            });
        },
        autoSizeStrategy: {
            type: "fitCellContents",
        },
        groupRowsSticky: true,
        suppressAggFuncInHeader: true,
        animateRows: true,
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
            'dateRange': params => {
                let min = '';
                let max = '';

                params.values.forEach(element => {
                    if (element && (!min || element < min)) {
                        min = element
                    }

                    if (element && (!max || element > max)) {
                        max = element
                    }
                })

                return (min || max) ? `${min} to ${max}` : '';
            },
            'list': params => {
                let filtered = params.values.filter(n => n);

                if (filtered.length > 0) {
                    return [...new Set(filtered)].join(',')
                }

                return ''
            },
            'listCount': params => {
                let counts = {}

                params.values.forEach(element => {
                    if (!counts.hasOwnProperty(element)) {
                        counts[element] = 0;
                    }

                    counts[element]++
                })

                let retComb = []

                Object.entries(counts).forEach(([key, value]) => retComb.push(`${value} ${key}s`))

                return retComb.join(',')
            },
        },
    }
}