<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleTemplates.php');
require_once('../includes/class.ProjectScheduleTemplateTasks.php');

$psSchedulesT = new ProjectScheduleTemplates();
$schedule = $psSchedulesT->fetchById($_GET['id']);
if(!$schedule) throw new Exception('No schedule found');

/**
 * @param ProjectScheduleTemplateCategory $category
 */
function catInner($category) {
    if($category->isParent()) {
        $childCategorySequence = 0;
        foreach($category->findChildCategories(array('sequence', 'id')) as $childCategory) {
            $childCategory->sequence = ++$childCategorySequence;
            $childCategory->save();
            catInner($childCategory);
        }
    }
    $taskSequence = 0;
    foreach($category->findTasks(array('sequence', 'id')) as $task) {
        $task->sequence = ++$taskSequence;
        $task->save();
    }
}

$phaseSequence = 0;
foreach($schedule->findPhases(array('sequence', 'id')) as $phase) {
    $phase->sequence = ++$phaseSequence;
    $phase->save();
    $categorySequence = 0;
    foreach($phase->findCategories(array('sequence', 'id')) as $category) {
        if($category->parent_id) { continue; }
        $category->sequence = ++$categorySequence;
        $category->save();
        catInner($category);
    }
}
