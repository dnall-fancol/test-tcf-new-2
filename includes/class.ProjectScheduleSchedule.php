<?php
/**
 * @property int $id
 * @property int $project_id
 * @property string $street_date
 * @property string $created_at
 * @property string $description
 * @property string $recalculate_required_at
 * @property int $is_being_recalculated
 * @property int $calculated
 * @property int $average_manufacturing_time
 * @property int $completion_percent
 * @property int $completion_health_status
 * @property string $completion_percent_set_at
 * @property string $last_recalculate_required_at
 */
class ProjectScheduleSchedule extends Zend_Db_Table_Row_Abstract {
    private $_project = null;

    private $_phases = null;

    public $summaryName;
    public $summaryStartDate;
    public $summaryEndDate;
    public $summaryDuration = 0;

    private $summaryPhasesComplete = null;

    public $taskRowMapHelper = array();

    /**
     * @return Project
     */
    public function fetchProject() {
        if($this->_project === null) {
            $projectsT = new Projects();
            $this->_project = $projectsT->fetchById($this->project_id);
        }

        return $this->_project;
    }

    /**
     * @return ProjectSchedulePhase[]
     */
    public function fetchAllPhases() {
        if($this->_phases === null) {
            $phasesT = new ProjectSchedulePhases();
            $this->_phases = $phasesT->fetchAllByProjectScheduleId($this->id);
        }

        return $this->_phases;
    }

    /**
     * @param null|string|array $order
     * @return ProjectSchedulePhase[]
     */
    public function findPhases($order = null) {
        $phasesT = new ProjectSchedulePhases();
        return $phasesT->fetchAllByProjectScheduleId($this->id, $order);
    }

    /**
     * @return ProjectScheduleTask[]
     */
    public function fetchAllTasks() {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchAllBySchedule($this->id);
    }

    /**
     * @param string|array $order
     * @return ProjectScheduleTask[]
     */
    public function fetchAllCriticalTasks($order = 'task.end_date') {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchAllBySchedule($this->id, 1, $order);
    }

    public function daysOffCriticalPath() {
        $endDate = null;

        foreach($this->fetchAllCriticalTasks() as $criticalTask) {
            if(!$criticalTask->is_satisfied) {
                $endDate = $criticalTask->end_date;
                break;
            }
        }

        if(!$endDate) return 0;
        $dateEndNorm = date('Y-m-d', strtotime($endDate));
        if(strtotime($dateEndNorm) > strtotime(date('Y-m-d'))) {
            $daysBetween = PSDate::calculateNumDaysBetweenDates('now', $dateEndNorm);
        } else {
            $daysBetween = -1 * abs(PSDate::calculateNumDaysBetweenDates($dateEndNorm, 'now'));
        }

        return $daysBetween;
    }

    /**
     * @return ProjectScheduleTask[]
     */
    public function fetchAllStreetDateTasks() {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchAllStreetDatesBySchedule($this->id);
    }

    /**
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllCategories() {
        $catsT = new ProjectScheduleCategories();
        return $catsT->fetchAllBySchedule($this->id);
    }

    public function setCompletionPercent($percent, $healthStatus) {
        $this->completion_percent_set_at = date('Y-m-d H:i:s');
        $this->completion_percent = $percent;
        $this->completion_health_status = $healthStatus;
    }

    public function updateDetailsLastViewed() {
        $this->details_last_viewed = date('Y-m-d H:i:s');
    }

    /**
     * @return ProjectScheduleCategory[]
     */
    public function fetchBottomLevelCategories() {
        $catsT = new ProjectScheduleCategories();
        return $catsT->fetchAllBottomLevelBySchedule($this->id);
    }

    public function hasStreetDate() {
        if(PSDate::exists($this->street_date)) {
            return true;
        }

        return false;
    }

    public function calculateSchedule() {
        if($this->hasStreetDate() && !$this->is_being_recalculated) {
            $this->is_being_recalculated = 1;
            $this->unsetRequiresRefresh();
            $this->save();
            $calc = new PSCalculateSchedule($this);
            $this->is_being_recalculated = 0;
            $this->calculated = 1;
            $this->save();
            $healthBar = new PSScheduleHealthBar($this, true);
        }
    }

    /**
     * @return ProjectScheduleTask
     */
    public function fetchFirstStartDate() {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchFirstStartDateInSchedule($this->id);
    }

    /**
     * @return ProjectScheduleTask
     */
    public function fetchLastEndDate() {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchLastEndDateInSchedule($this->id);
    }

    public function requiresRefresh() {
        if($this->recalculate_required_at != '0000-00-00 00:00:00') {
            return true;
        }
        return false;
    }

    public function setRequiresRefresh() {
        $this->recalculate_required_at = new Zend_Db_Expr('NOW()');
        $this->last_recalculate_required_at = new Zend_Db_Expr('NOW()');
    }

    public function unsetRequiresRefresh() {
        $this->recalculate_required_at = '0000-00-00 00:00:00';
    }

    public function isSatisfied() {
        if($this->summaryPhasesComplete === null) {
            $this->setScheduleSummaryDetails();
        }
        return $this->summaryPhasesComplete;
    }

    public function setScheduleSummaryDetails() {
        $project = $this->fetchProject();
        $numPhases = 0;
        $numPhasesComplete = 0;

        $this->summaryName = "{$project->code} - {$project->name}";

        foreach($this->fetchAllPhases() as $phase) {
            if(!$this->summaryStartDate || strtotime($this->summaryStartDate) > strtotime($phase->start_date)) {
                $this->summaryStartDate = $phase->start_date;
            }

            if(!$this->summaryEndDate || strtotime($this->summaryEndDate) < strtotime($phase->end_date)) {
                $this->summaryEndDate = $phase->end_date;
            }

            $numPhases++;
            if($phase->isSatisfied()) {
                $numPhasesComplete++;
            }

            $this->summaryDuration += $phase->duration_days;
        }

        if($numPhases && $numPhases === $numPhasesComplete) {
            $this->summaryPhasesComplete = true;
        } else {
            $this->summaryPhasesComplete = false;
        }
    }
}
