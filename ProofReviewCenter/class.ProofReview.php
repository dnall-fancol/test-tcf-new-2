<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSetPageAnnotationNotes.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetPages.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProductionLocks.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');
require_once('class.MiscProof.php');
require_once('class.ProofGroups.php');
require_once('class.Proof.php');
require_once('class.ScatterCreator.php');
require_once('class.GlobalAnnotation.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.ProofRetouchingNotifier.php');
require_once('../includes/class.JobJackets.php');
require_once('../includes/class.Licensor.php');
//require_once('../PriorityTracker/services/function.activateIfReturnedRejected.php');

class ProofReview
{

    // can add multiple annotations to multiple cards at once
    // if an annotation is added it should automatically reject
    // if an edit - the array key should be the id of the annotation (if an edit) the value is the input val
    // if an add - the array key should be the id of the proof_set_page_id and the value is the input val
    public static function annotation($proofSetPageAnnotationsIDArr, $type, $is_starred = false,
                                      $starred_to = false, $resolvedId = false, $card_subject_id = false,
                                      $category_id = 1, $template_id = null, $create_global_instance = null,
                                      $retouch_vendor_id = null, $is_system = null, $isMaster = 0,
                                      $isLicensor = 0, $rootCauseId = 1, $explanation = '')
    {

        if (!is_array($proofSetPageAnnotationsIDArr))
            $proofSetPageAnnotationsIDArr = array($proofSetPageAnnotationsIDArr);

        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        if (empty($category_id))
            $category_id = 1;

        if (empty($template_id)) {
            $template_id_sql = 'NULL';
        } else {
            $template_id_sql = $template_id;
            mysql_query("UPDATE proof_set_page_annotation_templates SET times_used=times_used+1 WHERE id={$template_id}");
        }

        if (empty($retouch_vendor_id)) {
            $vendor_id_sql = 'NULL';
        } else {
            $vendor_id_sql = $retouch_vendor_id;
        }

        if (empty($is_system)) {
            $is_system = 0;
        }

        $idOfInsertedRows = array();
        $global_anno_instance = null;
        $global_anno_id_sql = 'NULL';
        $global_anno_id = 0;

        if (!empty($create_global_instance)) {
            $global_anno_instance = GlobalAnnotation::create_instance($create_global_instance['proof_set_id'], $userID,
                $create_global_instance['annotation']);

            $global_anno_id_sql = $global_anno_instance->id;
            $global_anno_id = $global_anno_instance->id;
        }

        foreach ($proofSetPageAnnotationsIDArr as $IDKey => $IDVal) {

            $original_anno_format = $IDVal;
            $IDVal = trim($IDVal);
            $IDVal = mysql_real_escape_string($IDVal);

            /*if ($IDKey == 4168808) {

            } else {
                $search = array(chr(145),
                    chr(146),
                    chr(147),
                    chr(148),
                    chr(151));

                $replace = array("'",
                    "'",
                    '"',
                    '"',
                    '-');

                $quotesRep = str_replace($search, $replace, $IDVal);

                $IDVal = mysql_real_escape_string($quotesRep);
            }*/

            if ($type == 'edit') {
                if (empty($IDVal))
                    mysql_query("DELETE FROM proof_set_page_annotations WHERE id='$IDKey'");
                else
                    mysql_query("UPDATE proof_set_page_annotations SET annotation='$IDVal', updated_by='$userID' WHERE id='$IDKey'");
            } else {

                if ($is_starred == true)
                    $is_starredStr = '1';
                else
                    $is_starredStr = '0';

                if ($starred_to != false && $starred_to != '') {
                    $starred_toStr = mysql_real_escape_string($starred_to);
                } else {
                    $starred_toStr = '';
                }

                if (!empty($IDVal)) {
                    $resCheckIfReturned = mysql_query("SELECT
															proof_sets.date_checked_in,
															proof_set_pages.status,
															users.username
													   FROM proof_sets
													   INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
													   LEFT JOIN users ON proof_sets.updated_by = users.id
													   WHERE
															proof_set_pages.id='{$IDKey}'
															AND proof_set_pages.is_blank='0'");

                    $proof_row = mysql_fetch_assoc($resCheckIfReturned);
                    if ($proof_row && $proof_row['date_checked_in'] != '0000-00-00 00:00:00') {
                        return array("message" => "Proof has already been returned", "user" => " by {$proof_row['username']}.");
                    }

                    if ($card_subject_id)
                        $cs_id_str = "'{$card_subject_id}'";
                    else
                        $cs_id_str = "NULL";

                    $explanation = mysql_real_escape_string($explanation);
                    $isLicensor = (int)$isLicensor;
                    $rootCauseId = (int)$rootCauseId;

                    $to_insert = "INSERT INTO proof_set_page_annotations
                      (annotation, proof_set_page_id, updated_by, dt_added, is_starred, starred_to, card_subject_id, category_id, template_id, retouch_vendor, global_annotation_id, is_system, is_master, is_licensor, root_cause_id, explanation)
                      VALUES ('{$IDVal}', '{$IDKey}', '{$userID}', NOW(), '{$is_starredStr}', '{$starred_toStr}', {$cs_id_str}, '{$category_id}', {$template_id_sql}, {$vendor_id_sql}, {$global_anno_id_sql}, {$is_system}, {$isMaster}, {$isLicensor}, '{$rootCauseId}', '{$explanation}')";

                    mysql_query($to_insert);

                    $mErr = mysql_error();

                    if ($mErr) {
                        error_log("Error saving annotation for psp ({$IDKey}).");
                        error_log($mErr);
                        error_log($to_insert);
                        return array("message" => "Error saving annotation.", "user" => $mErr);
                    }

                    $idOfInsertedRows["annotations"][] = array("id" => mysql_insert_id(), "proof_set_page_id" => $IDKey,
                        "annotation" => $original_anno_format, "starred" => $is_starredStr,
                        "starred_to" => $starred_toStr, "card_subject_id" => $card_subject_id,
                        "category_id" => $category_id, "template_id" => $template_id, "is_master" => $isMaster,
                        "is_licensor" => $isLicensor, "root_cause_id" => $rootCauseId, "explanation" => $explanation,
                        "retouch_vendor" => $retouch_vendor_id,
                        "global_annotation_id" => $global_anno_id);

                    if ($proof_row['status'] == 'A')
                        mysql_query("UPDATE proof_set_pages SET status='R', updated_by={$userID}, status_updated_by={$userID} WHERE id={$IDKey}");
                }
            }
        }

        if ($resolvedId) {
            $resResolved = mysql_query("SELECT * FROM proof_set_page_annotations WHERE id='$resolvedId'");
            $obj = mysql_fetch_object($resResolved);

            if ($obj) {
                mysql_query("INSERT INTO proof_set_annotations_starred SET proof_set_page_id='{$obj->proof_set_page_id}', annotation='{$obj->annotation}', starred_to='{$obj->starred_to}'");
                mysql_query("DELETE FROM proof_set_page_annotations WHERE id='$resolvedId'");
            }
        }

        $mErr = mysql_error();

        if ($mErr) {
            error_log("Error saving annotation.");
            error_log($mErr);
            return false;
        }

        return $idOfInsertedRows;
    }

    public static function resolveStar($resolvedId)
    {
        $resResolved = mysql_query("SELECT * FROM proof_set_page_annotations WHERE id='$resolvedId'");
        $obj = mysql_fetch_object($resResolved);

        mysql_query("INSERT INTO proof_set_annotations_starred SET proof_set_page_id='{$obj->proof_set_page_id}', annotation='{$obj->annotation}', starred_to='{$obj->starred_to}'");
        mysql_query("DELETE FROM proof_set_page_annotations WHERE id='$resolvedId'");
    }

    public static function addNote($annotationId, $note, $changeStatus = true)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
            $name = self::getUserNameFromId($userID);
        } else {
            $userID = '0';
            $name = 'no user found.';
        }

        $note = mysql_real_escape_string("Per {$name}: " . $note);

        mysql_query("INSERT INTO proof_set_page_annotation_notes SET annotation_id='{$annotationId}', note='{$note}', updated_by='{$userID}'");
        $stetAddedId = mysql_insert_id();

        if ($changeStatus) {
            mysql_query("UPDATE proof_set_page_annotations SET is_stetted='1' WHERE id='{$annotationId}'");
            $anno = CardPanelSideAnnotation::get_annotation($annotationId);
            $cps = CardPanelSide::get_card_panel_side($anno->card_panel_id, $anno->card_panel_side, false);
            DashCronAPI::queueRefreshesForProjectCards($cps->project_code, array($cps->topps_card_id), 240);
        }

        $resGetPageRowRes = mysql_query("SELECT
											pspa.id,
											pspa.proof_set_page_id
										 FROM proof_set_page_annotations pspa
										 WHERE
											pspa.proof_set_page_id IN (SELECT pspaa.proof_set_page_id
                                                                       FROM proof_set_page_annotations pspaa
                                                                       WHERE pspaa.id={$annotationId})
										    AND pspa.is_stetted=0");

        if (mysql_num_rows($resGetPageRowRes) == 0 && $changeStatus) {

            $res_get_pg = mysql_query("SELECT
                                            pspa.proof_set_page_id,
											ps.robot_round_letter,
											psp.project_code,
											psp.topps_card_id,
											psp.card_panel_code,
											psp.card_panel_side,
											ps.version
                                       FROM proof_set_page_annotations pspa
                                       INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
                                       INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                       WHERE pspa.id={$annotationId}");

            $row_pg = mysql_fetch_assoc($res_get_pg);

            if (!empty($row_pg['robot_round_letter'])) {
                // if the anno comes from a robot, we need to make sure that annotations don't exist in the root or other robot letters
                $res_cps = mysql_query("SELECT
											pspa.id
										 FROM proof_set_page_annotations pspa
										 INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
                                         INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
										 WHERE
											psp.project_code='{$row_pg['project_code']}'
											AND psp.topps_card_id='{$row_pg['topps_card_id']}'
											AND psp.card_panel_code='{$row_pg['card_panel_code']}'
											AND psp.card_panel_side='{$row_pg['card_panel_side']}'
											AND psp.is_blank=0
										    AND pspa.is_stetted=0
										    AND ps.date_published!='0000-00-00 00:00:00'
										    AND ps.version={$row_pg['version']}
										    AND pspa.id!={$annotationId}");

                if (mysql_num_rows($res_cps) > 0)
                    return $stetAddedId;
            }

            mysql_query("UPDATE proof_set_pages SET status='A', status_updated_by='{$userID}' WHERE id='{$row_pg['proof_set_page_id']}'");
            return "{$stetAddedId}_approve";
        }

        return $stetAddedId;
    }

    public static function getUserNameFromId($id, $specificInfoColumn = 'username')
    {
        $res = mysql_query("SELECT id, username, first_name, last_name, email, company, active FROM users WHERE id={$id}");
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            if ($specificInfoColumn == 'Full Name') {
                return $obj->first_name . " " . $obj->last_name;
            } else {
                return $obj->$specificInfoColumn;
            }
        } else {
            return "";
        }
    }

    public static function deleteNote($noteId)
    {

        mysql_query("DELETE FROM proof_set_page_annotation_notes WHERE id='$noteId'");

        if (mysql_error())
            return false;
        else
            return true;
    }

    public static function request($proofId, $requestText)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        $additionalRequestsTable = new ProofSetAdditionalRequests();

        $new_ = array(
            'proof_set_id' => $proofId,
            'request' => $requestText,
            'updated_by' => $userID
        );

        $new_id = $additionalRequestsTable->insert($new_);
        return $additionalRequestsTable->fetchById($new_id);
    }

    public static function deleteRequest($request_id)
    {
        $additionalRequestsTable = new ProofSetAdditionalRequests();
        $req = $additionalRequestsTable->fetchById($request_id);
        $req->delete();
    }

    public static function editRequest($requestText, $requestId)
    {

        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        mysql_query("UPDATE proof_set_additional_requests SET request='$requestText', updated_by='$userID' WHERE id='$requestId'");
    }

    public static function addressRequest($requestId)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        $additionalRequestsTable = new ProofSetAdditionalRequests();
        $req = $additionalRequestsTable->fetchById($requestId);
        $req->is_addressed = 1;
        $req->addressed_by = $userID;
        $req->addressed_dt = new Zend_Db_Expr("NOW()");
        $req->save();

        return $req;
    }

    public static function deleteAnnotation($annotationID)
    {

        // need to check the annotations table to see if there are annotations remaining.
        // if there are no annotations remaining we will set the status to pending
        $res = mysql_query("SELECT * FROM proof_set_page_annotations WHERE id='$annotationID'");
        $obj = mysql_fetch_object($res);
        $pageSetID = $obj->proof_set_page_id;
        $resPageSetCheck = mysql_query("SELECT * FROM proof_set_page_annotations WHERE proof_set_page_id='$pageSetID'");

        mysql_query("DELETE FROM proof_set_page_annotations WHERE id='$annotationID'");

        if (mysql_num_rows($resPageSetCheck) > 1) {
            // there are still annotations remaining
        } else {
            // there are no annotations remaining and we should set the status to pending
            self::changeStatus($pageSetID, 'P');
            echo 'All annotations have been deleted and the page has been set to pending.';
            return true;
        }

        if (mysql_error()) {
            return false;
        } else {
            echo 'Annotation has been deleted';
            return true;
        }

    }

    // can approve/reject multiple selections
    public static function changeStatus($proofSetPagesIDArr, $statusType, $statusRexOverride = false, $licensor_override = false)
    {
        @session_start();

        if (isset($_SESSION['Login']) && isset($_SESSION['Login']['UserID']))
            $UserID = $_SESSION['Login']['UserID'];
        else
            $UserID = 0;

        if (!is_array($proofSetPagesIDArr))
            $proofSetPagesIDArr = array($proofSetPagesIDArr);

        $annotationsExist = 0;

        if (!$licensor_override && $statusType == 'A') {
            foreach ($proofSetPagesIDArr as $IDKey => $IDVal) {
                if (MiscProof::check_annotations_exist_from_page($IDVal))
                    $annotationsExist = 1;
            }
        }

        if ($annotationsExist != 1 || $statusRexOverride == true) {
            foreach ($proofSetPagesIDArr as $IDKeyUp => $IDValUp) {
                mysql_query("UPDATE proof_set_pages SET status='{$statusType}', updated_by={$UserID}, status_updated_by={$UserID} WHERE id='{$IDValUp}'");
                $lastId = $IDValUp;
            }

            if ($statusRexOverride == true && $statusType == 'R') {
                mysql_query("INSERT INTO proof_set_page_annotations SET proof_set_page_id='$lastId', annotation='Rex Override to Rejected', dt_updated=NOW(), updated_by='{$UserID}', is_addressed='0', dt_added=NOW()");
                return mysql_insert_id();
            }
        } else {
            echo "Please delete annotations before approving.";
            return false;
        }

        if (mysql_error())
            return false;
        else
            return true;
    }

    public static function makeCSV($proofSetID)
    {

        $res = self::getEntireProofSet($proofSetID, true);

        while ($row = mysql_fetch_assoc($res)) {

            $row['ToppsID'] = $row['topps_card_id'];
            $row['Side'] = $row['card_panel_side'];
            $row['Page_Name'] = $row['page_number'];
            $row['Panel_Code'] = $row['card_panel_code'];
            $row['Status'] = $row['status'];

            if ($row['status_updated_by'] != 0) {
                $row['Status'] .= " by: " . self::getUserNameFromId($row['status_updated_by']);
            }

            $resAnnoNote = mysql_query("SELECT note FROM proof_set_page_annotation_notes WHERE annotation_id='{$row['annotation_id']}'");
            $resAnnoComment = mysql_query("SELECT coms.comment, u.username
											FROM proof_set_page_annotation_comments coms
											INNER JOIN users u ON u.id = coms.user_id
											WHERE coms.annotation_id='{$row['annotation_id']}'");

            $row['Annotation'] = $row['annotation'];
            $row['Stet'] = '';
            $row['Comment'] = '';

            if (mysql_num_rows($resAnnoNote) > 0) {
                while ($resAnnoNoteRow = mysql_fetch_assoc($resAnnoNote)) {
                    $row['Stet'] .= $resAnnoNoteRow['note'];
                }
            }

            if (mysql_num_rows($resAnnoComment) > 0) {
                while ($resAnnoCommentRow = mysql_fetch_assoc($resAnnoComment)) {
                    $row['Comment'] .= $resAnnoCommentRow['comment'] . " by " . $resAnnoCommentRow['username'];
                }
            }

            $res2 = mysql_query("SELECT
                                    proof_set_page_annotations.dt_updated,
                                    users.username
                                FROM
                                    proof_set_page_annotations
                                LEFT JOIN
                                    users on proof_set_page_annotations.updated_by = users.id
                                WHERE
                                    proof_set_page_annotations.id='{$row['annotation_id']}'");

            $obj = mysql_fetch_object($res2);

            if (is_object($obj)) {
                $Date = date("F j Y", strtotime($obj->dt_updated));
                $Operator = $obj->username;
                $row = array('Operator' => "$Operator", 'Date' => "$Date") + $row + array('Crop' => '', 'PIP' => '', 'Retouch' => '', 'Data' => '', 'XMPIE' => '');
            } else {
                $row = array('Operator' => "", 'Date' => "") + $row + array('Crop' => '', 'PIP' => '', 'Retouch' => '', 'Data' => '', 'XMPIE' => '');
            }

            unset($row['topps_card_id']);
            unset($row['card_panel_side']);
            unset($row['page_number']);
            unset($row['card_panel_code']);
            unset($row['status']);
            unset($row['annotation']);
            unset($row['proof_sets_id']);
            unset($row['proof_set_pages_id']);
            unset($row['file_name']);
            unset($row['annotation_id']);
            unset($row['is_addressed']);
            unset($row['is_starred']);
            unset($row['starred_to']);
            unset($row['starred_resolved']);
            unset($row['status_updated_by']);

            $array[] = $row;
        }

        $res3 = mysql_query("SELECT
                                proof_set_additional_requests.request,
								users.username
                            FROM proof_set_additional_requests
                            LEFT JOIN users on proof_set_additional_requests.updated_by = users.id
                            WHERE proof_set_additional_requests.proof_set_id={$proofSetID}");

        $array[] = array('Operator' => '');
        $array[] = array('Operator' => '');
        $array[] = array('Operator' => 'Proof Set Notes');

        while ($row2 = mysql_fetch_assoc($res3)) {
            $array[] = array('Operator' => "{$row2['username']} - {$row2['request']}");
        }

        $csvString = self::to_csv($array);
        self::exportToFile($csvString);
    }

    public static function to_csv($array)
    {

        $csv = "";

        ## Grab the first element to build the header
        $arr = array_shift($array);
        $temp = array();

        foreach ($arr as $key => $data) {

            $temp[] = $key;
        }

        //array_splice($temp, 0, 0, "Test");


        $csv = implode(',', $temp) . "\n";

        ## Add the data from the first element
        $csv .= self::to_csv_line($arr);


        ## Add the data for the rest
        foreach ($array as $arr) {
            $csv .= self::to_csv_line($arr);
        }

        return $csv;
    }

    public static function to_csv_line($array)
    {

        $temp = array();
        $position = 0;
        //$temp[] = '""';

        foreach ($array as $key => $elt) {

            if (substr((string)$elt, 0, 1) == '0' && !strpos((string)$elt, '/') && substr((string)$elt, 0, 1) != '') {
                // for leading zeros in excel sheet error
                $elt = "'" . $elt;
            }

            $temp[] = '"' . str_replace('"', '""', $elt) . '"';

            /*if (strpos($elt, '/') && strlen($elt) >= 8 && strlen($elt) <= 10) {
                 // for blank spaces after dates
                 $temp[] = '""';
            }*/
        }
        $temp[] = '""';
        $temp[] = '""';
        $temp[] = '""';
        $temp[] = '""';
        $temp[] = '""';

        $string = implode(',', $temp) . "\n";
        return $string;
    }

    function exportToFile($getCSVString)
    {

        $csvName = date("Ymd-gi");
        $fp = fopen("csv/REVNOTES-{$csvName}.csv", 'w');
        fwrite($fp, $getCSVString);
        fclose($fp);

        //force browser to download file
        header('Content-type: application/pdf');
        header('Content-Disposition: attachment; filename="REVNOTES-' . $csvName . '.csv"');
        echo "csv/REVNOTES-{$csvName}.csv";
        return true;
    }


    public static function getEntireProofSet($proofSetID, $showAll = false, $proofSetPagesID = false)
    {

        if ($showAll == true)
            $groupBy = '';
        else
            $groupBy = 'GROUP BY proof_set_pages.page_number';

        if ($proofSetPagesID == true)
            $proofPagesIDWhere = " AND proof_set_pages.id='$proofSetPagesID' ";
        else
            $proofPagesIDWhere = '';

        if ($showAll == true || $proofSetPagesID == true) {
            $join = "LEFT JOIN proof_set_page_annotations ON proof_set_pages.id = proof_set_page_annotations.proof_set_page_id";
        } else {
            $join = "LEFT JOIN proof_set_page_annotations ON (proof_set_pages.id = proof_set_page_annotations.proof_set_page_id
                                                             AND proof_set_page_annotations.id = (SELECT proof_set_page_annotations.id FROM proof_set_page_annotations
                                                                                                  WHERE proof_set_pages.id = proof_set_page_annotations.proof_set_page_id
                                                                                                  ORDER BY proof_set_page_annotations.id DESC LIMIT 1))";
        }

        $query = "  SELECT
                        proof_sets.id AS proof_sets_id,
                        proof_sets.file_name,
                        proof_sets.file_path,
                        proof_sets.licensor_num,
                        pst.name AS proof_set_type_name,
                        proof_set_pages.id AS proof_set_pages_id,
                        proof_set_pages.topps_card_id,
                        proof_set_pages.card_panel_side,
                        proof_set_pages.page_number,
                        proof_set_pages.card_panel_code,
                        proof_set_pages.status,
						proof_set_pages.project_code,
						proof_set_pages.version,
						proof_set_pages.status_updated_by,
						proof_set_pages.common,
						proof_set_pages.alternate,
						proof_set_pages.card_panel_id,
                        proof_set_page_annotations.id AS annotation_id,
                        proof_set_page_annotations.annotation,
                        proof_set_page_annotations.is_addressed,
                        proof_set_page_annotations.is_starred,
                        proof_set_page_annotations.starred_to,
						proof_set_page_annotations.starred_resolved,
						proof_set_page_annotations.is_ok_with_corx,
						proof_set_page_annotations.card_subject_id,
						proof_set_page_annotations.global_annotation_id,
						proof_set_page_annotations.updated_by AS annotation_updated_by,
						proof_set_page_annotations.is_system,
						proof_set_page_annotations.is_master,
						proof_set_page_annotations.is_licensor,
						proof_set_page_annotations.root_cause_id,
						proof_set_page_annotations.explanation,
						temps.name AS template_name,
						u_anno.first_name AS updated_by_first_name,
						u_anno.last_name AS updated_by_last_name,
						u_status.username AS status_updated_by_username,
                        cat.name AS category_name,
                        cat.full_path_name,
                        vendors.company AS retouch_vendor_name,
                        cat.id AS category_id,
                        cp.subset_panel_id
                    FROM proof_sets
                    INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
                    INNER JOIN proof_set_types pst ON proof_sets.proof_set_type = pst.id
                    {$join}
                    LEFT JOIN users u_status ON proof_set_pages.status_updated_by = u_status.id
                    LEFT JOIN users u_anno ON proof_set_page_annotations.updated_by = u_anno.id
                    LEFT JOIN proof_set_page_annotation_categories cat ON cat.id = proof_set_page_annotations.category_id
                    LEFT JOIN card_panels cp ON proof_set_pages.card_panel_id = cp.id
                    LEFT JOIN proof_set_page_annotation_templates temps ON proof_set_page_annotations.template_id = temps.id
                    LEFT JOIN vendors ON proof_set_page_annotations.retouch_vendor = vendors.id
                    WHERE
                        proof_sets.id={$proofSetID}
						AND proof_set_pages.is_blank=0
                    $proofPagesIDWhere
                    $groupBy
                    ORDER BY
                        proof_set_pages.topps_card_id,
                        proof_set_pages.card_panel_code,
                        proof_set_pages.card_panel_side,
                        proof_set_pages.status";

        $res = mysql_query($query);

        if (mysql_error() || mysql_num_rows($res) == 0)
            return false;
        else
            return $res;
    }

    public static function getpageStatus($proofSetPagesID)
    {

        $res = mysql_query("SELECT * FROM proof_set_pages
                                     WHERE id='$proofSetPagesID' LIMIT 1");

        $obj = mysql_fetch_object($res);
        $status = $obj->status;

        return $status;
    }

    public static function checkAnnotationExists($proofSetPagesID)
    {

        $res = mysql_query("SELECT card_panel_id, card_panel_side FROM proof_set_page_annotations
                            WHERE proof_set_page_id={$proofSetPagesID}");

        if (mysql_num_rows($res) > 0) {
            return 'exists';
        } else {
            return 'doesnotexist';
        }
    }

    public static function buildSingleRow($res)
    {

        $tbodyInner = '';

        while ($row = mysql_fetch_assoc($res)) {

            if ($row['status'] == 'P') {
                $image = "<img title='Cycle Status' class='image' src='../images/yellow_ex.png'/>";
                $undecided = "class='undecided'";
            } else if ($row['status'] == 'A') {
                $image = "<img title='Cycle Status' class='image' src='../images/green_check.gif'/>";
                $undecided = '';
            } else {
                $image = "<img title='Cycle Status' class='image' src='../images/red_x.png'/>";
                $undecided = '';
            }

            $resNumberAnnotations = mysql_query("SELECT * FROM proof_set_page_annotations
                                                             WHERE proof_set_page_id='{$row['proof_set_pages_id']}'");


            if (mysql_num_rows($resNumberAnnotations) > 1)
                $showAllButton = "<a href='#' class='get_all_annotations_card_side'>Expand</a>";
            else
                $showAllButton = '';


            $annotationValue = $row['annotation'];

            if ($annotationValue == '') {
                $annotationValue = "<span class='light'>No annotations entered</span>";
                $deleteButton = '';
            } else {
                $annotationValue = "{$annotationValue}";
                $deleteButton = "<a href='#' title='Delete Annotation' class='deleteAnnotation'><img class='{$row['annotation_id']}' src='../images/icons/trash.png' alt='Delete Annotation'/></a>";
            }

            $tbodyInner .= "<tr id='{$row['proof_set_pages_id']}'>
                      <td><input $undecided type='checkbox'/></td>
                      <td>{$image}</td>
                      <td>{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}-{$row['page_number']}</td>
                      <td>{$deleteButton}{$annotationValue}{$showAllButton}</td>
                      <td>
                        <a href='#' title='Add Annotation' class='showAnnotationBox'><img src='../images/grey_plus.png' alt='Add Annotation'/></a>
                      </td>
                    </tr>";
        }

        return $tbodyInner;
    }

    public static function assignProof($proofSetID, $userID, $fileName = '', $isBeingReturned = false, $usernameAssigning = '', $is_licensor = false, $pace_num = null)
    {
        mysql_query("UPDATE  proof_sets
                     SET assigned_to='{$userID}'
                     WHERE id={$proofSetID}");

        @session_start();
        if (isset($_SESSION['Login']['UserID']))
            $UserIDOfSenderTest = $_SESSION['Login']['UserID'];
        else
            $UserIDOfSenderTest = 68;

        mysql_query("INSERT INTO proof_assignment_log SET assigned_to='{$userID}', proof_set_id='{$proofSetID}', assigned_by='{$UserIDOfSenderTest}'");

        $res = mysql_query("SELECT * FROM users WHERE id='{$userID}'");
        $additional_requests = "";
        $is_imposition = false;
        $num_additional_requests = 0;
        $is_scatter = false;
        $is_approved_w_corx = false;
        $proof_set_project = null;
        $ps_version = null;
        $card_panel_side_ps = null;
        $project_id_ps = null;

        $resGetFileName = mysql_query("SELECT
                                        ps.file_name,
                                        psp.project_code,
                                        ps.imposition_id,
                                        ps.approved_with_corrections,
                                        ps.version,
                                        pst.name AS proof_set_type_name,
                                        (SELECT COUNT(*)
                                          FROM proof_set_pages psp_in
                                          INNER JOIN proof_set_page_annotations pspa_in ON psp_in.id = pspa_in.proof_set_page_id
                                          WHERE
                                             psp_in.proof_set_id={$proofSetID}
                                             AND psp_in.is_blank=0
                                             AND pspa_in.is_ok_with_corx=1) AS num_approved_with_corx
                                       FROM proof_sets ps
                                       LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                       LEFT JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                       WHERE
                                        ps.id='{$proofSetID}'
                                        AND psp.is_blank='0'
                                       LIMIT 1");

        $objGetFileName = mysql_fetch_object($resGetFileName);

        if (is_object($objGetFileName)) {
            $fileName = $objGetFileName->file_name;
            $proof_set_project = $objGetFileName->project_code;
            $is_approved_w_corx = ($objGetFileName->approved_with_corrections == 1) ? true : false;
            $num_approved_w_corx = $objGetFileName->num_approved_with_corx;
            if (!empty($objGetFileName->imposition_id)) {
                $is_imposition = true;
            }

            if ($objGetFileName->proof_set_type_name === 'scatter') {
                $is_scatter = true;
            }

            $ps_version = $objGetFileName->version;

            $res_project_id = mysql_query("SELECT id FROM projects WHERE code='{$proof_set_project}'");
            $row_project_id = mysql_fetch_assoc($res_project_id);
            if ($row_project_id) $project_id_ps = $row_project_id['id'];
        }

        $res_additional = mysql_query("SELECT psar.*, u.username
                                       FROM proof_set_additional_requests psar
                                       INNER JOIN users u ON psar.updated_by = u.id
                                       WHERE
                                           psar.proof_set_id={$proofSetID}
                                           AND psar.is_addressed = 0");
        $num_additional_requests = mysql_num_rows($res_additional);
        if ($num_additional_requests > 0) {
            $additional_req_label = ($is_imposition) ? 'Imposition Annotations' : 'Additional Requests';
            $additional_requests .= "<br/><br/><b>{$additional_req_label}</b> <br/>\n";
            while ($add_row = mysql_fetch_assoc($res_additional)) {
                $additional_requests .= "Per <b>{$add_row['username']}</b>: {$add_row['request']} <br/>\n";
            }
        }

        if (mysql_num_rows($res) > 0) {
            $obj = mysql_fetch_object($res);

            if (is_object($obj)) {
                $username = $obj->username;
                $fname = $obj->first_name;
                $user_subscribing_to = $obj->id;
                $lname = $obj->last_name;
                $email = $obj->email;
                $name = $fname . " " . $lname;
                $message = "<html><head></head><body>";
                $usernameAssigning = trim($usernameAssigning);

                if ($isBeingReturned && !empty($usernameAssigning)) {
                    $message .= "Hello {$fname} {$lname},<br><br>";
                    $message .= "{$usernameAssigning} has just returned {$fileName}.<br/><br/>";

                    if (!empty($pace_num)) {
                        $message .= "ePace job part: {$pace_num}<br/><br/>";
                    }

                    if (!$is_imposition && !$is_licensor && !$is_scatter) {
                        require_once("../ProofReviewCenter/class.Proof.php");
                        require_once("../ProofReviewCenter/class.AnnotationCenter.php");

                        set_time_limit(500);
                        ini_set("memory_limit", "1G");
                        ini_set("max_execution_time", "500");

                        try {
                            $proof_o = Proof::load($proofSetID);
                            $proof_o->get_proofed_by(false, 1);
                            $anno_center = new AnnotationCenterSubsetBoard($proof_o->project_id, "{$proof_o->proof_by}_{$proof_o->proof_by_ident}", $proof_o->card_panel_code, $proof_o->card_panel_side);
                            $anno_center->get_all_card_panel_sides();
                            $anno_center->get_statistics();
                            $card_panel_side_ps = $proof_o->card_panel_side;

                            if ($anno_center->num_rejected)
                                $rejectedDisp = "<span style='color: red;'>{$anno_center->num_rejected}</span>";
                            else
                                $rejectedDisp = $anno_center->num_rejected;

                            if ($anno_center->num_never_proofed)
                                $neverProofedDisp = "<span style='color: red;'>{$anno_center->num_never_proofed}</span>";
                            else
                                $neverProofedDisp = $anno_center->num_never_proofed;

                            $message .= "<u>Group Stats</u><br/><br/>";
                            $message .= "<b>Total CPS</b>: {$anno_center->num_panel_sides}<br/>";
                            $message .= "<b>Undecided</b>: {$anno_center->num_pending}<br/>";
                            $message .= "<b>Approved</b>: {$anno_center->num_approved}<br/>";
                            $message .= "<b>Rejected</b>: {$rejectedDisp}<br/>";
                            $message .= "<b>Never Proofed</b>: {$neverProofedDisp}<br/>";
                            $message .= "<b>Inactive</b>: {$anno_center->num_inactive}<br/>";
                            $message .= "<b>Add'l Req</b>: {$num_additional_requests}<br/>";
                            $message .= "<br/><br/>";
                        } catch (Exception $e) {
                            error_log($e);
                        }
                    }
                } else {
                    $message .= "Hello {$fname} {$lname},<br><br>";
                    $message .= "You have just been assigned a proof for review.<br><br>";
                    if (!$isBeingReturned && !empty($proof_set_project) && isset($user_subscribing_to) && !empty($user_subscribing_to))
                        self::sendToUserProjectNotifiers($proofSetID, $user_subscribing_to, $proof_set_project);
                }

                if ($is_licensor)
                    $message .= "<br/>This is a licensor proofset. <br/>";

                if ($is_approved_w_corx)
                    $message .= "Annotations ({$num_approved_w_corx}) in this proofset were marked approved with corrections. <br/><br/>";

                if ($isBeingReturned) {
                    //$message .= "<a href='" . URL_APPLICATION_BASE . "ProofReviewCenter/getProofSetAnnotations.php?id={$proofSetID}'>Clicking here</a>";
                    $message .= "View the annotation center by <a href='" . URL_APPLICATION_BASE . "Dashboard/routing.php?goto_anno_center_from_ps_id={$proofSetID}'>Clicking here</a>";
                } else {
                    $message .= "Please visit the proof review center by ";
                    $message .= "<a href='" . URL_APPLICATION_BASE . "ProofReviewCenter/proofReviewCenter.php?id={$proofSetID}'><b>Clicking Here</b></a>";
                }

                if ($is_imposition && $isBeingReturned) {
                    $total_accepted = 0;
                    $total_rejected = 0;
                    $total_inactive = 0;

                    $res_impo = mysql_query("SELECT
                                                psp.status,
                                                psp.common,
                                                ca.active
                                             FROM proof_set_pages psp
                                             LEFT JOIN card_panels cp ON psp.card_panel_id = cp.id
                                             LEFT JOIN cards ca ON cp.card_id = ca.id
                                             WHERE
                                                psp.proof_set_id={$proofSetID}
                                                AND psp.is_blank=0");

                    while ($row_impo_stats = mysql_fetch_assoc($res_impo)) {
                        if (empty($row_impo_stats['common']) && empty($row_impo_stats['active'])) {
                            $total_inactive++;
                        } else {
                            if ($row_impo_stats['status'] === 'A')
                                $total_accepted++;
                            else if ($row_impo_stats['status'] === 'R')
                                $total_rejected++;
                        }
                    }

                    if ($total_rejected)
                        $rejectedDisp = "<span style='color: red;'>{$total_rejected}</span>";
                    else
                        $rejectedDisp = $total_rejected;

                    $message .= "<br/><br/>";
                    $message .= "<b>Group Status</b> <br/><br/>";
                    $message .= "Approved: {$total_accepted} <br/>";
                    $message .= "Rejected: {$rejectedDisp} <br/>";
                    $message .= "Inactive: {$total_inactive} <br/>";
                    if ($num_additional_requests > 0) {
                        $message .= "<b style='color: red;'>Add'l Req: {$num_additional_requests}</b>";
                    } else {
                        $message .= "Add'l Req: {$num_additional_requests}";
                    }
                }

                $licensor_message = '';

                if ($isBeingReturned && !$is_licensor && !$is_scatter
                    && (($ps_version && $ps_version > 1)
                        || $is_imposition)) {
                    $subsets_in_proof = Proof::get_subsets_in_proof($proofSetID);

                    if (count($subsets_in_proof)) {
                        $licensor_approved = 0;
                        $licensor_approved_w_corx = 0;
                        $licensor_rejected = 0;
                        $licensor_unsubmitted = 0;
                        $licensor_pending = 0;

                        $show_front = false;
                        $show_back = false;

                        $sides_in_proof = Proof::get_sides_in_proof($proofSetID);

                        foreach ($sides_in_proof as $side_in_proof) {
                            if ($side_in_proof === 'F')
                                $show_front = true;
                            else if ($side_in_proof === 'B')
                                $show_back = true;
                        }

                        if ($show_back || $show_front) {
                            $licensor_subset_breakdown = '';

                            foreach ($subsets_in_proof as $subset_in_proof) {
                                $subset_in_proof->get_licensor_schedules();

                                if ($show_front) {
                                    if ($subset_in_proof->licensor_schedules['front']->status == 'US')
                                        $licensor_unsubmitted++;
                                    else if ($subset_in_proof->licensor_schedules['front']->status == 'S')
                                        $licensor_pending++;
                                    else if ($subset_in_proof->licensor_schedules['front']->status == 'AC')
                                        $licensor_approved_w_corx++;
                                    else if ($subset_in_proof->licensor_schedules['front']->status == 'A')
                                        $licensor_approved++;
                                    else if ($subset_in_proof->licensor_schedules['front']->status == 'RR')
                                        $licensor_rejected++;

                                    $stat_disp = LicensorSchedule::$status_displays[$subset_in_proof->licensor_schedules['front']
                                        ->status]['long'];

                                    $licensor_subset_breakdown .= "{$subset_in_proof->name} :: Front :: {$stat_disp} <br/>";
                                }

                                if ($show_back) {
                                    if ($subset_in_proof->licensor_schedules['back']->status == 'US')
                                        $licensor_unsubmitted++;
                                    else if ($subset_in_proof->licensor_schedules['back']->status == 'S')
                                        $licensor_pending++;
                                    else if ($subset_in_proof->licensor_schedules['back']->status == 'AC')
                                        $licensor_approved_w_corx++;
                                    else if ($subset_in_proof->licensor_schedules['back']->status == 'A')
                                        $licensor_approved++;
                                    else if ($subset_in_proof->licensor_schedules['back']->status == 'RR')
                                        $licensor_rejected++;

                                    $stat_disp = LicensorSchedule::$status_displays[$subset_in_proof->licensor_schedules['back']
                                        ->status]['long'];

                                    $licensor_subset_breakdown .= "{$subset_in_proof->name} :: Back :: {$stat_disp} <br/>";
                                }
                            }

                            if ($project_id_ps)
                                $licensor_link = "<a style='font-size: 10px;' href='" . URL_APPLICATION_BASE . "Dashboard/ToppsLicensorsSchedule.php?project_id={$project_id_ps}'>View Status</a>";
                            else
                                $licensor_link = '';

                            if ($licensor_rejected)
                                $rejectedDisp = "<span style='color: red;'>{$licensor_rejected}</span>";
                            else
                                $rejectedDisp = $licensor_rejected;

                            $licensor_message = "
                                <br/><br/>
                                <b>Licensor Subset Status</b> {$licensor_link} <br/><br/>
                                Approved: {$licensor_approved} <br/>
                                Approved w/ corx: {$licensor_approved_w_corx} <br/>
                                Rejected: {$rejectedDisp} <br/>
                                Unsubmitted: {$licensor_unsubmitted} <br/>
                                Pending: {$licensor_pending} <br/><br/>
                                {$licensor_subset_breakdown}
                                <br/><br/>
                            ";
                        }
                    }
                }

                $message .= $licensor_message;
                $message .= $additional_requests;
                $message .= "<br/><br/> {$UserIDOfSenderTest}";

                $message .= "</body></html>";

                require_once('Zend/Mail.php');
                require_once('Zend/Mail/Transport/Smtp.php');
                // Create transport
                $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
                Zend_Mail::setDefaultTransport($transport);

                $mail = new Zend_Mail();
                if (TCF_APP_ENV === 'PROD') {
                    if (!$is_licensor || !$isBeingReturned)
                        $mail->addTo($email, $name);

                    if ($isBeingReturned) {
                        if ($is_imposition) {
                            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
                        }

                        if (!$is_licensor) {
                            $res_ps_has_rejected = mysql_query(
                                "SELECT psp.id
                                 FROM proof_set_pages psp
                                 WHERE
                                    psp.proof_set_id={$proofSetID}
                                    AND psp.is_blank=0
                                    AND psp.status='R'");

                            if (mysql_num_rows($res_ps_has_rejected)) {
                                $mail->addTo("mschuetz@rex3.com", "Michael Schuetz");
                            }
                        }
                    }

                    $mail->addCc('prooftracker@topps.com');
                } else {
                    $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
                }

                $mail->setFrom("noreply@rex3.com", "Proof Review Assignment");

                if ($is_scatter)
                    $extra_subject = "Scatter ";
                else if ($is_imposition)
                    $extra_subject = "Imposed ";
                else
                    $extra_subject = "";

                if ($isBeingReturned)
                    $mail->setSubject("{$extra_subject}Proof Returned: {$fileName}");
                else
                    $mail->setSubject("Proof Assigned to You: {$fileName}");

                $mail->setBodyHtml($message);

                try {
                    $mail->send();
                } catch (Exception $e) {
                    error_log($e);
                    $notT = new Notifications();
                    $notT->createFromZendMail($mail);
                }
            }
        }

        return true;
    }

    public static function sendToUserProjectNotifiers($proof_set_id, $user_subscribing_to, $project_subscribing_to)
    {
        $resProjectSubbedTo = mysql_query("SELECT code, id FROM projects WHERE code='{$project_subscribing_to}'");
        if (mysql_num_rows($resProjectSubbedTo) == 0) {
            return;
        }
        $resProof = mysql_query("SELECT file_name FROM proof_sets WHERE id='{$proof_set_id}'");
        $proof_set = mysql_fetch_assoc($resProof);
        $project_subbed_to = mysql_fetch_assoc($resProjectSubbedTo);
        $project_subscribing_to = $project_subbed_to['id'];

        $res = mysql_query("SELECT
								u.email,
								u.first_name,
								u.last_name,
								u.username,
								u.id
							FROM proof_assignment_subscriptions pas
							INNER JOIN users u ON u.id = pas.user_id
							WHERE
								pas.user_subscribing_to='{$user_subscribing_to}'
								AND pas.project_subscribing_to='{$project_subscribing_to}'");

        if (mysql_num_rows($res) == 0) {
            return;
        }
        $resUserSubbedTo = mysql_query("SELECT first_name, last_name FROM users WHERE id='{$user_subscribing_to}'");
        $user_subbed_to = mysql_fetch_assoc($resUserSubbedTo);
        while ($user_to_send_to = mysql_fetch_assoc($res)) {

            $message = "<html><head></head><body>";

            $message .= "{$user_subbed_to['first_name']} {$user_subbed_to['last_name']} was just assigned this proofset: {$proof_set['file_name']}<br><br>";
            //$message .= "Hello {$user_to_send_to['first_name']} {$user_to_send_to['last_name']},<br><br>";
            $message .= "You are receiving this email because you are subscribed to {$user_subbed_to['first_name']} {$user_subbed_to['last_name']} :: {$project_subbed_to['code']}. <br><br>
						<a href=\"http://toppscardfactory.rex3.com/ProofReviewCenter/proofReviewCenter.php?id={$proof_set_id}\">Click here</a> to view the proof set. <br/><br/>
						<a href=\"http://toppscardfactory.rex3.com/Messaging/proof_subscriptions.php\">Click here</a> to change your proof subscriptions.";

            if (TCF_APP_ENV != 'PROD' && $user_to_send_to['username'] != "krio")
                exit(); // if in dev don't send to topps

            $message .= "</body></html>";
            require_once('Zend/Mail.php');
            require_once('Zend/Mail/Transport/Smtp.php');
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            $mail->addTo($user_to_send_to['email'], $user_to_send_to['username']);
            $mail->setFrom("noreply@rex3.com", "Proof Notifier");
            $mail->setSubject("Proof Subscription Assignment Change");
            $mail->setBodyHtml($message);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }
    }

    public static function hasProofBeenReturned($proofSetId)
    {
        $res = mysql_query("SELECT date_checked_in FROM proof_sets WHERE id='{$proofSetId}' LIMIT 1");
        $row = mysql_fetch_assoc($res);

        if ($row['date_checked_in'] === "0000-00-00 00:00:00") {
            return false;
        } else {
            return true;
        }
    }

    public static function returnProofToRexCheck($proofSetID, $is_licensor = false, $is_scatter = false,
                                                 $is_subset = false, $round = null, $is_impo = false,
                                                 $ignore_unlocked_images = false)
    {
        /**
         * @var $cps_with_open_annos_in_ps CardPanelSide[]
         */
        $cps_with_open_annos_in_ps = array();

        $unlocked_images_in_ps = array();
        $subsets_in_proof = array();
        $boards_in_proof = array();
        $first_subset_in_proof = null;
        $first_side_in_proof = null;
        $first_panel_code_in_proof = null;
        $proof_has_rejections = null;

        $res = mysql_query("SELECT
                                proof_set_pages.id,
                                proof_set_pages.status,
                                proof_set_page_annotations.id AS annotation_id,
                                proof_set_page_annotations.annotation,
                                proof_set_page_annotations.is_starred,
                                proof_set_pages.topps_card_id,
                                proof_set_pages.card_panel_side,
                                proof_set_pages.card_panel_code,
                                proof_set_pages.common,
                                proof_set_pages.card_panel_id
                            FROM proof_set_pages
                            LEFT JOIN proof_set_page_annotations ON proof_set_pages.id = proof_set_page_annotations.proof_set_page_id
                            WHERE
                                proof_set_pages.proof_set_id={$proofSetID}
								AND proof_set_pages.is_blank=0");

        $hasBeenReturnedBool = self::hasProofBeenReturned($proofSetID);

        if ($hasBeenReturnedBool || mysql_num_rows($res) == 0) {
            return "already_returned";
        }

        while ($row = mysql_fetch_assoc($res)) {
            if ($row["is_starred"] == '1') {
                return "starred";
            }

            if ($row['status'] === 'R') {
                $proof_has_rejections = true;
            }

            if (!$first_side_in_proof) $first_side_in_proof = $row['card_panel_side'];
            if (!$first_panel_code_in_proof) $first_panel_code_in_proof = $row['card_panel_code'];

            if ($row['status'] === 'P' && !$is_scatter) {
                // if there are pages with a status of pending, do not let the proof be returned
                return "pending_page_decision";
            }

            if (!$is_licensor) {
                if (!empty($row['common'])) {
                    if ($row['status'] === 'R' && empty($row['annotation_id'])) {
                        // rejected cards must have annotations
                        return "rejected_cards_no_annotations";
                    }

                    if ($row['status'] === 'A' && !empty($row['annotation_id'])) {
                        $anno_o = CardPanelSideAnnotation::get_annotation($row['annotation_id']);

                        if ($anno_o->status === 'open') {
                            // approved cards cannot have annotations
                            return "approved_cards_no_annotations";
                        }
                    }

                    if (!$first_subset_in_proof) {
                        try {
                            $proof_o = Proof::load($proofSetID);

                            $proof_o->get_proofed_by(false, 1);

                            if (!count($proof_o->card_panel_sides) && $proof_o->is_common_proof()) {
                                $proof_o->get_proofed_by(true, 1);
                            }

                            if ($proof_o->proof_by_ident) {
                                $first_subset_in_proof = $proof_o->proof_by_ident;
                            }
                        } catch (Exception $e) {
                            error_log($e);
                        }
                    }
                } else {
                    $cps__ = CardPanelSide::get_card_panel_side($row['card_panel_id'], $row['card_panel_side']);
                    $subsets_in_proof[$cps__->subset_id] = true;

                    if ($cps__->proof_by_board && $cps__->board) {
                        $boards_in_proof[$cps__->board] = true;
                    }

                    if (!$first_subset_in_proof) $first_subset_in_proof = $cps__->subset_id;

                    if ($is_scatter && $row['status'] === 'P') {
                        $is_ripped = ScatterCreator::get_ripped_val_from_rdm(null, $cps__->subset_panel_id, $cps__->topps_card_id);

                        if ($is_ripped == 1) {
                            return "scatter_ripped";
                        }
                    }

                    // if a card is inactive, let them do whatever they want to it. per task 651
                    if ($row['status'] === 'R' && !$cps__->has_open_annotations && $cps__->card_active) {
                        // rejected cards must have annotations
                        return "rejected_no_annos";
                    }

                    if ($row['status'] === 'A' && $cps__->has_open_annotations && $cps__->card_active) {
                        // approved cards cannot have annotations
                        return "approved_with_annos";
                    }

                    if ($cps__->has_open_annotations) {
                        $cps_with_open_annos_in_ps[] = $cps__;
                    }

                    if ($cps__->card_active && !$ignore_unlocked_images) {
                        $res_has_unlocked_images = mysql_query("SELECT ci.image_name
							FROM card_images ci
							WHERE
								ci.card_panel_id = {$row['card_panel_id']}
								AND ci.card_panel_side = '{$row['card_panel_side']}'
								AND ci.locked_for_retouching = 0");

                        while ($row_has_unlocked_images = mysql_fetch_assoc($res_has_unlocked_images)) {
                            $unlocked_images_in_ps[] = $row_has_unlocked_images['image_name'];
                        }
                    }
                }
            }
        }

        $unlocked_images_in_ps = array_unique($unlocked_images_in_ps);

        if (count($unlocked_images_in_ps) > 0) {
            return array(
                'type' => 'unlocked_image',
                'message' => implode(', ', $unlocked_images_in_ps)
            );
        }

        if (count($cps_with_open_annos_in_ps) > 0) {
            foreach ($cps_with_open_annos_in_ps as $cps_) {
                $cps_->unaddress_open_addressed_annos();
            }
        }

        @session_start();

        if (isset($_SESSION['Login']['UserID'])) {
            $UserID = $_SESSION['Login']['UserID'];
        } else {
            $UserID = 68;
        }

        mysql_query("UPDATE
                        proof_sets
                     SET
                        date_checked_in=NOW(),
                        assigned_to='0',
                        updated_by='{$UserID}',
						checked_in_by='{$UserID}'
                     WHERE
                        id={$proofSetID}");

        $resGetName = mysql_query("SELECT first_name, last_name FROM users WHERE id='{$UserID}'");
        $usernamerow = mysql_fetch_assoc($resGetName);
        $userNameAssigning = $usernamerow['first_name'] . " " . $usernamerow['last_name'];

        $getProjectCodeObj = Proof::load($proofSetID);
        $getProjectCodeObj->get_proofed_by(false, 1);

        $GLOBALS['returned_proof_object'] = $getProjectCodeObj;

        $fileNameArr = explode("_", $getProjectCodeObj->file_name);

        $res2 = mysql_query("SELECT * FROM projects WHERE code='{$fileNameArr[0]}'");
        $obj = mysql_fetch_object($res2);

        if (is_object($obj)) {
            $rexCoordinator = $obj->production_coordinator;

            if (is_numeric($rexCoordinator)) {
                $rexCoordinatorId = $rexCoordinator;
            } else {
                $rexCoordinatorId = '0';
            }

            if ($is_impo) {
                $pace_num = '';

                if ($getProjectCodeObj->imposition_id) {
                    $impoJobPartRes = mysql_query("SELECT job_part FROM pace_job_parts WHERE imposition_id={$getProjectCodeObj->imposition_id}");
                    $impoJobPartRow = mysql_fetch_assoc($impoJobPartRes);

                    if ($impoJobPartRow) {
                        $pace_num = $impoJobPartRow['job_part'];
                    }
                }
            } else if ($getProjectCodeObj->proof_by === 'board') {
                $pace_num = ProofGroups::get_pace_num($obj->id, null, $getProjectCodeObj->proof_by_ident);
            } else {
                $pace_num = ProofGroups::get_pace_num($obj->id, $getProjectCodeObj->proof_by_ident);
            }

            self::assignProof($proofSetID, $rexCoordinatorId, $getProjectCodeObj->file_name, true, $userNameAssigning, $is_licensor, $pace_num);
        }

        if ($is_licensor) {
            return 'licensor';
        }

        foreach ($subsets_in_proof as $subId_ => $eee) {
            DashCronAPI::create_refresh_queue_entry_by_subset($subId_, false, 200, false);
        }

        foreach ($boards_in_proof as $boardNum__ => $eee) {
            DashCronAPI::create_refresh_queue_entry_by_board($getProjectCodeObj->project_id, $boardNum__, 200, false);
        }

        if ($is_impo) {
            DashCronAPI::create_refresh_queue_entry_by_project($getProjectCodeObj->project_id, 200, false);
        }

        if ($is_scatter) {
            $pages_not_ripped = ScatterCreator::get_pages_in_proof_not_ripped($proofSetID);

            foreach ($pages_not_ripped as $pagenr) {
                mysql_query("UPDATE proof_set_pages SET is_blank = 1 WHERE id = {$pagenr['id']}");
            }
        }

        if ($first_subset_in_proof && $first_side_in_proof && $round && ($is_subset || $is_impo || $getProjectCodeObj->proof_by === 'board')) {
            $first_side_in_proof_disp = ($first_side_in_proof === 'F') ? 'front' : 'back';
            $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
            $tdsRowsClass = new ToppsDailyScheduleRows();
            $subsetsClass = new Subsets();
            $subset_o = $subsetsClass->fetchById($first_subset_in_proof);
            $tds_row = null;

            if ($getProjectCodeObj->proof_by === 'board') {
                $tds_row = $tdsRowsClass->fetchByGroup($getProjectCodeObj->project_id, null, null, null, $getProjectCodeObj->proof_by_ident);
            } else if ($is_subset) {
                if ($subset_o) {
                    $tds_row = $tdsRowsClass->fetchByGroup($subset_o->getComponent()->getProject()->id, $first_subset_in_proof);
                }
            } else if ($is_impo && $subset_o) {
                $tds_row = $tdsRowsClass->fetchByGroup($subset_o->getComponent()->getProject()->id, null, $getProjectCodeObj->imposition_id);
            }

            if ($tds_row) {
                $panel_specific = '';

                if ($first_panel_code_in_proof && $first_panel_code_in_proof !== 'A' && !$is_impo) {
                    $panel_specific = " ({$first_panel_code_in_proof})";
                }

                $tdsCellsClass = new ToppsDailyScheduleCells();
                $tdsColumnsClass = new ToppsDailyScheduleColumns();
                $column = $tdsColumnsClass->fetchByName($first_side_in_proof_disp);
                $tdsCell = $tdsCellsClass->fetchByRowIdAndColumnId($tds_row->id, $column->id);
                $userNotesInCell = $tdsCell->get_cell_parts('ToppsDailyScheduleCellPartsUser');

                foreach ($userNotesInCell as $userNoteInCell) {
                    if (strpos($userNoteInCell->value, "{$panel_specific} returned: CSR action required") !== false) {
                        $userNoteInCell->is_hidden = 1;
                        $userNoteInCell->save();
                    }
                }

                if ($proof_has_rejections) {
                    $tdsCellPartsUserClass->insertNoteFor(
                        $tds_row,
                        $first_side_in_proof_disp,
                        $UserID,
                        "R{$round}{$panel_specific} returned: CSR action required",
                        'ba3740'
                    );

                    $tds_row->forceUnhide($first_side_in_proof_disp . '_approved');
                }
            }

            if ($proof_has_rejections && ($is_subset || $getProjectCodeObj->proof_by === 'board')) {
                if ($is_subset) {
                    $priorityGroupType = 'subset';
                    $priorityGroupId = $first_subset_in_proof;
                } else {
                    $priorityGroupType = 'board';
                    $priorityGroupId = $getProjectCodeObj->proof_by_ident;
                }

                /*activateIfReturnedRejected($getProjectCodeObj->project_id, $priorityGroupType,
                    $priorityGroupId, $first_side_in_proof, $UserID);*/
            }
        }

        return true;
    }

    public static function buildRows(&$res, $specificCard = false, $showAll = false, $showAddressBox = false)
    {
        $tbodyInner = '';
        if (mysql_num_rows($res) == 0) return false;
        @session_start();
        $current_user_id = $_SESSION['Login']['UserID'];

        $annoNum = 1;
        $prevID = '';
        $annotationsColumn = '';

        while ($row = mysql_fetch_assoc($res)) {

            $updated_by_initial = substr($row['updated_by_first_name'], 0, 1);
            $updated_by_str = "{$updated_by_initial}. {$row['updated_by_last_name']}";

            if ($prevID != $row['proof_set_pages_id'])
                $annoNum = 1;

            $is_common = (empty($row['common'])) ? false : true;
            $subset_nm = "";
            $subset_id = null;
            $card_id = null;
            $is_pickup_card_text = '';
            $add_class_multi = '';
            $subject_name = '';
            $cat_disp = '';
            $retouch_vendor_disp = '';

            $countRes = mysql_query("SELECT id FROM proof_set_page_annotations WHERE proof_set_page_id={$row['proof_set_pages_id']}");
            $numAnnotationInDBForPage = mysql_num_rows($countRes);

            $resGetCountCardPanels = mysql_query("SELECT ca.id, su.name, su.id AS subset_id, ca.active
                                                  FROM card_panels cp
                                                  INNER JOIN cards ca ON cp.card_id = ca.id
                                                  INNER JOIN subsets su ON ca.subset_id = su.id
                                                  WHERE cp.id={$row['card_panel_id']}");

            if (mysql_num_rows($resGetCountCardPanels) > 0) {
                $cardIsActive = true;

                $get_sub_row = mysql_fetch_assoc($resGetCountCardPanels);
                $subset_nm = "<span class='subset_nm'>{$get_sub_row['name']}</span>";
                $subset_id = $get_sub_row['subset_id'];
                $card_id = $get_sub_row['id'];

                // todo: MORE HACKS FOR COMMON CARDS .. /sigh
                if (!$is_common && empty($get_sub_row['active'])) {
                    $cardIsActive = false;
                    if ($row['status'] == 'P') {
                        ProofReview::changeStatus($row['proof_set_pages_id'], 'R');
                        $row['status'] = 'R';
                    }
                }
            } else if (!$is_common) { // todo: HACK to allow commons to be proofed without rows in TCF - change to just else statement
                $cardIsActive = false;
                if ($row['status'] == 'P') {
                    $annotationText = "Card status override to rejected. Card is inactive.";
                    $resCheckIfOverriden = mysql_query("SELECT id FROM proof_set_page_annotations
                                                        WHERE annotation='{$annotationText}' AND proof_set_page_id='{$row['proof_set_pages_id']}'
                                                        LIMIT 1");

                    if (mysql_num_rows($resCheckIfOverriden) == 0) {
                        mysql_query("INSERT INTO proof_set_page_annotations SET proof_set_page_id='{$row['proof_set_pages_id']}', dt_added=NOW(), updated_by={$current_user_id}, annotation='{$annotationText}'");
                        ProofReview::changeStatus($row['proof_set_pages_id'], 'R');
                    }
                }
            }

            if ($is_common) {
                // todo: HACK to allow commons to be proofed without rows in TCF - remove this if statement
                $cardIsActive = true;
            }

            $is_licensor = ($row['licensor_num'] == '0') ? false : true;
            if ($is_licensor) {
                $image_accept = "thumbs_up.png";
                $image_reject = "thumbs_down.png";
                $image_pending = "thumbs_pending.png";

                $res_check_original_cps_status = mysql_query("SELECT
                                                                psp.status
                                                              FROM proof_set_pages psp
                                                              INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                              WHERE
                                                                   psp.project_code='{$row['project_code']}'
                                                                   AND psp.topps_card_id='{$row['topps_card_id']}'
                                                                   AND psp.card_panel_code='{$row['card_panel_code']}'
                                                                   AND psp.card_panel_side='{$row['card_panel_side']}'
                                                                   AND psp.is_blank=0
                                                                   AND ps.licensor_num=0
                                                                   AND ps.date_published!='0000-00-00 00:00:00'
                                                              ORDER BY psp.id DESC
                                                              LIMIT 1");

                $original_cps_status_row = mysql_fetch_assoc($res_check_original_cps_status);
                if ($original_cps_status_row['status'] == 'A') {
                    $original_status_image_ = "../images/green_check.gif";
                    $original_cps_stat = "approved-original-cps";
                } else if ($original_cps_status_row['status'] == 'R') {
                    $original_status_image_ = "../images/red_x.png";
                    $original_cps_stat = "";
                } else {
                    $original_status_image_ = "../images/yellow_ex.png";
                    $original_cps_stat = "";
                }
                $original_status_image = "<img src=\"{$original_status_image_}\" class=\"{$original_cps_stat}\" title=\"Real-time card status\" alt=\"Real-time card status\" />";
            } else {
                $image_accept = "green_check.gif";
                $image_reject = "red_x.png";
                $image_pending = "yellow_ex.png";
            }

            if ($row['status'] == 'P') {
                $image = "<img title='Set a status' class='image' src='../images/{$image_pending}'/>";
                $undecided = "undecided";
            } else if ($row['status'] == 'A') {
                $image = "<img title='Process as approved' class='image' src='../images/{$image_accept}'/>";
                $undecided = '';
            } else {
                $image = "<img title='Do not process' class='image' src='../images/{$image_reject}'/>";
                $undecided = '';
            }

            if ($showAddressBox && $row['status_updated_by'] != 0) {
                $status_updated_by_username = "<span class=\"status_updated_by\">{$row['status_updated_by_username']}</span>";
            } else {
                $status_updated_by_username = '';
            }

            if ($row['annotation'] != '' && $showAll == false) {

                if ($specificCard == true && $annoNum == 1) {

                    $showAllButton = "<a href='javascript:;' class='refreshRow'>Collapse</a>";

                } else if ($specificCard == true) {

                    $showAllButton = '';

                } else {
                    if ($numAnnotationInDBForPage > 1)
                        $showAllButton = "<a href='javascript:;' class='get_all_annotations_card_side'>Expand</a>";
                    else
                        $showAllButton = '';
                }

            } else $showAllButton = '';

            $annotationValue = $row['annotation'];

            if (!empty($row['template_name']) && $row['template_name'] != $annotationValue)
                $annotationValue = "{$row['template_name']}: {$annotationValue}";

            if ($showAddressBox == true && !empty($row['is_ok_with_corx']) && !empty($annotationValue)) {
                $annotationValue = "*{$annotationValue}* Approved with corrections";
            }

            if ($prevID == $row['proof_set_pages_id'] || $specificCard == true)
                $annoNumDisplay = $annoNum . ': ';
            else if ($showAll == true) {
                $annoNumDisplay = $annoNum . ': ';
                $annoNum = 1;
            } else {
                $annoNumDisplay = '';
                $annoNum = 1;
            }

            $addressCheckBox = "<span class='the_parent_notes notes_comments_wrapper' id='parentNotesContainer_{$row['annotation_id']}'><span></span>";
            $has_comments = false;
            $num_coms = 0;
            $has_stets = false;

            if ($row['annotation_id'] != null) {
                $i = 1;
                $notesForSpecificAnnotation = CardPanelSideAnnotationStetNote::get_stet_note($row['annotation_id'], 'annotation_id');

                foreach ($notesForSpecificAnnotation as $noteForSpecificAnno) {
                    $addressCheckBox .= "<span class=\"notesDiv stetNotesDiv\">{$noteForSpecificAnno->note_with_details}</span>";
                    $has_stets = true;
                    $i++;
                }

                $comments = CardPanelSideAnnotationComment::get_comment($row['annotation_id'], 'annotation_id');
                $num_coms = count($comments);

                foreach ($comments as $comment) {
                    if ($showAddressBox == true) $delete_com_w = "<a href='javascript:;' id='commentDelete_{$comment->id}' title='Delete Comment' class='deleteComment'><img src='../images/icons/trash.png' alt='Delete Comment'/></a>";
                    $addressCheckBox .= "<span class=\"notesDiv\">{$comment->comment_with_details}</span>";
                    if ($comment->is_system == 0) {
                        $has_comments = true;
                    }
                }
            }

            $addressCheckBox .= "</span>";

            if (!$cardIsActive && $row['is_starred'] == '1')
                mysql_query("DELETE FROM proof_set_page_annotations WHERE id='{$row['annotation_id']}' AND is_starred='1'");

            if ($row['card_panel_side'] == 'F') {
                $panel_to_display = 'Fr';
                $sql_check_pu_card = "front";
            } else if ($row['card_panel_side'] == 'B') {
                $panel_to_display = 'Bk';
                $sql_check_pu_card = "back";
            } else {
                $panel_to_display = ' ';
                $sql_check_pu_card = "front";
            }

            $resCheckIfPickupCard = mysql_query("SELECT
                                                         cs.id,
                                                         cs.subject_number,
                                                         TRIM(CONCAT(SUBSTRING(cs.first_name, 1, 1), '. ', cs.last_name)) AS full_name,
                                                         cs.pickup_card_{$sql_check_pu_card}
                                                     FROM card_subjects cs
                                                     WHERE cs.card_panel_id={$row['card_panel_id']}");

            if (mysql_num_rows($resCheckIfPickupCard) > 1)
                $add_class_multi = ' multi_subject';

            while ($rowCheckIfPickupCard = mysql_fetch_assoc($resCheckIfPickupCard)) {
                if (!empty($rowCheckIfPickupCard["pickup_card_{$sql_check_pu_card}"])) {
                    $pu_card_txt__ = $rowCheckIfPickupCard["pickup_card_{$sql_check_pu_card}"];
                    $is_pickup_card_text = "<span class='warn'>Pickup Card <span class='pu_warnings_info'>{$pu_card_txt__}</span></span>";
                }

                if ($row['card_subject_id'] == $rowCheckIfPickupCard['id']) {
                    $subject_name = "Sub {$rowCheckIfPickupCard['subject_number']} {$rowCheckIfPickupCard['full_name']} ";
                }
            }

            $anno_exists = true;
            $deleteButton = '';
            $addStetButton = '';

            if ($annotationValue == '') {
                $annotationValue = "<span class='light no_anno_placeholder'>No annotations entered</span>";
                $annoNumDisplay = '';
                $anno_exists = false;
            } else {
                if ($row['category_name'] != 'Normal') {
                    if (!empty($row['full_path_name'])) {
                        $cat_disp = $row['full_path_name'];
                    } else {
                        $cat_disp = $row['category_name'];
                    }
                }

                if ($row['retouch_vendor_name'])
                    $retouch_vendor_disp = $row['retouch_vendor_name'] . ': ';

                $update_by_tester_str = trim("{$row['updated_by_first_name']}{$row['updated_by_last_name']}");

                if ($row['is_system']) {
                    if (!empty($updated_by_str))
                        $annotationValue .= " [{$updated_by_str}]";

                    $updated_by_str = 'System';
                } else if (empty($update_by_tester_str)) {
                    $updated_by_str = 'System';
                }

                $catDispRedClass = '';

                if ($cat_disp === 'MASTER REVISION:') {
                    $catDispRedClass = 'cat_disp_red';
                }

                $masterAnno = ($row['is_master']) ? '<span class="is_master_anno">MASTER</span> ' : '';
                $licensorAnno = ($row['is_licensor']) ? '<span class="is_licensor_anno">LICENSOR</span> ' : '';

                $annotationValue = "{$masterAnno}{$licensorAnno}<span class='cat_disp {$catDispRedClass}'>{$cat_disp}</span> <span class='sub_disp'>{$subject_name}</span>{$retouch_vendor_disp}" . $annotationValue . " [by {$updated_by_str}]";

                $comment_img = ($has_comments) ? "<img class='popup_comment_thread' title='{$num_coms} comments. Click to show.' src='../images/comment.png'/>" : "<img title='Add comment to this annotation.' class='popup_comment_thread faded_comment_thread_box' src='../images/comment.png'/>";

                if (!$is_licensor) {
                    if ($row['annotation_updated_by'] == $current_user_id || empty($row['annotation_updated_by']))
                        $deleteButton .= "<a href='javascript:;' title='Delete' class='deleteAnnotation'><img class='{$row['annotation_id']}' src='../images/icons/trash.png'/></a>";
                    else
                        $deleteButton .= "<a href='javascript:;' title='Annotation cannot be deleted' class='cannotDeleteAnnotation'><img class='{$row['annotation_id']}' src='../images/icons/trash.png'/></a>";

                    $deleteButton .= "<a title='Add comment to annotation' id='addcomtoanno_{$row['annotation_id']}' href='javascript:;'>{$comment_img}</a>";

                    if ($has_stets) {
                        $stet_class = 'topps_stet_button_remove';
                        $stet_title = 'Remove STET';
                        $stet_image = '../images/paper_plus.png';
                    } else {
                        $stet_class = 'topps_stet_button';
                        $stet_title = 'Add STET';
                        $stet_image = '../images/paper_x.png';
                    }

                    if (empty($row['is_starred']))
                        $addStetButton .= "<a href='javascript:;' title='{$stet_title}' class='{$stet_class}'><img src='{$stet_image}' /></a>";
                } else {
                    $deleteButton .= "<a title='Add comment to annotation' id='addcomtoanno_{$row['annotation_id']}' href='javascript:;'>{$comment_img}</a>";
                }

                if ($row['is_starred'] == '1')
                    $deleteButton .= "<img style='width: 14px; height: 14px;' id='removeStar_{$row['annotation_id']}_{$row['proof_set_pages_id']}' class='starImage' src='../images/star.png' /> {$row['starred_to']}: ";
            }

            if ($showAddressBox && $annotationValue != "<span class='light no_anno_placeholder'>No annotations entered</span>") {
                $selectAnnotationCheckBox = "<input type=\"checkbox\" id=\"note_{$row['annotation_id']}\" class=\"annotation_select_box\"/>";
            } else {
                $selectAnnotationCheckBox = "";
            }

            if ($row['is_starred'] == '1' || $is_licensor)
                $annoNumDisplay = '';

            $extra_anno_wrap_class = '';

            if ($has_stets)
                $extra_anno_wrap_class .= ' STET';

            if (!empty($row['global_annotation_id']))
                $extra_anno_wrap_class .= " annofromglobal_{$row['global_annotation_id']} anno_from_global";

            if ($annoNum > 1 && $specificCard) {

                $annotationsColumn .= "<span id='annoidwrap_{$row['annotation_id']}' class='anno_wrap{$extra_anno_wrap_class}'>{$deleteButton}{$addStetButton}{$selectAnnotationCheckBox}{$annoNumDisplay}{$annotationValue}{$showAllButton}{$addressCheckBox}</span>";

                if ($numAnnotationInDBForPage != $annoNum) {
                    $annoNum++;
                    continue;
                }

            } else if ($showAll && $annoNum > 1) {

                $annotationsColumn .= "<span id='annoidwrap_{$row['annotation_id']}' class='anno_wrap{$extra_anno_wrap_class}'>{$deleteButton}{$addStetButton}{$selectAnnotationCheckBox}{$annoNumDisplay}{$annotationValue}{$showAllButton}{$addressCheckBox}</span>";

                if ($numAnnotationInDBForPage != $annoNum) {
                    $annoNum++;
                    continue;
                }
            } else {
                if ($anno_exists)
                    $annotationsColumn = "<span id='annoidwrap_{$row['annotation_id']}' class='anno_wrap{$extra_anno_wrap_class}'>{$deleteButton}{$addStetButton}{$selectAnnotationCheckBox}{$annoNumDisplay}{$annotationValue}{$showAllButton}{$addressCheckBox}</span>";
                else
                    $annotationsColumn = "{$annotationValue}";
            }

            $proofscopeLink = '';

            if (!$is_licensor && isset($row['file_path']) && stripos($row['file_path'], 'cloudflow://') === 0) {
                if ($current_user_id == 12 || $current_user_id == 24 || $current_user_id == 1) {
                    $proofscopeLink = "<a class='ps-link' onclick=\"window.open(this.href, 'Proofscope', 'left=20,top=20,width=900,height=700,toolbar=1,resizable=0'); return false;\" 
                                    href=\"proofScopeForwarder.php?cardPanelId={$row['card_panel_id']}&version={$row['version']}&side={$row['card_panel_side']}\" 
                                    target='_blank'>
                        <img title='Open Proofscope' src=\"../images/icons/sonar.png\"/>
                    </a>";
                }
            }

            $cps_version = "<span class='ps-version-row'>{$proofscopeLink}<span class='version_nm'>Version: {$row['version']}</span></span>";

            if ($is_licensor) {
                $the_check = " checked='checked' ";
            } else {
                $the_check = " ";
            }

            $page_status_wrapper_td_val = "{$image} {$status_updated_by_username}";
            $disabled_check = '';
            if ($is_licensor) {
                $star_td_col_val = "{$original_status_image}";
            } else {
                $res_has_unlocked_images = mysql_query("SELECT ci.image_name
						FROM card_images ci
						WHERE
							ci.card_panel_id = {$row['card_panel_id']}
							AND ci.card_panel_side = '{$row['card_panel_side']}'
							AND ci.locked_for_retouching = 0");

                if (mysql_num_rows($res_has_unlocked_images) > 0) {
                    $unlockImageAnchor = "<a href='javascript:;' title='Unlock Images' class='unlockImages' data-card-panel-id='{$row['card_panel_id']}' data-card-panel-side='{$row['card_panel_side']}'><img src='../images/picture-red.png' /></a>";
                } else {
                    $unlockImageAnchor = "<a href='javascript:;' title='Unlock Images' class='unlockImages' data-card-panel-id='{$row['card_panel_id']}' data-card-panel-side='{$row['card_panel_side']}'><img src='../images/picture-green.png' /></a>";
                }
                $star_td_col_val = "<a href='javascript:;' title='Add Annotation' class='showAnnotationBox{$add_class_multi}'><img src='../images/grey_plus.png' alt='Add Annotation'/><a href='javascript:;' title='Add Star' class='showAnnotationBox star'><img src='../images/star.png' alt='Add Star'/></a>{$unlockImageAnchor}";
            }

            if ($row['proof_set_type_name'] == 'scatter') {
                $cps_ripped = ScatterCreator::get_ripped_val_from_rdm(null, $row['subset_panel_id'], $row['topps_card_id']);
                if ($cps_ripped == 0) {
                    $disabled_check = "disabled='disabled'";
                    $page_status_wrapper_td_val = "<span style='display: none;'>{$page_status_wrapper_td_val}</span>";
                    $star_td_col_val = "<span style='display: none;'>{$star_td_col_val}</span>";
                }
            }

            $checkbox_str = "<input class='{$undecided} page_chk' {$disabled_check} type='checkbox' class='checkIt' {$the_check} />";

            if (!$cardIsActive)
                $active_str = "<span class='warn'>Inactive</span>";
            else
                $active_str = "";

            $side_disp_ = (strtoupper($row['card_panel_side']) == 'F' || strtoupper($row['card_panel_side']) == 'FR') ? 'FR' : 'BK';

            if (isset($card_id) && !empty($card_id)) {
                $tcid_disp = "<a target='_blank' id='tcidlink_{$card_id}_{$row['card_panel_code']}_{$row['card_panel_side']}' title='View Card History' class='tcid_link' href='../Dashboard/DashPageHistory.php?cardId={$card_id}&panelCode={$row['card_panel_code']}&panelSide={$side_disp_}'>{$row['topps_card_id']}</a>";
            } else if (isset($subset_id) && !empty($subset_id)) {
                $tcid_disp = "<a target='_blank' title='View Subset in Dashboard' class='tcid_link' href='../Dashboard/DashSubsetDetails.php?subsetId={$subset_id}'>{$row['topps_card_id']}</a>";
            } else {
                $tcid_disp = $row['topps_card_id'];
            }

            $licensorO = new Licensor($row['project_code'], $row['topps_card_id'], $row['card_panel_code'], $side_disp_);

            $licensor_image_link = "<a class=\"grouped_elements\" rel=\"group1\" href=\"" . $licensorO->proxyHttp() . "\"><img title='View licensor' style='height: 7px; width: 11px;' src=\"../images/eye.png\"/></a>";

            if ($showAll == true && $annoNum === 1) {
                if ($numAnnotationInDBForPage == 1 || $numAnnotationInDBForPage == 0) {
                    if ($is_licensor) {
                        $pg_num = "";
                    } else {
                        $pg_num = "-{$row['page_number']}";
                    }
                    $tbodyInner .= "<tr id='{$row['proof_set_pages_id']}'>
                          <td>{$checkbox_str}</td>
                          <td class='page_status_wrapper_td'>{$page_status_wrapper_td_val}</td>
                          <td>{$tcid_disp}<span>-{$row['card_panel_code']}-{$panel_to_display}{$pg_num}</span> {$licensor_image_link} {$is_pickup_card_text} {$active_str} {$subset_nm} {$cps_version}</td>
                          <td class='annotations_wrapper_td'>{$annotationsColumn}</td>
                          <td class='icon_wrapper_td'>{$star_td_col_val}</td>
                        </tr>";
                }

            } else if ($annoNum != 1 || $specificCard != true) {

                $tbodyInner .= "<tr id='{$row['proof_set_pages_id']}'>
                      <td>{$checkbox_str}</td>
                      <td class='page_status_wrapper_td'>{$page_status_wrapper_td_val}</td>";
                if ($is_licensor) {
                    $pg_num = "";
                } else {
                    $pg_num = "-{$row['page_number']}";
                }
                $tbodyInner .= "<td>{$tcid_disp}<span>-{$row['card_panel_code']}-{$panel_to_display}{$pg_num}</span> {$licensor_image_link} {$is_pickup_card_text} {$active_str} {$subset_nm} {$cps_version}</td>";

                $tbodyInner .= "<td class='annotations_wrapper_td'>{$annotationsColumn}</td>
                      <td class='icon_wrapper_td'>{$star_td_col_val}</td>
                    </tr>";
            }
            $annoNum++;
            $prevID = $row['proof_set_pages_id'];
        }
        return $tbodyInner;
    }

    public static function get_licensor_proof($side, $panel_code, $topps_card_id, $project_code)
    {

    }

    public static function changeAnnotationAddressedStatus($annotationId, $status)
    {
        @session_start();

        if ($status == 'addressed')
            $statusNum = $_SESSION['Login']['UserID'];
        else
            $statusNum = '0';

        mysql_query("UPDATE proof_set_page_annotations SET is_addressed='{$statusNum}', addressed_date=NOW() WHERE id='{$annotationId}'");
    }

    public static function filterAvailableSubsets($projectCode, $availableSubsets)
    {
        $returnSubIds = array();

        $res = mysql_query("SELECT
							subsets.id,
							subsets.name
							FROM
							projects
							INNER JOIN
							components ON projects.id = components.project_id
							INNER JOIN
							subsets ON components.id = subsets.component_id
							WHERE
							projects.code='$projectCode'");

        $i = 0;

        while ($row = mysql_fetch_assoc($res)) {
            if (in_array($row['id'], $availableSubsets)) {
                $returnSubIds[$i]['id'] = $row['id'];
                $returnSubIds[$i]['name'] = $row['name'];

                $i++;
            }
        }

        echo json_encode($returnSubIds);
    }

    public static function setProofCheckedOut($proofSetId)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        mysql_query("UPDATE proof_sets SET date_checked_out=NOW(), updated_by='{$userID}', checked_out_by='{$userID}', assigned_to='{$userID}' WHERE id='{$proofSetId}'");

        if ($userID && $proofSetId) {
            mysql_query("INSERT INTO proof_assignment_log SET assigned_to='{$userID}', proof_set_id='{$proofSetId}', assigned_by='{$userID}'");
        }

        AnnotationFlow::flow_to_tcf_from_ps_id($proofSetId);

        $proof = Proof::load($proofSetId);

        if ($proof->proof_set_type_name == 'imposed' || $proof->proof_set_type_name == 'scatter' || !empty($proof->imposition_id))
            $move = new move_annotations_on_imposition_check_out($proofSetId, $proof);

        DataQueue::process_by_proof($proofSetId);
        DashCronAPI::create_refresh_queue_entry_by_proof($proofSetId, 240);

        curl_request_no_response(
            URL_APPLICATION_BASE . "includes/class.LicensorHelper.php",
            array(
                'api_req' => 1,
                'refresh_all_in_proof' => $proof->id
            )
        );
    }

    public static function stet($proofSetPageId, $note)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        $note = mysql_real_escape_string($note);
        mysql_query("INSERT INTO proof_set_page_annotations SET proof_set_page_id='{$proofSetPageId}', annotation='{$note}', dt_added=NOW(), updated_by='{$userID}'");
        mysql_query("UPDATE proof_set_pages SET status='A', status_updated_by='{$userID}' WHERE id='{$proofSetPageId}'");
    }

    public static function annotation_comment_add($comments)
    {
        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            $userID = $_SESSION['Login']['UserID'];
        } else $userID = '0';

        foreach ($comments as $comment) {
            $comment['comment'] = mysql_real_escape_string($comment['comment']);
            mysql_query("INSERT INTO proof_set_page_annotation_comments SET annotation_id='{$comment['annotation_id']}', comment='{$comment['comment']}', user_id='{$userID}'");
        }
    }

    public static function annotation_comment_remove($comment_id)
    {
        mysql_query("DELETE FROM proof_set_page_annotation_comments WHERE id='{$comment_id}'");
    }

    public static function get_matching_annotations($annotation_id)
    {
        $res = mysql_query("SELECT pspa.annotation, pspa.proof_set_page_id, psp.proof_set_id
		                    FROM proof_set_page_annotations pspa
		                    INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
		                    WHERE pspa.id='{$annotation_id}'");
        $anno_to_get_similar = mysql_fetch_assoc($res);
        $res = mysql_query("SELECT pspa.*
		                    FROM proof_set_page_annotations pspa
		                    INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
		                    WHERE annotation='{$anno_to_get_similar['annotation']}'
		                        AND psp.proof_set_id='{$anno_to_get_similar['proof_set_id']}'");
        $annos_to_add = array();
        //echo mysql_error();
        while ($row = mysql_fetch_assoc($res)) {
            $annos_to_add[] = $row['id'];
        }
        return $annos_to_add;
    }

    public static function toggle_show_not_in_proof($user_id, $state)
    {
        require_once('../Messaging/class.userPreferences.php');
        $userPrefs = new MessagingUserPreferences($user_id);
        $userPrefs->show_not_in_proof = $state;
        $userPrefs->updateUserPrefs();
    }
}

if (isset($_POST['add_comment'])) {

    $annotationIDs = explode(",", $_POST['add_comment']);
    $annotationText = $_POST['annotation_comment'];
    $i = 0;

    if (isset($_POST['is_global_comment'])) {
        $global_anno_ids = ProofReview::get_matching_annotations($annotationIDs[0]);
        $annotationIDs = $global_anno_ids;
    }

    foreach ($annotationIDs as $annoIDVal) {
        $annotationArr[$i]['comment'] = $annotationText;
        $annotationArr[$i]['annotation_id'] = $annoIDVal;
        $i++;
    }

    $response = ProofReview::annotation_comment_add($annotationArr);
    echo 'Updates have been applied.';
    exit();
} else if (isset($_POST['toggle_show_not_in_proof'])) {
    $response = ProofReview::toggle_show_not_in_proof($_POST['toggle_show_not_in_proof'], $_POST['toggle_state']);
} else if (isset($_POST['remove_comment'])) {
    $response = ProofReview::annotation_comment_remove($_POST['remove_comment']);
    echo 'Updates have been applied.';
} else if (isset($_POST['loadPage'])) {

    $proofRes = ProofReview::getEntireProofSet((int)$_POST['proofSetID']);

    if ($proofRes == false)
        echo 'No results';
    else
        echo ProofReview::buildRows($proofRes);
} else if (isset($_POST['addressedStatus'])) {

    ProofReview::changeAnnotationAddressedStatus($_POST['annotationId'], $_POST['addressedStatus']);
} else if (isset($_POST['showAll'])) {

    $proofRes = ProofReview::getEntireProofSet((int)$_POST['proofSetID'], true, false);

    if ($proofRes == false)
        echo 'No results';
    else {
        if (isset($_POST['showAddressBox']))
            echo ProofReview::buildRows($proofRes, false, 1, true);
        else
            echo ProofReview::buildRows($proofRes, false, 1);
    }
} else if (isset($_POST['getAllCard'])) {

    $proofRes = ProofReview::getEntireProofSet((int)$_POST['proofSetID'], true, (int)$_POST['proofSetPagesID']);

    if ($proofRes == false)
        echo 'No results';
    if (mysql_num_rows($proofRes) == 0)
        echo 'No additional annotations found.';
    else
        echo ProofReview::buildRows($proofRes, true);
} else if (isset($_POST['refreshRow'])) {

    $proofRes = ProofReview::getEntireProofSet((int)$_POST['proofSetID'], false, (int)$_POST['proofSetPagesID']);

    if ($proofRes == false)
        echo 'No results';
    if (mysql_num_rows($proofRes) == 0)
        echo 'No additional annotations found.';
    else
        echo ProofReview::buildSingleRow($proofRes);
} else if (isset($_POST['approve'])) {

    $approvedIDsArr = explode(',', $_POST['approvedIDs']);

    if (isset($_POST['StatusRexOverride']))
        $response = ProofReview::changeStatus($approvedIDsArr, 'A', true);
    if (isset($_POST['licensor_override']))
        $response = ProofReview::changeStatus($approvedIDsArr, 'A', false, true);
    else
        $response = ProofReview::changeStatus($approvedIDsArr, 'A');

    if ($response == true)
        echo 'Updates have been applied.';
    exit();
} else if (isset($_POST['reject'])) {

    $rejectedIDsArr = explode(',', $_POST['rejectedIDs']);

    if (isset($_POST['StatusRexOverride']))
        $response = ProofReview::changeStatus($rejectedIDsArr, 'R', true);
    else
        $response = ProofReview::changeStatus($rejectedIDsArr, 'R');

    if (isset($_POST['StatusRexOverride'])) {
        echo $response;
        exit();
    }

    if ($response == false)
        echo 'Error on update. Please try again.';
    else
        echo 'Updates have been applied.';
    exit();
} else if (isset($_POST['pending'])) {

    $pendingIDsArr = explode(',', $_POST['pendingIDs']);
    $response = ProofReview::changeStatus($pendingIDsArr, 'P');

    if ($response == false)
        echo 'Error on update. Please try again.';
    else
        echo 'Updates have been applied.';
    exit();
} else if (isset($_POST['deleteAnnotation'])) {

    $response = ProofReview::deleteAnnotation($_POST['annotationID']);
    exit();
} else if (isset($_POST['annotation'])) {

    $annotationID = $_POST['annotationID'];
    $annotationText = $_POST['annotationText'];

    $annotationArr[$annotationID] = $annotationText;

    if ($annotationArr[$annotationID] != '')
        $response = ProofReview::annotation($annotationArr, 'edit');
    else
        $response = ProofReview::deleteAnnotation($annotationID);

    if ($response == false)
        echo 'Error on update. Please try again.';
    else
        echo 'Updates have been applied.';

    exit();
} else if (isset($_POST['deleteNote'])) {

    $response = ProofReview::deleteNote($_POST['deleteNote']);

    if ($response == false)
        echo 'Error on update. Please try again.';
    else
        echo 'Updates have been applied.';
} else if (isset($_POST['addAnnotation'])) {
    $proofSetPagesID = $_POST['proofSetPagesID'];
    $annotationText = $_POST['annotationText'];
    $annotationArr[$proofSetPagesID] = $annotationText;

    if (isset($_REQUEST['is_starred']) && $_REQUEST['is_starred'] == '1')
        $is_starred = true;
    else
        $is_starred = false;

    if (isset($_REQUEST['starred_to']) && $_REQUEST['starred_to'] != '')
        $starred_to = $_REQUEST['starred_to'];
    else
        $starred_to = false;

    if (isset($_REQUEST['markStarredResolved']) && $_REQUEST['markStarredResolved'] != '')
        $resolvedId = $_REQUEST['markStarredResolved'];
    else
        $resolvedId = false;

    if (isset($_REQUEST['card_subject_id']) && !empty($_REQUEST['card_subject_id']))
        $card_subject_id = $_REQUEST['card_subject_id'];
    else
        $card_subject_id = false;

    if (isset($_REQUEST['category_id']) && !empty($_REQUEST['category_id']))
        $category_id = $_REQUEST['category_id'];
    else
        $category_id = 1;

    if (isset($_REQUEST['template_id']) && !empty($_REQUEST['template_id']))
        $template_id = $_REQUEST['template_id'];
    else
        $template_id = null;

    if (isset($_REQUEST['retouch_vendor_id']) && !empty($_REQUEST['retouch_vendor_id']))
        $retouch_vendor_id = $_REQUEST['retouch_vendor_id'];
    else
        $retouch_vendor_id = null;

    if (isset($_REQUEST['is_system']) && !empty($_REQUEST['is_system']))
        $is_system = $_REQUEST['is_system'];
    else
        $is_system = null;

    $isMaster = (!empty($_POST['is_master'])) ? 1 : 0;
    $isLicensor = (!empty($_POST['is_licensor'])) ? 1 : 0;

    if (isset($_REQUEST['root_cause_id']) && !empty($_REQUEST['root_cause_id']))
        $root_cause_id = $_REQUEST['root_cause_id'];
    else
        $root_cause_id = 1;

    $explanation = (isset($_POST['explanation'])) ? trim($_POST['explanation']) : '';

    $response = ProofReview::annotation($annotationArr, 'add', $is_starred, $starred_to, $resolvedId, $card_subject_id, $category_id, $template_id, null, $retouch_vendor_id, $is_system, $isMaster, $isLicensor, $root_cause_id, $explanation);

    if ($response == false) {
        $res_array = array("error" => true, "message" => "Error on update. Please try again.");
    } else if (is_array($response) && isset($response['message'])) {
        $res_array = array("error" => true, "message" => "Error on update. {$response['message']} {$response['user']}");
    } else {
        $res_array = array("error" => false, "annotations" => $response["annotations"]);
    }
    echo json_encode($res_array);
    exit();
} else if (isset($_POST['checkAnnotationExists'])) {

    $proofSetPagesID = $_POST['proofSetPagesID'];
    $response = ProofReview::checkAnnotationExists($proofSetPagesID);
    echo $response;
    exit();
} else if (isset($_REQUEST['undoGlobalAnnotations'])) {

    $annotationsToDeleteArr = explode(",", $_REQUEST['annotationsJsonArr']);

    foreach ($annotationsToDeleteArr as $annoIDVal) {
        $response = ProofReview::deleteAnnotation($annoIDVal);
    }

    if ($response == false)
        echo 'Error on update. Please try again.';
    else
        echo 'Updates have been applied.';
} else if (isset($_POST['gloablAnnotation'])) {

    $annotationIDs = explode(",", $_POST['annotatedIDs']);
    $annotationText = $_POST['annotationText'];

    foreach ($annotationIDs as $annoIDVal)
        $annotationArr[$annoIDVal] = $annotationText;

    $global_info = array('proof_set_id' => $_POST['proof_set_id'], 'annotation' => $annotationText);
    $isMaster = (!empty($_POST['is_master'])) ? 1 : 0;
    $isLicensor = (!empty($_POST['is_licensor'])) ? 1 : 0;
    $retouch_vendor_id = (!empty($_POST['retouch_vendor_id'])) ? (int)$_POST['retouch_vendor_id'] : 0;

    if (isset($_REQUEST['root_cause_id']) && !empty($_REQUEST['root_cause_id']))
        $root_cause_id = $_REQUEST['root_cause_id'];
    else
        $root_cause_id = 1;

    $explanation = (isset($_POST['explanation'])) ? trim($_POST['explanation']) : '';

    $response = ProofReview::annotation($annotationArr, 'add', false, false, false, false, $_POST['category_id'], $_POST['template_id'], $global_info, $retouch_vendor_id, null, $isMaster, $isLicensor, $root_cause_id, $explanation);

    if ($response == false)
        echo 'Error on update. Please try again.';
    else if (is_array($response) && !isset($response['message']))
        echo json_encode($response);
    else if (is_array($response) && isset($response['message']))
        echo json_encode(array("error" => true, "message" => "Error on update. {$response['message']} {$response['user']}"));
    else
        echo json_encode(array("error" => false, "annotations" => $response['annotations']));

    exit();
} else if (isset($_POST['stet'])) {

    $annotationIDs = explode(",", $_POST['annotatedIDs']);
    $annotationText = $_POST['annotationText'];

    foreach ($annotationIDs as $annoIDVal) {
        $response = ProofReview::stet($annoIDVal, $annotationText);
    }
} else if (isset($_POST['request'])) {

    $response = ProofReview::request($_POST['proofId'], $_POST['requestText']);

    if (!$response)
        echo 'Error on update. Please try again.';
    else
        echo json_encode($response->toArray());
} else if (isset($_POST['editRequest'])) {
    $response = ProofReview::editRequest($_POST['requestText'], $_POST['editRequest']);
} else if (isset($_POST['deleteRequest'])) {
    $response = ProofReview::deleteRequest($_POST['deleteRequest']);
} else if (isset($_POST['addressRequest'])) {
    $response = ProofReview::addressRequest($_POST['addressRequest']);
    exit();
} else if (isset($_POST['addNote'])) {
    if (isset($_REQUEST['changePageStatus']) && empty($_REQUEST['changePageStatus']))
        $response = ProofReview::addNote($_POST['annotationId'], $_POST['note'], false);
    else
        $response = ProofReview::addNote($_POST['annotationId'], $_POST['note']);

    echo $response;
    exit();
} else if (isset($_REQUEST['csv'])) {
    $response = ProofReview::makeCSV((int)$_REQUEST['proofSetID']);
} else if (isset($_POST['assignProof'])) {

    $response = ProofReview::assignProof($_POST['proofSetID'], $_POST['userID']);
    echo "Proof assigned";
    exit();
} else if (isset($_POST['filterSubsets'])) {

    $projectCode = $_POST['projectCode'];
    $availableSubsets = array();

    $availSubsStr = explode(',', $_POST['subsetsList']);

    foreach ($availSubsStr as $subId) {
        $availableSubsets[] = $subId;
    }

    ProofReview::filterAvailableSubsets($projectCode, $availableSubsets);

} else if (isset($_POST['resolveStar'])) {

    ProofReview::resolveStar($_POST['resolveStar']);
    exit();
} else if (isset($_POST['setProofCheckedOut'])) {
    require_once('class.AnnotationFlow.php');
    require_once('class.MoveAnnotationsOnImpositionCheckOut.php');
    require_once('../includes/class.DataQueue.php');
    ProofReview::setProofCheckedOut($_POST['setProofCheckedOut']);
} else if (isset($_POST['returnProofToRex'])) {

    $proofSetID = $_POST['proofSetID'];
    $resCheckIfBeenReturned = mysql_query("SELECT ps.date_checked_in, ps.licensor_num, pst.name proof_set_type_name, ps.version
                                           FROM proof_sets ps
                                           INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                           WHERE ps.id='{$proofSetID}'");
    $psRow = mysql_fetch_assoc($resCheckIfBeenReturned);
    if ($psRow['date_checked_in'] != '0000-00-00 00:00:00') {
        echo "alredyReturned";
        exit();
    }
    $is_licensor = ($psRow['licensor_num'] == '0') ? false : true;
    $is_scatter = ($psRow['proof_set_type_name'] == 'scatter') ? true : false;
    $is_subset = ($psRow['proof_set_type_name'] == 'subset') ? true : false;
    $is_impo = ($psRow['proof_set_type_name'] == 'imposed') ? true : false;

    $ignore_unlocked_images = !empty($_POST['ignore_unlocked_images']);

    require_once('../includes/class.ToppsDailyScheduleRows.php');

    $response = ProofReview::returnProofToRexCheck($proofSetID, $is_licensor, $is_scatter, $is_subset, $psRow['version'], $is_impo, $ignore_unlocked_images);

    if ($response === 'starred') {
        echo "starred";
    } else if (is_array($response) && isset($response['type']) && $response['type'] === 'unlocked_image') {
        echo 'Unlocked images must be locked before returning this proof set: ' . $response['message'];
    } else if ($response === true) {
        echo 'Return Proof';
        require_once('class.MiscProof.php');

        $GLOBALS['instant_ps_from_ps_return'] = array();
        $GLOBALS['instant_ps_from_ps_return']['user_returning'] = $GLOBALS['returned_proof_object']->checked_in_by_str;
        $GLOBALS['instant_ps_from_ps_return']['proof_returning'] = $GLOBALS['returned_proof_object']->file_name;

        MiscProof::create_instant_ps_on_return_from_anno_queue($proofSetID);

        $proofRetouchingNotifier = new ProofRetouchingNotifier($proofSetID);
        if ($proofRetouchingNotifier->requiresNotifiers()) {
            $proofRetouchingNotifier->sendNotifiers();
        }
    } else if ($response === 'licensor') {
        $hide_default_anno_entry = true;
        echo 'Return Proof';
        require_once('class.AnnotationFlow.php');
        AnnotationFlow::return_licensor($proofSetID);
        DashCronAPI::create_refresh_queue_entry_by_proof($proofSetID, 50);
        AnnotationFlow::transer_and_delete_licensors($proofSetID);
    } else if ($response === 'already_returned') {
        echo 'alredyReturned'; // sp
    } else {
        echo 'Error - ' . print_r($response, true);
    }
} else if (isset($_REQUEST['assign_to_production_coord'])) {
    $assToProdCoord = (int)$_REQUEST['assign_to_production_coord'];

    if ($assToProdCoord) {
        $res = mysql_query("select production_coordinator_topps from projects where id='{$assToProdCoord}'");
        $row = mysql_fetch_assoc($res);
        $response = ProofReview::assignProof($_REQUEST['atpc_set'], $row['production_coordinator_topps']);
    }
}

?>