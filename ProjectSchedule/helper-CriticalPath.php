<?php
class CriticalPathGraph {
    /**
     * @var CriticalPath[]
     */
    private $paths = array();

    public function addPath($path) {
        $this->paths[] = $path;
    }

    /**
     * @return CriticalPath[]
     */
    public function getPaths() {
        return $this->paths;
    }

    public function deletePathAtIndex($index) {
        if(isset($this->paths[$index])) {
            unset($this->paths[$index]);
        }
    }
}

class CriticalPath {
    /**
     * @var ProjectScheduleTask[]
     */
    private $nodes = array();

    public function addNode($node) {
        $this->nodes[] = $node;
    }

    /**
     * @param ProjectScheduleTask $node
     * @return bool
     */
    public function lastNodeMatches($node) {
        if($node->id === $this->getLastNode()->id) {
            return true;
        }
        return false;
    }

    public function getLastNode() {
        return $this->nodes[count($this->nodes)-1];
    }

    public function getNodes() {
        return $this->nodes;
    }
}

class TaskCalculator {
    public $calcEarlyStart = null;
    public $calcEarlyFinish = null;
    public $calcLateStart = null;
    public $calcLateFinish = null;
    public $isStartingTask = null;
    public $isStreetDate = null;
    public $forwardPassStarted = false;
    public $predecessorIds = array();
    public $successorIds = array();

    /**
     * @var ProjectScheduleTask
     */
    public $task = null;
}
