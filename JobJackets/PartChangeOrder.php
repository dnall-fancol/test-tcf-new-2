<?php

require_once('class.EPace.php');

class PartChangeOrder
{
    protected $changeOrderId;
    protected $description = '';

    public function __construct($changeOrderId, $fullDescription)
    {
        $this->changeOrderId = $changeOrderId;

        $this->parseDescription($fullDescription);
    }

    protected function parseDescription($fullDescription)
    {
        $spilt = explode("\n", trim($fullDescription));

        if (count($spilt) && strlen($spilt[0])) {
            $this->description = trim($spilt[0]);
        }
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getChangeOrderId()
    {
        return $this->changeOrderId;
    }

    /**
     * @param PaceJobPart $paceJobPart
     * @return PartChangeOrder[]
     * @throws Exception
     */
    public static function fetchForPaceJobPart(PaceJobPart $paceJobPart)
    {
        $partChangeOrders = array();

        if ($paceJobPart->isBackedByPace()) {
            $paceJob = $paceJobPart->paceJob();
            $epace = new EPace(IS_EPACE_STAGING);

            $query = "SELECT coautoinc, codescription
				FROM changeorder
				WHERE ccmasterid = '" . addslashes($paceJob->job_number) . "'
				AND ccjobpart = '" . addslashes($paceJobPart->job_part) . "'";

            $rows = $epace->query($query, 1);

            if ($rows === false) {
                throw new Exception($epace->getError());
            }

            foreach ($rows as $row) {
                $pco = new PartChangeOrder($row['coautoinc'], $row['codescription']);
                $partChangeOrders[] = $pco;
            }
        }

        return $partChangeOrders;
    }
}
