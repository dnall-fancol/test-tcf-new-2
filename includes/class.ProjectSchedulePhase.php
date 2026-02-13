<?php
/**
 * @property int $id
 * @property int $project_schedule_id
 * @property string $name
 * @property int $duration_days
 * @property string $start_date
 * @property string $end_date
 * @property string $created_at
 */
class ProjectSchedulePhase extends Zend_Db_Table_Row_Abstract {
    private $_projectSchedule = null;

    private $_categories = null;

    /**
     * @return ProjectScheduleSchedule
     */
    public function fetchProjectSchedule() {
        if($this->_projectSchedule === null) {
            $schedulesT = new ProjectScheduleSchedules();
            $this->_projectSchedule = $schedulesT->fetchById($this->project_schedule_id);
        }

        return $this->_projectSchedule;
    }

    /**
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllCategories() {
        if($this->_categories === null) {
            $categoriesT = new ProjectScheduleCategories();
            $this->_categories = $categoriesT->fetchAllByPhaseId($this->id);
        }

        return $this->_categories;
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleCategory[]
     */
    public function findCategories($order = null) {
        $categoriesT = new ProjectScheduleCategories();
        return $categoriesT->fetchAllByPhaseId($this->id, $order);
    }

    public function getName() {
        return $this->name;
    }

    public function isComplete() {
        if($this->isSatisfied()) {
            return true;
        }
        return false;
    }

    public function isPastDue() {
        if($this->isComplete()) return false;
        if(strtotime($this->end_date) < strtotime('now')) {
            return true;
        }
        return false;
    }

    public function isSatisfied() {
        foreach($this->fetchAllCategories() as $category) {
            if(!$category->isSatisfied()) {
                return false;
            }
        }

        return true;
    }

    public function calculateDurationDaysFromDates($save = true) {
        if(!PSDate::exists($this->start_date) || !PSDate::exists($this->end_date)) {
            $this->duration_days = 0;
        }

        $this->duration_days = PSDate::calculateNumDaysBetweenDates($this->start_date, $this->end_date);

        if($save) {
            $this->save();
        }
    }

    public function hasDates() {
        if(PSDate::exists($this->start_date) && PSDate::exists($this->end_date)) {
            return true;
        }
        return false;
    }

    public function emptyDatesAndDuration($save = true) {
        $this->start_date = '0000-00-00 00:00:00';
        $this->end_date = '0000-00-00 00:00:00';
        $this->duration_days = 0;

        if($save) {
            $this->save();
        }
    }

    public function delete() {
        $this->_categories = null;

        foreach($this->fetchAllCategories() as $category) {
            $category->delete();
        }

        parent::delete();
    }
}
