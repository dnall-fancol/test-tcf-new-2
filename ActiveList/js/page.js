let $projectSel, $showViews, $hideViews,
    $saveStateWrap, $saveState, $saveStateViewName,
    $myViewsWrap, $myViewsTbody,
    $loadView, $deleteView, $shareView, $unshareView,
    $resetView

let projectCode, gridOptions,
    currentInterface, currentUserId, fetchUrl, showBoardColumn

function initPage(interfaceName,
                  currentFetchUrl,
                  userId,
                  defaultState,
                  _showBoardColumn = true) {
    currentInterface = interfaceName
    currentUserId = userId
    fetchUrl = currentFetchUrl
    showBoardColumn = _showBoardColumn
    initAGGrid()
    initProjectSelect()
    initStateManagement()

    if (defaultState) {
        setGridState(defaultState)
    }
}

function initProjectSelect() {
    $projectSel = $('#project_select')

    $projectSel.change(function () {
        let projectCodeChange = $projectSel.val()

        if (projectCodeChange && projectCodeChange !== projectCode) {
            projectCode = projectCodeChange
            loadProject(projectCode)
        }
    })

    let currentProjectCode = $projectSel.val();

    if (currentProjectCode && currentProjectCode !== projectCode) {
        projectCode = currentProjectCode
        loadProject(projectCode)
    }
}

function initStateManagement() {
    $showViews = $('#showViews')
    $hideViews = $('#hideViews')
    $saveStateWrap = $('#saveStateWrap')
    $saveState = $('#saveState')
    $saveStateViewName = $('#saveStateViewName')
    $myViewsWrap = $('#myViewsWrap')
    $myViewsTbody = $('#myViewsTbody')
    $resetView = $('#resetView')

    $showViews.click(function () {
        $showViews.hide()
        $hideViews.show()
        $saveStateWrap.show()
        $myViewsWrap.show()
    })

    $hideViews.click(function () {
        $showViews.show()
        $hideViews.hide()
        $saveStateWrap.hide()
        $myViewsWrap.hide()
    })

    $saveState.click(saveView)

    $loadView = $('.load-view')
    $deleteView = $('.delete-view')
    $shareView = $('.share-view')
    $unshareView = $('.unshare-view')

    $myViewsTbody.on("click", ".load-view", function () {
        let $loadStateButton = $(this)
        loadView($loadStateButton)
    })

    $myViewsTbody.on("click", ".delete-view", function () {
        if (confirm("Are you sure you want to delete this view?")) {
            let $loadStateButton = $(this)
            deleteView($loadStateButton)
        }
    })

    $myViewsTbody.on("click", ".share-view", function () {
        if (confirm("Are you sure you want to share this view with all users?")) {
            let $loadStateButton = $(this)
            shareView($loadStateButton)
        }
    })

    $myViewsTbody.on("click", ".unshare-view", function () {
        let $loadStateButton = $(this)
        unshareView($loadStateButton)
    })

    $resetView.click(function () {
        updateBrowserUrlView(null)
        location.reload()
    })
}

function initAGGrid() {
    const eGridDiv = document.getElementById("activeListGrid")
    gridOptions = defaultGridOptions()
    new agGrid.Grid(eGridDiv, gridOptions)
}

function loadProject(fetchProjectCode) {
    fetch(fetchUrl + "?projectCode=" + fetchProjectCode)
        .then(response => response.json())
        .then(data => {
            gridOptions.api.setRowData(data)
        })

    updateBrowserUrlProject(fetchProjectCode)
}

function defaultGridOptions() {
    let numComparer = (valueA, valueB, nodeA, nodeB, isDescending) => valueA - valueB;

    let naturalComparer = (valueA, valueB, nodeA, nodeB, isDescending) => valueA.localeCompare(valueB, undefined, {
        numeric: true,
        sensitivity: 'base'
    });

    let colAutoResizer = (params) => params.columnApi.autoSizeColumn('ag-Grid-AutoColumn');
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
            {field: "Card", comparator: numComparer,},
            {field: "Panel", enableRowGroup: true, enablePivot: true, aggFunc: 'list'},
            {field: "Side", enableRowGroup: true, enablePivot: true, aggFunc: 'list'},
            {field: "Name"},
            {field: "Team", enableRowGroup: true, enablePivot: true, aggFunc: 'uniqueOrBlank'},
            {field: "Component", enableRowGroup: true, enablePivot: true, aggFunc: 'uniqueOrBlank', hide: true,},
            {field: "Subset", enableRowGroup: true, enablePivot: true, aggFunc: 'uniqueOrBlank'},
            {
                field: "Board",
                enableRowGroup: true,
                enablePivot: true,
                comparator: naturalComparer,
                aggFunc: 'list',
                hide: !showBoardColumn
            },
            {
                field: "Board Num",
                enableRowGroup: true,
                enablePivot: true,
                comparator: naturalComparer,
                aggFunc: 'list',
                hide: true,
            },
            {
                field: "IR Status",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'imageEachLineUniqueOrBlank'
            },
            {field: "Cropster Status", enableRowGroup: true, enablePivot: true, aggFunc: 'cropsterStatus'},
            {field: "Status", enableRowGroup: true, enablePivot: true, aggFunc: 'status'},
            {
                field: "Image Status",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'imageStatus'
            },
            {field: "Images Missing", aggFunc: 'sum', comparator: numComparer,},
            {field: "Images", aggFunc: 'sum', comparator: numComparer,},
            {field: "Pickups", aggFunc: 'sum', comparator: numComparer,},
            {field: "Images Received", aggFunc: 'sum', comparator: numComparer,},
            {
                field: "Last Retouch",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMax',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "Last Image Received",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMax',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "Sched R1 Est",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMax',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "Sched F2P Est",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMax',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "Group R1 Published",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMin',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "CPS R1 Published",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMin',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {
                field: "Latest PS Published",
                valueFormatter: dateFormatter,
                aggFunc: 'dateMax',
                filter: 'agDateColumnFilter',
                filterParams: dateFilterParams,
            },
            {field: "Latest PS Name", enableRowGroup: true, enablePivot: true, aggFunc: 'uniqueOrBlank'},
            {field: "Approved", aggFunc: 'sum', comparator: numComparer, hide: true,},
            {field: "Rejected", aggFunc: 'sum', comparator: numComparer, hide: true,},
            {field: "Never Proofed", aggFunc: 'sum', comparator: numComparer, hide: true,},
            {field: "Published", aggFunc: 'sum', comparator: numComparer, hide: true,},
            {
                field: "DR Text",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'drStatus',
                comparator: naturalComparer,
            },
            {
                field: "DR Stats",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'drStatus',
                comparator: naturalComparer,
            },
            {
                field: "DR Vitals",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'drStatus',
                comparator: naturalComparer,
            },
            {field: "Pickup Var", enableRowGroup: true, enablePivot: true, aggFunc: 'pickupVarStatus'},
            {field: "Pickup Img Conflict", enableRowGroup: true, enablePivot: true, aggFunc: 'pickupImgConflict'},
            {field: "Pickup Img TPIA", aggFunc: 'uniqueOrMixed'},
            {field: "Pickup Img SL", aggFunc: 'uniqueOrMixed'},
            {
                field: "Source Subset",
                enableRowGroup: true,
                enablePivot: true,
                aggFunc: 'list',
            },
            {
                field: "Subset Count",
                enableRowGroup: true,
                enablePivot: false,
                aggFunc: 'countUnique',
                hide: true,
            },
        ],
        defaultColDef: {sortable: true, filter: true},
        onRowGroupOpened: colAutoResizer,
        onFirstDataRendered: colAutoResizer,
        onColumnRowGroupChanged: colAutoResizer,
        onExpandOrCollapseAll: colAutoResizer,
        isGroupOpenByDefault: params => {
            let numRowGroups = params.columnApi.columnModel.rowGroupColumns.length - 1
            return (params.level < numRowGroups)
        },
        autoGroupColumnDef: {
            pinned: 'left',
        },
        suppressAggFuncInHeader: true,
        groupRowsSticky: true,
        rowSelection: 'multiple',
        animateRows: true,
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
            'imageStatus': params => {
                let unqSet = new Set(params.values)

                if (unqSet.size > 0) {
                    let hasNotRequired = unqSet.has('Not Required')

                    if (hasNotRequired) {
                        unqSet.delete('Not Required')
                    }

                    if (unqSet.size === 1) {
                        return unqSet.values().next().value
                    } else if (unqSet.size === 0 && hasNotRequired) {
                        return 'Not Required'
                    } else {
                        let hasReceived = unqSet.has('Received')

                        if (unqSet.has('Some Received')
                            || (hasReceived && unqSet.has('Not Received'))) {
                            return 'Some Received'
                        }
                    }

                    return 'Mixed'
                } else {
                    return ''
                }
            },
            'cropsterStatus': params => {
                let unqSet = new Set(params.values)

                if (unqSet.size > 0) {
                    if (unqSet.size === 1) {
                        return unqSet.values().next().value
                    }

                    const allStatuses = Array.from(unqSet)
                    let hasRequired = (allStatuses.filter(stat => stat.includes('Cropping Req')).length)

                    if (hasRequired) {
                        return 'Required'
                    }

                    return 'Not Required'
                }

                return ''
            },
            'status': params => {
                if (params.values.length === 0) {
                    return ''
                }

                let statuses = new Set(params.values)

                if (statuses.size === 1) {
                    return statuses.values().next().value
                } else if (statuses.has('Pending Content')) {
                    return 'Pending Content'
                } else if (statuses.has('Pending Composition')) {
                    return 'Pending Composition'
                } else if (statuses.has('Never Proofed')) {
                    return 'Never Proofed'
                } else if (statuses.has('Pending Revised Composition')) {
                    return 'Pending Revised Composition'
                } else if (statuses.has('Pending Review')) {
                    return 'Pending Review'
                }

                return ''
            },
            'drStatus': params => {
                const totalVals = params.values.length

                if (totalVals === 0) {
                    return ''
                }

                const numReceived = params.values.filter(stat => stat.includes('Received')).length
                const numMissing = params.values.filter(stat => stat.includes('Missing')).length
                const numNotRequired = params.values.filter(stat => stat.includes('Not Required')).length
                const numTotal = numReceived + numMissing + numNotRequired

                if (!numTotal) {
                    return ''
                }

                return Math.round(((numReceived + numNotRequired) / numTotal) * 100) + '%'
            },
            'pickupVarStatus': params => {
                if (params.values.length === 0) {
                    return ''
                }

                let statuses = new Set(params.values)

                if (statuses.size === 1) {
                    const onlyStat = statuses.values().next().value

                    if (onlyStat === '') {
                        return 'No PU'
                    }

                    return onlyStat
                } else if (statuses.has('PU VAR')
                    && statuses.has('PU CARD')) {
                    return 'Some PU'
                } else if (statuses.has('PU VAR')) {
                    return 'Some PU VAR'
                } else if (statuses.has('PU CARD')) {
                    return 'Some PU CARD'
                }

                return 'Mixed'
            },
            'pickupImgConflict': params => {
                if (params.values.length === 0) {
                    return ''
                }

                let statuses = new Set(params.values)

                if (statuses.size === 1) {
                    const onlyStat = statuses.values().next().value

                    if (onlyStat === '') {
                        return 'No Conflicts'
                    }

                    return onlyStat
                }

                return 'Conflicts'
            },
            'uniqueOrBlank': params => {
                let unqSet = new Set(params.values)

                if (unqSet.size === 1) {
                    return unqSet.values().next().value
                }

                return ''
            },
            'uniqueOrMixed': params => {
                if (params.values.length === 0) {
                    return ''
                }

                let unqSet = new Set(params.values)

                if (unqSet.size === 1) {
                    return unqSet.values().next().value
                }

                return 'Mixed'
            },
            'imageEachLineUniqueOrBlank': params => {
                let firstWords = new Set()

                for (let i = 0; i < params.values.length; i++) {
                    let splitLines = params.values[i].trim().split('\n')

                    for (let iLine = 0; iLine < splitLines.length; iLine++) {
                        let split = splitLines[iLine].trim().split(':')

                        if (split.length > 0) {
                            let term = split[0].trim();

                            if (split.length > 1) {
                                term = split.slice(1).join(':').trim();
                            }

                            if (!firstWords.has(term)) {
                                firstWords.add(term)

                                if (firstWords.size > 1) {
                                    return ''
                                }
                            }
                        }
                    }
                }

                if (firstWords.size === 1) {
                    return firstWords.values().next().value
                }

                return ''
            },
            'list': params => {
                let filtered = params.values.filter(n => n);

                if (filtered.length > 0) {
                    return [...new Set(filtered)].join(',')
                }

                return ''
            },
            'countUnique': params => {
                let uniquesWithin = new Set();

                params.values.forEach((value) => {
                    const groupNode = value !== null && value !== undefined && typeof value === 'object'

                    if (groupNode) {
                        uniquesWithin = new Set([...uniquesWithin, ...value.uniquesWithin])
                    } else if (value) {
                        uniquesWithin.add(value)
                    }
                });

                return {
                    uniquesWithin: uniquesWithin,
                    toString: function () {
                        return this.uniquesWithin.size
                    },
                }
            },
        },
    }
}

function loadView($loadStateButton) {
    $loadStateButton.prop('disabled', true)
    let stateId = +$loadStateButton.data('state-id')

    $.get(
        '_getGridState.php',
        {
            'id': stateId,
        },
        function (res) {
            $loadStateButton.prop('disabled', false)

            if (!res.hasOwnProperty('error') || res.error) {
                alert("Error loading view: " + res.message)
            } else {
                setGridState(JSON.parse(res.message.state))
                updateBrowserUrlView(stateId)
            }
        },
        'json',
    )
}

function updateBrowserUrlView(viewId) {
    updateBrowserUrl([{'key': 'viewId', 'val': viewId}])
}

function updateBrowserUrlProject(projectCode) {
    updateBrowserUrl([{'key': 'projectCode', 'val': projectCode}])
}

function updateBrowserUrl(params) {
    let queryParams = new URLSearchParams(window.location.search);

    for (const param of params) {
        if (param.val === null) {
            queryParams.delete(param.key)
        } else {
            queryParams.set(param.key, param.val)
        }
    }

    history.replaceState(null, null, "?" + queryParams.toString());
}

function shareView($loadStateButton) {
    $loadStateButton.prop('disabled', true)
    let stateId = +$loadStateButton.data('state-id')

    $.post(
        '_shareGridState.php',
        {
            'id': stateId,
        },
        function (res) {
            if (!res.hasOwnProperty('error') || res.error) {
                alert("Error sharing view: " + res.message)
                $loadStateButton.prop('disabled', false)
            } else {
                $loadStateButton.replaceWith(
                    $(`<button class="unshare-view" data-state-id="${stateId}">
                        Stop Sharing View
                        </button>`))
            }
        },
        'json',
    )
}

function unshareView($loadStateButton) {
    $loadStateButton.prop('disabled', true)
    let stateId = +$loadStateButton.data('state-id')

    $.post(
        '_unshareGridState.php',
        {
            'id': stateId,
        },
        function (res) {
            if (!res.hasOwnProperty('error') || res.error) {
                alert("Error stopping view sharing: " + res.message)
                $loadStateButton.prop('disabled', false)
            } else {
                $loadStateButton.replaceWith(
                    $(`<button class="share-view" data-state-id="${stateId}">
                        Share View
                        </button>`))
            }
        },
        'json',
    )
}

function deleteView($loadStateButton) {
    $loadStateButton.prop('disabled', true)
    let stateId = +$loadStateButton.data('state-id')

    $.post(
        '_deleteGridState.php',
        {
            'id': stateId,
        },
        function (res) {
            $loadStateButton.prop('disabled', false)

            if (!res.hasOwnProperty('error') || res.error) {
                alert("Error deleting view: " + res.message)
            } else {
                $loadStateButton.closest('tr').remove()
            }
        },
        'json',
    )
}

function saveView() {
    $saveState.prop('disabled', true)
    let gridState = getGridState()
    let name = $saveStateViewName.val().trim()
    let errors = []

    if (!name) {
        errors.push("No view name provided.")
    }

    if (errors.length) {
        alert(errors.join("\n"))
        $saveState.prop('disabled', false)
        return
    }

    $.post(
        '_saveGridState.php',
        {
            newState: {
                'name': name,
                'interface': currentInterface,
                'state': JSON.stringify(gridState),
            }
        },
        function (res) {
            $saveState.prop('disabled', false)

            if (!res.hasOwnProperty('error') || res.error) {
                alert("Error saving view: " + res.message)
            } else {
                $saveStateViewName.val('');

                addViewToList(+res.message.id, res.message.name,
                    +res.message.user_id, res.message.username,
                    +res.message.shared)

                updateBrowserUrlView(res.message.id)
            }
        },
        'json',
    )
}

function addViewToList(id, name, user_id, username, shared) {
    let delButton
    let shareButton

    if (currentUserId === user_id) {
        delButton = `<button class="delete-view" data-state-id="${id}">
            Delete View
        </button>`
    } else {
        delButton = ''
    }

    if (currentUserId === user_id) {
        if (shared) {
            shareButton = `<button class="unshare-view" data-state-id="${id}">
                Stop Sharing View
            </button>`
        } else {
            shareButton = `<button class="share-view" data-state-id="${id}">
                Share View
            </button>`
        }
    } else {
        delButton = ''
    }

    let $newRow = $(`<tr>
                        <td>
                            <button class="load-view" data-state-id="${id}">
                                Load View
                            </button>
                        </td>
                        <td>${name}</td>
                        <td>${username}</td>
                        <td>${delButton}</td>
                        <td>${shareButton}</td>
                    </tr>`)

    $myViewsTbody.prepend($newRow)
}

function getGridState() {
    return {
        'isPivotMode': gridOptions.columnApi.isPivotMode(),
        'columnState': gridOptions.columnApi.getColumnState(),
        'columnGroupState': gridOptions.columnApi.getColumnGroupState(),
        'filterModel': gridOptions.api.getFilterModel(),
    }
}

function setGridState(state) {
    if (state.hasOwnProperty('isPivotMode')) {
        gridOptions.columnApi.setPivotMode(state.isPivotMode)
    }

    if (state.hasOwnProperty('columnState')) {
        gridOptions.columnApi.applyColumnState({
            state: state.columnState,
            applyOrder: true,
        })
    }

    if (state.hasOwnProperty('columnGroupState')) {
        gridOptions.columnApi.setColumnGroupState(state.columnGroupState)
    }

    if (state.hasOwnProperty('filterModel')) {
        gridOptions.api.setFilterModel(state.filterModel)
    }
}