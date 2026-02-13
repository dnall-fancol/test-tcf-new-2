let bag = new Set()

$(document).ready(function () {
    $('#addRequestToBag').click(function () {
        let bagUpdated = false

        $('.request-chk:checked').each(function () {
            let $that = $(this)
            const reqId = +$that.data('pcr-id')

            if (reqId && !bag.has(reqId)) {
                bag.add(reqId)
                bagUpdated = true
            }

            $that.prop('checked', false)
        })

        if (bagUpdated) {
            bagUpdatedEvent()
        }
    })

    $('#finalizeBag').click(function () {
        let $that = $(this)
        $that.prop('disabled', true)

        if (!bag.size) {
            alert('Please add PCRs to the bag before attempting to stitch.')
            $that.prop('disabled', false)
            return
        }

        $.post(
            '_createStitchJob.php',
            {
                requestIds: Array.from(bag),
            },
            function (res) {
                $that.prop('disabled', false)

                if (!res || !res.hasOwnProperty('success') || !res.success) {
                    alert('There was an error adding the stitch job. ' + res.errors.join(' - '))
                    return
                }

                alert('Stitch job has been added.')
                bag.clear()
                bagUpdatedEvent()
            },
            'json',
        )
    })
})

function bagUpdatedEvent() {
    let $bagCount = $('#currentBagCount')
    let $bagList = $('#bagList')
    const currentBagSize = bag.size
    let requestStr = 'requests'

    if (currentBagSize === 1) {
        requestStr = 'request'
    }

    $bagCount.empty().append(`${currentBagSize} ${requestStr} in bag`)
    $bagList.empty()

    for (const bagEntry of bag) {
        $bagList.append(`<li>PCR ID: ${bagEntry}</li>`)
    }
}
