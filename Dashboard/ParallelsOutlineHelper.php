<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ParallelSubsetManager.php');

if(isset($_REQUEST['filter_submit']))
{
    $subsetsClass = new Subsets();
    $subsets = $subsetsClass->fetchForParallelsOutline($_REQUEST['project_id']);
    $table_body_html = '';
    foreach($subsets as $subset)
    {
        $parallel_subset_manager = new ParallelSubsetManager($subset);
        $table_body_html .= $parallel_subset_manager->get_parallel_subset_outline_row();
    }
    echo $table_body_html;
}
else if(isset($_REQUEST['add_parallel']))
{
    $add_parallel = json_decode($_REQUEST['add_parallel'], true);
    $subsetsClass = new Subsets();
    $parallelSubsetsClass = new ParallelSubsets();
    $check_if_subset_parallel_exists = $parallelSubsetsClass->fetchBySubsetIdAndParallelTypeId(
        $add_parallel['subset_id'], $add_parallel['parallel_type_id']);
    if($check_if_subset_parallel_exists)
    {
        echo 'parallel_exists_for_subset';
        exit();
    }
    $subset = $subsetsClass->fetchById($add_parallel['subset_id']);
    if(empty($subset->card_number_prefix) && !empty($add_parallel['card_number_prefix']))
    {
        $subset->card_number_prefix = $add_parallel['card_number_prefix'];
        $subset->save();
    }
    $new_ps_id = $parallelSubsetsClass->insert($add_parallel);
    $new_ps = $parallelSubsetsClass->fetchById($new_ps_id);
    $new_ps->create_cards();
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_parallel_subset_outline_row();
}
else if(isset($_REQUEST['edit_parallel']))
{
    $parallelSubsetsClass = new ParallelSubsets();
    $subsetsClass = new Subsets();
    $parallel = json_decode($_REQUEST['edit_parallel'], true);
    $where['id = ?'] = $parallel['id'];
    unset($parallel['id']);
    $parallelSubsetsClass->update($parallel, $where);
    $subset = $subsetsClass->fetchById($parallel['subset_id']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_parallel_subset_outline_row();

}
else if(isset($_REQUEST['flip_complete_status']))
{
    $parallelSubsetsClass = new ParallelSubsets();
    $parallel_subset = $parallelSubsetsClass->fetchById($_REQUEST['flip_complete_status']);
    if($parallel_subset->is_complete)
    {
        $parallel_subset->is_complete = 0;
        $parallel_subset->completed_by_user_id = 0;
        $parallel_subset->completed_time = '0000-00-00 00:00:00';
    }
    else
    {
        $parallel_subset->is_complete = 1;
        $parallel_subset->completed_by_user_id = $_REQUEST['user_id'];
        $parallel_subset->completed_time = new Zend_Db_Expr('NOW()');
    }
    $parallel_subset->save();
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($parallel_subset['subset_id']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_parallel_subset_outline_row();
}
else if(isset($_REQUEST['update_priority']))
{
    $parallelSubsetsClass = new ParallelSubsets();
    $parallel_subset = $parallelSubsetsClass->fetchById($_REQUEST['update_priority']);
    $parallel_subset->priority = $_REQUEST['new_priority'];
    $parallel_subset->save();
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($parallel_subset['subset_id']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_parallel_subset_outline_row();
}
else if(isset($_REQUEST['get_parallel_subset_details']))
{
    $parallelSubsetsClass = new ParallelSubsets();
    $parallel_subset = $parallelSubsetsClass->fetchById($_REQUEST['get_parallel_subset_details']);
    echo json_encode($parallel_subset->toArray());
}
else if(isset($_REQUEST['hide_note']))
{
    $parallelSubsetNotesClass = new ParallelSubsetNotes();
    $ps_note = $parallelSubsetNotesClass->fetchById($_REQUEST['hide_note']);
    $ps_note->is_hidden = 1;
    $ps_note->hidden_by_user_id = $_REQUEST['user_id'];
    $ps_note->hidden_time = new Zend_Db_Expr('NOW()');
    $ps_note->save();
}
else if(isset($_REQUEST['add_note']))
{
    $add_note = json_decode($_REQUEST['add_note'], true);
    $parallelSubsetNotesClass = new ParallelSubsetNotes();
    $parallelSubsetsClass = new ParallelSubsets();
    $parallelSubsetNotesClass->insert($add_note);
    $parallel_subset = $parallelSubsetsClass->fetchById($add_note['parallel_subset_id']);
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($parallel_subset->subset_id);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_parallel_subset_outline_row();
}
else if(isset($_REQUEST['get_subset_card_number_prefix']))
{
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($_REQUEST['get_subset_card_number_prefix']);
    echo $subset->card_number_prefix;
}
