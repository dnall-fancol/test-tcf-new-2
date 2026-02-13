<?php

require_once('class.FormSubset.php');

class FormSubsets extends TableBaseAbstract
{
    protected $_name = 'form_subsets';
    protected $_rowClass = 'FormSubset';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param $formId
     * @return FormSubset[]
     */
    public function fetchByFormId($formId)
    {
        $q = $this
            ->select()
            ->setIntegrityCheck(false)
            ->from('form_subsets')
            ->join('subsets', 'form_subsets.subset_id = subsets.id', array())
            ->where('form_subsets.form_id = ?', $formId)
            ->order('subsets.name');

        return $this->fetchAll($q);
    }

    /**
     * @param $subsetId
     * @return FormSubset[]
     */
    public function fetchBySubsetId($subsetId)
    {
        $q = $this
            ->select()
            ->setIntegrityCheck(false)
            ->from('form_subsets')
            ->join('subsets', 'form_subsets.subset_id = subsets.id', array())
            ->where('form_subsets.subset_id = ?', $subsetId)
            ->order('subsets.name');

        return $this->fetchAll($q);
    }

    public function fetchByFormIdAndSubsetId($formId, $subsetId)
    {
        return $this->fetchRow(
            $this->select()->where('form_id = ?', $formId)->where('subset_id = ?', $subsetId)
        );
    }

    /**
     * @param int $formId
     * @param Subset $subset
     * @param int $userId
     * @return FormSubset
     */
    public function createFormSubset($formId, $subset, $userId)
    {
        $formSubsetId = $this->insert(array(
            'form_id' => $formId,
            'subset_id' => $subset->id,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_user_id' => $userId,
        ));

        $formSubset = $this->fetchById($formSubsetId);
        $subset->updateFormNumber();
        return $formSubset;
    }
}
