<?php

class ProofgroupMilestoneHistoryQueue
{
    protected $histories = array();

    public function __construct()
    {

    }

    public function add(array $proofgroupMilestoneHistory)
    {
        $this->histories[] = $proofgroupMilestoneHistory;
    }

    public function save()
    {
        $historiesT = new ProofGroupMilestoneHistories();

        foreach ($this->histories as $history) {
            if (!empty($history['change_type'])
                && $history['change_type'] === 'estimated_date'
                && !empty($history['change_value'])) {
                $estDtTime = strtotime($history['change_value']);

                if ($estDtTime) {
                    $history['change_value'] = date('Y-m-d', $estDtTime);
                }
            }

            if (empty($history['change_value'])) {
                $history['change_value'] = new Zend_Db_Expr('NULL');
            }

            $historiesT->insert($history);
        }
    }
}
