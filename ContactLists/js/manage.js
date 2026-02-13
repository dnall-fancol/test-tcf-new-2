$(document).ready(function () {
    $('.remove-contact-list-button').click(function () {
        if (!confirm('Are you sure you want to delete this contact list?')) {
            return
        }

        let $btn = $(this)
        $btn.prop('disabled', true)
        let contactListIds = []
        let rows = []
        let rw = $btn.closest('.contact-list-entry')
        let id = +rw.data('contact-list-id')

        if (id) {
            contactListIds.push(id)
            rows.push(rw)
        }

        if (contactListIds.length) {
            $.post(
                '_deleteList.php',
                {
                    'ids': contactListIds,
                },
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error removing contact list.")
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
            alert('No contact list rows selected.')
        }
    })

    $('.remove-recipient-button').click(function () {
        if (!confirm('Are you sure you want to delete this recipient?')) {
            return
        }

        let $btn = $(this)
        $btn.prop('disabled', true)
        let recipientIds = []
        let rows = []

        let rw = $btn.closest('.recipient-row')
        let id = +rw.data('recipient-id')

        if (id) {
            recipientIds.push(id)
            rows.push(rw)
        }

        if (recipientIds.length) {
            $.post(
                '_deleteRecipient.php',
                {
                    'ids': recipientIds,
                },
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error removing contact list.")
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
            alert('No recipient rows selected.')
        }
    })

    $('.remove-keyword-button').click(function () {
        if (!confirm('Are you sure you want to delete this keyword?')) {
            return
        }

        let $btn = $(this)
        $btn.prop('disabled', true)
        let keywordIds = []
        let rows = []

        let rw = $btn.closest('.keyword-row')
        let keywordId = rw.data('keyword-id')

        if (keywordId) {
            keywordIds.push({
                'contactListId': +rw.closest('.contact-list-entry').data('contact-list-id'),
                'keywordId': keywordId,
            })

            rows.push(rw)
        }

        if (keywordIds.length) {
            $.post(
                '_deleteKeyword.php',
                {
                    'ids': keywordIds,
                },
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error removing contact list.")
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
            alert('No keyword rows selected.')
        }
    })

    $('#add-contact-list').click(function () {
        let $btn = $(this)
        $btn.prop('disabled', true)
        let contactListName = $('#list_name').val().trim()

        if (contactListName) {
            let ins = {
                'name': contactListName,
                'description': $('#description').val().trim(),
            }

            for (let i = 1; i <= numKeywords; i++) {
                let id = 'keyword_' + i
                let val = $('#' + id).val().trim()

                if (val) {
                    ins[id] = val
                }
            }

            $.post(
                '_createList.php',
                ins,
                function (res) {
                    $btn.prop('disabled', false)

                    if (!res) {
                        alert("Error adding contact list.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location = "manage.php?focusContactListId=" + res.contact_list.id
                },
                'json'
            )
        } else {
            $btn.prop('disabled', false)
            alert("No contact list name provided.")
        }
    })

    $('.add-recipient').click(function () {
        let $btn = $(this)
        let $entry = $btn.closest('.add-recipient-form')
        let $distEntry = $btn.closest('.contact-list-entry')
        let contactListId = +$distEntry.data('contact-list-id')
        let $input = $entry.find('.add-recipient-input')
        let contactInfo = $input.val().trim()

        if (contactInfo) {
            $.post(
                '_createRecipient.php',
                {
                    'contactListId': contactListId,
                    'contactable': contactInfo,
                },
                function (res) {
                    if (!res) {
                        alert("Error adding recipient.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location.reload(true);
                    //window.location = "manage.php?focusContactListId=" + contactListId
                },
                'json'
            )
        } else {
            alert("No recipient info provided.")
        }
    })

    $('.add-keyword').click(function () {
        let $btn = $(this)
        let $entry = $btn.closest('.add-keyword-form')
        let $distEntry = $btn.closest('.contact-list-entry')
        let contactListId = +$distEntry.data('contact-list-id')
        let $input = $entry.find('.add-keyword-input')
        let keyword = $input.val().trim()

        if (keyword) {
            $.post(
                '_createKeyword.php',
                {
                    'contactListId': contactListId,
                    'keyword': keyword,
                },
                function (res) {
                    if (!res) {
                        alert("Error adding keyword.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert(res.message)
                    }

                    window.location.reload(true);
                    //window.location = "manage.php?focusContactListId=" + contactListId
                },
                'json'
            )
        } else {
            alert("No keyword provided.")
        }
    })

    $('.include-globals-chk, .include-edr-team-chk, .include-editorial-team-chk').change(function () {
        let $chk = $(this)
        let $distEntry = $chk.closest('.contact-list-entry')
        saveExtraInfo($distEntry)
    })

    $('.contact-list-entry-description-input').change(function () {
        let $chk = $(this)
        let $distEntry = $chk.closest('.contact-list-entry')
        let contactListId = +$distEntry.data('contact-list-id')

        $.post(
            '_updateDescription.php',
            {
                'contactListId': contactListId,
                'description': $chk.val().trim(),
            },
            function (res) {
                if (!res) {
                    alert("Error updating description.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert(res.message)
                } else {
                    alert('Description updated.')
                }
            },
            'json'
        )
    })

    if (focusContactListId) {
        const contactList = document.getElementById('contact_list_' + focusContactListId)

        if (contactList) {
            contactList.scrollIntoView(true)
        }
    } else if (contactListSearch) {
        const bottomButtons = document.getElementById('contact-list-entry-container')

        if (bottomButtons) {
            bottomButtons.scrollIntoView(true)
        }
    }

    function saveExtraInfo($distEntry) {
        $.post(
            '_updateIncludeGlobals.php',
            {
                'contactListId': +$distEntry.data('contact-list-id'),
                'includeGlobals': $distEntry.find('.include-globals-chk').is(':checked') ? 1 : 0,
                'includeEDRTeam': $distEntry.find('.include-edr-team-chk').is(':checked') ? 1 : 0,
                'includeEditorialTeam': $distEntry.find('.include-editorial-team-chk').is(':checked') ? 1 : 0,
            },
            function (res) {
                if (!res) {
                    alert("Error updating list.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert(res.message)
                } else {
                    alert('List updated.')
                }
            },
            'json'
        )
    }
});