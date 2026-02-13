<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

$formsT = new Forms();

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    formAPIError("No form ids provided.");
}

try {
    foreach ($_POST['ids'] as $formId) {
        $formId = (int)$formId;

        if ($formId) {
            $form = $formsT->fetchById($formId);

            if ($form) {
                if (count($form->getFormSubsets())) {
                    throw new Exception("Cannot delete form ({$form->name}) with subsets still attached.");
                }

                $allImposRes = $form->getAllImpositionsForForm();
                $impoIdsToDelete = array();

                while ($allImposRow = mysql_fetch_assoc($allImposRes)) {
                    $proofSetRes = mysql_query("SELECT ps.id
                            FROM proof_sets ps
                            WHERE
                                ps.imposition_id={$allImposRow['id']}
                                AND ps.date_published!='0000-00-00 00:00:00'
                            LIMIT 1");

                    $numProofSets = mysql_num_rows($proofSetRes);

                    if ($numProofSets > 0) {
                        throw new Exception("Cannot delete Form {$form->name} with published proof sets attached to Imposition {$allImposRow['name']}");
                    } else {
                        $impoIdsToDelete[] = $allImposRow['id'];
                    }
                }

                foreach ($impoIdsToDelete as $impoIdToDelete) {
                    mysql_query("delete from imposlots where imposition_id = {$impoIdToDelete}");
                    mysql_query("delete from imposition where id = {$impoIdToDelete}");
                }

                foreach ($form->getFormCards() as $formCard) {
                    $formCard->delete();
                }

                $form->delete();
            }
        }
    }
} catch (Exception $e) {
    error_log($e);
    formAPIError($e->getMessage());
}

echo json_encode(array(
    'error' => false,
));
