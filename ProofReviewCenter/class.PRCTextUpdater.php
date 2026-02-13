<?php
require_once '../includes/class.ProofSets.php';
require_once '../includes/class.CardVariables.php';
require_once '../libs/simplediff.php';

class PRCTextUpdater {
    protected $_proofSetPage;

    /**
     * @param ProofSetPage $proofSetPage
     */
    public function __construct($proofSetPage) {
        $this->_proofSetPage = $proofSetPage;
    }

    /**
     * @param CardVariable $cardVariable
     * @return null|DataRepository
     */
    public function getRepoUpdateForCardVariable($cardVariable) {
        foreach($this->_proofSetPage->getAnnotations() as $annotation) {
            if($annotation->data_repository_id && $annotation->card_variable_id == $cardVariable->id) {
                $drT = new DataRepository();
                $exists = $drT->fetchById($annotation->data_repository_id);
                if($exists) {
                    return $exists;
                }
            }
        }
        return null;
    }

    /**
     * @param CardVariable $cardVariable
     */
    public function setCardVariableIfHasRepoUpdate($cardVariable) {
        $repoUpdateForCardVar = $this->getRepoUpdateForCardVariable($cardVariable);
        if($repoUpdateForCardVar) {
            $cardVariable->setValueFromRepo($repoUpdateForCardVar);
        }
    }

    public function getCardVariables($asArray = false) {
        $cvT = new CardVariables();
        $cardVariables = array();

        foreach($cvT->fetchByCardPanelId($this->_proofSetPage->card_panel_id) as $cardVariable) {
            $subsetVariable = $cardVariable->getSubsetVariable();
            if($subsetVariable &&
                !$subsetVariable->is_csv &&
                empty($subsetVariable->source_table) &&
                $subsetVariable->getVariableType()->name === 'Text') {
                $this->setCardVariableIfHasRepoUpdate($cardVariable);
                if($asArray === true) {
                    $cardVariables[] = $cardVariable->toArray();
                } else {
                    $cardVariables[] = $cardVariable;
                }
            }
        }

        return $cardVariables;
    }

    public function getOrCreateRepoSet() {
        $proofSet = $this->_proofSetPage->getProofSet();
        $dataRepoSet = $proofSet->getDataRepositorySet();
        if(!$dataRepoSet) {
            $repoSetsT = new DataRepositorySets();
			$rawData = (string) 'PRC UPDATE|'.$proofSet->file_name;
			$setId = $repoSetsT->insert(array(
                'raw_data' => $rawData
            ));
            $dataRepoSet = $repoSetsT->fetchById($setId);
            $proofSet->data_repository_set_id = $dataRepoSet->id;
            $proofSet->save();
        }
        return $dataRepoSet;
    }

    public function checkForUpdates($data) {
        $cvT = new CardVariables();
        $updates = array();

        foreach($data as $cardVariableWrap) {
            $cardVariableId = $cardVariableWrap['card_variable_id'];
            $newVariableVal = $cardVariableWrap['new_variable_value'];
            $proofSetPageId = $cardVariableWrap['proof_set_page_id'];

            $cardVariable = $cvT->fetchById($cardVariableId);
            $this->setCardVariableIfHasRepoUpdate($cardVariable);
            $oldVariableVal = $cardVariable->variable_value;
            $subsetVariable = $cardVariable->getSubsetVariable();

            if($newVariableVal != $oldVariableVal) {
                $update = array(
                    'card_variable_id' => $cardVariable->id,
                    'annotations' => array(),
                    'old_variable_value' => $oldVariableVal,
                    'new_variable_value' => $newVariableVal,
                    'proof_set_page_id' => $proofSetPageId
                );

                $htmlDiff = htmlDiff($oldVariableVal, $newVariableVal);
                $update['annotations'][] = "Variable \"{$subsetVariable->name}\" updated: ".$htmlDiff;

                $updates[] = $update;
            }
        }

        return $updates;
    }

    public function makeUpdates($updates, $userId) {
        $cvT = new CardVariables();
        $annoT = new ProofSetPageAnnotations();
	    $categoriesT = new ProofSetPageAnnotationCategories();
        $drT = new DataRepository();
        $repoSet = $this->getOrCreateRepoSet();
        $response = array('annotations' => array());
        $annotationsAdded = false;

	    $textRevisionCategory = $categoriesT->fetchByName('TEXT REVISION:');
	    if(!$textRevisionCategory) {
		    $textRevisionCategory = $categoriesT->fetchByName('TEXT REVISION');
	    }

        foreach($updates as $update) {
            if(!count($update['annotations'])) continue;
            $cardVariable = $cvT->fetchById($update['card_variable_id']);
            $this->setCardVariableIfHasRepoUpdate($cardVariable);
            $subsetVariable = $cardVariable->getSubsetVariable();
            $card = $cardVariable->getCard();
            $project = $card->getProject();

            $updateData = array(
                'data_repository_set_id' => $repoSet->id,
                'project_id' => $project->id,
                'topps_card_id' => $card->topps_card_id,
                'variable_type_id' => $subsetVariable->variable_type,
                'data_format' => 'plain',
                'variable_value' => $update['new_variable_value'],
                'updated_by' => $userId,
                'dt_uploaded' => new Zend_Db_Expr('NOW()')
            );

            if($cardVariable->value_set_from_repo && $cardVariable->repo_set_from) {
                $where = $drT->getAdapter()->quoteInto('id = ?', $cardVariable->repo_set_from->id);
                $drT->update($updateData, $where);
                $newRepoId = $cardVariable->repo_set_from->id;
            } else {
                $newRepoId = $drT->insert($updateData);
            }

            foreach($update['annotations'] as $newAnnoText) {
	            $newAnnoData = array(
		            'card_variable_id' => $cardVariable->id,
		            'data_repository_id' => $newRepoId,
		            'proof_set_page_id' => $this->_proofSetPage->id,
		            'annotation' => $newAnnoText,
		            'updated_by' => $userId,
		            'dt_added' => new Zend_Db_Expr('NOW()')
	            );

	            if($textRevisionCategory) {
		            $newAnnoData['category_id'] = $textRevisionCategory->id;
	            }

                $newAnnoId = $annoT->insert($newAnnoData);
                $annotationsAdded = true;

                $newAnno = $annoT->fetchById($newAnnoId);
                $response['annotations'][] = $newAnno->toArray();
            }
        }

        if ($annotationsAdded) {
            $this->_proofSetPage->status = 'R';
            $this->_proofSetPage->status_updated_by = $userId;
            $this->_proofSetPage->updated_by = $userId;
            $this->_proofSetPage->save();
        }

        return $response;
    }
}
