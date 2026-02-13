let $addProjectsList,
    $addGroupList,
    $addGroupButton,
    $addGroupNotes,
    $addGroupSide,
    $addGroupOnlyAddIfUnapproved,
    $loader,
    $historyTbody,
    $historyWrap,
    datatable,
    refreshTimer,
    lastRefreshTime = 0,
    colsToFilter = new Set(['JJ Dept', 'JJ Assignment', 'JJ Loc', 'Side', 'Project']),
    refreshEveryMs = 120000

$(document).ready(function () {
    $loader = $('#loader')
    $loader.hide()

    if (userCanEdit) {
        $historyTbody = $('#priority_list_history_tbody')
        $historyWrap = $('#priority_list_history')
        $historyWrap.hide()
        $addProjectsList = $('#add_projects_list')
        $addGroupList = $('#add_group_list')
        $addGroupButton = $('#add_group_button')
        $addGroupNotes = $('#add_group_notes')
        $addGroupSide = $('#add_group_side')
        $addGroupOnlyAddIfUnapproved = $('#add_only_if_unapproved')

        $addGroupList.hide()
        $addGroupButton.hide()

        $addProjectsList.change(fetchGroupList)

        $addGroupList.change(function () {
            if ($addGroupList.val()) {
                $addGroupButton.show()
            } else {
                $addGroupButton.hide()
            }
        })

        $addGroupButton.click(addGroupButton)

        inlineNoteHandler()
    }

    initDataTable()

    $('#clear_all_priorities').click(function () {
        if (!confirm('Are you sure you want to delete ALL existing priorities?')) {
            return
        }

        $loader.show()

        $.post(
            '_clearAllPriorities.php',
            {},
            function (data) {
                if (data.hasOwnProperty('error') && data.error) {
                    if (data.hasOwnProperty('message') && data.message) {
                        alert(data.message)
                    } else {
                        alert('An error occurred')
                    }
                }

                $loader.hide()
                refreshTable()
            }
        )
    })
})

function refreshTable() {
    lastRefreshTime = Date.now()
    const scrollPosition = window.scrollY || document.documentElement.scrollTop

    datatable.ajax.reload(function () {
        window.scrollTo(0, scrollPosition)
        lastRefreshTime = Date.now()
    }, false)
}

function setupRefreshTimer() {
    if (refreshTimer) {
        clearInterval(refreshTimer);
    }

    refreshTimer = setInterval(function () {
        const timeSinceLastRefresh = Date.now() - lastRefreshTime;

        if (timeSinceLastRefresh >= refreshEveryMs) {
            refreshTable();
        }
    }, refreshEveryMs);
}

function setupFilters(api) {
    api
        .columns()
        .every(function () {
            let column = this;

            if (!colsToFilter.has(column.title())) {
                return;
            }

            // Create a unique key for localStorage based on column title
            const storageKey = 'datatable_filter_' + column.title().replace(/\s+/g, '_');

            let select = $(`#${storageKey}`);
            let oldSelectVal = null;

            if (!select.length) {
                // Create the filter select inputs at bottom of table
                select = $(`<select id="${storageKey}"/>`);
                select.append($(`<option value=""></option>`));
                column.footer().replaceChildren(select[0]);

                // Add change event listener to save selection to localStorage
                select.on('change', function () {
                    onTableFilterSelectListener(column, select, storageKey)
                });
            } else {
                oldSelectVal = select.val();
            }

            let values = new Set()

            // Populate the select with unique values from the column
            column
                .data()
                .unique()
                .sort()
                .each(function (d, j) {
                    if (d) {
                        values.add(d)
                    }
                });

            select.empty();
            select.append($(`<option value=""></option>`));
            let addedVals = new Set()

            values.forEach(d => {
                if (column.title() === 'JJ Assignment'
                    && d.includes('<br/>')) {
                    d = d.split('<br/>')[0]
                }

                if (!addedVals.has(d)) {
                    select.append($(`<option value="${d}">${d}</option>`));
                    addedVals.add(d)
                }
            })

            // Check if there's a saved value in localStorage
            const savedValue = localStorage.getItem(storageKey);
            let refreshTriggered = false;

            // If there's a saved value and it exists in the options, select it
            if (savedValue) {
                // Check if the option exists in the select
                const optionExists = select.find(`option[value="${savedValue}"]`).length

                if (optionExists) {
                    select.val(savedValue);

                    // Apply the filter
                    column
                        .search(function (colVal) {
                            if (savedValue
                                && colVal !== savedValue
                                && !colVal.startsWith(savedValue)) {
                                return false
                            }

                            return true
                        })
                        .draw();
                } else {
                    localStorage.removeItem(storageKey)
                    select.val('')
                    onTableFilterSelectListener(column, select, storageKey)
                    refreshTriggered = true;
                }
            }

            if (!refreshTriggered && oldSelectVal && !values.has(oldSelectVal)) {
                onTableFilterSelectListener(column, select, storageKey)
            }
        });
}

function onTableFilterSelectListener(column, select, storageKey) {
    localStorage.setItem(storageKey, select.val());
    let savedValue = select.val()

    column
        .search(function (colVal) {
            if (savedValue
                && colVal !== savedValue
                && !colVal.startsWith(savedValue)) {
                return false
            }

            return true
        })
        .draw();
}

function initDataTable() {
    let dtOpts = {
        ajax: '_fetchIndexTable.php',
        processing: true,
        paging: false,
        ordering: false,
        columns: [
            {data: 'table_row_num', orderable: false},
            {data: 'project_code', orderable: false},
            {data: 'group_name', orderable: false},
            {data: 'group_side', orderable: false},
            {data: 'CQ', orderable: false},
            {data: 'job_jacket_link', orderable: false},
            {
                data: 'job_jacket_department',
                orderable: false,
                createdCell: function (td, cellData, rowData, row, col) {
                    if (cellData.includes('Unassigned')) {
                        let $td = $(td)
                        let $tr = $td.closest('tr')
                        $td.addClass('jj-unassigned');

                        if (!$tr.hasClass('red-row')) {
                            $tr.addClass('red-row');
                        }
                    }
                },
            },
            {
                data: 'job_jacket_assignment',
                orderable: false,
                createdCell: function (td, cellData, rowData, row, col) {
                    if (cellData.includes('Unassigned')
                        || cellData.includes('CSR action required')) {
                        let $td = $(td);
                        let $tr = $td.closest('tr')
                        $td.addClass('jj-unassigned');

                        if (!$tr.hasClass('red-row')) {
                            $tr.addClass('red-row');
                        }
                    }
                },
            },
            {data: 'job_jacket_location', orderable: false},
            {data: 'job_jacket_hold', orderable: false},
            {data: 'notes', orderable: false},
            {data: 'updated_at', orderable: false},
        ],
        initComplete: function () {
            lastRefreshTime = Date.now()
            setupRefreshTimer()
        },
        footerCallback: function () {
            setTimeout(function () {
                let $headerFooterWrap = getOrCreateHeaderFooterTextWrap()
                let footerInfoText = $('#priority_table_info').text()
                $headerFooterWrap.html(footerInfoText)
            }, 500);
        }
    }

    if (userCanEdit) {
        dtOpts.rowReorder = {
            dataSrc: 'priority_order',
        }

        dtOpts.columns.unshift({
            orderable: false,
            className: 'reorder',
            render: () => '≡',
            targets: 0
        })

        dtOpts.columns.push({data: 'actions', orderable: false})
    }

    datatable = new DataTable('#priority_table', dtOpts)

    if (userCanEdit) {
        datatable.on('row-reorder', function (e, diff, edit) {
            $loader.show()
            let updates = [];

            for (let i = 0, ien = diff.length; i < ien; i++) {
                let rowData = datatable.row(diff[i].node).data();
                updates.push({id: +rowData.id, priority_order: +diff[i].newData})
            }

            $.post(
                '_saveGroupReorder.php',
                {
                    updates: updates,
                },
                function (data) {
                    $loader.hide()

                    if (data.hasOwnProperty('error') && data.error) {
                        if (data.hasOwnProperty('message') && data.message) {
                            alert(data.message)
                        } else {
                            alert('An error occurred')
                        }
                    }

                    refreshTable()
                },
                'json'
            )
        });
    }

    $(document).on('xhr.dt', function (e, settings, json, xhr) {
        setTimeout(function () {
            setupFilters(new $.fn.dataTable.Api(settings))
        }, 500)
    })
}

function fetchGroupList() {
    $addGroupList.empty()
    $addGroupList.hide()
    $addGroupButton.hide()

    let projectId = +$addProjectsList.val()

    if (!projectId) {
        alert('Please select a project.')
        return
    }

    $loader.show()

    $.getJSON(
        '_fetchGroupList.php',
        {
            project: projectId,
        },
        function (data) {
            $addGroupList.empty()
            $addGroupList.append($(`<option></option>`))
            addToBoardList(data.groups.boards)
            addToSubsetList(data.groups.components)
            $addGroupList.show()
            $loader.hide()
        }
    )
}

function addToSubsetList(components) {
    const compEntries = Object.entries(components)
    if (!compEntries.length) return

    for (const [componentName, subsets] of compEntries) {
        let $componentList = $(`<optgroup label="${componentName}"></optgroup>`)

        $componentList.append(
            $(`<option value="component_${+$addProjectsList.val()}_${componentName}">ADD ALL SUBSETS</option>`)
        )

        subsets.forEach(group => {
            $componentList.append(
                $(`<option value="${group.group_type}_${group.project_id}_${group.group_id}">${group.group_name}</option>`)
            )
        })

        $addGroupList.append($componentList)
    }
}

function addToBoardList(boards) {
    if (!boards.length) return

    let $boardsList = $(`<optgroup label="Boards"></optgroup>`)

    $boardsList.append(
        $(`<option value="board_${+$addProjectsList.val()}_all">ADD ALL BOARDS</option>`)
    )

    boards.forEach(group => {
        $boardsList.append(
            $(`<option value="${group.group_type}_${group.project_id}_${group.group_id}">${group.group_name}</option>`)
        )
    })

    $addGroupList.append($boardsList)
}

function addGroupButton() {
    $addGroupButton.hide()
    $loader.show()

    let groupInfo = $addGroupList.val()
    let splitGroupInfo = groupInfo.split('_')
    let projectId = splitGroupInfo[1]
    let groupType = splitGroupInfo[0]
    let groupId = splitGroupInfo[2]

    let req = {
        projectId: projectId,
        groupType: groupType,
        groupId: groupId,
        onlyAddIfUnapproved: $addGroupOnlyAddIfUnapproved.is(':checked'),
        groupSide: $addGroupSide.val(),
        notes: $addGroupNotes.val().trim(),
    }

    $.post(
        '_addGroup.php',
        req,
        function (data) {
            $addGroupList.val($addGroupList.find("option:first").val());
            $addGroupNotes.val('')
            $loader.hide()

            if (data.hasOwnProperty('error') && data.error) {
                if (data.hasOwnProperty('message') && data.message) {
                    alert(data.message)
                } else {
                    alert('An error occurred')
                }
            }

            refreshTable()
        },
        'json'
    )
}

function updatePriorityInput(id, newPriorityNum, oldPriorityNum) {
    $loader.show()
    newPriorityNum = +newPriorityNum.trim()

    if (!newPriorityNum) {
        alert('Please enter a valid priority number.')
        $loader.hide()
        return
    }

    $.post(
        '_updatePriorityByInput.php',
        {
            id: id,
            newPriorityNum: newPriorityNum,
            oldPriorityNum: oldPriorityNum,
        },
        function (data) {
            $loader.hide()

            if (data.hasOwnProperty('error') && data.error) {
                if (data.hasOwnProperty('message') && data.message) {
                    alert(data.message)
                } else {
                    alert('An error occurred')
                }
            }

            refreshTable()
        },
        'json'
    )
}

function deactivateGroup(id) {
    $loader.show()

    $.post(
        '_deactivateGroup.php',
        {
            id: id,
        },
        function (data) {
            $loader.hide()

            if (data.hasOwnProperty('error') && data.error) {
                if (data.hasOwnProperty('message') && data.message) {
                    alert(data.message)
                } else {
                    alert('An error occurred')
                }
            }

            refreshTable()
        },
        'json'
    )
}

function showHistory(id) {
    $loader.show()
    $historyWrap.hide()
    $historyTbody.empty()

    $.getJSON(
        '_fetchHistory.php',
        {
            priorityId: id,
        },
        function (data) {
            $historyTbody.empty()

            data.data.forEach(history => {
                let $tr = $(`<tr>
                    <td>${history.project_code}</td>                
                    <td>${history.group_name}</td>                
                    <td>${history.group_side}</td>                
                    <td>${history.history.by}</td>                
                    <td>${history.history.updated_at}</td>                
                    <td>${history.history.priority_order}</td>                
                    <td>${history.history.active}</td>                
                    <td>${history.history.active_reason}</td>                
                    <td>${history.history.notes}</td>                
                </tr>`)

                $historyTbody.append($tr)
            })

            $loader.hide()
            $historyWrap.show()
        }
    )
}

function inlineNoteHandler() {
    $('#priority_list_wrapper').on('change', '.inline-note-input', function (event) {
        $loader.show()
        let $inputNote = $(this)
        let id = $inputNote.data('id')

        $.post(
            '_editNote.php',
            {
                id: id,
                note: $inputNote.val().trim(),
            },
            function (data) {
                $loader.hide()

                if (data.hasOwnProperty('error') && data.error) {
                    if (data.hasOwnProperty('message') && data.message) {
                        alert(data.message)
                    } else {
                        alert('An error occurred')
                    }
                }
            },
            'json'
        )
    });
}

function getOrCreateHeaderFooterTextWrap() {
    let $headerFooterTextWrap = $('#headerFooterTextWrap')

    if (!$headerFooterTextWrap.length) {
        $headerFooterTextWrap = $(`<div id="headerFooterTextWrap"/>`)

        let $lengthWrap = $('#priority_table_wrapper .dt-layout-row:first')

        if ($lengthWrap.length) {
            $lengthWrap.prepend($headerFooterTextWrap)
        }
    }

    return $headerFooterTextWrap
}