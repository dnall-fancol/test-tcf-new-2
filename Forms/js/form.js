$(document).ready(function () {
    $('#subsetSearch').keyup(function () {
        search()
    })
});

function search() {
    let $searchTerm = $('#subsetSearch').val().trim().toLowerCase()
    let $allSubsetWraps = $('.form-subset-entry')
    $allSubsetWraps.show()

    $allSubsetWraps.each(function () {
        let $subsetWrap = $(this)
        let $subsetName = $subsetWrap.data('form-subset-name')

        if ($subsetName.toLowerCase().indexOf($searchTerm) === -1) {
            $subsetWrap.hide()
        }
    })
}