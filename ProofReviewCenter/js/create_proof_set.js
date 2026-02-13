$(document).ready(function () {
    $('#create_proof_set').click(createProofSetHandler)
    $('#override_version_folders').click(overrideVersionsHandler)
})

function showButtonAsLoding($button) {
    $button.attr('disabled', 'disabled');
    $button.text('Processing...');
}

function showButtonAsReady($button, text = 'Create') {
    $button.attr('disabled', '');
    $button.text(text);
}

function overrideVersionsHandler() {
    if (!confirm("Are you sure you want to create empty version folders for the selected CPSs?")) {
        return
    }

    let $button = $(this)
    showButtonAsLoding($button)
    let $checkedCPSs = $('div.card_panel_side_wrapper input.cps_chk:checked')
    let cardPanelSides = []
    let errors = []

    $checkedCPSs.each(function () {
        let $cpsChk = $(this)
        let $cpsWrap = $cpsChk.closest('div.card_panel_side_wrapper')
        let proofStatus = $cpsWrap.find('.cps_proof_status').text().toUpperCase()

        if (proofStatus === 'REJECTED') {
            cardPanelSides.push(separateCPSId($cpsWrap.attr('id')))
        }
    })

    if (!cardPanelSides.length) {
        errors.push('Select the Rejected CPSs you would like to include.')
    }

    if (errors.length > 0) {
        alert(errors.join("\n"))
        showButtonAsReady($button, 'Override')
        return
    }

    sendOverrideVersionsRequest($button, cardPanelSides)
}

function createProofSetHandler() {
    let $button = $(this)
    showButtonAsLoding($button)
    let $checkedCPSs = $('div.card_panel_side_wrapper input.cps_chk:checked')
    let cardPanelSides = []
    let errors = []

    $checkedCPSs.each(function () {
        let $cpsChk = $(this)
        let $cpsWrap = $cpsChk.closest('div.card_panel_side_wrapper')
        let proofStatus = $cpsWrap.find('.cps_proof_status').text().toUpperCase()

        if (proofStatus === 'NEVER PROOFED' || proofStatus === 'REJECTED') {
            cardPanelSides.push(separateCPSId($cpsWrap.attr('id')))
        }
    })

    if (anno_center
        && anno_center.hasOwnProperty('clean_support')
        && anno_center.clean_support
        && anno_center.hasOwnProperty('group_type')
        && (anno_center.group_type === 'subset' || anno_center.group_type === 'board' || anno_center.group_type === 'team')
        && anno_center.hasOwnProperty('current_proof_round')
        && +anno_center.current_proof_round === 1
        && anno_center.hasOwnProperty('current_proof')
        && anno_center.current_proof
        && +anno_center.current_proof.version === 1) {
        selectCleanCPS().forEach(function (selCleanCPS) {
            cardPanelSides.push(selCleanCPS)
        })
    }

    if (!cardPanelSides.length) {
        errors.push('Select the Never Proofed or Rejected CPSs you would like to include.')
    }

    if (errors.length > 0) {
        alert(errors.join("\n"))
        showButtonAsReady($button)
        return
    }

    sendCreateProofRequest($button, cardPanelSides)
}

function selectCleanCPS() {
    let cleanCardPanelSides = []

    $.each(anno_center.card_panel_sides, function (cpsId, cps) {
        if (cps
            && cps.hasOwnProperty('composed')
            && cps.composed
            && cps.hasOwnProperty('card_active')
            && cps.card_active
            && cps.hasOwnProperty('should_be_displayed')
            && cps.should_be_displayed
            && cps.status === 'A'
            && cps.hasOwnProperty('latest_proof_set_page')
            && cps.latest_proof_set_page
            && cps.latest_proof_set_page.status === 'A'
            /*&& +cps.latest_proof_set_page.version === 1*/) {
            let sepCPSId = separateCPSId(cpsId)
            sepCPSId['clean_republish'] = 1
            cleanCardPanelSides.push(sepCPSId)
        }
    });

    return cleanCardPanelSides
}

function sendOverrideVersionsRequest($button, cardPanelSides) {
    $.post(
        '_createCPSVersionFolders.php',
        {
            cardPanelSides: cardPanelSides,
        },
        function (res) {
            if (!res) {
                alert('An unknown error occurred.')
            } else if (res.hasOwnProperty('error') && res.error) {
                alert(`Error\n${res.messages.join("\n")}`)
            } else if (res.hasOwnProperty('error') && !res.error && res.hasOwnProperty('data') && res.data) {
                alert(`Hybrid ERQ job created ${res.data.erq_id}. You will receive an email when complete.`)
            } else {
                alert('An unknown issue occurred.')
            }

            showButtonAsReady($button, 'Override')
        },
        'json',
    )
}

function sendCreateProofRequest($button, cardPanelSides, ignoreIgnorableErrors = 0) {
    $.post(
        '_createProofSet.php',
        {
            cardPanelSides: cardPanelSides,
            ignoreIgnorableErrors: ignoreIgnorableErrors
        },
        function (res) {
            if (!res) {
                alert('An unknown error occurred.')
            } else if (res.hasOwnProperty('error') && res.error) {
                alert(`Error\n${res.messages.join("\n")}`)
            } else if (res.hasOwnProperty('ignorable_error') && res.ignorable_error) {
                if (confirm(`The following errors occurred. Do you want to ignore these CPSs and proceed with the rest?\n${res.messages.join("\n")}`)) {
                    sendCreateProofRequest($button, cardPanelSides, 1)
                    return
                }
            } else if (res.hasOwnProperty('error') && !res.error && res.hasOwnProperty('data') && res.data) {
                alert(`Stitch job created ${res.data.erq_id}`)
            } else {
                alert('An unknown issue occurred.')
            }

            showButtonAsReady($button)
        },
        'json',
    )
}

function separateCPSId(cpsStr) {
    let split = cpsStr.split('-')

    return {
        card_panel_id: +split[0],
        card_panel_side: split[1],
    }
}