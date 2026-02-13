let selectedProjects = new Set()

$(document).ready(function () {
    let $projectSelForm = $('#project_sel_form')
    let $coordinatorSelForm = $('#coordinator_sel_form')
    let $getGlobalList = $('#get_global_list')
    let $projectsSel = $('#projects_sel')
    let $coordinatorSel = $('#coordinator_sel')
    let $projectsList = $('#selected_projects_list')
    let $coordinatorSelButton = $('#coordinator_sel_button')

    $projectSelForm.submit(function () {
        selectedProjects.add($projectsSel.val())
        renderProjectsList()
        return false
    })

    $coordinatorSelForm.submit(function (e) {
        e.preventDefault()
        let coordinatorId = $coordinatorSel.val()
        $coordinatorSelButton.attr('disabled', 'disabled')

        $.get(
            '_coordinatorProjectsHelper.php',
            {coordinatorId: coordinatorId},
            function (res) {
                $coordinatorSelButton.attr('disabled', '')

                if (res.hasOwnProperty('error') && res.error) {
                    alert(res.message)
                    return false
                } else if (res.hasOwnProperty('projects') && res.projects) {
                    res.projects.forEach(function (projectCode) {
                        if (selectableProjectCodes.has(projectCode)
                            && !selectedProjects.has(projectCode)) {
                            selectedProjects.add(projectCode)
                        }
                    })

                    renderProjectsList()

                    return
                }

                alert("There was an error. Please try again.")
            },
            'json'
        )

        return false
    })

    $getGlobalList.click(function (e) {
        e.preventDefault()
        $getGlobalList.attr('disabled', 'disabled')

        if (selectedProjects.size === 0) {
            alert('Please select at least one project.')
            return
        }

        $.post(
            '_processorHelper.php',
            {projects: Array.from(selectedProjects)},
            function (res) {
                $getGlobalList.attr('disabled', '')

                if (res.hasOwnProperty('error') && res.error) {
                    alert(res.message)
                    return false
                } else if (res.hasOwnProperty('file_download') && res.file_download) {
                    window.location = res.file_download
                    return
                }

                alert('There was an error. Please try again.')
            },
            'json'
        );
    })

    renderProjectsList()

    function renderProjectsList() {
        $projectsList.empty()

        if (selectedProjects.size === 0) {
            $projectsList.append($('<li/>').append('No projects selected'))
        } else {
            for (let projectCode of selectedProjects) {
                let li = $('<li/>')
                li.append(projectCode)
                $projectsList.append(li)
            }
        }
    }
})