let mainTable,
    $massAssignmentForm,
    $massAssignmentIsRush,
    $massAssignmentIsOnHold,
    $massAssignmentPod,
    $massAssignmentCompositionComplexity,
    $massAssignmentDepartmentId,
    $massAssignmentLocationId,
    $massAssignmentAssignedUserId,
    $massAssignmentNote,
    $massAssignmentRTDue,
    $massAssignmentProofDue,
    $massAssignmentImageLibrarianDue,
    $massAssignmentDataDue,
    $massAssignmentVDSDue,
    $filtersSubmit,
    $massAssignmentLoading,
    $massAssignmentSubmitQcVds,
    $massAssignmentSubmitRTPC,
    $massAssignmentSubmitAll,
    $massAssignmentClearNote,
    $subset_partial_proof,
    $massAssignmentSubmitPartialProof,
    $subset_list

$(document).ready(function () {
    $.fn.dataTable.moment('MM/DD/YY')
    var proof = [];

    mainTable = $('#main-table').DataTable({
        "fixedHeader": true,
        "processing": true,
        "serverSide": true,
        "orderMulti": true,
        "sPaginationType": "full_numbers",
        "aaSorting": tableOrder,
        "iDisplayLength": +f.numToShowEntries,
        "iDisplayStart": pageStart,
        //scrollX: false,
        language: {
            infoFiltered: "",
            processing: "Loading data..."
        },
        select: {
            style: 'multi',
            selector: 'td:first-child',
        },
        "columns": [
            {name: "check", data: 'check', orderable: false, className: 'select-checkbox', targets: 0},
            {name: "view", data: 'view', orderable: false},
            {name: "location", data: 'location'},
            {name: "department", data: 'department'},
            {name: "assignee", data: 'assignee'},
            {name: "epace", data: 'epace'},
            {name: "project", data: 'project'},
            {name: "sides", data: 'sides'},
            {name: "description", data: 'description', className: 'description'},
            {name: "rush", data: 'rush'},
            {name: "rt_due", data: 'rt_due', className: 'rt_due'},
            {name: "image_librarian_due", data: 'image_librarian_due', className: 'image_librarian_due'},
            {name: "data_due", data: 'data_due', className: 'data_due'},
            {name: "vds_due", data: 'vds_due', className: 'vds_due'},
            {name: "proof_due", data: 'proof_due', className: 'proof_due', visible: showProofDue,},
            {name: "hold", data: 'hold', orderable: false},
            {name: "oca", data: 'oca', orderable: false},
            {name: "correction_quantity", data: 'correction_quantity'},
            {name: "note", data: 'note', orderable: false, className: 'note'},
            {name: "note_vds_qc", data: 'note_vds_qc', orderable: false, className: 'note_vds_qc'},
            {name: "composition_complexity", data: 'composition_complexity'},
            {name: "r1_proofs", data: 'r1_proofs'},
            {name: "r2_proofs", data: 'r2_proofs'},
            {name: "files_print", data: 'files_print'},
            {name: "type", data: 'type'},
            {name: "csr", data: 'csr'},
            {name: "pod", data: 'pod'},
        ],
        "ajax": {
            "url": "indexRequestHelper.php",
            "type": "POST",
            "data": function (d) {
                return $.extend({}, d, {
                    "f": f
                })
            }
        },
        buttons: [
            'selectAll',
            'selectNone',
            // DEV
            {
                text: 'Select FR',
                action: function (e, dt, node, config) {
                    var items = this.select.items();
                    var side = this[items + 's']().data();
                    proof = [];
                    side.each(function (item, i) {
                        if (item.sides == 'F') {
                            mainTable.row(i).select();
                            let cell1 = mainTable.row('tr:eq(' + i + ')');
                            var proof1 = cell1.data().partial_proof_subsets;
                            var proof2 = proof1.split(',');

                            jQuery.grep(proof2, function (el) {
                                if (jQuery.inArray(el, proof) == -1) proof.push(el);
                            });
                        } else {
                            mainTable.row(i).deselect();
                        }
                    });

                    updateProofSel(proof);
                }
            },
            {
                text: 'Select BK',
                action: function (e, dt, node, config) {
                    var items = this.select.items();
                    var side = this[items + 's']().data();
                    proof = [];
                    side.each(function (item, i) {
                        if (item.sides == 'B') {
                            mainTable.row(i).select();
                            let cell1 = mainTable.row('tr:eq(' + i + ')');
                            var proof1 = cell1.data().partial_proof_subsets;
                            var proof2 = proof1.split(',');
                            jQuery.grep(proof2, function (el) {
                                if (jQuery.inArray(el, proof) == -1) proof.push(el);
                            });
                        } else {
                            mainTable.row(i).deselect();
                        }
                    });

                    updateProofSel(proof);
                }
            }
            //'excel',
        ],
        dom: 'Blfrtip',
        footerCallback: function () {
            setTimeout(function () {
                let $headerFooterWrap = getOrCreateHeaderFooterTextWrap()
                let footerInfoText = $('#main-table_info').text()
                $headerFooterWrap.html(footerInfoText)
            }, 500);
        },
        'createdRow': function(row, data, dataIndex){
            $('td.note, td.note_vds_qc', row).css('min-width', '100px');
        },
    })

    let $mainTableTbody = $('#main-table tbody')

    $mainTableTbody.on('click', 'tr > td.note', function () {
        handleInlineNoteElement(this, 'note')
    });

    $mainTableTbody.on('click', 'tr > td.note_vds_qc', function () {
        handleInlineNoteElement(this, 'note_vds_qc')
    });

    $mainTableTbody.on('click', 'tr > td.rt_due', function () {
        handleInlineNoteElement(this, 'rt_due', 'date')
    });

    $mainTableTbody.on('click', 'tr > td.proof_due', function () {
        handleInlineNoteElement(this, 'proof_due', 'date')
    });

    $mainTableTbody.on('click', 'tr > td.image_librarian_due', function () {
        handleInlineNoteElement(this, 'image_librarian_due', 'date')
    });

    $mainTableTbody.on('click', 'tr > td.data_due', function () {
        handleInlineNoteElement(this, 'data_due', 'date')
    });

    $mainTableTbody.on('click', 'tr > td.vds_due', function () {
        handleInlineNoteElement(this, 'vds_due', 'date')
    });

    jjRushChangeHandler($mainTableTbody)
    jjBoolChangeHandler($mainTableTbody, 'oca-table-jj', 'is_oca', 'update-oca.php')

    $mainTableTbody.on('change', 'tr > td > input.hold-table-jj', function () {
        let $inputEle = $(this)
        let $td = $inputEle.parent('td')
        let $row = $td.parent('tr')
        let rows = []
        let jobJacketId = +$row.attr('id')
        let isChecked = $inputEle.is(':checked');

        if (isChecked) {
            $inputEle.prop('checked', false)
            showHoldReasonsPopupForm(jobJacketId);
        } else {
            let rowData = {
                'job_jacket_id': jobJacketId,
            }

            rowData['is_on_hold'] = +isChecked

            rows.push(rowData)

            $.post(
                'update-hold.php',
                {
                    jobJackets: rows
                },
                function (res) {
                    if (!res) {
                        alert("Error: Cannot update job jacket.")
                    } else if (res.hasOwnProperty('error') && res.error) {
                        alert("Error: " + res.message)
                    } else {
                        mainTable.ajax.reload(null, false)
                    }
                },
                'json',
            )
        }
    });

    $filtersSubmit = $('#filters_submit')

    $('#main-table_length').find('select[name="main-table_length"]').change(function () {
        $('#numToShowEntries').val(+$(this).val())
    })

    $('#filters_project_id').change(function () {
        $filtersSubmit.click()
    })

    $massAssignmentForm = $('#mass_assignment_form')
    $massAssignmentDepartmentId = $('#mass_assignment_department_id')
    $massAssignmentLocationId = $('#mass_assignment_location_id')
    $massAssignmentIsRush = $('#mass_assignment_is_rush')
    $massAssignmentIsOnHold = $('#isOnHold')
    $massAssignmentAssignedUserId = $('#mass_assignment_assigned_user_id')
    $massAssignmentNote = $('#mass_assignment_note')
    $massAssignmentRTDue = $('#mass_assignment_rt_due')
    $massAssignmentImageLibrarianDue = $('#mass_assignment_image_librarian_due')
    $massAssignmentDataDue = $('#mass_assignment_data_due')
    $massAssignmentVDSDue = $('#mass_assignment_vds_due')
    $massAssignmentLoading = $('#mass_assignment_loading')
    $massAssignmentSubmitQcVds = $('#mass_assignment_submit_vds_qc')
    $massAssignmentSubmitRTPC = $('#mass_assignment_submit_rt_pc')
    $massAssignmentSubmitAll = $('#mass_assignment_submit_all')
    $subset_partial_proof = $('#subset_partial_proof') // DEV
    $massAssignmentSubmitPartialProof = $('#mass_assignment_submit_partial_proof')
    $massAssignmentPod = $('#mass_assignment_pod')
    $massAssignmentCompositionComplexity = $('#mass_assignment_composition_complexity')

    if (allowedToUpdateproofDue) {
        $massAssignmentRTDue.flatpickr({
            altInput: true,
            altFormat: "n/j/Y",
            dateFormat: "Y-m-d",
        })

        $massAssignmentImageLibrarianDue.flatpickr({
            altInput: true,
            altFormat: "n/j/Y",
            dateFormat: "Y-m-d",
        })

        $massAssignmentDataDue.flatpickr({
            altInput: true,
            altFormat: "n/j/Y",
            dateFormat: "Y-m-d",
        })

        $massAssignmentVDSDue.flatpickr({
            altInput: true,
            altFormat: "n/j/Y",
            dateFormat: "Y-m-d",
        })

        $massAssignmentProofDue = $('#mass_assignment_proof_due')

        $massAssignmentProofDue.flatpickr({
            altInput: true,
            altFormat: "n/j/Y",
            dateFormat: "Y-m-d",
        })
    }

    if (allowedToClearNotes) {
        $massAssignmentClearNote = $('#mass_assignment_clear_note')
    }

    let massAssignmentSubmittedButton = 'both'

    $massAssignmentSubmitQcVds.click(function (e) {
        e.preventDefault()
        massAssignmentSubmittedButton = 'vds_qc'
        $massAssignmentForm.submit()
    })

    $massAssignmentSubmitRTPC.click(function (e) {
        e.preventDefault()
        massAssignmentSubmittedButton = 'rt_pc'
        $massAssignmentForm.submit()
    })

    // DEV
    $massAssignmentSubmitPartialProof.click(function (e) {
        e.preventDefault()
        massAssignmentSubmittedButton = 'partial_proof'
        $massAssignmentForm.submit()
    })

    $massAssignmentSubmitAll.click(function (e) {
        e.preventDefault()
        massAssignmentSubmittedButton = 'all'
        $massAssignmentForm.submit()
    })

    $massAssignmentDepartmentId.change(function (e) {
        e.preventDefault()
        triggerFilerUsersAssignment()
    })

    $massAssignmentLocationId.change(function (e) {
        e.preventDefault()
        triggerFilerUsersAssignment()
    })

    $massAssignmentForm.submit(function (e) {
        e.preventDefault()
        showMassAssignmentLoading()
        let errors = []
        let selectedRows = mainTable.rows({selected: true})

        if (!selectedRows.count()) {
            errors.push("No job jacket rows selected.")
        }

        let rowIds = selectedRows.ids().toArray()
        let departmentId = +$massAssignmentDepartmentId.val()
        let locationId = +$massAssignmentLocationId.val()
        let assignedUserId = $massAssignmentAssignedUserId.val()
        let noteProvided = $.trim($massAssignmentNote.val())
        let rt_due = ''
        let image_librarian_due = ''
        let data_due = ''
        let vds_due = ''
        let note = ''
        let noteVdsQc = ''
        let proof_due = ''
        let clearVDSQCNote = 0
        let clearRTPCNote = 0
        let subset_partial_proof = '';  // DEV
        let isRush = 'no_change';
        let isOnHold = '';
        let holdReasonTypes = [];
        let customHoldReason = '';
        let pod = '';
        let compositionComplexity = '';
        let $customHoldReason = $('#custom_hold_reason');

        if ($customHoldReason.length) {
            customHoldReason = $customHoldReason.val().trim();
        }

        if ($massAssignmentIsRush.length) {
            isRush = $massAssignmentIsRush.val()
        }

        if ($massAssignmentIsOnHold.length) {
            isOnHold = $massAssignmentIsOnHold.val()
        }

        if ($massAssignmentPod.length) {
            pod = $massAssignmentPod.val()
        }

        if ($massAssignmentCompositionComplexity.length) {
            compositionComplexity = +$massAssignmentCompositionComplexity.val()
        }

        if (allowedToUpdateproofDue) {
            rt_due = $massAssignmentRTDue.val()
            image_librarian_due = $massAssignmentImageLibrarianDue.val()
            data_due = $massAssignmentDataDue.val()
            vds_due = $massAssignmentVDSDue.val()
            proof_due = $massAssignmentProofDue.val()
        }
        // DEV
        if ($subset_partial_proof) {
            subset_partial_proof = $subset_partial_proof.val()
        }

        $('.hold-reason-types-chk:checked').each(function () {
            holdReasonTypes.push(+$(this).val());
        });

        if (allowedToClearNotes
            && $massAssignmentClearNote.is(':checked')) {
            if (massAssignmentSubmittedButton === 'vds_qc') {
                clearVDSQCNote = 1
            } else if (massAssignmentSubmittedButton === 'rt_pc') {
                clearRTPCNote = 1
            }
        }

        if (noteProvided) {
            if (massAssignmentSubmittedButton === 'vds_qc') {
                noteVdsQc = noteProvided
            } else if (massAssignmentSubmittedButton === 'rt_pc') {
                note = noteProvided
            } else {
                note = noteProvided
                noteVdsQc = noteProvided
            }
        }

        if (massAssignmentSubmittedButton != 'partial_proof') {
            if (!assignedUserId
                && !departmentId
                && !locationId
                && !note
                && !noteVdsQc
                && !rt_due
                && !image_librarian_due
                && !data_due
                && !vds_due
                && !proof_due
                && !clearVDSQCNote
                && !clearRTPCNote
                && pod === ''
                && !compositionComplexity
                && isRush === 'no_change'
                && isOnHold === '') {
                errors.push("Please enter data to update.")
            }
        }

        if (errors.length) {
            alert(errors.join("\n"))
            hideMassAssignmentLoading()
            return false
        }

        // DEV
        let data;
        if (massAssignmentSubmittedButton === 'partial_proof') {
            data = {
                rowIds: rowIds,
                departmentId: departmentId,
                locationId: locationId,
                assignedUserId: assignedUserId,
                subset_partial_proof: subset_partial_proof,
                rt_due: rt_due,
                image_librarian_due: image_librarian_due,
                data_due: data_due,
                vds_due: vds_due,
                proof_due: proof_due,
                pod: pod,
                composition_complexity: compositionComplexity,
            }
        } else {
            data = {
                rowIds: rowIds,
                isRush: isRush,
                departmentId: departmentId,
                locationId: locationId,
                assignedUserId: assignedUserId,
                note: note,
                note_vds_qc: noteVdsQc,
                rt_due: rt_due,
                image_librarian_due: image_librarian_due,
                data_due: data_due,
                vds_due: vds_due,
                proof_due: proof_due,
                note_add_method: 'append',
                clearVDSQCNote: clearVDSQCNote,
                clearRTPCNote: clearRTPCNote,
                isOnHold: isOnHold,
                hold_reason_types: holdReasonTypes,
                custom_hold_reason: customHoldReason,
                pod: pod,
                composition_complexity: compositionComplexity,
            }
        }

        $.post(
            'indexMassAssignment.php',
            data,
            function (res) {
                if (!res) {
                    alert("Error: Cannot update job jackets.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert("Error: " + res.message)
                } else {
                    $filtersSubmit.click()
                    //mainTable.ajax.reload(null, false)
                }

                hideMassAssignmentLoading()
            },
            'json',
        )
    })

    $("#partial_proof").change(function () {
        if ($('#partial_proof').is(':checked')) {
        } else {
            $('#subset_partial_proof').val('');
        }
    });

    $('.subset_list .subset_proof_partial').change(function () {

        var partial = $('#subset_partial_proof').val();
        if (this.checked) {
            partial = partial + $(this).val() + ',';
            $(this).attr('checked', true)
        } else {
            partial = partial.replace($(this).val() + ',', "");
            $(this).attr('checked', false)
        }
        $('#subset_partial_proof').val(partial);

        if ($(".subset_list .subset_proof_partial").length == $(".subset_list .subset_proof_partial:checked").length) {
            $(".subset_list .subset_proof_partial_all").prop("checked", true);
        } else {
            $(".subset_list .subset_proof_partial_all").prop("checked", false);
        }
        $subset_list = $('.subset_list').html();
    });

    // DEV

    $mainTableTbody.on('click', 'tr', function () {
        var index = mainTable.row(this).index();
        setTimeout('updateProof(' + index + ')', 300);
    })

    $('.buttons-select-none').click(function () {
        updateProof('none');
    });

    // DEV
    $('.subset_list .subset_proof_partial_all').change(function () {

        $(".subset_list .subset_proof_partial").prop("checked", this.checked);
        if (this.checked === true) {
            $('#subset_partial_proof').val($subset_id);
        } else if (this.checked === false) {
            $('#subset_partial_proof').val('');
        }

        $subset_list = $('.subset_list').html();
    });

    // DEV
    $mainTableTbody.on('click', '.show_partial_proof', function () {
        $('.sweet-alert fieldset textarea').remove();
        $('.sweet-alert fieldset .edr_links').remove();
        $.ajax({
            type: "GET",
            async: true,
            url: "_actionShowPP.php",
            data: "jj=" + $(this).data("id") + "&project=" + $(this).data("project") + "&board=" + $(this).data("description"),
            dataType: "json",
            success: function (msg) {
                if (msg['data'] == "") {

                    swal({
                        title: "Error!",
                        type: "error",
                        timer: 8000,
                        showConfirmButton: false,
                        showCancelButton: true,
                    }, function () {
                        swal.close();
                    });
                } else {

                    swal({
                        title: "Board " + msg['board'] + " Part " + msg['part'] + " (" + msg['side'] + ")",
                        type: "success",
                        timer: 100,
                        width: 800,
                        showConfirmButton: true,
                        showCancelButton: true,
                        confirmButtonText: "Copy",
                        closeOnConfirm: false,
                        inputType: 'textarea',
                        inputPlaceholder: '',
                        inputValue: '',
                    }, function (isConfirm) {

                        $('.sweet-alert fieldset textarea').remove();
                        $('.sweet-alert fieldset p').remove();
                        $('.sweet-alert fieldset hr').remove();
                        $('.sweet-alert fieldset h2').remove();
                        $('.sweet-alert fieldset h3').remove();
                        $('.sweet-alert fieldset h5').remove();
                        $('.sweet-alert fieldset button').remove();
                        $('.sweet-alert fieldset').append('<h5 style="text-align:center; color:green">Selected Partial Proof Subsets</h5>');
                        $('.sweet-alert fieldset').append(msg['annotation']);
                        $('.sweet-alert fieldset').css('text-align', ' left');
                        $('.sweet-alert fieldset').append('<hr/>');
                        $('.sweet-alert fieldset').append('<h2 class="project_info" style="text-align:center; color: #941111;">PROJECT ' + $('#filters_project_id option:selected').text() + '</h2>');
                        $('.sweet-alert fieldset').append('<h5 style="text-align:center; color:green">Selected Partial Proof Subsets</h5>');
                        $('.sweet-alert fieldset').append(msg['subset_list']);

                        $('.sweet-alert fieldset').append('<div class="" id="listPP" style="font-size: 10px;"></div>');

                        if (isConfirm) {

                            $("#listPP").html('');
                            var copies = '';
                            copies = $(".sweet-alert fieldset .project_info").text() + '\n';
                            $(".sweet-alert fieldset p").filter(function (index, value) {
                                if ($(this).text() != 'FRONT' && $(this).text() != 'BACK') {
                                    copies = copies + ' \n ' + $(this).text();
                                } else {
                                    copies = copies + ' \n\r ' + $(this).text();//+'</span>'
                                }
                            })

                            const el = document.createElement('textarea');
                            el.value = copies;
                            el.setAttribute('readonly', '');
                            el.style.fontSize = '8px';
                            el.style.position = 'absolute';
                            el.style.left = '-9999px';
                            document.body.appendChild(el);
                            el.select();
                            document.execCommand('copy');
                            document.body.removeChild(el);

                        }
                    })

                }
            }, error: function (msg) {
                swal({
                    title: "Something happened!",
                    type: "error",
                    text: "Please contact the developers",
                    timer: 8000,
                    showConfirmButton: false,
                    showCancelButton: true,
                }, function () {
                    $('.sweet-alert fieldset textarea').remove();
                    $('.sweet-alert fieldset .btn').remove();
                    swal.close();
                });
            }
        });


    })

    // DEV
    function copyToClipboard(element) {
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val($(element).text()).select();
        document.execCommand("copy");
        $temp.remove();
    }

    // DEV

    $('.expand_proof').click(function () {

        var html = '';
        html += '<li>';
        html += '  <label><input type="checkbox" class="subset_proof_partial_all" name="subset_all" value="all" onclick="selectPartialProof()"/>Select All</label>';
        html += '</li>';

        var pp = $('#subset_partial_proof').val();
        var checked = '';

        $.each(list_subset_partial_proof, function (index, value) {
            checked = (pp.indexOf(value['id']) != -1) ? 'checked' : '';
            html += '<li>';
            html += '    <label><input type="checkbox" class="subset_proof_partial pp_' + value['id'] + '" name="subset_' + value['id'] + '" value="' + value['id'] + '" onChange="selectPP(' + value['id'] + ')" ' + checked + '  />' + value['name'] + '</label>'; //<?php echo (in_array($subset->id, $_SESSION["partial_proof_subset"]) === false) ? '' : 'checked'; ?>
            html += '</li>';
        });

        var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
        var html_for_pu_inner = $('<div class="pu_wrapper" style="height: 90%;"/>');
        html_for_pu_inner.append('<h3>Partial Proof</h3>');
        html_for_pu_inner.append('<div style="margin-top: 20px;"><ul class="pp_list" style="columns: 2;">' + html + '</ul></div>');
        html_for_pu_inner.append('<div><input type="submit" value="Edit Partial Proof" id="copy_submit_partial_proof" onClick="savePP()" class="mass-submit-button" style="bottom: 0px; right: 0px; padding: 5px 15px;"></div>'); //position: absolute; 
        html_for_pu_wrapper.append(html_for_pu_inner);

        $.fancybox(
            html_for_pu_wrapper.html(),
            {
                'autoDimensions': false,
                'width': 750,
                'height': 400,
                'onComplete': function () {
                },
                'onClosed': function () {
                    $("#fancybox-wrap #handler").remove();
                }
            }
        );

    });


    // DEV

    $('#mass_assignment_submit_over_due').click(function () {
        let errors = [];
        let selectedRows = mainTable.rows({selected: true})

        if (!selectedRows.count()) {
            errors.push("No job jacket rows selected.")
        }

        let rowIds = selectedRows.ids().toArray()
        var pathArray = $(location).attr('href');
        window.open('../Messaging/message_over_due.php?&show_as_popup=1&jj=' + rowIds + '&pathArray=' + pathArray.replace(/\&/g, '*'), 'Create a message Over Due', 'menubar=0,resizable=1,width=920,height=750')

    });

    $mainTableTbody.on('click', 'tr > td span.hold-reason-content-trigger', function () {
        let $that = $(this)
        let selectedHoldTypeIds = $that.data('selected-hold-type-ids').toString()
        let customHoldReason = $that.data('custom-hold-reason').toString()
        let holdAddedAtDtFormat = $that.data('hold-added-dt')
        showHoldReasonsPopupForm(+$that.closest('tr').attr('id'), selectedHoldTypeIds.split(','), holdAddedAtDtFormat, customHoldReason)
    })

    $mainTableTbody.on('click', 'tr > td span.anno-cat-count-list', function () {
        let $that = $(this)
        showAnnotationCategoryCounts(+$that.closest('tr').attr('id'))
    })

    $('#exportJobJacketListPage').click(function () {
        let $thisButton = $(this)
        $thisButton.hide()
        let reqReportUrl = '../RequestReportsDelayed/index.php?view=JobJacketListPage&showQueuedMessage=1';

        $.post(
            reqReportUrl,
            {
                requestReport: 1,
                generator: 'RRDJobJacketListPageGenerator',
                avoidRedirectUseAsAPI: 1,
                settings: {f: f},
            },
            function (res) {
                if (!res) {
                    alert("Error: Cannot create report.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert("Error: " + res.message)
                } else {
                    window.open(reqReportUrl)
                }

                $thisButton.show()
            },
            'json',
        )
    })

    $massAssignmentIsOnHold.change(function () {
        let isOnHold = +$massAssignmentIsOnHold.val()

        $('.hold-reason-types-chk').prop('checked', false)

        if (isOnHold) {
            $('#hold_reasons_wrap').show()
        } else {
            $('#hold_reasons_wrap').hide()
        }
    })

    triggerFilerUsersAssignment()
})

function showAnnotationCategoryCounts(jobJacketId) {
    $.getJSON(
        '_annotationCategoryCounts.php',
        {
            jobJacketId: jobJacketId,
        },
        function (res) {
            let html = '';

            if (res.categories && res.categories.length > 0) {
                html += '<table border="1" cellpadding="5" cellspacing="0" style="width: auto; border-collapse: collapse;">';
                html += '<thead>';
                html += '<tr>';
                html += '<th style="text-align: left;">Category Name</th>';
                html += '<th style="text-align: center;">Annotation Count</th>';
                html += '</tr>';
                html += '</thead>';
                html += '<tbody>';

                for (let i = 0; i < res.categories.length; i++) {
                    html += '<tr>';
                    html += '<td>' + res.categories[i].name + '</td>';
                    html += '<td style="text-align: center;">' + res.categories[i].annotation_count + '</td>';
                    html += '</tr>';
                }

                html += '</tbody>';
                html += '</table>';
            } else {
                html = '<p>No annotation categories found.</p>';
            }

            var html_for_pu_wrapper = $('<div />');
            var html_for_pu_inner = $('<div style="height: 90%;"/>');
            html_for_pu_inner.append('<h3 style="margin-bottom: 5px;">Job Jacket Annotation Categories</h3>');

            html_for_pu_inner.append(`<div style="margin-top: 10px;">${html}</div>`);
            html_for_pu_wrapper.append(html_for_pu_inner);

            $.fancybox(
                html_for_pu_wrapper.html(),
                {
                    'autoDimensions': false,
                    'width': 750,
                    'height': 400,
                    'onComplete': function () {
                    },
                    'onClosed': function () {
                        $("#fancybox-wrap #handler").remove();
                    }
                }
            );
        }
    )
}

function showHoldReasonsPopupForm(jobJacketId, selectedHoldTypeIds = [], holdAddedAtDtFormat = '', customHoldReason = '') {
    var html = '';

    $.each(allHoldTypes, function (index, value) {
        let checked = ''

        if (selectedHoldTypeIds.length && selectedHoldTypeIds.indexOf(value['id']) !== -1) {
            checked = 'checked="checked"'
        }

        html += '<li>';
        html += `<label><input type="checkbox" ${checked} class="hold-reason-types-chk" value="${value['id']}"/>${value['name']}</label>`;
        html += '</li>';
    });

    var html_for_pu_wrapper = $('<div />');
    var html_for_pu_inner = $('<div style="height: 90%;"/>');
    html_for_pu_inner.append('<h3 style="margin-bottom: 5px;">Hold Reasons</h3>');
    let jjHoldMsg = `<p>Job Jacket is not yet on hold. Click save to finalize the hold.</p>`

    if (holdAddedAtDtFormat) {
        let holdMsgFlag = ''

        if (holdAddedAtDtFormat) {
            holdMsgFlag = ` (${holdAddedAtDtFormat})`
        }

        jjHoldMsg = `<p>Job Jacket is on hold${holdMsgFlag}.</p>`
    }

    html_for_pu_inner.append(jjHoldMsg);
    html_for_pu_inner.append('<div style="margin-top: 10px;"><ul style="columns: 2;">' + html + '</ul></div>');
    html_for_pu_inner.append('<div style="margin-top: 10px;"><label for="custom_hold_reason_jj">Custom Hold Reason</label><textarea name="custom_hold_reason_jj" id="custom_hold_reason_jj" cols="60" rows="2">' + customHoldReason + '</textarea></div>');
    html_for_pu_inner.append(`<div><input type="submit" value="Save" id="save_hold_reasons_btn" onClick="saveHoldReasons(${jobJacketId})" style="margin-top: 12px; left: 0; padding: 5px 10px; float: none;"></div>`);
    html_for_pu_wrapper.append(html_for_pu_inner);

    $.fancybox(
        html_for_pu_wrapper.html(),
        {
            'autoDimensions': false,
            'width': 750,
            'height': 400,
            'onComplete': function () {
            },
            'onClosed': function () {
                $("#fancybox-wrap #handler").remove();
            }
        }
    );
}

function saveHoldReasons(jobJacketId) {
    let $btn = $('#save_hold_reasons_btn')
    $btn.prop('disabled', true);
    let typeIds = [];
    let customHoldReason = $('#custom_hold_reason_jj').val().trim();

    $('.hold-reason-types-chk:checked').each(function () {
        typeIds.push(+$(this).val());
    });

    if (typeIds.length === 0 && customHoldReason === '') {
        alert("Please select a reason before saving.")
        $btn.prop('disabled', false)
        return
    }

    $.post(
        '_holdReasons.php',
        {
            jobJacketId: jobJacketId,
            holdTypeIds: typeIds,
            customHoldReason: customHoldReason
        },
        function (res) {
            if (!res) {
                $btn.prop('disabled', true);
                alert("Error: Cannot update job jacket.")
            } else if (res.hasOwnProperty('error') && res.error) {
                $btn.prop('disabled', true);
                alert("Error: " + res.message)
            } else {
                $.fancybox.close();
                mainTable.ajax.reload(null, false)
            }
        },
        'json',
    )
}

// DEV
function selectPP(id) {
    var partial = $('#subset_partial_proof').val();
    if (partial.indexOf(id) != -1) {
        partial = partial.replace(id + ',', "");
    } else {
        partial = partial + id + ',';
    }

    if ($(".pp_list .subset_proof_partial").length == $(".pp_list .subset_proof_partial:checked").length) {
        $(".pp_list .subset_proof_partial_all").prop("checked", true);
    } else {
        $(".pp_list .subset_proof_partial_all").prop("checked", false);
    }

    $('#mass_assignment_form #subset_partial_proof').val(partial);
}

//DEV
function savePP() {
    $('#mass_assignment_submit_partial_proof').click();
}

//DEV
function updateProof(index) {
    var partial = '';
    mainTable.row('tr:eq(' + index + ')', {selected: true});
    $('.subset_list .subset_proof_partial').prop("checked", false);

    if (index != 'none') {
        $('#subset_partial_proof').val('');

        let cell2 = '';
        let proofs = '';
        for (var i = 0; i < mainTable.rows()[0]['length']; i++) {
            cell2 = mainTable.row('tr:eq(' + i + ')', {selected: true});
            if (cell2[0]['length'] != 0) {
                proofs += cell2.data().partial_proof_subsets;
            }
        }
        const uniqueArray = unique(proofs.split(','));
        $('.subset_list .subset_proof_partial').prop("checked", false);
        $('#subset_partial_proof').val('');
        if (uniqueArray.length > 0) {
            jQuery.each(uniqueArray, function (index, item) {
                if (item != '') {
                    $('#partial_proof').prop("checked", true);
                    $('.subset_list .subset_proof_partial[name="subset_' + item + '"]').prop("checked", true);

                    partial += item + ',';
                }
            });
            $subset_list = $('.subset_list').html();
            $('#subset_partial_proof').val(partial);
        }
        $subset_list = $('.subset_list').html();
    }

    // Clear if nothing is selected
    let selectedRows = mainTable.rows({selected: true})
    if (!selectedRows.count()) {
        $('#partial_proof').prop("checked", false);
        //$('details').addClass('d-none');
        $('.subset_list .subset_proof_partial').prop("checked", false);

    }

    $subset_list = $('.subset_list').html();
}


function unique(array) {
    return array.filter(function (el, index, arr) {
        return index == arr.indexOf(el);
    });
}

//DEV
function updateProofSel(data) {
    var partial = '';
    if (data.length > 1) {

        $('.subset_list .subset_proof_partial').prop("checked", false);

        jQuery.each(data, function (index, item) {
            if (item != '') {
                $('#partial_proof').prop("checked", true);
                $('.subset_list .subset_proof_partial[name="subset_' + item + '"]').prop("checked", true);
                partial += item + ',';
            }
        });
        $subset_list = $('.subset_list').html();
        $('#subset_partial_proof').val(partial);
    }

    // Clear if nothing is selected
    let selectedRows = mainTable.rows({selected: true})
    if (!selectedRows.count()) {
        $('#partial_proof').prop("checked", false);
        $('.subset_list .subset_proof_partial').prop("checked", false);
    }

}

function jjRushChangeHandler($mainTableTbody) {
    $mainTableTbody.on('change', 'tr > td > select.rush-table-jj', function () {
        let $inputEle = $(this)
        let $td = $inputEle.parent('td')
        let $row = $td.parent('tr')

        let rows = [{
            'job_jacket_id': +$row.attr('id'),
            'is_rush': +$inputEle.val()
        }]

        $.post(
            'update-rush.php',
            {
                jobJackets: rows
            },
            function (res) {
                if (!res) {
                    alert("Error: Cannot update job jacket.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert("Error: " + res.message)
                } else {
                    mainTable.ajax.reload(null, false)
                }
            },
            'json',
        )
    });
}

function jjBoolChangeHandler($mainTableTbody, className, requestPropertyName, scriptName) {
    $mainTableTbody.on('change', 'tr > td > input.' + className, function () {
        let $inputEle = $(this)
        let $td = $inputEle.parent('td')
        let $row = $td.parent('tr')
        let rows = []
        let jobJacketId = +$row.attr('id')

        let rowData = {
            'job_jacket_id': jobJacketId,
        }

        rowData[requestPropertyName] = +$inputEle.is(':checked')

        rows.push(rowData)

        $.post(
            scriptName,
            {
                jobJackets: rows
            },
            function (res) {
                if (!res) {
                    alert("Error: Cannot update job jacket.")
                } else if (res.hasOwnProperty('error') && res.error) {
                    alert("Error: " + res.message)
                } else {
                    mainTable.ajax.reload(null, false)
                }
            },
            'json',
        )
    });
}

function saveInlineNote(event, buttonElement, noteCol) {
    event.preventDefault()
    let $buttonEle = $(buttonElement)
    $buttonEle.prop('disabled', true)
    let $noteEditor = $buttonEle.parent('div.note-editor')
    let $td = $noteEditor.parent('td')
    let $row = $td.parent('tr')
    let $input = $noteEditor.find('textarea')

    if (!$input.length) {
        $input = $noteEditor.find('input[type=text]')
    }

    if (!$input.length) {
        alert("Error saving inline note. Cannot find inline element.")
        return
    }

    let newNote = $input.val().trim()
    let saveData = {rowIds: [+$row.attr('id')], set_dates_if_empty: 1}
    saveData[noteCol] = newNote

    $.post(
        'indexMassAssignment.php',
        saveData,
        function (res) {
            if (!res) {
                alert("Error: Cannot update job jacket note.")
            } else if (res.hasOwnProperty('error') && res.error) {
                alert("Error: " + res.message)
            } else {
                mainTable.ajax.reload(null, false)
            }
        },
        'json',
    )
}

function br2nl(str, replaceMode) {
    let replaceStr = (replaceMode) ? "\n" : '';
    return str.replace(/<\s*\/?br\s*[\/]?>/gi, replaceStr);
}

function showMassAssignmentLoading() {
    $massAssignmentSubmitQcVds.prop('disabled', true)
    $massAssignmentSubmitRTPC.prop('disabled', true)
    $massAssignmentSubmitAll.prop('disabled', true)
    $massAssignmentSubmitPartialProof.prop('disabled', true) // DEV    
    $massAssignmentLoading.show()
}

function hideMassAssignmentLoading() {
    $massAssignmentSubmitQcVds.prop('disabled', false)
    $massAssignmentSubmitRTPC.prop('disabled', false)
    $massAssignmentSubmitAll.prop('disabled', false)
    $massAssignmentSubmitPartialProof.prop('disabled', false) // DEV   
    $massAssignmentLoading.hide()
}

function handleInlineNoteElement(that, colName, inputType = 'multi') {
    let $td = $(that)

    if ($td.find('.disable-inline-note-edit').length) {
        return
    }

    if ($td.find('.note-editor').length === 0) {
        let cell = mainTable.cell(that)
        let cellData = cell.data().trim()

        if (inputType === 'single' || inputType === 'date') {
            let extraClasses = ''

            if (inputType === 'date') {
                extraClasses = ` inline-date-note-editor `

                if (cellData) {
                    cellData = moment(cellData, 'M/D/YYYY').format('YYYY-MM-DD')
                }
            }

            cell.data(`<div class="note-editor">
                <input type="text" value="${cellData}" class="${extraClasses}"/>
                <button class="save-btn btn btn-default btn-small" onclick="saveInlineNote(event, this, '${colName}')">Save</button>
            </div>`)

            if (inputType === 'date') {
                let $tdEditor = $td.find('.inline-date-note-editor')

                $tdEditor.flatpickr({
                    altInput: true,
                    altFormat: "n/j/Y",
                    dateFormat: "Y-m-d",
                })
            }
        } else {
            // DEV    
            cellData = cellData.replace('<span class="has-rejected-jj">***PARTIAL PROOF***</span><br>', "");
            let cellDataLineReplaced = br2nl(cellData)

            cell.data(`<div class="note-editor">
                <textarea>${cellDataLineReplaced}</textarea>
                <button class="save-btn btn btn-default btn-small" onclick="saveInlineNote(event, this, '${colName}')">Save</button>
            </div>`)
        }
    }
}

// DEV
function selectPartialProof() {

    let all_proof = $(".pp_list .subset_proof_partial_all").is(":checked");
    $(".pp_list .subset_proof_partial").prop("checked", all_proof);
    if (all_proof === true) {
        $('#subset_proof_partial').val($subset_id);
    } else if (all_proof === false) {
        $('#subset_partial_proof').val('');
    }

    var partial = $('#subset_partial_proof').val();

    $('.pp_list input[type=checkbox]').each(function () {
        if (this.checked) {
            if ($(this).val() != 'all') {

                if (partial.indexOf($(this).val()) != -1) {
                    partial = partial.replace($(this).val() + ',', "");
                } else {
                    partial = partial + $(this).val() + ',';
                }
            }
        }
    });

    $('#mass_assignment_form #subset_partial_proof').val(partial);

    $subset_list = $('.pp_list').html();
}

function triggerFilerUsersAssignment() {
    filterUsersAssignment(
        $massAssignmentAssignedUserId,
        $massAssignmentDepartmentId.find('option:selected').text(),
        $massAssignmentLocationId.find('option:selected').text(),
        1,
        0
    )
}

function getOrCreateHeaderFooterTextWrap() {
    let $headerFooterTextWrap = $('#headerFooterTextWrap')

    if (!$headerFooterTextWrap.length) {
        $headerFooterTextWrap = $(`<div id="headerFooterTextWrap"/>`)

        let $lengthWrap = $('#main-table_length')

        if ($lengthWrap.length) {
            $lengthWrap.after($headerFooterTextWrap)
        }
    }

    return $headerFooterTextWrap
}

function showJJNote(note) {
    $.fancybox(
        note,
        {
            'autoDimensions': false,
            'width': 750,
            'height': 400,
            'onComplete': function () {
            },
            'onClosed': function () {
                $("#fancybox-wrap #handler").remove();
            }
        }
    );
}