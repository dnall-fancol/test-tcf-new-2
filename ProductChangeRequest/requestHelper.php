<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

if (isset($_GET['subsets_for_project'])) {
    $subsetsT = new Subsets();
    $subsets = $subsetsT->fetchByProject($_GET['subsets_for_project'], 'name');
    echo json_encode($subsets->toArray());
    exit();
} else if (isset($_GET['subsets_for_project_used'])) {
    $subsetsT = new Subsets();
    $subsets = $subsetsT->fetchByProjectInPCR($_GET['subsets_for_project_used']);
    echo json_encode($subsets->toArray());
    exit();
} else if (isset($_POST['submit'])) {
    $addSubsetsT = new PCRAdditionalSubsets();
    $subsetsT = new Subsets();
    $pcrSubsetsT = new PCRSubsets();
    $pcrRequestsT = new PCRRequests();
    $pcrStatusesT = new PCRStatuses();
    $logsT = new PCRLogs();
    $pcrRequestChangeTypesT = new PCRRequestChangeTypes();
    $changeTypesT = new PCRChangeTypes();

    $changeTypeIds = array();
    $subsets = array();
    $subsets_ids = array();
    $additional_subsets = array();
    $additional_subsets_ids = array();
    $success_messages = array();

    $req = array(
        'project_id' => $_POST['project_id'],
        'priority_id' => $_POST['priority_id'],
        'other_change_type_description' => $_POST['other_change_type_description'],
        'business_case_for_change' => $_POST['business_case_for_change'],
        'change_requested' => $_POST['change_requested'],
        'due_on' => $_POST['due_on'],
        'cut_bait_due_on' => $_POST['cut_bait_due_on'],
        'created_by_user_id' => $_POST['created_by_user_id'],
        'status_id' => $_POST['status_id'],
        'urgent' => 0,
        'financial' => 0,
        'for_engineering_meeting' => 0,
    );

    if (isset($_POST['urgent'])) {
        $req['urgent'] = 1;
    }

    if (isset($_POST['financial'])) {
        $req['financial'] = 1;
    }

    if (isset($_POST['for_engineering_meeting'])) {
        $req['for_engineering_meeting'] = 1;
    }

    if (!empty($req['due_on']) && strtotime($req['due_on'])) {
        $req['due_on'] = date('Y-m-d', strtotime($req['due_on']));
    } else {
        $req['due_on'] = '0000-00-00';
    }

    if (!empty($req['cut_bait_due_on']) && strtotime($req['cut_bait_due_on'])) {
        $req['cut_bait_due_on'] = date('Y-m-d', strtotime($req['cut_bait_due_on']));
    } else {
        $req['cut_bait_due_on'] = '0000-00-00';
    }

    foreach ($_POST['change_type_id'] as $change_type_id) {
        $changeTypeIds[] = $change_type_id;
    }

    foreach ($_POST['subset_ids'] as $subset_id) {
        $split = explode('_', $subset_id);
        $sub_id = array_pop($split);
        if (count($split)) {
            if ($split[0] === 'pcr') {
                if ($additionalSubset = $addSubsetsT->fetchById($sub_id)) {
                    $additional_subsets[] = $additionalSubset;
                    $additional_subsets_ids[] = $additionalSubset->id;
                }
            } else {
                if ($subset = $subsetsT->fetchById($sub_id)) {
                    $subsets[] = $subset;
                    $subsets_ids[] = $subset->id;
                }
            }
        }
    }

    if (empty($_REQUEST['id'])) {
        $isNewRequest = true;
        $req['status_last_updated_by_user_id'] = $_POST['created_by_user_id'];
        $req['status_last_updated_at'] = date('Y-m-d H:i:s');
        $pcrRequestId = $pcrRequestsT->insert($req);
        $request = $pcrRequestsT->fetchById($pcrRequestId);
        $new_subsets = $subsets;
        $new_additional_subsets = $additional_subsets;
        $success_messages[] = 'New request created.';
        $logsT->createLog($request->id, $_POST['created_by_user_id'], 'Submitted');
        $new_change_types = array();

        foreach ($changeTypeIds as $changeTypeId) {
            $nct_ = $changeTypesT->fetchById($changeTypeId);

            if ($nct_) {
                $new_change_types[] = $nct_;
            }
        }
    } else {
        $isNewRequest = false;
        $pcrRequestId = $_REQUEST['id'];

        if ($request = $pcrRequestsT->fetchById($pcrRequestId)) {
            $prev_status_id = $request->status_id;
            $prev_project_id = $request->project_id;
            $prev_priority_id = $request->priority_id;
            $prev_business_case_for_change = $request->business_case_for_change;
            $prev_change_requested = $request->change_requested;
            $prev_due_on = $request->due_on;
            $prev_cut_bait_due_on = $request->cut_bait_due_on;
            $prev_other_change_type_description = $request->other_change_type_description;
            $prev_urgent = $request->urgent;
            $prev_financial = $request->financial;
            $prev_for_engineering_meeting = $request->for_engineering_meeting;

            $sendRejectedEmail = false;
            $sendApprovedEmail = false;

            if (strpos($req['status_id'], 'bom') !== false) {
                $status_id_split = explode('_', $req['status_id']);
                $req['status_id'] = $status_id_split[0];

                if ($status_id_split[1] == 'nobom') {
                    $completedStatus = $pcrStatusesT->fetchByName('Completed');
                    $req['status_id'] = $completedStatus->id;
                    $sendApprovedEmail = true;
                    $req['bom_approval_status'] = 'No BOM';
                    $logsT->createLog($request->id, $_POST['user_id'], 'Approved: No BOM Change');
                } else {
                    $req['bom_approval_status'] = 'BOM';
                    $logsT->createLog($request->id, $_POST['user_id'], 'Approved: BOM Change Required');
                }
            }

            $existing_req_subset_ids = array();
            $existing_req_additional_subset_ids = array();

            foreach ($request->subsets() as $req_subset) {
                if ($req_subset->pcr_subset_id) {
                    if (!in_array($req_subset->pcr_subset_id, $additional_subsets_ids)) {
                        $logsT->createLog($request->id, $_POST['user_id'], 'Subset removed: ' . $req_subset->name);
                        $req_subset->delete();
                    } else {
                        $existing_req_additional_subset_ids[] = $req_subset->pcr_subset_id;
                    }
                } else {
                    if (!in_array($req_subset->subset_id, $subsets_ids)) {
                        $logsT->createLog($request->id, $_POST['user_id'], 'Subset removed: ' . $req_subset->name);
                        $req_subset->delete();
                    } else {
                        $existing_req_subset_ids[] = $req_subset->subset_id;
                    }
                }
            }

            $new_subsets = array();
            $new_additional_subsets = array();

            foreach ($subsets as $subset) {
                if (!in_array($subset->id, $existing_req_subset_ids)) {
                    $new_subsets[] = $subset;
                    $logsT->createLog($request->id, $_POST['user_id'], 'Subset added: ' . $subset->name);
                }
            }

            foreach ($additional_subsets as $subset) {
                if (!in_array($subset->id, $existing_req_additional_subset_ids)) {
                    $new_additional_subsets[] = $subset;
                    $logsT->createLog($request->id, $_POST['user_id'], 'Subset added: ' . $subset->name);
                }
            }


            $existing_req_change_type_ids = array();

            foreach ($request->change_types() as $req_change_type) {
                if (!in_array($req_change_type->id, $changeTypeIds)) {
                    $logsT->createLog($request->id, $_POST['user_id'], 'Change type removed: ' . $req_change_type->name);
                    $pcrReqCT = $pcrRequestChangeTypesT->fetchByPcrRequestIdAndChangeTypeId($request->id, $req_change_type->id);

                    if ($pcrReqCT) {
                        $pcrReqCT->delete();
                    }
                } else {
                    $existing_req_change_type_ids[] = $req_change_type->id;
                }
            }

            $new_change_types = array();

            foreach ($changeTypeIds as $changeTypeId) {
                if (!in_array($changeTypeId, $existing_req_change_type_ids)) {
                    $nChangeType = $changeTypesT->fetchById($changeTypeId);

                    if ($nChangeType) {
                        $new_change_types[] = $nChangeType;
                        $logsT->createLog($request->id, $_POST['user_id'], 'Change type added: ' . $nChangeType->name);
                    }
                }
            }

            $request->setFromArray($req);

            if ($prev_status_id != $request->status_id) {
                $request->status_last_updated_by_user_id = $_POST['user_id'];
                $request->status_last_updated_at = date('Y-m-d H:i:s');
                $newStatus = $request->status(true);

                if ($newStatus->name === 'Rejected') {
                    $sendRejectedEmail = true;
                } else if ($newStatus->name === 'Approved') {
                    $sendApprovedEmail = true;
                }

                if ($newStatus->name === 'Approved') {
                    if ($request->bom_approval_status === 'Pending') {
                        $logsT->createLog($request->id, $_POST['user_id'], 'Status updated: Approved');
                    }
                } else {
                    $logsT->createLog($request->id, $_POST['user_id'], 'Status updated: ' . $newStatus->name);
                }
            }

            if ($prev_project_id != $request->project_id) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Project updated: ' . $request->project(true)->code);
            }

            if ($prev_priority_id != $request->priority_id) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Priority updated: ' . $request->priority(true)->name);
            }

            if ($prev_business_case_for_change != $request->business_case_for_change) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Business case updated: ' . $request->business_case_for_change);
            }

            if ($prev_change_requested != $request->change_requested) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Change requested updated: ' . $request->change_requested);
            }

            if ($prev_due_on != $request->due_on) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Due on updated: ' . $request->due_on);
            }

            if ($prev_cut_bait_due_on != $request->cut_bait_due_on) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Cut bait due on updated: ' . $request->cut_bait_due_on);
            }

            if ($prev_other_change_type_description != $request->other_change_type_description) {
                $logsT->createLog($request->id, $_POST['user_id'], 'Other description updated: ' . $request->other_change_type_description);
            }

            if ($prev_urgent != $request->urgent) {
                $urgent_ms = ($request->urgent) ? 'Yes' : 'No';
                $logsT->createLog($request->id, $_POST['user_id'], 'Urgency updated: ' . $urgent_ms);
            }

            if ($prev_financial != $request->financial) {
                $financial_ms = ($request->financial) ? 'Yes' : 'No';
                $logsT->createLog($request->id, $_POST['user_id'], 'Financial implications updated: ' . $financial_ms);
            }

            if ($prev_for_engineering_meeting != $request->for_engineering_meeting) {
                $for_engineering_meeting_ms = ($request->for_engineering_meeting) ? 'Yes' : 'No';
                $logsT->createLog($request->id, $_POST['user_id'], 'Engineering implications updated: ' . $for_engineering_meeting_ms);
            }

            $request->save();

            if ($sendRejectedEmail) {
                $request->sendRejectedEmail();
            }

            if ($sendApprovedEmail) {
                $request->sendApprovedEmail();
            }

            $success_messages[] = 'Request updated';
        } else {
            throw new Exception('Error updating request ' . $pcrRequestId . '.');
        }
    }

    foreach ($new_subsets as $subset) {
        $pcrSubsetsT->insert(array(
            'request_id' => $pcrRequestId,
            'subset_id' => $subset->id,
            'pcr_subset_id' => new Zend_Db_Expr('NULL'),
            'name' => $subset->name
        ));
    }

    foreach ($new_additional_subsets as $additionalSubset) {
        $pcrSubsetsT->insert(array(
            'request_id' => $pcrRequestId,
            'subset_id' => new Zend_Db_Expr('NULL'),
            'pcr_subset_id' => $additionalSubset->id,
            'name' => $additionalSubset->name
        ));
    }

    foreach ($new_change_types as $new_change_type) {
        $nctEx = $pcrRequestChangeTypesT->fetchByPcrRequestIdAndChangeTypeId($pcrRequestId, $new_change_type->id);

        if (!$nctEx) {
            $pcrRequestChangeTypesT->insert(array(
                'pcr_request_id' => $pcrRequestId,
                'pcr_change_type_id' => $new_change_type->id,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    if ($isNewRequest) {
        $request->sendSubmittedEmail();
    }

    if ($request->status()->name === 'Approved' || $request->status()->name === 'Completed') {
        header("Location: show.php?id=" . $pcrRequestId . '&success_messages=' . json_encode($success_messages));
    } else {
        header("Location: edit.php?id=" . $pcrRequestId . '&success_messages=' . json_encode($success_messages));
    }
    exit();
} else if (isset($_POST['updateComplete'])) {
    $pcrRequestsT = new PCRRequests();
    $pcrStatusesRequests = new PCRStatuses();
    $logsT = new PCRLogs();

    $completedStatus = $pcrStatusesRequests->fetchByName('Completed');
    $approvedStatus = $pcrStatusesRequests->fetchByName('Approved');

    if ($request = $pcrRequestsT->fetchById($_POST['id'])) {
        $prev_status_id = $request->status_id;
        if (!empty($_POST['completed'])) {
            $request->status_id = $completedStatus->id;
        } else {
            $request->status_id = $approvedStatus->id;
        }

        if ($prev_status_id != $request->status_id) {
            $request->status_last_updated_by_user_id = $_POST['user_id'];
            $request->status_last_updated_at = date('Y-m-d H:i:s');
            $logsT->createLog($request->id, $_POST['user_id'], 'Status updated: ' . $request->status(true)->name);
        }

        $request->save();

        $success_messages = array('Completed status updated.');
        header("Location: show.php?id=" . $request->id . '&success_messages=' . json_encode($success_messages));
        exit();
    } else {
        throw new Exception('Error updating complete status.');
    }
} else if (isset($_POST['updateDueOn'])) {
    $pcrRequestsT = new PCRRequests();
    $logsT = new PCRLogs();

    if ($request = $pcrRequestsT->fetchById($_POST['id'])) {
        $prev_due_on = $request->due_on;
        $request->due_on = date('Y-m-d', strtotime($_POST['due_on']));

        if ($prev_due_on != $request->due_on) {
            $logsT->createLog($request->id, $_POST['user_id'], 'Due on updated: ' . $request->due_on);
        }

        $request->save();

        $success_messages = array('Due on updated.');
        header("Location: show.php?id=" . $request->id . '&success_messages=' . json_encode($success_messages));
        exit();
    } else {
        throw new Exception('Error updating due on.');
    }
} else if (isset($_GET['project_details'])) {
    $projectsT = new Projects();
    $project = $projectsT->fetchById($_GET['project_details']);
    echo json_encode($project->toArray());
    exit();
}