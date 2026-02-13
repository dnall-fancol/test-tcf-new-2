<?php
require_once '../includes/config.inc.php';
require_once('../includes/class.ParallelCardInspectionRejectionReasonNotes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');

if (isset($_GET['get_reason_list'])) {
    $project_id = $_GET['project_id'];

    if (!empty($_GET['keyword'])) {
        $keyword_q = "AND rrn.note LIKE '%" . mysql_real_escape_string($_GET['keyword']) . "%'";
    }
    else {
        $keyword_q = '';
    }

    $reasons_res = mysql_query("SELECT rrn.id reason_note_id, rrn.note reason_note_note
    FROM parallel_card_inspection_rejection_reason_notes rrn
    INNER JOIN parallel_card_inspection_rejection_reasons rr ON rrn.reason_id = rr.id
    INNER JOIN parallel_card_inspections pci ON rrn.inspection_id = pci.id
    INNER JOIN parallel_cards pc ON pci.parallel_card_id = pc.id
    INNER JOIN cards ca ON pc.card_id = ca.id
    INNER JOIN subsets su ON ca.subset_id = su.id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    WHERE
        pr.id = {$project_id}
        {$keyword_q}
        AND rr.name = 'Uncategorized'
    ORDER BY reason_note_note");

    $results = array('data' => array());
    while ($reason_row = mysql_fetch_assoc($reasons_res)) {
        $results['data'][] = $reason_row;
    }
    echo json_encode($results);
    exit();
}
else if (isset($_POST['set_category_for_reasons'])) {
    $rejectionReasonNotesT = new ParallelCardInspectionRejectionReasonNotes();
    $rejectionReasonsT = new ParallelCardInspectionRejectionReasons();
    if ($rejectionReason = $rejectionReasonsT->fetchById($_POST['reason_id'])) {
        foreach ($_POST['set_category_for_reasons'] as $rrnId) {
            if ($reasonNote = $rejectionReasonNotesT->fetchById($rrnId)) {
                $reasonNote->reason_id = $rejectionReason->id;
                $reasonNote->save();
            }
        }
        mysql_query("INSERT INTO parallel_card_inspection_rejection_reason_keywords
        SET reason_id = {$rejectionReason->id}, keyword = '".mysql_real_escape_string($_POST['keyword'])."'");
    }

    exit();
}
