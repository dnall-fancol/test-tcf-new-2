let grid = [],
    loadingStack = {},
    $mgGridWrap,
    $mgLoadingWrap,
    $mgNumSlotsAssigned,
    $mgNumSlotsApproved,
    $mgNumSlotsSelected,
    $mgNumSlotsDeselected,
    $mgNumHybridRequests,
    $mgHybridRequests,
    $mgHybridRequestsTbody,
    $mgManuallyRefreshHybridRequests,
    $mgNumCFImpos,
    $mirrorSide,
    $compareDates,
    $fetchHybridAssetData,
    $fetchHybridLicensors,
    $mgAssignSubsetToggle,
    $mgAssignSubset,
    $mgAssignSubsetSelect,
    $mgAssignSubsetSides,
    $mgAssignSubsetOnlyEmptySlots,
    $mgAssignSubsetPopulate,
    $mgCFImpos,
    $mgCFImposTbody,
    $mgManuallyRefreshCFImpos,
    $operatorNote,
    $inactiveCardList,
    statusIconMap = {
        'Approved': '🟢',
        'Never proofed': '⚪',
        'Rejected': '🔴',
        'Out for proof': '🟡',
    },
    statusIconMapPDF = {
        'OK': '🟢',
        'None': '⚪',
        'Err': '🔴',
    },
    selectedSlotStats = {
        numSlotsSelected: 0,
        numSlotsDeselected: 0,
        numSlotsAssigned: 0,
        numSlotsApproved: 0,
        numSlotsUnassigned: 0,
        numSlotsNotApproved: 0,
        numHybridRequests: 0,
        numCFImpos: 0,
        numSlotsInactive: 0,
        inactiveCardList: [],
    },
    hybridRequests = [],
    CFImpos = [],
    hybridAssetDataCache = {},
    hybridLicensorCache = {}

$(document).ready(function () {
    $mgGridWrap = $('#mg_grid_wrap')
    $mgLoadingWrap = $('#mg_loading_wrap')
    $mgNumSlotsAssigned = $('#num_slots_assigned')
    $mgNumSlotsApproved = $('#num_slots_approved')
    $mgNumSlotsSelected = $('#num_slots_selected')
    $mgNumSlotsDeselected = $('#num_slots_deselected')
    $mgNumHybridRequests = $('#num_hybrid_requests')
    $mgHybridRequests = $('#mg_hybrid_requests')
    $mgHybridRequestsTbody = $('#mg_hybrid_requests_tbody')
    $mgManuallyRefreshHybridRequests = $('#manual_refresh_hybrid_requests')
    $mgNumCFImpos = $('#num_cf_impos')
    $mgAssignSubsetToggle = $('#assign_subset_toggle')
    $mgAssignSubsetSelect = $('#mg_assign_subset_select')
    $mgAssignSubsetSides = $('#mg_assign_subset_sides')
    $mgAssignSubsetOnlyEmptySlots = $('#mg_assign_subset_only_empty_slots')
    $mgAssignSubsetPopulate = $('#mg_assign_subset_populate')
    $mgAssignSubset = $('#mg_assign_subset')
    $mgCFImpos = $('#mg_cf_impos')
    $mgCFImposTbody = $('#mg_cf_impos_tbody')
    $mgManuallyRefreshCFImpos = $('#manual_refresh_cf_impos')
    $mirrorSide = $('#mirror_side')
    $fetchHybridAssetData = $('#fetch_hybrid_asset_data')
    $fetchHybridLicensors = $('#fetch_hybrid_licensors')
    $compareDates = $('#compare_dates')
    $operatorNote = $('#operator_note')
    $inactiveCardList = $('#inactive-card-list')
    loadGrid()
    setupPushImpoHandler()
    setupSendHybridHandler()

    $('#select_all_slots').click(function () {
        $('input.select-slot').prop('checked', true)
        updateSelectedSlotsStats()
    })

    $('#deselect_all_slots').click(function () {
        $('input.select-slot').prop('checked', false)
        updateSelectedSlotsStats()
    })

    $('#select_like_rows').click(selectLikeRowsHandler)
    $('#select_like_columns').click(selectLikeColumnsHandler)
    $('#save_mass').click(saveMassHandler)
    listHybridRequests()

    $mgNumHybridRequests.click(function () {
        $mgHybridRequests.toggle()
    })

    $mgManuallyRefreshHybridRequests.click(listHybridRequests)

    listCFImpos()

    $mgNumCFImpos.click(function () {
        $mgCFImpos.toggle()
    })

    $mgAssignSubsetToggle.click(function () {
        $mgAssignSubset.toggle()
    })

    $mgManuallyRefreshCFImpos.click(listCFImpos)
    $mgAssignSubsetPopulate.click(populateFormFromSubset)
    $mirrorSide.click(mirrorSide)
    $compareDates.click(compareDates)

    $fetchHybridAssetData.click(function () {
        gatherHybridAssetData(true)
    })

    $fetchHybridLicensors.click(function () {
        gatherHybridLicensors(true)
    })

    $('#upload_csv').click(function () {
        window.location.href = 'uploadCSVToForm.php?formId=' + form.id
    })

    $operatorNote.change(function () {
        let note = $(this).val().trim()

        $.post(
            '_saveOperatorNote.php',
            {
                'formId': form.id,
                'note': note,
            },
            function (res) {
                if (!res || (res.hasOwnProperty('error') && res.error)) {
                    alert('Note not saved.')
                }
            }
        )
    })
})

function saveMassHandler() {
    if (loadingStack.hasOwnProperty('massChangeRotation')) {
        return
    }

    loadingStack['massChangeRotation'] = {message: 'Updating properties...'}
    renderLoading()
    let errors = []
    let rotation = $('#mass_rotations').val()
    let unassign = ($('#mass_unassign').is(':checked')) ? 1 : 0
    let $checkedSlotsInp = $('input.select-slot:checked')
    let formCardIds = []

    let copy = {
        up: $('#copy_up').is(':checked') ? 1 : 0,
        down: $('#copy_down').is(':checked') ? 1 : 0,
        right: $('#copy_right').is(':checked') ? 1 : 0,
        left: $('#copy_left').is(':checked') ? 1 : 0,
    }

    let hasCopyChange = copy.up || copy.down || copy.right || copy.left

    if (rotation === '' && unassign === 0 && !hasCopyChange) {
        errors.push('Please select a property to update (rotation etc.).')
    }

    $checkedSlotsInp.each(function () {
        let $slot = $(this).closest('td.mg-grid-slot')
        let position = +$slot.attr('data-position')
        let slotData = getSlotDataFromPosition(position)

        if (slotData && slotData.formCard && slotData.formCard.id) {
            formCardIds.push(slotData.formCard.id)
        }
    })

    if (!formCardIds.length) {
        errors.push('No slots with cards selected.')
    }

    if (errors.length) {
        alert(errors.join('\n'))
        delete loadingStack['massChangeRotation']
        renderLoading()
        return
    }

    if (unassign === 1 && !confirm('This will unassign all cards from select slots. It CANNOT BE REVERSED.')) {
        delete loadingStack['massChangeRotation']
        renderLoading()
        return
    }

    $.post(
        '_massUpdateSlots.php',
        {
            'formId': form.id,
            'rotation': rotation,
            'unassign': unassign,
            'formCardIds': formCardIds,
            'copy': copy,
        },
        function (res) {
            if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('slots')) {
                let errorMsg = 'There was an error updating the grid.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                for (const slot of res.slots) {
                    updateSlotDataFromPosition(slot.position, slot)
                    reRenderSlot(slot)
                }

                updateSelectedSlotsStats()
            }

            delete loadingStack['massChangeRotation']
            renderLoading()

            $('input.select-slot').prop('checked', false)
            $('#mass_unassign').prop('checked', false)
            $('#mass_rotations').val('')
            $('#copy_up, #copy_down, #copy_right, #copy_left').prop('checked', false)
        },
        'json'
    )
}

function reRenderSlot(slot, $tdSlot = null) {
    let $mgGridSlot = $('<td class="mg-grid-slot"></td>')
    renderSlot(slot, $mgGridSlot)

    if ($tdSlot === null) {
        $tdSlot = $('td.mg-grid-slot[data-position="' + slot.position + '"]')
    }

    $tdSlot.replaceWith($mgGridSlot)
}

function selectLikeRowsHandler() {
    let $allSlotsInp = $('input.select-slot')
    let $checkedSlotsInp = $allSlotsInp.filter(':checked')
    let selectedIndexes = {}

    $checkedSlotsInp.each(function () {
        let $row = $(this).closest('tr.mg-grid-row')
        selectedIndexes[$row[0].rowIndex] = true
    })

    $allSlotsInp.each(function () {
        let $row = $(this).closest('tr.mg-grid-row')

        if (selectedIndexes.hasOwnProperty($row[0].rowIndex)) {
            $row.find('input.select-slot').prop('checked', true)
        }
    })

    updateSelectedSlotsStats()
}

function selectLikeColumnsHandler() {
    let $allSlotsInp = $('input.select-slot')
    let $checkedSlotsInp = $allSlotsInp.filter(':checked')
    let selectedIndexes = {}

    $checkedSlotsInp.each(function () {
        let $slot = $(this).closest('td.mg-grid-slot')
        selectedIndexes[$slot[0].cellIndex] = true
    })

    $allSlotsInp.each(function () {
        let $slot = $(this).closest('td.mg-grid-slot')

        if (selectedIndexes.hasOwnProperty($slot[0].cellIndex)) {
            $slot.find('input.select-slot').prop('checked', true)
        }
    })

    updateSelectedSlotsStats()
}

function loadGrid() {
    if (loadingStack.hasOwnProperty('loadGrid')) {
        return
    }

    loadingStack['loadGrid'] = {message: 'Loading grid...'}
    renderLoading()

    $.get(
        '_loadGrid.php',
        {
            formId: form.id,
        },
        function (res) {
            if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('grid')) {
                let errorMsg = 'There was an error loading the grid.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                form = res.grid.form
                project = res.grid.project
                grid = res.grid.grid
                renderGrid()
                gatherHybridLicensors(false, gatherHybridAssetData)
            }

            delete loadingStack['loadGrid']
            renderLoading()
        },
        'json'
    )
}

function renderGrid() {
    $mgGridWrap.empty()
    let $mgGridTbody = $(`<tbody class="mg-grid-tbody"></tbody>`)

    for (const row of grid) {
        let $mgGridRow = $('<tr class="mg-grid-row"></tr>')

        for (const slot of row) {
            let $mgGridSlot = $('<td class="mg-grid-slot"></td>')
            renderSlot(slot, $mgGridSlot)
            $mgGridRow.append($mgGridSlot)
        }

        $mgGridTbody.append($mgGridRow)
    }

    let $mgGridTable = $(`<table class="mg-grid-table"></table>`)
    $mgGridTable.append($mgGridTbody)
    let $mgGridTableWrap = $('<div class="mg-grid-table-wrap"></div>')
    $mgGridTableWrap.append($mgGridTable)
    $mgGridWrap.empty().append($mgGridTableWrap)
    updateSelectedSlotsStats()
}

function renderSlot(slot, $mgGridSlot) {
    let packzTemplatePlaceholderName = null;

    if (formPackzTemplateData
        && formPackzTemplateData.hasOwnProperty('placeholder_names')
        && formPackzTemplateData.placeholder_names.length >= slot.position) {
        packzTemplatePlaceholderName = formPackzTemplateData.placeholder_names[slot.position - 1]
    }

    $mgGridSlot.attr('data-position', slot.position)
    let $mgGridHeader = $(`<div class="mg-grid-header"></div>`)
    $mgGridHeader.append($(`<input class="select-slot" type="checkbox" title="Select Slot" onchange="selectSlotHandler(this)"/>`))
    $mgGridHeader.append(`<div class="mg-grid-position-number">${slot.position}</div>`)
    $mgGridHeader.append(`<div class="icons8-search toggle-search-wrap" onclick="toggleSearchWrap(this)"></div>`)

    if ((slot.formCard && slot.formCard.card_panel_id) || packzTemplatePlaceholderName) {
        let $mgGridRotationSelect = $(`<select class="change-rotation" onchange="changeRotationHandler(this)"></select>`)

        validRotationValues.forEach(function (v) {
            let sel = (slot.formCard && v === slot.formCard.rotation) ? 'selected' : ''
            $mgGridRotationSelect.append(`<option value="${v}" ${sel}>${v}</option>`)
        })

        $mgGridHeader.append($mgGridRotationSelect)
    }

    $mgGridSlot.append($mgGridHeader)

    $mgGridSlot.append(`<div class="clearfix"></div>`)

    let packzPlaceholderEle = (packzTemplatePlaceholderName) ? `<span class="mg-grid-slot-packz-placeholder">${packzTemplatePlaceholderName}</span>` : ''

    let $cardInfo = $(`<div class="mg-grid-card-id">
                ${packzPlaceholderEle}
                <span class="mg-grid-slot-empty-text">EMPTY</span>
            </div>`)

    if (slot.formCard && slot.formCard.card_panel_id) {
        let proofDateFormat = ''
        let hybridDateFormat = ''
        let hybridDateDisp = ''
        let activeStatusWarning = ''
        let cpsHash = `${slot.formCard.card_panel_id}_${slot.formCard.card_panel_side}`

        if (slot.formCard.date_published) {
            proofDateFormat = slot.formCard.date_published_format
        }

        if (hybridAssetDataCache.hasOwnProperty(cpsHash) && hybridAssetDataCache[cpsHash]) {
            hybridDateFormat = hybridAssetDataCache[cpsHash].modification_at_format

            let pdfIcon = statusIconMapPDF.None

            if (slot.formCard.date_published) {
                if (slot.formCard.date_published >= hybridAssetDataCache[cpsHash].modification_at) {
                    pdfIcon = statusIconMapPDF.OK
                } else {
                    pdfIcon = statusIconMapPDF.Err
                }
            }

            hybridDateDisp = `<div class="mg-grid-proof-status-icon-text" title="PDF Modification Time">${pdfIcon} PDF ${hybridDateFormat}</div>`
        }

        if (slot.formCard.hasOwnProperty('active') && !slot.formCard.active) {
            activeStatusWarning = `<div class="mg-grid-slot-active-status-warning">CARD INACTIVE</div>`
        }

        $cardInfo = $(`<div class="mg-grid-card-id">
                ${packzPlaceholderEle}
                ${slot.formCard.topps_card_id}
                ${slot.formCard.card_panel_code}
                ${slot.formCard.card_panel_side}
                ${slot.formCard.orientation}
                ${renderProofStatusWithIcon(slot.formCard.proof_status, proofDateFormat)}
                ${hybridDateDisp}
                ${slot.formCard.card_number}
                ${activeStatusWarning}
                <div>${slot.formCard.subject_name}</div>
                <div>${slot.formCard.subset_name}</div>
            </div>`)
    } else if (slot.formCard) {
        $cardInfo = $(`<div class="mg-grid-card-id">
                ${packzPlaceholderEle}
                <span class="mg-grid-slot-empty-text">NO CPS</span>
            </div>`)
    }

    $mgGridSlot.append(`<div class="mg-grid-card-wrap"></div>`).append($cardInfo)

    let $mgGSSearch = $(`<div class="mg-grid-search-wrap"></div>`)

    $mgGSSearch.append(`
    <div class="mg-grid-search-inputs">
        <input class="mg-grid-search-input" type="text" placeholder="1001 A F" onkeypress="javascript: if(event.keyCode == 13) slotSearchHandler(this);" />
    </div>
    <div class="clearfix"></div>
    `)

    $mgGSSearch.append(`<div class="mg-grid-search-results"></div>`)
    $mgGridSlot.append($mgGSSearch)

    if (slot.formCard && slot.formCard.card_panel_id && hybridLicensorCache.hasOwnProperty(slot.formCard.file_name)) {
        let licLink = (slot.formCard.licensor) ? slot.formCard.licensor : hybridLicensorCache[slot.formCard.file_name]
        let $mgGridImg = $(`<img class="mg-grid-licensor" src="${hybridLicensorCache[slot.formCard.file_name]}"/>`)
        let $mgGridLink = $(`<a href="${licLink}" target="_blank"></a>`)
        let $mgGridLicensorWrap = $(`<div class="mg-grid-licensor-wrap rotation-${slot.formCard.rotation}"></div>`)
        $mgGridLink.append($mgGridImg)
        $mgGridLicensorWrap.append($mgGridLink)
        $mgGridSlot.append($mgGridLicensorWrap)
    }

    if (!slot.formCard || !slot.formCard.card_panel_id) {
        $mgGSSearch.show()
    }
}

function selectSlotHandler(ele) {
    updateSelectedSlotsStats()
}

function renderProofStatusWithIcon(proofStatus, dateFormatted) {
    if (!proofStatus) {
        return '';
    }

    let icon = statusIconMap['Never proofed']

    if (statusIconMap.hasOwnProperty(proofStatus)) {
        icon = statusIconMap[proofStatus]
    }

    let psStr = proofStatus
    let psStrMap = {
        'Approved': 'A',
        'Never proofed': 'NP',
        'Rejected': 'R',
        'Out for proof': 'P',
    }

    if (psStrMap.hasOwnProperty(proofStatus)) {
        psStr = psStrMap[proofStatus]
    }

    return `<div class="mg-grid-proof-status-icon-text" title="Proof set status ${proofStatus}">${icon} <span title="Proof set status ${proofStatus}">${psStr}</span> ${dateFormatted}</div>`
}

function renderLoading() {
    $mgLoadingWrap.empty()

    for (const loadKey in loadingStack) {
        $mgLoadingWrap.append(`<span class="mg-loading-entry">${loadingStack[loadKey].message}</span>`)
    }
}

function toggleSearchWrap(ele) {
    let $button = $(ele)
    let $tdSlot = $button.closest('td.mg-grid-slot')
    let $searchWrap = $tdSlot.find('.mg-grid-search-wrap')
    $searchWrap.toggle()
    let $inp = $searchWrap.find('.mg-grid-search-input')

    if ($inp.is(':visible')) {
        $inp.focus()
    }
}

function slotSearchHandler(ele) {
    if (loadingStack.hasOwnProperty('slotSearch')) {
        return
    }

    let $button = $(ele)
    let $tdSlot = $button.closest('td.mg-grid-slot')
    let position = +$tdSlot.attr('data-position');
    let $searchResults = $tdSlot.find('.mg-grid-search-results')
    $searchResults.empty()
    let $input = $tdSlot.find('.mg-grid-search-input')
    let searchVal = $input.val().trim().toUpperCase()

    if (!searchVal) {
        alert('Please enter a search value.')
        return
    }

    loadingStack['slotSearch'] = {message: 'Searching...'}
    renderLoading()

    $.post(
        '_CPSSearch.php',
        {formId: form.id, searchVal: searchVal, position: position},
        function (res) {
            if (res && res.hasOwnProperty('slot') && res.slot) {
                handleResponseWithSlotReplace(res, position, $tdSlot, 'slotSearch')
                let $nextTdSlot = $('td.mg-grid-slot[data-position="' + (position + 1) + '"]')

                if ($nextTdSlot.length) {
                    $nextTdSlot.find('.mg-grid-search-input:visible').focus()
                }
            } else {
                if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('results')) {
                    let errorMsg = 'There was an error searching for CPSs.'
                    alert(errorMsg)
                    return
                }

                $searchResults.empty()

                for (const result of res.results) {
                    $searchResults.append(`<div class="mg-search-result" data-card-panel-id="${result.card_panel_id}" data-card-panel-side="${result.card_panel_side}" onclick="setCPSForSlotHandler(this)">${result.topps_card_id} ${result.panel_code} ${result.card_panel_side}</div>`)
                }

                delete loadingStack['slotSearch']
                renderLoading()
            }
        },
        'json'
    )
}

function getSlotDataFromPosition(position) {
    for (const row of grid) {
        for (const slot of row) {
            if (+slot.position === +position) {
                return slot;
            }
        }
    }

    return null;
}

function updateSlotDataFromPosition(position, slotData) {
    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (+slot.position === +position) {
                grid[rowIndex][slotIndex] = slotData;
            }
        })
    })
}

function changeRotationHandler(ele) {
    let $button = $(ele)
    let $tdSlot = $button.closest('td.mg-grid-slot')
    let slotPosition = +$tdSlot.attr('data-position')

    if (loadingStack.hasOwnProperty('changeRotation')) {
        return
    }

    loadingStack['changeRotation'] = {message: 'Updating rotation...'}
    renderLoading()

    $.post(
        '_changeRotationFormCard.php',
        {
            'formId': form.id,
            'position': slotPosition,
            'rotation': $button.val(),
        },
        function (res) {
            handleResponseWithSlotReplace(res, slotPosition, $tdSlot, 'changeRotation')
        },
        'json'
    )
}

function handleResponseWithSlotReplace(res, slotPosition, $tdSlot, loadingKey) {
    if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('slot')) {
        let errorMsg = 'There was an error assigning to the grid.'

        if (res.hasOwnProperty('message') && res.message) {
            errorMsg += ' ' + res.message
        }

        alert(errorMsg)
    } else {
        updateSlotDataFromPosition(slotPosition, res.slot)
        reRenderSlot(res.slot, $tdSlot)
        updateSelectedSlotsStats()
    }

    delete loadingStack[loadingKey]
    renderLoading()
}

function setCPSForSlotHandler(ele) {
    let $button = $(ele)
    let $tdSlot = $button.closest('td.mg-grid-slot')
    let slotPosition = +$tdSlot.attr('data-position')
    let cardPanelId = +$button.attr('data-card-panel-id')
    let cardPanelSide = $button.attr('data-card-panel-side')
    let slotData = getSlotDataFromPosition(slotPosition)

    if (slotData === null) {
        alert("Error finding slot data for position " + slotPosition + ".")
        return
    }

    if (loadingStack.hasOwnProperty('slotAssign')) {
        return
    }

    loadingStack['slotAssign'] = {message: 'Assigning CPS...'}
    renderLoading()

    $.post(
        '_assignFormCard.php',
        {
            'formId': form.id,
            'position': slotPosition,
            'cardPanelId': cardPanelId,
            'cardPanelSide': cardPanelSide,
        },
        function (res) {
            handleResponseWithSlotReplace(res, slotPosition, $tdSlot, 'slotAssign')
        },
        'json'
    )
}

function collectDefaultWarnings() {
    updateSelectedSlotsStats()
    let warnings = []

    if (selectedSlotStats.numSlotsNotApproved > 0) {
        warnings.push('Grid contains unapproved CPSs.')
    }

    if (selectedSlotStats.numSlotsUnassigned > 0) {
        warnings.push('Grid contains unassigned slots.')
    }

    if (selectedSlotStats.numSlotsInactive > 0) {
        warnings.push('Grid contains inactive cards.')
    }

    return warnings
}

function setupPushImpoHandler() {
    let $button = $('#push_imposition')

    $button.click(function () {
        let warnings = collectDefaultWarnings()

        //warnings.push('This will update the imposition system that is actively being used in production for TDS, Job Jackets etc.')

        if (warnings.length && !confirm(`${warnings.join("\n")}\nAre you sure you want to send?`)) {
            return false;
        }

        if (loadingStack.hasOwnProperty('pushImpo')) {
            return
        }

        loadingStack['pushImpo'] = {message: 'Pushing to imposition...'}
        renderLoading()

        $.post(
            '_createImpositionFromForm.php',
            {
                'formId': form.id,
            },
            function (res) {
                if (!res
                    || (res.hasOwnProperty('error') && res.error)) {
                    let errorMsg = 'There was an error pushing the imposition.'

                    if (res.hasOwnProperty('message') && res.message) {
                        errorMsg += ' ' + res.message
                    }

                    alert(errorMsg)
                } else {
                    listCFImpos()
                }

                delete loadingStack['pushImpo']
                renderLoading()
            },
            'json'
        )
    })
}

function setupSendHybridHandler() {
    let $button = $('#send_hybrid')

    $button.click(function () {
        let warnings = collectDefaultWarnings()

        if (warnings.length && !confirm(`${warnings.join("\n")}\nAre you sure you want to send?`)) {
            return false;
        }

        if (loadingStack.hasOwnProperty('sendHybrid')) {
            return
        }

        loadingStack['sendHybrid'] = {message: 'Sending to Hybrid...'}
        renderLoading()

        $.post(
            '_sendFormHybrid.php',
            {
                'formId': form.id,
            },
            function (res) {
                if (!res
                    || (res.hasOwnProperty('error') && res.error)
                    || !res.hasOwnProperty('form_hybrid_request')
                    || !res.form_hybrid_request) {
                    let errorMsg = 'There was an error creating the Hybrid request.'

                    if (res.hasOwnProperty('message') && res.message) {
                        errorMsg += ' ' + res.message
                    }

                    alert(errorMsg)
                } else {
                    listHybridRequests()
                }

                delete loadingStack['sendHybrid']
                renderLoading()
            },
            'json'
        )
    })
}

function updateSelectedSlotsStats() {
    let $allSlotChecks = $('input.select-slot')
    selectedSlotStats.numSlotsSelected = $allSlotChecks.filter(':checked').length
    selectedSlotStats.numSlotsDeselected = $allSlotChecks.filter(':not(:checked)').length
    selectedSlotStats.numSlotsAssigned = 0
    selectedSlotStats.numSlotsApproved = 0
    selectedSlotStats.numSlotsUnassigned = 0
    selectedSlotStats.numSlotsNotApproved = 0
    selectedSlotStats.numSlotsInactive = 0
    selectedSlotStats.inactiveCardList = []

    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard && slot.formCard.card_panel_id) {
                selectedSlotStats.numSlotsAssigned++

                if (slot.formCard.proof_status === 'Approved') {
                    selectedSlotStats.numSlotsApproved++
                } else {
                    selectedSlotStats.numSlotsNotApproved++
                }

                if (slot.formCard.hasOwnProperty('active') && !slot.formCard.active) {
                    selectedSlotStats.numSlotsInactive++
                    selectedSlotStats.inactiveCardList.push(slot.formCard.topps_card_id)
                }
            } else {
                selectedSlotStats.numSlotsUnassigned++
            }
        })
    })

    renderSelectedSlotsStats()
}

function renderSelectedSlotsStats() {
    $mgNumSlotsSelected.text(selectedSlotStats.numSlotsSelected)
    $mgNumSlotsDeselected.text(selectedSlotStats.numSlotsDeselected)
    $mgNumSlotsAssigned.text(selectedSlotStats.numSlotsAssigned)
    $mgNumSlotsApproved.text(selectedSlotStats.numSlotsApproved)
    $mgNumHybridRequests.text(selectedSlotStats.numHybridRequests)
    $mgNumCFImpos.text(selectedSlotStats.numCFImpos)
    $inactiveCardList.empty()

    if (selectedSlotStats.numSlotsInactive > 0) {
        let inactiveNote = `Inactive Cards: `
        inactiveNote += selectedSlotStats.inactiveCardList.join(', ')
        $inactiveCardList.append(inactiveNote)
    }
}

function listHybridRequests() {
    if (loadingStack.hasOwnProperty('loadHybridRequests')) {
        return
    }

    loadingStack['loadHybridRequests'] = {message: 'Loading Hybrid Requests...'}
    renderLoading()

    $.get(
        '_listHybridRequests.php',
        {
            formId: form.id,
        },
        function (res) {
            if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('requests')) {
                let errorMsg = 'There was an error loading Hybrid requests.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                selectedSlotStats.numHybridRequests = res.requests.length
                renderSelectedSlotsStats()
                hybridRequests = res.requests
                renderHybridRequests()
            }

            delete loadingStack['loadHybridRequests']
            renderLoading()
        },
        'json'
    )
}

function renderHybridRequests() {
    $mgHybridRequestsTbody.empty()

    for (const request of hybridRequests) {
        let $mgHybridRequestRow = $('<tr></tr>')

        $mgHybridRequestRow.append(`<td>${request.id}</td>`)
        $mgHybridRequestRow.append(`<td>${request.created_at}</td>`)
        $mgHybridRequestRow.append(`<td>${request.created_by}</td>`)
        $mgHybridRequestRow.append(`<td>${request.status}</td>`)
        $mgHybridRequestRow.append(`<td>${request.last_history_note}</td>`)

        $mgHybridRequestsTbody.append($mgHybridRequestRow)
    }
}

function listCFImpos() {
    if (loadingStack.hasOwnProperty('loadCFImpos')) {
        return
    }

    loadingStack['loadCFImpos'] = {message: 'Loading CF Impositions...'}
    renderLoading()

    $.get(
        '_listCFImpos.php',
        {
            formId: form.id,
        },
        function (res) {
            if (!res || (res.hasOwnProperty('error') && res.error) || !res.hasOwnProperty('impos')) {
                let errorMsg = 'There was an error loading CF impositions.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                selectedSlotStats.numCFImpos = res.impos.length
                renderSelectedSlotsStats()
                CFImpos = res.impos
                renderCFImpos()
            }

            delete loadingStack['loadCFImpos']
            renderLoading()
        },
        'json'
    )
}

function renderCFImpos() {
    $mgCFImposTbody.empty()

    for (const request of CFImpos) {
        let $mgHybridRequestRow = $('<tr></tr>')

        $mgHybridRequestRow.append(`<td>${request.id}</td>`)
        $mgHybridRequestRow.append(`<td>${request.name}</td>`)
        $mgHybridRequestRow.append(`<td>${request.description}</td>`)
        $mgHybridRequestRow.append(`<td>${request.revision}</td>`)
        $mgHybridRequestRow.append(`<td><a href="${cfBaseUrl}Dashboard/DashProjectDetails.php?projectId=${form.project_id}&dashboardView=&showByImposition=1" target="_blank">Dashboard</a></td>`)

        $mgCFImposTbody.append($mgHybridRequestRow)
    }
}

function populateFormFromSubset() {
    let errors = []
    let subsetId = +$mgAssignSubsetSelect.val().trim()

    if (!subsetId) {
        errors.push("No subset selected.");
    }

    if (errors.length) {
        alert(errors.join("\n"))
        return
    }

    if (loadingStack.hasOwnProperty('populateForm')) {
        return
    }

    loadingStack['populateForm'] = {message: 'Populating Form From Subset...'}
    renderLoading()

    let subsetIds = [subsetId]
    let sides = []
    let sideInp = $mgAssignSubsetSides.val().trim()

    if (sideInp === 'FB') {
        sides.push('F')
        sides.push('B')
    } else {
        sides.push(sideInp)
    }

    $.post(
        '_populateFormFromSubset.php',
        {
            'formId': form.id,
            'subsetIds': subsetIds,
            'sides': sides,
            'onlyEmptySlots': ($mgAssignSubsetOnlyEmptySlots.is(':checked')) ? 1 : 0,
        },
        function (res) {
            if (!res || (res.hasOwnProperty('error') && res.error)) {
                let errorMsg = 'There was an error mapping the subset to the grid.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            }

            loadGrid()

            delete loadingStack['populateForm']
            renderLoading()
        },
        'json'
    )
}

function mirrorSide() {
    if (loadingStack.hasOwnProperty('mirrorSide')) {
        return
    }

    loadingStack['mirrorSide'] = {message: 'Creating new form...'}
    renderLoading()

    $.post(
        '_mirrorSideForm.php',
        {
            'formId': form.id,
        },
        function (res) {
            if (!res
                || (res.hasOwnProperty('error') && res.error)) {
                let errorMsg = 'There was an error creating the new form.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                window.open(`manageGrid.php?formId=${res.newFormId}`, '_blank')
            }

            delete loadingStack['mirrorSide']
            renderLoading()
        },
        'json'
    )
}

function gatherHybridAssetData(forceRefresh = false) {
    if (loadingStack.hasOwnProperty('gatherHybridAssetData')) return

    let searchCPSs = {}
    let hasSearch = false

    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard && slot.formCard.card_panel_id) {
                let cpsHash = `${slot.formCard.card_panel_id}_${slot.formCard.card_panel_side}`

                if (forceRefresh || (!hybridAssetDataCache.hasOwnProperty(cpsHash) || !hybridAssetDataCache[cpsHash])) {
                    searchCPSs[`${slot.formCard.card_panel_id}_${slot.formCard.card_panel_side}`] = {
                        card_panel_id: slot.formCard.card_panel_id,
                        card_panel_side: slot.formCard.card_panel_side,
                    }

                    hasSearch = true
                }
            }
        })
    })

    if (!hasSearch) return

    loadingStack['gatherHybridAssetData'] = {message: 'Getting hybrid file dates...'}
    renderLoading()

    $.post(
        '_gatherHybridAssetData.php',
        {
            'cardPanelSides': searchCPSs,
        },
        function (res) {
            if (!res
                || (res.hasOwnProperty('error') && res.error)) {
                let errorMsg = 'There was an error gathering hybrid file dates.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                hybridAssetDataCache = {...hybridAssetDataCache, ...res.card_panel_sides}
                renderHybridAssetData(res.card_panel_sides)
            }

            delete loadingStack['gatherHybridAssetData']
            renderLoading()
        },
        'json'
    )
}

function renderHybridAssetData(cardPanelSidesHash) {
    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard && slot.formCard.card_panel_id) {
                let cpsHash = `${slot.formCard.card_panel_id}_${slot.formCard.card_panel_side}`

                if (cardPanelSidesHash.hasOwnProperty(cpsHash)) {
                    reRenderSlot(slot)
                }
            }
        })
    })
}

function compareDates() {
    let warnings = []

    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard && slot.formCard.card_panel_id) {
                let cpsUnq = `${slot.formCard.topps_card_id}-${slot.formCard.card_panel_code}-${slot.formCard.card_panel_side}`
                let cpsHash = `${slot.formCard.card_panel_id}_${slot.formCard.card_panel_side}`

                if (!slot.formCard.date_published) {
                    warnings.push(`${cpsUnq} has no proof date`)
                } else if (!hybridAssetDataCache.hasOwnProperty(cpsHash) || !hybridAssetDataCache[cpsHash]) {
                    warnings.push(`${cpsUnq} has no hybrid date`)
                } else if (hybridAssetDataCache[cpsHash].modification_at > slot.formCard.date_published) {
                    warnings.push(`${cpsUnq} PDF mod after proof published`)
                }
            }
        })
    })

    if (warnings.length) {
        alert(warnings.join("\n"))
    } else {
        alert("No date issues found.")
    }
}

function gatherHybridLicensors(forceRefresh = false, cb = null) {
    if (loadingStack.hasOwnProperty('gatherHybridLicensors')) return

    let names = []

    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard && slot.formCard.card_panel_id && slot.formCard.file_name && slot.formCard.proof_status !== 'Never proofed') {
                if (forceRefresh || !hybridLicensorCache.hasOwnProperty(slot.formCard.file_name)) {
                    names.push(slot.formCard.file_name)
                }
            }
        })
    })

    if (!names.length) return

    loadingStack['gatherHybridLicensors'] = {message: 'Getting hybrid licensors...'}
    renderLoading()

    $.post(
        '_gatherHybridLicensors.php',
        {
            'names': names,
        },
        function (res) {
            if (!res
                || (res.hasOwnProperty('error') && res.error)) {
                let errorMsg = 'There was an error gathering hybrid licensors.'

                if (res.hasOwnProperty('message') && res.message) {
                    errorMsg += ' ' + res.message
                }

                alert(errorMsg)
            } else {
                hybridLicensorCache = {...hybridLicensorCache, ...res.name_thumbs}
                renderHybridLicensors(res.name_thumbs)
                if (cb) cb()
            }

            delete loadingStack['gatherHybridLicensors']
            renderLoading()
        },
        'json'
    )
}

function renderHybridLicensors(nameThumbs) {
    grid.forEach(function (row, rowIndex) {
        row.forEach(function (slot, slotIndex) {
            if (slot.formCard
                && slot.formCard.card_panel_id
                && slot.formCard.file_name
                && nameThumbs.hasOwnProperty(slot.formCard.file_name)) {
                reRenderSlot(slot)
            }
        })
    })
}