<?php
require_once('../login/loginChecker.php');
require_once('class.DesignMaster.php');

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

if (TCF_APP_ENV !== 'PROD') {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}

$dmLogger = Document::getDMLogger($User->username);
Document::writeDMLogger($dmLogger, "Submitted Upload Form {$User->username}");

if (isset($_POST['document_form_loaded_at'])) {
    Document::writeDMLogger($dmLogger, "Document Form Loaded At {$_POST['document_form_loaded_at']}");
} else {
    Document::writeDMLogger($dmLogger, "Document Form Loaded At Not Present");
}

if (!empty($_FILES) && !empty($_FILES['Filedata']) && !empty($_FILES['Filedata']['name'])) {
    $designMasters = array();

    for ($i = 0; $i < count($_FILES['Filedata']['name']); $i++) {
        if (!empty($_FILES['Filedata']['name'][$i]) && !empty($_FILES['Filedata']['tmp_name'][$i])) {
            $dm_uploaded_name = $_FILES['Filedata']['name'][$i];
            $dm_tmp_name = $_FILES['Filedata']['tmp_name'][$i];

            if (!empty($dm_uploaded_name) && !empty($dm_tmp_name)) {
                $expNm = explode(".", $dm_uploaded_name);
                $ext = array_pop($expNm);

                if ($ext == "pdf") {
                    $dm_name = str_replace(' ', '_', $dm_uploaded_name);
                    $dm_name = Document::get_correct_round($dm_name);
                    move_uploaded_file($dm_tmp_name, Document::getDMFolderPath() . $dm_name);
                    $designMasters[] = array('name' => $dm_uploaded_name, 'response_name' => $dm_name);
                    Document::writeDMLogger($dmLogger, "Moved DM File {$dm_name}");
                }
            }
        }
    }

    try {
        Document::writeDMLogger($dmLogger, "Creating DMs");
        $docCreate = Document::create_design_masters($designMasters, $_POST['document_type_id'], $User, $dmLogger);
        Document::writeDMLogger($dmLogger, "End Creating DMs");
        Document::closeDMLogger($dmLogger);
    } catch (Exception $e) {
        error_log($e);
        echo "Error processing design master. ";
        echo $e->getMessage();
        Document::closeDMLogger($dmLogger);
        exit();
    }

    if (count($docCreate['created_dms']) && !empty($docCreate['created_dms'][0]) && !empty($docCreate['created_dms'][0]->project) && !empty($docCreate['created_dms'][0]->project['code'])) {
        header("Location: DesignMasterReviewList.php?force_filter_project={$docCreate['created_dms'][0]->project['code']}&force_filter_assigned=not_assigned&document_type_id={$_POST['document_type_id']}");
    } else {
        header("Location: DesignMasterReviewList.php?force_filter_assigned=not_assigned&document_type_id={$_POST['document_type_id']}");
    }
}
