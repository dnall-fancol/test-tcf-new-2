$(document).ready(function () {
    let $divFilter = $('.division_project_select_filter')
    let $divFilterFor = $('#' + $divFilter.data('dpsf-for'))
    let beginningVals = []

    $divFilterFor.find('option').each(function () {
        let $opt = $(this)

        beginningVals.push({
            'value': $opt.attr('value'),
            'text': $opt.text(),
        })
    })

    $divFilter.change(function () {
        let divisionName = $divFilter.val()
        $divFilterFor.empty()

        beginningVals.forEach(function (projectInfo) {
            let addProject = true

            if (projectInfo.value !== '') {
                if (divisionName === 'TEL') {
                    if (!projectInfo.text.includes('(TEL')) {
                        addProject = false
                    }
                } else if (divisionName === 'NASE') {
                    if (projectInfo.text.includes('(TEL')) {
                        addProject = false
                    }
                }
            }

            if (addProject) {
                $divFilterFor.append($(`<option value="${projectInfo.value}">${projectInfo.text}</option>`))
            }
        })
    })
})