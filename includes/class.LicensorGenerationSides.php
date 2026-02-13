<?php

require_once('class.CardPanels.php');
require_once('class.LicensorGenerationSide.php');

class LicensorGenerationSides extends TableBaseAbstract
{
    protected $_name = 'licensor_generation_sides';
    protected $_rowClass = 'LicensorGenerationSide';

    /**
     * @param int $id
     * @return LicensorGenerationSide
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $status
     * @return LicensorGenerationSide[]
     */
    public function fetchForProcessQueue($status)
    {
        return $this->fetchAll(
            $this->select()->where('status = ?', $status)
                ->limit(140)
                ->order('created_at')
        );
    }

    /**
     * @param $status
     * @param $project
     * @param $card
     * @param $panel
     * @param $side
     * @param $sort_col
     * @param $sort_direction
     * @param null $start
     * @param null $length
     * @param bool $getTotalOnly
     */
    public function listSearch($status, $project, $card, $panel, $side, $sort_col, $sort_direction,
                               $start = null, $length = null, $getTotalOnly = false)
    {

        $sel = $this->select()->setIntegrityCheck(false);

        if ($getTotalOnly) {
            $sel->from(array('lgs' => 'licensor_generation_sides'), array('total' => 'COUNT(DISTINCT lgs.id)'));
        } else {
            $sel->from(array('lgs' => 'licensor_generation_sides'),
                array('lgs.id', 'lgs.created_at', 'lgs.side', 'lgs.status', 'lgs.started_at',
                    'lgs.completed_at', 'lgs.force_generate', 'lgs.result_info'));
        }

        $sel
            ->join(array('cap' => 'card_panels'), 'cap.id = lgs.card_panel_id', array())
            ->join(array('subp' => 'subset_panels'), 'subp.id = cap.subset_panel_id', array('subp.panel_code'))
            ->join(array('ca' => 'cards'), 'ca.id = cap.card_id', array('ca.topps_card_id'))
            ->join(array('sub' => 'subsets'), 'sub.id = ca.subset_id', array())
            ->join(array('com' => 'components'), 'com.id = sub.component_id', array())
            ->join(array('pr' => 'projects'), 'pr.id = com.project_id', array('project_code' => 'pr.code'));

        if ($status !== 'all') {
            $sel->where("lgs.status = ?", $status);
        }

        if (!empty($project)) {
            $sel->where("pr.id = ?", $project);
        }

        if (!empty($card)) {
            $sel->where("ca.topps_card_id = ?", $card);
        }

        if (!empty($panel)) {
            $sel->where("subp.panel_code = ?", $panel);
        }

        if (!empty($side)) {
            $sel->where("lgs.side = ?", $side);
        }

        if ($getTotalOnly) {
            $fetched = $this->fetchAll($sel);
            return $fetched[0]['total'];
        }

        $sel->group('lgs.id');

        if ($sort_col === 'id') {
            $sel->order(array('lgs.id ' . $sort_direction));
        }

        if ($start !== null && $length !== null) {
            if ($length != -1) {
                $sel->limit((int)$length, (int)$start);
            }
        }

        return $this->fetchAll($sel);
    }

    public function statusNameIndex()
    {
        return array(
            ProcessQueue::STATUS_QUEUED => 'Queued',
            ProcessQueue::STATUS_PROCESSING => 'Processing',
            ProcessQueue::STATUS_ERROR => 'Error',
            ProcessQueue::STATUS_COMPLETE => 'Complete',
        );
    }
}
