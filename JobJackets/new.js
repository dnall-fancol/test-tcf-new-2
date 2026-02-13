var proofGroups = null;
var $jobJacketProofgroupsSel = null;
var $jobJacketTypeSel = null;
var $jobJacketJobNumber = null;
var $jobJacketJobPart = null;
var $projectSel = null;
var jobNumber = null;
var jobPart = null;
var defaultAssignee = null;
var defaultDepartment = null;
var $defaultAssigneeWrap = null;
var $departmentWrap = null;
var $submitNewJobJacket = null;
var $cardPanelSideSel = null;
var $creatingLoading = null;

$(document).ready(function () {
    $projectSel = $('#job_jacket_project_id');
    $jobJacketProofgroupsSel = $('#job_jacket_proofgroup');
    $jobJacketTypeSel = $('#job_jacket_job_jacket_type_id');
    $jobJacketJobNumber = $('#job_jacket_job_number');
    $jobJacketJobPart = $('#job_jacket_job_part');
    $defaultAssigneeWrap = $('#assignee_wrap');
    $departmentWrap = $('#department_wrap');
    $submitNewJobJacket = $('#submit_new_job_jacket');
    $cardPanelSideSel = $('#job_jacket_card_panel_side');
    $creatingLoading = $('#creating_loading');

    $projectSel.change(function () {
        var $sel = $(this);
        var projectId = +$sel.val();
        proofGroups = null;
        jobNumber = null;
        jobPart = null;
        defaultAssignee = null;
        resetProofgroupSelect();

        if (projectId) {
            fetchGroups(projectId, function (resProofGroups) {
                proofGroups = resProofGroups.proofgroups;
                jobNumber = resProofGroups.jobNumber;
                jobPart = null;
                defaultAssignee = resProofGroups.defaultAssignee;
                defaultDepartment = resProofGroups.defaultDepartment;
                updateProofgroupSelect();
            });
        }
    });

    $jobJacketProofgroupsSel.change(function () {
        jobPart = null;
        resetProofgroupDependencies();

        var jobPartNm = $jobJacketProofgroupsSel.find('option:selected').data('job-part');

        if (jobPartNm) {
            jobPart = jobPartNm;

            $jobJacketJobPart.prop('readonly', true);
            $jobJacketJobPart.val(jobPart);
        }
    });

    $jobJacketTypeSel.change(function () {
        updateProofgroupSelect();
    });

    $submitNewJobJacket.click(function (e) {
        e.preventDefault();
        $submitNewJobJacket.prop('disabled', true);
        $creatingLoading.show();
        submitNewJobJacket();
        $submitNewJobJacket.prop('disabled', false);
        $creatingLoading.hide();
        return false;
    });
});

function resetProofgroupSelect() {
    $jobJacketProofgroupsSel.empty();
    $jobJacketJobNumber.prop('readonly', false);
    $jobJacketJobNumber.val('');
    $defaultAssigneeWrap.text('');
    $departmentWrap.text('');

    resetProofgroupDependencies();
}

function resetProofgroupDependencies() {
    $jobJacketJobPart.prop('readonly', false);
    $jobJacketJobPart.val('');
}

function updateProofgroupSelect() {
    resetProofgroupSelect();

    if (proofGroups) {
        var typeName = $jobJacketTypeSel.find('option:selected').text();
        var items = [];

        if (typeName === 'Subset') {
            items = proofGroups.subsets;
        } else if (typeName === 'Board') {
            items = proofGroups.boards;
        } else if (typeName === 'Imposition') {
            items = proofGroups.impositions;
        }

        items.unshift({id: '', name: ''});

        $.each(items, function (index, item) {
            var jobPartNm = '';

            if (item.job_part_info && item.job_part_info.job_part) {
                jobPartNm = item.job_part_info.job_part;
            }

            var $opt = $('<option data-job-part="' + jobPartNm + '" value="' + item.id + '">' + item.name + '</option>');

            $jobJacketProofgroupsSel.append($opt);
        });
    }

    if (jobNumber) {
        $jobJacketJobNumber.val(jobNumber);
        $jobJacketJobNumber.prop('readonly', true);
    }

    if (defaultAssignee) {
        $defaultAssigneeWrap.text(defaultAssignee.name)
    }

    if (defaultDepartment) {
        $departmentWrap.text(defaultDepartment.name)
    }
}

function fetchGroups(projectId, callback) {
    $.get(
        "newRequestHelper.php",
        {
            fetchProofgroups: projectId,
        },
        function (resProofGroups) {
            callback(resProofGroups);
        },
        'json'
    );
}

function submitNewJobJacket() {
    var opts = {
        projectId: +$projectSel.val(),
        jobJacketTypeId: +$jobJacketTypeSel.val(),
        cardPanelSide: $cardPanelSideSel.val(),
        note: $('#job_jacket_note').val().trim(),
        note_vds_qc: $('#job_jacket_note_vds_qc').val().trim(),
        jobNumber: $jobJacketJobNumber.val().trim(),
        jobPart: $jobJacketJobPart.val().trim(),
        proofgroup: +$jobJacketProofgroupsSel.val(),
        submit: 1
    };

    var errors = [];

    if (!opts.projectId) {
        errors.push("Project not set.");
    }

    if (!opts.jobJacketTypeId) {
        errors.push("Job jacket type not set.");
    }

    if (opts.cardPanelSide != 'F' && opts.cardPanelSide != 'B' && opts.cardPanelSide != 'both' && opts.cardPanelSide != '') {
        errors.push("Side is not set.");
    }

    if (!opts.jobNumber) {
        errors.push("Job number is not set.");
    }

    if (!opts.jobPart) {
        errors.push("Job part is not set.");
    }

    if (errors.length) {
        alert(errors.join("\n"));
        return;
    }

    $.post(
        "newRequestHelper.php",
        opts,
        function (res) {
            if (res !== null && res && typeof res === 'object' && res.hasOwnProperty('project_id') && res.project_id) {
                window.location = "index.php?filters[project_id]=" + res.project_id + "&filters[job_part]=" + res.job_part_description;
            } else {
                var resErrors = [];

                if (res.hasOwnProperty('errors') && res.errors.length) {
                    resErrors = res.errors;
                } else if (!res.hasOwnProperty("project_id") || !res.project_id) {
                    resErrors.push("Error creating new job jacket.");
                }

                alert(resErrors.join("\n"));
            }
        },
        'json'
    );
}
