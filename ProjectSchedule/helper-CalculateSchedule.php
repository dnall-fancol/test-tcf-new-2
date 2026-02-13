<?php
require_once('helper-CriticalPath.php');

class PSCalculateSchedule {
    private $_schedule;
    private $_streetDateInsertFormat;
    private $categoriesCalculated = array();

    /**
     * @var CriticalPathGraph
     */
    private $criticalPathGraph;

    private $taskCalc = array();
    private $tasksWith0Floats = array();

    /**
     * @param ProjectScheduleSchedule $schedule
     * @throws Exception
     */
    public function __construct($schedule) {
        if(!$schedule->hasStreetDate()) {
            throw new Exception('Cannot calculate schedule until street dates are provided');
        }

        $this->_schedule = $schedule;
        $this->_streetDateInsertFormat = $schedule->street_date.' 00:00:00';

        $this->criticalPathGraph = new CriticalPathGraph();

        $this->calcTasks();
        $this->calcCriticalFromPathGraph();

        $this->calcCategories();
        $this->calcPhases();
    }

    private function calcTasks() {
        $startingTasks = array();
        $streetTasks = array();

        foreach($this->_schedule->fetchAllTasks() as $task) {
            $task->emptyDates(false);
            $task->is_critical = 0;
            $task->save();

            $taskCalc = $this->setupTaskCalc($task->id);
            $taskCalc->isStartingTask = $task->isStartingTask();
            $taskCalc->isStreetDate = $task->isStreetDate();
            $taskCalc->task = $task;

            if($taskCalc->isStreetDate) {
                $task->end_date = $this->_streetDateInsertFormat;
                $task->setStartDateByDurationAndEndDate();
                $streetTasks[] = $task;
            }

            if($taskCalc->isStartingTask) {
                $startingTasks[] = $task;
            }

            $resPredSucc = mysql_query("SELECT task_id, predecessor_task_id FROM project_schedule_task_predecessors
                                        WHERE task_id = {$task->id} OR predecessor_task_id = {$task->id}");
            while($rowPredSucc = mysql_fetch_object($resPredSucc)) {
                if($rowPredSucc->task_id == $task->id) {
                    $taskCalc->predecessorIds[] = $rowPredSucc->predecessor_task_id;
                } else if($rowPredSucc->predecessor_task_id == $task->id) {
                    $taskCalc->successorIds[] = $rowPredSucc->task_id;
                }
            }
        }

        foreach($startingTasks as $task) {
            $this->forwardPass($task);
        }

        foreach($streetTasks as $task) {
            $this->backwardPass($task);
        }

        foreach($this->taskCalc as $calcTaskId => $calc) {
            $calc->task->save();
            if($calc->calcEarlyFinish - $calc->calcLateFinish === 0) {
                $this->tasksWith0Floats[$calcTaskId] = true;
            }
        }

        foreach($startingTasks as $task) {
            if(isset($this->tasksWith0Floats[$task->id])) {
                $path = new CriticalPath();
                $path->addNode($task);
                $this->criticalPathGraph->addPath($path);

                foreach($this->taskCalc[$task->id]->successorIds as $successorId) {
                    $this->createPaths($this->taskCalc[$successorId]->task, $task);
                }
            }
        }
    }

    private function calcCriticalFromPathGraph() {
        foreach($this->criticalPathGraph->getPaths() as $criticalPath) {
            if($this->taskCalc[$criticalPath->getLastNode()->id]->isStreetDate) {
                $numFloats0 = 0;
                $numNodes = 0;

                foreach($criticalPath->getNodes() as $node) {
                    $numNodes++;
                    if(isset($this->tasksWith0Floats[$node->id])) {
                        $numFloats0++;
                    }
                }

                if($numFloats0 === $numNodes) {
                    foreach($criticalPath->getNodes() as $node) {
                        $task = $this->taskCalc[$node->id]->task;
                        $task->is_critical = 1;
                        $task->save();
                    }
                }
            }
        }
    }

    /**
     * @param ProjectScheduleTask $task
     * @param ProjectScheduleTask $previousNode
     */
    private function createPaths($task, $previousNode) {
        if(isset($this->tasksWith0Floats[$task->id])) {
            foreach($this->criticalPathGraph->getPaths() as $criticalPath) {
                if($criticalPath->lastNodeMatches($previousNode)) {
                    $cloneCriticalPath = clone $criticalPath;
                    $cloneCriticalPath->addNode($task);
                    $this->criticalPathGraph->addPath($cloneCriticalPath);
                }
            }

            foreach($this->taskCalc[$task->id]->successorIds as $successorId) {
                $this->createPaths($this->taskCalc[$successorId]->task, $task);
            }

            foreach($this->criticalPathGraph->getPaths() as $criticalPathI => $criticalPath) {
                if(!$this->taskCalc[$task->id]->isStreetDate && $criticalPath->lastNodeMatches($task)) {
                    $this->criticalPathGraph->deletePathAtIndex($criticalPathI);
                }
            }
        }
    }

    /**
     * @param int $id
     * @return TaskCalculator
     */
    private function setupTaskCalc($id) {
        if(!isset($this->taskCalc[$id])) {
            $this->taskCalc[$id] = new TaskCalculator();
        }
        return $this->taskCalc[$id];
    }

    /**
     * @param ProjectScheduleTask $task
     * @param bool $forwardAncestors
     */
    private function forwardPass($task, $forwardAncestors = true) {
        $taskCalc = $this->setupTaskCalc($task->id);
        $taskCalc->forwardPassStarted = true;

        if($taskCalc->isStartingTask) {
            $taskCalc->calcEarlyStart = 0;
            $taskCalc->calcEarlyFinish = $task->getDurationDays();
        } else {
            $largestPredecessorEarlyFinish = 0;
            foreach($taskCalc->predecessorIds as $predecessorTaskId) {
                $predTaskCalc = $this->setupTaskCalc($predecessorTaskId);
                if(!$predTaskCalc->forwardPassStarted) {
                    $this->forwardPass($predTaskCalc->task, false);
                }
                if($predTaskCalc->calcEarlyFinish > $largestPredecessorEarlyFinish) {
                    $largestPredecessorEarlyFinish = $predTaskCalc->calcEarlyFinish;
                }
            }

            if($taskCalc->calcEarlyStart === null || $largestPredecessorEarlyFinish > $taskCalc->calcEarlyStart) {
                $taskCalc->calcEarlyStart = $largestPredecessorEarlyFinish;
            }

            $earlyStartPlusDuration = $taskCalc->calcEarlyStart + $task->getDurationDays();
            if($taskCalc->calcEarlyFinish === null || $earlyStartPlusDuration > $taskCalc->calcEarlyFinish) {
                $taskCalc->calcEarlyFinish = $earlyStartPlusDuration;
            }
        }

        if($forwardAncestors) {
            foreach($taskCalc->successorIds as $successorId) {
                $this->forwardPass($this->setupTaskCalc($successorId)->task);
            }
        }
    }

    /**
     * @param ProjectScheduleTask $task
     * @param bool $backwardsPredecessors
     */
    private function backwardPass($task, $backwardsPredecessors = true) {
        $taskCalc = $this->setupTaskCalc($task->id);

        if($taskCalc->isStreetDate) {
            $taskCalc->calcLateFinish = $taskCalc->calcEarlyFinish;
            $taskCalc->calcLateStart = $taskCalc->calcLateFinish - $task->getDurationDays();
        } else {
            $smallestSuccessorLateStart = null;

            $toUseEndDate = (PSDate::exists($task->end_date)) ? $task->end_date : null;

            foreach($taskCalc->successorIds as $successorTaskId) {
                $successorTaskCalc = $this->setupTaskCalc($successorTaskId);
                $successorTask = $successorTaskCalc->task;
                if($successorTaskCalc->calcLateStart === null) {
                    $this->backwardPass($successorTask, false);
                }

                if($smallestSuccessorLateStart === null || $successorTaskCalc->calcLateStart < $smallestSuccessorLateStart) {
                    $smallestSuccessorLateStart = $successorTaskCalc->calcLateStart;
                }

                if(($successorTask->hasDates()) && (!$toUseEndDate || strtotime($successorTask->start_date) < strtotime($toUseEndDate))) {
                    $toUseEndDate = $successorTask->start_date;
                }
            }

            if($toUseEndDate) {
                $task->end_date = $toUseEndDate;
                $task->setStartDateByDurationAndEndDate(false);
            }

            if($taskCalc->calcLateFinish === null || $smallestSuccessorLateStart < $taskCalc->calcLateFinish) {
                $taskCalc->calcLateFinish = $smallestSuccessorLateStart;
            }

            $lateStartMinusDuration = $taskCalc->calcLateFinish - $task->getDurationDays();
            if($taskCalc->calcLateStart === null || $lateStartMinusDuration < $taskCalc->calcLateStart) {
                $taskCalc->calcLateStart = $lateStartMinusDuration;
            }
        }

        if($backwardsPredecessors) {
            foreach($taskCalc->predecessorIds as $predecessorId) {
                $this->backwardPass($this->setupTaskCalc($predecessorId)->task);
            }
        }
    }

    /**
     * @param ProjectScheduleCategory $category
     * @return array
     */
    private function getEarliestStartAndLatestEndFromTasks($category) {
        $return = array('start_date' => null, 'end_date' => null);
        foreach($category->fetchAllTasks() as $task) {
            if(!$return['start_date']
                || strtotime($task->start_date) < strtotime($return['start_date'])) {
                $return['start_date'] = $task->start_date;
            }
            if(!$return['end_date']
                || strtotime($task->end_date) > strtotime($return['end_date'])) {
                $return['end_date'] = $task->end_date;
            }
            if($task->is_critical) {
                $category->is_critical = 1;
            }
        }
        return $return;
    }

    private function calcCategories() {
        $allCategories = $this->_schedule->fetchBottomLevelCategories();

        foreach($allCategories as $category) {
            $category->is_critical = 0;
            $earlistStartLatestEnd = $this->getEarliestStartAndLatestEndFromTasks($category);
            if(PSDate::exists($earlistStartLatestEnd['start_date'])
                && PSDate::exists($earlistStartLatestEnd['end_date'])) {
                $category->start_date = $earlistStartLatestEnd['start_date'];
                $category->end_date = $earlistStartLatestEnd['end_date'];
                $category->calculateDurationDaysFromDates();

                $parentCategory = $category->fetchParent();
                if($parentCategory) {
                    $this->calcCategory($parentCategory);
                }
            } else {
                $category->emptyDatesAndDuration();
            }
        }
    }

    /**
     * @param ProjectScheduleCategory $category
     */
    private function calcCategory($category) {
        if(isset($this->categoriesCalculated[$category->id])) return;
        $toUseStartDate = null;
        $toUseEndDate = null;
        $category->is_critical = 0;
        $successors = $category->fetchAllChildCategories();
        $this->categoriesCalculated[$category->id] = true;

        foreach($successors as $successor) {
            if(!isset($this->categoriesCalculated[$successor->id])) {
                $this->calcCategory($successor);
            }
            if($successor->hasDates()) {
                if(!$toUseStartDate
                    || strtotime($successor->start_date) < strtotime($toUseStartDate)) {
                    $toUseStartDate = $successor->start_date;
                }

                if(!$toUseEndDate
                    || strtotime($successor->end_date) > strtotime($toUseEndDate)) {
                    $toUseEndDate = $successor->end_date;
                }
            }
        }

        $earlistStartLatestEnd = $this->getEarliestStartAndLatestEndFromTasks($category);
        if(PSDate::exists($earlistStartLatestEnd['start_date'])
            && PSDate::exists($earlistStartLatestEnd['end_date'])) {
            if(!$toUseStartDate
                || strtotime($earlistStartLatestEnd['start_date']) < strtotime($toUseStartDate)) {
                $toUseStartDate = $earlistStartLatestEnd['start_date'];
            }

            if(!$toUseEndDate
                || strtotime($earlistStartLatestEnd['end_date']) > strtotime($toUseEndDate)) {
                $toUseEndDate = $earlistStartLatestEnd['end_date'];
            }
        }

        if($toUseStartDate && $toUseEndDate) {
            $category->start_date = $toUseStartDate;
            $category->end_date = $toUseEndDate;
            $category->calculateDurationDaysFromDates();

            $predecessorCategory = $category->fetchParent();
            if($predecessorCategory) {
                $this->calcCategory($predecessorCategory);
            }
        } else {
            $category->emptyDatesAndDuration();
        }
    }

    private function calcPhases() {
        foreach($this->_schedule->fetchAllPhases() as $phase) {
            $toUseStartDate = null;
            $toUseEndDate = null;

            foreach($phase->fetchAllCategories() as $category) {
                if($category->hasDates()) {
                    if(!$toUseStartDate
                        || strtotime($category->start_date) < strtotime($toUseStartDate)) {
                        $toUseStartDate = $category->start_date;
                    }

                    if(!$toUseEndDate
                        || strtotime($category->end_date) > strtotime($toUseEndDate)) {
                        $toUseEndDate = $category->end_date;
                    }
                }
            }

            if($toUseStartDate && $toUseEndDate) {
                $phase->start_date = $toUseStartDate;
                $phase->end_date = $toUseEndDate;
                $phase->calculateDurationDaysFromDates();
            } else {
                $phase->emptyDatesAndDuration();
            }
        }
    }
}
