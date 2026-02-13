<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Subsets.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	require_once('../includes/class.ProofgroupMilestones.php');
    require_once('../includes/class.ProofgroupMilestoneNotes.php');
    require_once('../includes/class.DashCronAPI.php');

    if(isset($_REQUEST['fetch'])) {
        switch($_REQUEST["fetch"])
        {
            case "component":
                $components = new Components();
                $subsetsClass = new Subsets();
                $subset_id_string = "";
                $result = $components->fetchByProject($_REQUEST["id"]);
                $values_array = array();
                foreach($result as $component)
                {
                    $subsets = $subsetsClass->fetchByComponent($component->id, null, true);
                    foreach($subsets as $subset)
                    {
                        if($subset->proof_by_board)
                        {
                            $subset_id_string .= $subset->id.",";
                        }
                        else
                        {
                            $key_value = $component->id."-".$subset->id;
                            //echo $key_value."     ".$component->name." - ".$subset->name."<br>";
                            $values_array[$key_value] = $component->name." - ".$subset->name;
                        }
                    }
                    if(!empty($subset_id_string))
                    {
                        $subset_id_string = substr($subset_id_string, 0, -1);
                        $query = "SELECT DISTINCT(board) FROM card_panels cp, cards c WHERE c.id = cp.card_id AND c.subset_id IN (".$subset_id_string.") ORDER BY board";
                        $resultSet = mysql_query($query);
                        while($dataSet = mysql_fetch_array($resultSet))
                        {
                            $board_no = $dataSet[0];
                            $key_value = "board-".$board_no;
                            $values_array[$key_value] = "Board - ".$board_no;
                        }
                    }
                }
                asort($values_array);
                //print_r($values_array);
                $response_string = "";
                foreach($values_array as $key => $value)
                {
                    $response_string .= $key."~".$value."|";
                }
                $response_string = substr($response_string, 0, -1);
                //echo "<br>".$response_string;
                echo rawurlencode($response_string);
            break;

            case "setMilestone":
                $proofGroupMilestonesClass = new Proofgroupmilestones();
                $return_string = "";
                $data_array = array(
                                        "actual_date" => date('Y-m-d'),
                                        "actual_date_set_at" => date('Y-m-d H:i:s'),
                                        "manual_set" => 1,
                                        "manual_set_by" => $_SESSION["Login"]["UserID"],
                                        "actual_date_set_dt" => new Zend_Db_Expr('NOW()'),
                                        "updated_by"  => $_SESSION["Login"]["UserID"]
                                    );
                $proofGroupMilestone = $proofGroupMilestonesClass->fetchById($_REQUEST["id"]);
                if($proofGroupMilestone)
                {
                    $previouslySet = $proofGroupMilestone->actual_date;
                    $proofGroupMilestone->setFromArray($data_array);
                    $return_value = $proofGroupMilestone->save();
                    if($return_value)
                    {
                        $return_string = "1-".$_REQUEST["row_no"];
                    }
                    else
                    {
                        $response_string = "0-".$_REQUEST["row_no"]."-Error while updating milestone on row ".$_REQUEST["row_no"];
                    }

                    if (!$previouslySet && $return_value) {
                        if($proofGroupMilestone->getGroupType() === ProofGroupMilestoneGroupType::Board) {
                            DashCronAPI::create_refresh_queue_entry_by_board($proofGroupMilestone->getProjectMilestone()->project_id, $proofGroupMilestone->board_number, 165, true);
                        } else {
                            DashCronAPI::create_refresh_queue_entry_by_subset($proofGroupMilestone->subset_id, false, 165, true, false);
                        }

                        $proofGroupMilestone->eventMilestoneManuallySet();
                    }
                }
                else
                {
                    $return_string = "0-".$_REQUEST["row_no"]."-Error in finding milestone on row ".$_REQUEST["row_no"];
                }
                echo rawurlencode($return_string);
            break;
        }
    } else if(isset($_REQUEST['dispute'])) {
        $pgmTable = new Proofgroupmilestones();
        $info = $pgmTable->send_manual_close_request(json_decode($_REQUEST['dispute'], true));
        echo json_encode($info);
    } else if(isset($_REQUEST['add_note'])) {
        $note_info = json_decode($_REQUEST['add_note'], true);
        $notesClass = new ProofGroupMilestoneNotes();
        $insert = array();
        $insert['proofgroup_milestone_id'] = $note_info['proofgroup_milestone_id'];
        $insert['note'] = $note_info['disputed_note'];
        @session_start();
        $insert['user_id'] = $_SESSION["Login"]["UserID"];
        $notesClass->insert($insert);
    } else if(isset($_REQUEST['get_message_id_from_proof_group_milestone_id'])) {
        $pgmTable = new Proofgroupmilestones();
        $info = $pgmTable->fetchById($_REQUEST['get_message_id_from_proof_group_milestone_id']);
        echo $info->message_id;
    } else if(isset($_REQUEST['get_notes_for_proofgroup_milestone'])) {
        $notesClass = new ProofGroupMilestoneNotes();
        $notes = $notesClass->fetchAllByProofgroupMilestoneId($_REQUEST['get_notes_for_proofgroup_milestone']);
        $notes_ = array();
        foreach($notes as $note) {
            $notes_[] = $note->get_ajax_array();
        }
        echo json_encode($notes_);
    } else if(isset($_REQUEST['remove_star'])) {
        $pgmTable = new Proofgroupmilestones();
        $pgm = $pgmTable->fetchById($_REQUEST['remove_star']);
        $pgm['star'] = 0;
        $pgm->save();
    } else if(isset($_REQUEST['add_star'])) {
        $pgmTable = new Proofgroupmilestones();
        $pgm = $pgmTable->fetchById($_REQUEST['add_star']);
        $pgm['star'] = 1;
        @session_start();
        $pgm['star_by'] = $_SESSION["Login"]["UserID"];
        $pgm['star_dt'] = new Zend_Db_Expr('NOW()');
        $pgm->save();
    }

?>