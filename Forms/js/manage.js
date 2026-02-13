$(document).ready(function () {
    $('.remove-form-button').click(function () {
        if (!confirm('Are you sure you want to delete this form?')) {
            return
        }

        let $btn = $(this)
        $btn.prop('disabled', true)
        let formIds = []
        let rows = []
        let rw = $btn.closest('.form-entry')
        let id = +rw.data('form-id')

        if (id) {
            formIds.push(id)
            rows.push(rw)
        }

        if (formIds.length) {
            $.post(
                '_deleteForm.php',
                {
                    'ids': formIds,
                },
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error removing form.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    } else {
                        rows.forEach(function (row) {
                            row.remove()
                        })
                    }
                },
                'json'
            )
        } else {
            $btn.prop('disabled', false)
            alert('No form rows selected.')
        }
    })

    $('.remove-form-subset-button').click(function () {
        if (!confirm('Are you sure you want to delete this subset?')) {
            return
        }

        let $btn = $(this)
        $btn.prop('disabled', true)
        let formSubsetIds = []
        let rows = []

        let rw = $btn.closest('.form-subset-row')
        let id = +rw.data('form-subset-id')

        if (id) {
            formSubsetIds.push(id)
            rows.push(rw)
        }

        if (formSubsetIds.length) {
            $.post(
                '_deleteFormSubset.php',
                {
                    'ids': formSubsetIds,
                },
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error removing subset.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    } else {
                        rows.forEach(function (row) {
                            row.remove()
                        })
                    }
                },
                'json'
            )
        } else {
            $btn.prop('disabled', false)
            alert('No subset rows selected.')
        }
    })

    $('#add-form').click(function () {
        let $btn = $(this)
        $btn.prop('disabled', true)
        let formName = +$('#form_name').val().trim()
        let formNameDescription = $('#form_name_description').val().trim()
        let formNumSlotsTotal = +$('#form_num_slots_total').val().trim()
        let formNumSlotsWide = +$('#form_num_slots_wide').val().trim()
        let errorMessage = null;

        if (!formName) {
            errorMessage = "No form number provided."
        } else if (formName < 1) {
            errorMessage = "Form number must be greater than 0."
        } else if (!formNumSlotsTotal || formNumSlotsTotal < 1) {
            errorMessage = "Slots total must be greater than 0."
        } else if (!formNumSlotsWide || formNumSlotsWide < 1) {
            errorMessage = "Slots wide must be greater than 0."
        }

        if (!errorMessage) {
            let ins = {
                'name': formName,
                'nameDescription': formNameDescription,
                'projectId': projectId,
                'slotsTotal': formNumSlotsTotal,
                'slotsWide': formNumSlotsWide,
            }

            $.post(
                '_createForm.php',
                ins,
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error adding form.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location = "manage.php?projectId=" + projectId + "&focusFormId=" + res.form.id
                },
                'json'
            )
        } else {
            $btn.prop('disabled', false)
            alert(errorMessage)
        }
    })

    $('.add-subset').click(function () {
        let $btn = $(this)
        let $entry = $btn.closest('.add-subset-form')
        let $distEntry = $btn.closest('.form-entry')
        let formId = +$distEntry.data('form-id')
        let $input = $entry.find('.add-subset-select')
        let subsetId = +$input.val()

        if (subsetId && formId) {
            $.post(
                '_createFormSubset.php',
                {
                    'formId': formId,
                    'subsetId': subsetId,
                },
                function (res) {
                    if (!res) {
                        alert("Error adding subset.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location = "manage.php?projectId=" + projectId + "&focusFormId=" + formId
                },
                'json'
            )
        } else {
            alert("No subset info provided.")
        }
    })

    $('.form-num-slots').change(function () {
        let $btn = $(this)
        let $distEntry = $btn.closest('.form-entry')
        let formId = +$distEntry.data('form-id')
        let num = +$btn.val()
        let prop = $btn.data('form-num-slots-prop')

        if (formId && num && prop) {
            $.post(
                '_changeFormNumSlots.php',
                {
                    'formId': formId,
                    'num': num,
                    'prop': prop,
                },
                function (res) {
                    if (!res) {
                        alert("Error changing slot num.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location = "manage.php?projectId=" + projectId + "&focusFormId=" + formId
                },
                'json'
            )
        } else {
            alert("No num slots info provided.")
        }
    })

    $('.form-name-description').change(function () {
        let $btn = $(this)
        let $distEntry = $btn.closest('.form-entry')
        let formId = +$distEntry.data('form-id')
        let nameDescription = $btn.val().trim()

        if (formId && nameDescription) {
            $.post(
                '_changeFormNameDescription.php',
                {
                    'formId': formId,
                    'nameDescription': nameDescription,
                },
                function (res) {
                    if (!res) {
                        alert("Error changing name description.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location = "manage.php?projectId=" + projectId + "&focusFormId=" + formId
                },
                'json'
            )
        } else {
            alert("No name description provided.")
        }
    })

    if (focusFormId) {
        const form = document.getElementById('form_' + focusFormId)

        if (form) {
            form.scrollIntoView(true)
        }
    } else if (formNameSearch || formNumberSearch) {
        const bottomButtons = document.getElementById('form-entry-container')

        if (bottomButtons) {
            bottomButtons.scrollIntoView(true)
        }
    }
});