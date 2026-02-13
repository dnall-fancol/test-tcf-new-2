<?php

require_once('../includes/config.inc.php');

$doDelete = true;

$qBadAnnos = "select an.id as annotation_id, 
                        psp.id as page_id,
                        psp.card_panel_id,
                        psp.card_panel_side
                from proof_sets ps 
                inner join proof_set_pages psp on ps.id = psp.proof_set_id
                inner join proof_set_page_annotations an on psp.id = an.proof_set_page_id
                where
                    psp.project_code = '23BCFB'
                    and ps.robot_round_letter != ''
                    and an.updated_by = 24
                    and date(an.dt_added) = '2023-05-18'
                    and an.annotation = 'Remove Born information from vitals. Bowman social info should slide over to fill its space.'";

$resBadAnnos = mysql_query($qBadAnnos);

while ($rowBadAnno = mysql_fetch_assoc($resBadAnnos)) {
    if ((int)numPagesForCPS($rowBadAnno['card_panel_id'], $rowBadAnno['card_panel_side']) === 1) {
        echo "Deleting anno id: {$rowBadAnno['annotation_id']}<br/>";

        if ($doDelete) {
            mysql_query("delete from proof_set_page_annotations where id = {$rowBadAnno['annotation_id']}");
        }

        if ((int)numAnnosPerPage($rowBadAnno['page_id']) === 0) {
            echo "Deleting page id: {$rowBadAnno['page_id']}<br/>";

            if ($doDelete) {
                mysql_query("delete from proof_set_pages where id = {$rowBadAnno['page_id']}");
            }
        }
    }
}

function numPagesForCPS($cardPanelId, $side)
{
    $res = mysql_query("select count(distinct psp.id) as num_pages
                                from proof_set_pages psp 
                                where psp.card_panel_id = {$cardPanelId}
                                        and psp.card_panel_side = '{$side}'");

    $row = mysql_fetch_assoc($res);

    return $row['num_pages'];
}

function numAnnosPerPage($pageId)
{
    $res = mysql_query("select count(distinct pspa.id) as num_annos
                                from proof_set_pages psp 
                                inner join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id
                                where psp.id = {$pageId}");

    $row = mysql_fetch_assoc($res);

    return $row['num_annos'];
}
