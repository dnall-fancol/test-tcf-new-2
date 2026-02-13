<?php

require_once('../includes/config.inc.php');

if(!isset($_REQUEST['proof_set_id'])
   || empty($_REQUEST['proof_set_id'])
   || !is_numeric($_REQUEST['proof_set_id']))
    die('proof_set_id error');

$proof_set_id = mysql_real_escape_string($_REQUEST['proof_set_id']);

$res = mysql_query("SELECT
                        pspa.id AS annotation_id,
                        pspa.annotation,
                        psp.id AS page_id
                    FROM proof_sets ps
                    INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                    INNER JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                    WHERE
                        ps.id={$proof_set_id}
                        AND psp.is_blank=0");

$last_annotation_deleted = "";
$last_psp_id_deleted = 0;

while($row = mysql_fetch_assoc($res)) {
    $annotation = mysql_real_escape_string($row['annotation']);
    if($last_annotation_deleted == $annotation && $last_psp_id_deleted == $row['page_id'])
        continue; // annotation already deleted

    mysql_query("DELETE FROM proof_set_page_annotations
                 WHERE
                    id<>{$row['annotation_id']}
                    AND proof_set_page_id={$row['page_id']}
                    AND annotation='{$annotation}'");

    $last_annotation_deleted = $annotation;
    $last_psp_id_deleted = $row['page_id'];
}

?>