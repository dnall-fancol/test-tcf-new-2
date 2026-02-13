<?php
require_once('helper-Date.php');

class PSScheduleHealthBar {
    /**
     * @var ProjectScheduleSchedule
     */
    private $schedule;

    private $status;

    private $percentComplete;

    private $daysOffCriticalPath;

    /**
     * @param ProjectScheduleSchedule $schedule
     * @param bool $recalculate
     * @throws Exception
     */
    public function __construct($schedule, $recalculate = false) {
        $this->schedule = $schedule;

        if(!$this->schedule->hasStreetDate()) throw new Exception('Street does not exist. Unable to calculate health.');

        $this->schedule->setScheduleSummaryDetails();

        if(!$this->schedule->calculated) {
            throw new Exception('Schedule has not been calculated yet. Unable to calculate health.');
        }

        if($recalculate === true) {
            $this->setPercentComplete();
            $this->setStatus();

            $schedule->setCompletionPercent($this->percentComplete, $this->status);
            $schedule->save();
        } else {
            $this->percentComplete = $schedule->completion_percent;
            $this->status = $schedule->completion_health_status;
        }
    }

    private function setPercentComplete() {
        $daysBetweenSchedule = PSDate::calculateNumDaysBetweenDates($this->schedule->summaryStartDate,
            $this->schedule->summaryEndDate);

        $daysBetweenStartAndNow = PSDate::calculateNumDaysBetweenDates($this->schedule->summaryStartDate, 'now');

        $this->percentComplete = floor(($daysBetweenStartAndNow/$daysBetweenSchedule)*100);
    }

    private function setStatus() {
        $this->daysOffCriticalPath = $this->schedule->daysOffCriticalPath();
        if($this->daysOffCriticalPath < -14) {
            $this->status = PSScheduleHealthStatuses::Red;
        } else if($this->daysOffCriticalPath < 0 && $this->daysOffCriticalPath >= -14) {
            $this->status = PSScheduleHealthStatuses::Yellow;
        } else {
            $this->status = PSScheduleHealthStatuses::Green;
        }
    }

    public function getStatus() {
        return $this->status;
    }

    private function getStatusColorHex() {
        if($this->status === PSScheduleHealthStatuses::Yellow) {
            return 'e5de1a';
        } else if($this->status === PSScheduleHealthStatuses::Red) {
            return 'd30a34';
        } else {
            return '16a41c';
        }
    }

    public function getStatusDescription() {
        if($this->status === PSScheduleHealthStatuses::Red) {
            return 'red';
        } else if($this->status === PSScheduleHealthStatuses::Yellow) {
            return 'yellow';
        } else {
            return 'green';
        }
    }

    public function jsonSerialize() {
        return array(
            'status' => $this->status,
            'percentComplete' => $this->percentComplete,
            'statusDescription' => $this->getStatusDescription(),
            'scheduleId' => $this->schedule->id,
            'statusColor' => $this->getStatusColorHex()
        );
    }
}

final class PSScheduleHealthStatuses {
    const Red = 1;
    const Yellow = 2;
    const Green = 3;

    private function __construct() {}
}
