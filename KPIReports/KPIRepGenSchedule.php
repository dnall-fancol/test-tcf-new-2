<?php

abstract class KPIRepGenSchedule
{
    protected $start;
    protected $end;
    protected $milestoneIds;
    protected $projectIds;

    public function __construct($projectIds, $milestoneIds, $start, $end)
    {
        $this->projectIds = $projectIds;
        $this->milestoneIds = $milestoneIds;
        $this->start = $start;
        $this->end = $end;
    }

    abstract public function search();
}