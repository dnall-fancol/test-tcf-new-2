<?php 

    set_time_limit(0);
    ini_set("memory_limit", "3G");
    ini_set("max_execution_time", "0");

    require_once('../login/loginChecker.php');
    require_once '../includes/class.JobJackets.php';

    
    $jobJacketsT = new JobJackets();

    if (!empty($_POST['jj']) && $id = (int)$_POST['jj']) {
        $jobJacket = $jobJacketsT->fetchById($id);

        if (!$jobJacket) {
            die('There was an error locating this job jacket.');
        }
    } else {
        die('There was an error formatting this job jacket request.');
    }

    $reason = '';
    if (!empty($_POST['internal_hold_reason']) ) {
        $reason = $_POST['internal_hold_reason'];
    }
    $internal_hold = 0;
    if (!empty($_POST['internal_hold']) ) {
        $internal_hold = ($_POST['internal_hold'] == true) ? 1 : 0;
    }

    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $jobJacket->is_on_internal_hold = $internal_hold;
        $jobJacket->internal_hold_user_id = $User->id;

        if (strlen($reason) >= 254) {
            $reason = trim(substr($reason, 0, 254));
        }

        if ($reason !='') {
            $jobJacket->internal_hold_reason = $reason;
        }
        $jobJacket->internal_hold_at = date("Y-m-d H:i:s");

        $jobJacket->save();
        $adapter->commit();
        echo 'Success!!!';
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error adding internal hold.");
    }


    ?>