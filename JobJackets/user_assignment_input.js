function filterUsersAssignment($userAssignmentInput, departmentName, locationName, addEmptyOption, jobJacket) {
    $userAssignmentInput.empty()
    createUserAssignmentLoading($userAssignmentInput)

    $.get(
        '_assignmentInputDriver.php',
        {
            departmentName: departmentName,
            locationName: locationName,
            addEmptyOption: addEmptyOption,
            jobJacket: jobJacket
        },
        function (res) {
            $userAssignmentInput.html(res)
            hideUserAssignmentLoading()
        },
        'html'
    )
}

function createUserAssignmentLoading($userAssignmentInput) {
    let $load = $('#userAssignmentLoading')

    if (!$load.length) {
        $load = $(`<span id="userAssignmentLoading"><img class="inline-load-spinner" src="../images/spinner.gif"/></span>`)
        $userAssignmentInput.after($load)
    }
}

function hideUserAssignmentLoading() {
    let $load = $('#userAssignmentLoading')

    if ($load.length) {
        $load.remove()
    }
}