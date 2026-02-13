<?php

require_once('class.ImageBillingSnapshot.php');
require_once('../Dashboard/ImageBillingHelper.php');
require_once('../Dashboard/class.CurrentBudgetNumbers.php');
require_once('../includes/class.Projects.php');

class ImageBillingSnapshots extends TableBaseAbstract {
    protected $_name = 'image_billing_snapshots';
	protected $_rowClass = 'ImageBillingSnapshot';

	public function fetchById($id) {
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByProjectId($project_id) {
        return $this->fetchAll($this->select()->where('project_id = ?', $project_id));
    }

    public function fetchByUserId($user_id) {
        return $this->fetchAll($this->select()->where('user_id = ?', $user_id));
    }

    public function take_snapshot($project_id, $user_id, $from_archive = false) {
        $new_snap = array (
            'project_id' => $project_id,
            'user_id' => $user_id,
            'dt_snapshot' => new Zend_Db_Expr('NOW()'),
            'snapshot' => ''
        );

        $projectsClass = new Projects();
        $project = $projectsClass->fetchById($project_id);

        ImageBillingHelper::get_billings($project_id, $from_archive);
        ImageBillingHelper::setup_billing_summary('normal');
        ImageBillingHelper::parse_billing_summary('normal');

        $new_snap['snapshot'] = ImageBillingHelper::$billing_summary;

        $numbers = new CurrentBudgetNumbers($project_id, true, $project);
        $numbers->get_subset_numbers();

        $new_snap['snapshot']['current_budget_numbers'] = $numbers->numbers;

        $new_snap['snapshot'] = json_encode($new_snap['snapshot']);

        $id = $this->insert($new_snap);
        return $this->fetchById($id);
    }
}
