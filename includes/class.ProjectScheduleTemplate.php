<?php
/**
 * @property int $id
 * @property int $project_category_id
 * @property string $name
 * @property int $is_hobby
 * @property int $is_chrome
 * @property int $is_on_card
 * @property string $created_at
 */
class ProjectScheduleTemplate extends Zend_Db_Table_Row_Abstract {
    private $_projectCategory = null;

    private $_phases = null;

    public $taskRowMapHelper = array();

    /**
     * @return ProjectCategory
     */
    public function fetchProjectCategory() {
        if($this->_projectCategory === null) {
            $projectCategoriesT = new ProjectCategories();
            $this->_projectCategory = $projectCategoriesT->fetchById($this->project_category_id);
        }

        return $this->_projectCategory;
    }

    /**
     * @return ProjectScheduleTemplatePhase[]
     */
    public function fetchAllPhases() {
        if($this->_phases === null) {
            $phasesT = new ProjectScheduleTemplatePhases();
            $this->_phases = $phasesT->fetchAllByTemplateId($this->id);
        }

        return $this->_phases;
    }

    /**
     * @return ProjectScheduleTask[]
     */
    public function fetchAllTasks() {
        $tasksT = new ProjectScheduleTemplateTasks();
        return $tasksT->fetchAllByTemplate($this->id);
    }

    /**
     * @param null|string|array $order
     * @return ProjectScheduleTemplatePhase[]
     */
    public function findPhases($order = null) {
        $phasesT = new ProjectScheduleTemplatePhases();
        return $phasesT->fetchAllByTemplateId($this->id, $order);
    }

    public function getName() {
        return $this->name;
    }

    /**
     * @param Project $project
     * @return ProjectScheduleSchedule
     */
    public function createProjectSchedule($project) {
        $schedulesT = new ProjectScheduleSchedules();
        $phasesT = new ProjectSchedulePhases();
        $categoriesT = new ProjectScheduleCategories();
        $tasksT = new ProjectScheduleTasks();
        $taskPredecessorsT = new ProjectScheduleTaskPredecessors();

        $newScheduleData = array('project_id' => $project->id);
        $newScheduleId = $schedulesT->insert($newScheduleData);
        $newSchedule = $schedulesT->fetchById($newScheduleId);

        $parentCatTemplateMap = array();
        $withCatParentMap = array();

        $parentTaskTemplateMap = array();
        $withTaskParentMap = array();

        foreach($this->fetchAllPhases() as $templatePhase) {
            $newPhaseData = array(
                'project_schedule_id' => $newSchedule->id,
                'name' => $templatePhase->name,
                'duration_days' => 0,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => '0000-00-00 00:00:00'
            );
            $newPhaseId = $phasesT->insert($newPhaseData);

            foreach($templatePhase->fetchAllCategories() as $templateCategory) {
                $newCategoryData = array(
                    'phase_id' => $newPhaseId,
                    'name' => $templateCategory->name,
                    'is_milestone' => $templateCategory->is_milestone,
                    'duration_days' => 0,
                    'start_date' => '0000-00-00 00:00:00',
                    'end_date' => '0000-00-00 00:00:00',
                    'notes' => ''
                );
                $newCategoryId = $categoriesT->insert($newCategoryData);
                if($templateCategory->isParent()) {
                    $parentCatTemplateMap[$templateCategory->id] = $newCategoryId;
                }
                if($templateCategory->parent_id) {
                    $withCatParentMap[$newCategoryId] = $templateCategory->parent_id;
                }

                foreach($templateCategory->fetchAllTasks() as $templateTask) {
                    $newTaskData = array(
                        'category_id' => $newCategoryId,
                        'name' => $templateTask->name,
                        'is_milestone' => $templateTask->is_milestone,
                        'is_front_end' => $templateTask->is_front_end,
                        'is_back_end' => $templateTask->is_back_end,
                        'duration_days' => $templateTask->duration_days,
                        'start_date' => '0000-00-00 00:00:00',
                        'end_date' => '0000-00-00 00:00:00',
                        'notes' => '',
                    );

                    if($templateTask->description) {
                        $newTaskData['description'] = $templateTask->description;
                    }

                    if($templateTask->resource) {
                        $newTaskData['resource'] = $templateTask->resource;
                    }

                    $newTaskId = $tasksT->insert($newTaskData);
                    if($templateTask->isPredecessor()) {
                        $parentTaskTemplateMap[$templateTask->id] = $newTaskId;
                    }
                    foreach($templateTask->fetchPredecessors() as $predecessor) {
                        if(!isset($withTaskParentMap[$newTaskId])) $withTaskParentMap[$newTaskId] = array();
                        $withTaskParentMap[$newTaskId][] = $predecessor->id;
                    }
                }
            }
        }

        foreach($withTaskParentMap as $newCreatedTaskId => $predecessors) {
            foreach($predecessors as $templateTaskId) {
                if(isset($parentTaskTemplateMap[$templateTaskId]) &&
                    !$taskPredecessorsT->fetchByTaskIdAndPredecessorTaskId($newCreatedTaskId, $parentTaskTemplateMap[$templateTaskId])) {
                    $taskPredecessorsT->insert(
                        array(
                            'task_id' => $newCreatedTaskId,
                            'predecessor_task_id' => $parentTaskTemplateMap[$templateTaskId]
                        )
                    );
                }
            }
        }

        foreach($withCatParentMap as $newCreatedCategoryId => $templateCategoryId) {
            if(isset($parentCatTemplateMap[$templateCategoryId])) {
                $catNeedParent = $categoriesT->fetchById($newCreatedCategoryId);
                $catNeedParent->parent_id = $parentCatTemplateMap[$templateCategoryId];
                $catNeedParent->save();
            }
        }

        return $newSchedule;
    }

    public function saveAsAnotherTemplate($name, $projectCategoryId, $isHobby, $isChrome, $isOnCard, $projectSize) {
        $templatesT = new ProjectScheduleTemplates();
        $phasesT = new ProjectScheduleTemplatePhases();
        $categoriesT = new ProjectScheduleTemplateCategories();
        $tasksT = new ProjectScheduleTemplateTasks();
        $predecessorsT = new ProjectScheduleTemplateTaskPredecessors();

        $newTemplate = saveAsHelper(
            $this,
            $templatesT,
            array(
                'project_category_id' => $projectCategoryId,
                'name' => $name,
                'is_hobby' => $isHobby,
                'is_chrome' => $isChrome,
                'is_on_card' => $isOnCard,
                'project_size' => $projectSize
            ),
            array('id', 'created_at')
        );

        if($newTemplate) {
            $categoryWithParentMap = array();
            $categoryOldToNewMap = array();
            $taskOldToNewMap = array();

            foreach($this->fetchAllPhases() as $oldPhase) {
                $newPhase = saveAsHelper(
                    $oldPhase,
                    $phasesT,
                    array('template_id' => $newTemplate->id),
                    array('id', 'created_at')
                );
                foreach($oldPhase->fetchAllCategories() as $oldCategory) {
                    $newCategory = saveAsHelper(
                        $oldCategory,
                        $categoriesT,
                        array('template_phase_id' => $newPhase->id),
                        array('id', 'created_at')
                    );
                    $categoryOldToNewMap[$oldCategory->id] = $newCategory->id;
                    if($oldCategory->parent_id) {
                        $categoryWithParentMap[] = array(
                            'new' => $newCategory,
                            'old' => $oldCategory
                        );
                    }
                    foreach($oldCategory->fetchAllTasks() as $oldTask) {
                        $newTask = saveAsHelper(
                            $oldTask,
                            $tasksT,
                            array('template_category_id' => $newCategory->id),
                            array('id', 'created_at')
                        );
                        $taskOldToNewMap[$oldTask->id] = $newTask->id;
                    }
                }
            }
            foreach($categoryWithParentMap as $parentMap) {
                if(isset($categoryOldToNewMap[$parentMap['old']->parent_id])) {
                    $parentMap['new']->parent_id = $categoryOldToNewMap[$parentMap['old']->parent_id];
                } else {
                    $parentMap['new']->parent_id = new Zend_Db_Expr('NULL');
                }
                $parentMap['new']->save();
            }
            foreach($taskOldToNewMap as $oldTaskId => $newTaskId) {
                foreach($predecessorsT->fetchAllByTaskId($oldTaskId) as $oldPredecessor) {
                    if(isset($taskOldToNewMap[$oldPredecessor->predecessor_task_id])) {
                        $newPredecessorId = $taskOldToNewMap[$oldPredecessor->predecessor_task_id];
                        $predecessorsT->insert(array(
                            'task_id' => $newTaskId,
                            'predecessor_task_id' => $newPredecessorId
                        ));
                    }
                }
            }
            return $newTemplate;
        }
        return false;
    }
}

function saveAsHelper($toClone, $toCloneCollection, $overrideValues = array(), $toDelete = array()) {
    $newTemplateInfo = $toClone->toArray();

    foreach($overrideValues as $k => $v) {
        $newTemplateInfo[$k] = $v;
    }

    foreach($toDelete as $keyDel) {
        if(isset($newTemplateInfo[$keyDel])) unset($newTemplateInfo[$keyDel]);
    }

    foreach($newTemplateInfo as $newK => $newV) {
        if($newV === null) {
            $newTemplateInfo[$newK] = new Zend_Db_Expr('NULL');
        }
    }

    $newId = $toCloneCollection->insert($newTemplateInfo, false);

    if($newId && $newTemplate = $toCloneCollection->fetchById($newId)) {
        return $newTemplate;
    }

    return null;
}
