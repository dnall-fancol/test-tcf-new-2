$(document).ready(function () {
    let $project = $('#project')
    let $subset = $('#subset')
    let $side = $('#side')
    let $findCards = $('#find_cards')
    let $mainTableBody = $("#main_table_body")
    let $cardWrap = $("#card_wrap")
    let $addToQueue = $("#add_to_queue")
    let $forceGenerate = $("#force_generate")

    $project.change(function () {
        let projectId = $(this).val()
        $subset.hide()
        $subset.empty()

        if (projectId) {
            $.get('newGetSubsets.php', {projectId: projectId}, function (subsets) {
                $subset.empty()
                $subset.append($('<option value="">Select Subset</option>'))

                subsets.forEach(function (v) {
                    $subset.append($(`<option value="${v.id}">${v.name}</option>`))
                })

                $subset.show();
            }, 'json')
        }
    })

    $findCards.click(function (e) {
        e.preventDefault()
        $findCards.prop('disabled', true)
        $mainTableBody.empty()
        $cardWrap.hide()

        let subsetId = $subset.val()
        let side = $side.val()

        if (subsetId && side) {
            $.get(
                'newGetCards.php',
                {
                    subsetId: subsetId,
                    side: side,
                },
                function (cards) {
                    $mainTableBody.empty()

                    cards.forEach(function (card) {
                        $mainTableBody.append($(`<tr data-card-panel-id="${card.card_panel_id}" data-side="${card.side}">
                            <td>${card.project_code}</td>
                            <td>${card.topps_card_id}</td>
                            <td>${card.card_panel_code}</td>
                            <td>${card.side}</td>
                        </tr>`))
                    })

                    $cardWrap.show()
                    $findCards.prop('disabled', false)
                },
                'json'
            )
        } else {
            alert('Please select a subset.')
            $findCards.prop('disabled', false)
        }
    })

    $addToQueue.click(function (e) {
        e.preventDefault()
        $addToQueue.prop('disabled', true)

        let cards = []

        $mainTableBody.find('tr').each(function () {
            let $tr = $(this)
            let capId = $tr.data('card-panel-id')
            let side = $tr.data('side')

            cards.push({
                'cardPanelId': capId,
                'side': side,
            })
        })

        if (!cards.length) {
            alert('No cards to add.')
            $addToQueue.prop('disabled', false)
            return
        }

        let req = {
            'forceGenerate': ($forceGenerate.is(':checked')) ? 1 : 0,
            'cards': cards,
        }

        $.post(
            'newAddToQueue.php',
            req,
            function () {
                alert('Cards have been added to the queue.')
                $addToQueue.prop('disabled', false)
            }
        )
    })
})