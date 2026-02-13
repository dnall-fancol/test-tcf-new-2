<?php

require_once('class.Projects.php');
require_once('class.Subsets.php');
require_once('class.Form.php');
require_once('class.FormSubsets.php');
require_once('class.FormCards.php');

class Forms extends TableBaseAbstract
{
    protected $_name = 'forms';
    protected $_rowClass = 'Form';

    /**
     * @param $id
     * @return Form|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectId
     * @param string $order
     * @return Form[]
     */
    public function fetchByProjectId($projectId, $order = 'name')
    {
        return $this->fetchAll(
            $this->select()
                ->where('project_id = ?', $projectId)
                ->order($order)
        );
    }

    /**
     * @param int $projectId
     * @return Form
     */
    public function fetchByProjectIdHighestFormNumber($projectId)
    {
        return $this->fetchRow(
            $this->select()
                ->where('project_id = ?', $projectId)
                ->order('name desc')
        );
    }

    /**
     * @param $projectId
     * @param $name
     * @return Form|null
     */
    public function fetchByProjectIdAndName($projectId, $name)
    {
        return $this->fetchRow(
            $this->select()->where('project_id = ?', $projectId)->where('name = ?', $name)
        );
    }

    /**
     * @param int $projectId
     * @param int $name
     * @param int $userId
     * @param int $slotsTotal
     * @param int $slotsWide
     * @return Form
     */
    public function createForm($projectId, $name, $userId,
                               $slotsTotal = 0, $slotsWide = 0,
                               $nameDescription = '')
    {
        $ins = array(
            'name' => $name,
            'project_id' => $projectId,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_user_id' => $userId,
            'num_slots_total' => $slotsTotal,
            'num_slots_wide' => $slotsWide,
            'name_description' => $nameDescription,
        );

        $formId = $this->insert($ins);
        return $this->fetchById($formId);
    }

    public function userHasAccessToManageForms(User $user)
    {
        return ($user->has_perm('Project Management')
            || $user->has_perm('Card Management')
            || in_array(trim($user->username), array(
                'kford',
                'kwaterhouse',
                'bfogarty',
                'mmcgowan',
                'zbrooks',
                'lveraslandron',
                'TraciFessele',
                'lrodriguez',
                'rcannata',
                'lkerlew',
                'pduffy',
                'fcastillo',
                'eprevius',
            ), true));
    }

    public function userHasAccessToViewForms(User $user)
    {
        return $this->userHasAccessToManageForms($user);
    }

    /**
     * @param string $desc
     * @return Form|null
     */
    public function fetchByImpositionDescription($desc)
    {
        $form = null;

        if ($desc && strpos($desc, Form::$externalRequestModuleKeyPrefix) === 0) {
            $split = explode("_", $desc);
            $splitCount = count($split);

            if ($splitCount === 3 || $splitCount === 4) {
                $formId = (int)$split[2];

                if ($formId) {
                    $form = $this->fetchById($formId);
                }
            }
        }

        return $form;
    }

    public function getHighestFormNumberForProject($projectId)
    {
        $highestFormNumber = 0;
        $form = $this->fetchByProjectIdHighestFormNumber($projectId);

        if ($form) {
            $highestFormNumber = (int)$form->name;
        }

        return $highestFormNumber;
    }
}
