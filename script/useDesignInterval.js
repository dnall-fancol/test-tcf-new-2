var $useInterval, $intervalNotifications, $intervalNotificationsWrap, intervalNotifications = [], $subsetTableRows;

$(document).ready(function () {
    $useInterval = $('.use-interval');
    $intervalNotifications = $('.interval-notifications');
    $intervalNotificationsWrap = $('.interval-notifications-wrap');

    $useInterval.click(function (e) {
        e.preventDefault();

        if(interval) {
            setDatesFromInterval(interval);
        }

        return false;
    });

    $('input.design_solicit, input.date-input').change(function() {
        checkAndDisplayFinalApprovalSolicitationDateErrors();
    });

    $subsetTableRows = $('tr.subset-row:not(.design_milestone_not_set)');
    checkAndDisplayFinalApprovalSolicitationDateErrors();
});

function setDatesFromInterval(interval) {
    setDatesFromIntervalForSubsets(interval);
    checkAndDisplayFinalApprovalSolicitationDateErrors();
}

function setDatesFromIntervalForSubsets(interval) {
    $subsetTableRows.each(function() {
        var $row = $(this);
        var designMasterDueDate = $row.data('designmasterduedate');
        var lastApplicableMoment = moment(designMasterDueDate);

        _.forEachRight(interval, function (numDays, designTaskId) {
            if(designTaskId.indexOf('due_at') === -1) {
                return;
            }

            var $intervalInput = $row.find('.'+designTaskId);

            if($intervalInput.length) {
                var $intervalByInput = $row.find('.'+designTaskId+'_by');
                var intervalByVal = $.trim($intervalByInput.val());

                var newIntervalInputVal = '';

                if(numDays !== null) {
                    var taskMoment = lastApplicableMoment.businessSubtract(numDays, 'days');
                    newIntervalInputVal = taskMoment.format('M/D/YY');
                    lastApplicableMoment = taskMoment;
                }

                if(!intervalByVal) {
                    $intervalInput.val(newIntervalInputVal);
                }
            }
        });
    });
}

function checkAndDisplayFinalApprovalSolicitationDateErrors() {
    $('.final-approval-solicitation-error').remove();
    var solicitationMoment = moment($('.design_solicitation_date').val(), 'M/D/YY');

    if(solicitationMoment.isValid()) {
        $subsetTableRows.each(function() {
            var $row = $(this);

            if($row.find('input.design_solicit').is(':checked')) {
                var $finalApprovalInput = $row.find('input.design_final_approval_due_at');
                var finalApprovalMoment = moment($finalApprovalInput.val(), 'M/D/YY');

                if(finalApprovalMoment.isValid() && finalApprovalMoment.valueOf() > solicitationMoment.valueOf()) {
                    var $finalApprovalTd = $finalApprovalInput.closest('td');
                    $finalApprovalTd.append('<span class="column-error final-approval-solicitation-error">FA > Solicitation</span>');
                }
            }
        });
    }
}