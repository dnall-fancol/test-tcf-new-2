<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');

$subsetsT = new Subsets();
$subsetRelicsT = new SubsetRelics();
$subsetTypesT = new SubsetTypes();
$subsetAutoTypesT = new SubsetAutoTypes();
$errors = array();

if(isset($_POST['save'])) {
    $relics_per_subject = 0;
    $subset_auto_type_id = new Zend_Db_Expr('NULL');
    $subset_type_id = new Zend_Db_Expr('NULL');

    if(!empty($_POST['subset_id'])) {
        $subset_id = $_POST['subset_id'];
        $subset = $subsetsT->fetchById($subset_id);
        if(!$subset) $errors[] = 'Subset not found';
    } else {
        $errors[] = 'Subset not provided';
    }

    if(!empty($_POST['subset_type_id'])) {
        $subset_type_id = $_POST['subset_type_id'];
        $subsetType = $subsetTypesT->fetchById($subset_type_id);

        if($subsetType->is_auto) {
            if(!empty($_POST['subset_auto_type_id'])) {
                $subset_auto_type_id = $_POST['subset_auto_type_id'];
            } else {
                $errors[] = 'Subset auto type not provided';
            }
        }

        if($subsetType->is_relic) {
            if(!empty($_POST['relics_per_subject'])) {
                $relics_per_subject = intval($_POST['relics_per_subject']);
                if(!$relics_per_subject) {
                    $errors[] = 'Relics per subject should be an integer';
                }
            } else {
                $errors[] = 'Relics per subject not provided';
            }
        }
    } else {
        $errors[] = 'Subset type not provided';
    }

    $subsetRelicList = array();
    if(!empty($_POST['subset_relics'])) {
        $row = 0;
        foreach($_POST['subset_relics'] as $subsetRelic) {
            $row++;
            if(!$subsetRelic['alternate_relic_type_id']) $subsetRelic['alternate_relic_type_id'] = new Zend_Db_Expr('NULL');
            if(!$subsetRelic['subset_relic_type_id']) $errors[] = 'Error with relic type on row '.$row;
            if(!$subsetRelic['relic_width'] || !is_numeric($subsetRelic['relic_width'])) $errors[] = 'Error with relic width on row '.$row;
            if(!$subsetRelic['relic_height'] || !is_numeric($subsetRelic['relic_height'])) $errors[] = 'Error with relic height on row '.$row;

            $subsetRelicList[] = $subsetRelic;
        }
    }

    if(!count($errors) && $subset) {
        $subset->subset_type_id = $subset_type_id;
        $subset->subset_auto_type_id = $subset_auto_type_id;
        $subset->relics_per_subject = $relics_per_subject;
        $subset->save();

        $existingSubsetRelicList = array();
        foreach($subset->getSubsetRelics(null) as $subsetRel) {
            $existingSubsetRelicList[] = $subsetRel;
        }

        foreach($subsetRelicList as $subRelic_i => $subRelic_) {
            if(isset($existingSubsetRelicList[$subRelic_i])) {
                $existingSubsetRelicList[$subRelic_i]->alternate_relic_type_id = $subRelic_['alternate_relic_type_id'];
                $existingSubsetRelicList[$subRelic_i]->subset_relic_type_id = $subRelic_['subset_relic_type_id'];
                $existingSubsetRelicList[$subRelic_i]->relic_width = $subRelic_['relic_width'];
                $existingSubsetRelicList[$subRelic_i]->relic_height = $subRelic_['relic_height'];

                $existingSubsetRelicList[$subRelic_i]->save();
            } else {
                $subsetRelicsT->insert(array(
                    'subset_id' => $subset->id,
                    'subset_relic_type_id' => $subRelic_['subset_relic_type_id'],
                    'alternate_relic_type_id' => $subRelic_['alternate_relic_type_id'],
                    'relic_width' => $subRelic_['relic_width'],
                    'relic_height' => $subRelic_['relic_height']
                ));
            }
        }

        $subset->setSubsetRelicActiveStatuses();
        echo json_encode(array('status'=>'ok'));
        exit();
    }
} else if(isset($_GET['get_subset_relics'])) {
    $subset = $subsetsT->fetchById($_GET['get_subset_relics']);
    echo json_encode($subset->getSubsetRelics(null)->toArray());
    exit();
} else if(isset($_GET['get_subset_type'])) {
    if($subset = $subsetsT->fetchById($_GET['get_subset_type'])) {
        if($subset->subset_type_id) {
            echo json_encode($subset->getATORELSubsetType()->toArray());
            exit();
        }
    }

    echo json_encode(null);
    exit();
}

echo json_encode(array('status'=>'error', 'errors'=>$errors));