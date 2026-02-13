<?php

require_once('../login/loginChecker.php');

/**
 * @var User $User
 */

if (isset($_POST['anno_id'])
    && isset($_POST["type"])) {
    $anno_id = (int)$_POST['anno_id'];

    if ($anno_id) {
        $table = $_POST['type'];

        $sql = "SELECT  *
                FROM " . $table . " pa
                WHERE pa.id = " . $anno_id . "";

        $data = mysql_fetch_assoc(mysql_query($sql));

        if ($data) {
            if ($data["is_corrected"]) {
                $string_query = "UPDATE " . $table . " SET corrected_by=0, is_corrected=0 WHERE id={$anno_id}";
            } else {
                $string_query = "UPDATE " . $table . " SET corrected_by={$User->id}, is_corrected=1 WHERE id={$anno_id}";
            }

            mysql_query($string_query);
        }
    }
}
