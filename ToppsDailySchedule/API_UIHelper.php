<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/class.DateHelpers.php');

$projectsClass = new Projects();
$toppsDailyScheduleRowsClass = new ToppsDailyScheduleRows();

if (isset($_REQUEST['filter_submit'])) {
    $project_id_arr = array();
    $system_row_cell_part_filters = array();
    $user_row_cell_part_filters = array();
    $byPriorityTracker = false;
    mysql_query("SET NAMES utf8");

    if (isset($_REQUEST['show_by_project'])) {
        $project_id_arr[] = (int)$_REQUEST['show_by_project'];
    } else if (isset($_REQUEST['show_by_user_projects'])) {
        $project_id_arr = getUserProjectsForSearch((int)$_REQUEST['show_by_user_projects']);
    }

    if (isset($_REQUEST['include_manually_hidden']) && $_REQUEST['include_manually_hidden'] == 1) {
        $manually_hidden = null;
    } else {
        $manually_hidden = 0;
    }

    if (!empty($_REQUEST['show_by_priorities'])) {
        $byPriorityTracker = true;
    }

    if (!empty($_REQUEST['front_back_impo_complete'])) {
        $front_back_impo_complete = null;
    } else {
        $front_back_impo_complete = 0;
    }

    if (!empty($_REQUEST['team_name'])) {
        $teamName = $_REQUEST['team_name'];
    } else {
        $teamName = null;
    }

    if (isset($_REQUEST['row_filters'])) {
        $row_filters = json_decode($_REQUEST['row_filters'], true);

        foreach ($row_filters as $row_filter) {
            if ($row_filter['override_method'])
                $row_filter_o = new $row_filter['override_method']();
            else
                $row_filter_o = new ToppsDailyScheduleRowFilter();

            foreach ($row_filter as $prop_key => $prop_val) {
                if (property_exists($row_filter_o, $prop_key)) {
                    $row_filter_o->{$prop_key} = $prop_val;
                }
            }

            if ($row_filter['filter_type'] == 'user')
                $user_row_cell_part_filters[] = $row_filter_o;
            else
                $system_row_cell_part_filters[] = $row_filter_o;
        }
    }

    $html = '';

    $project_rows = $toppsDailyScheduleRowsClass->fetchByProjectId(
        $project_id_arr,
        null,
        $manually_hidden,
        $front_back_impo_complete,
        $byPriorityTracker,
        $teamName
    );

    foreach ($project_rows as $project_row) {
        $html .= $project_row->generate_html(
            $system_row_cell_part_filters,
            $user_row_cell_part_filters,
            $byPriorityTracker
        );
    }

    echo $html;
} else if (isset($_REQUEST['getUserProjects'])) {
    $user_projects = getUserProjects($_REQUEST['getUserProjects'], $projectsClass, true);
    echo json_encode($user_projects);
} else if (isset($_REQUEST['getRowResearchDetails'])) {
    $tdsRow = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['getRowResearchDetails']);
    echo json_encode($tdsRow->get_row_research_details());
} else if (isset($_REQUEST['getRowHistoryTable'])) {
    $tdsRow = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['getRowHistoryTable']);
    echo $tdsRow->generate_topps_daily_schedule_html_history_table();
} else if (isset($_REQUEST['updateRowPriority'])) {
    $tdsRow = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['updateRowPriority']);
    $tdsColT = new ToppsDailyScheduleColumns();
    $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
    $tdsRow->priority = $_REQUEST['updateRowPriorityNum'];
    $tdsRow->priority_updated = new Zend_Db_Expr('NOW()');
    $tdsRow->save();
    $column = $tdsColT->fetchByName('priority');
    $tdsCellPartsUserClass->insertNoteFor($tdsRow, $column->name, $_REQUEST['userId'], $_REQUEST['updateRowPriorityNum']);
    $tdsRowUpdater = new ToppsDailyScheduleRowUpdater($tdsRow->project_id, $tdsRow->subset_id,
        $tdsRow->imposition_id, $tdsRow->imposition_name, $tdsRow->board);
    $tdsRow->refresh();
    echo $tdsRow->generate_html();
} else if (isset($_REQUEST['toggleRowPriority'])) {
    $tdsRow = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['toggleRowPriority']);
    if ($tdsRow->priority > ToppsDailyScheduleRowPriority::White) {
        $tdsRow->priority = ToppsDailyScheduleRowPriority::White;
    } else {
        $tdsRow->priority = ToppsDailyScheduleRowPriority::Red;
    }
    $tdsRow->priority_updated = new Zend_Db_Expr('NOW()');
    $tdsRow->save();
    $tdsColT = new ToppsDailyScheduleColumns();
    $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
    $column = $tdsColT->fetchByName('priority');
    $tdsCellPartsUserClass->insertNoteFor($tdsRow, $column->name, $_REQUEST['userId'], $tdsRow->priority);
    $tdsRowUpdater = new ToppsDailyScheduleRowUpdater($tdsRow->project_id, $tdsRow->subset_id,
        $tdsRow->imposition_id, $tdsRow->imposition_name, $tdsRow->board);
    $tdsRow->refresh();
    echo $tdsRow->generate_html();
} else if (isset($_REQUEST['parseFormatDate'])) {
    $format = (isset($_REQUEST['format']) && !empty($_REQUEST['format'])) ? $_REQUEST['format'] : null;
    echo DateHelpers::parseDate($_REQUEST['parseFormatDate'], $format);
} else if (isset($_REQUEST['getSubsetListForBoard'])) {
    $projectId = (int)$_REQUEST['projectId'];
    $board = (int)$_REQUEST['board'];
    $subsets = array();
    $project = null;

    if ($projectId && $board) {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($projectId);

        if ($project) {
            $subsetT = new Subsets();
            foreach ($subsetT->fetchAllByBoard($projectId, $board) as $subset) {
                $subsets[] = array(
                    'id' => $subset->id,
                    'name' => $subset->name,
                );
            }
        }
    }

    echo json_encode(array(
        'projectCode' => ($project) ? $project->code : null,
        'board' => $board,
        'subsets' => $subsets,
    ));
} else if (isset($_REQUEST['getBoardListForSubset'])) {
    $subsetId = (int)$_REQUEST['subsetId'];
    $boardNumbers = array();
    $subset = null;
    $project = null;

    if ($subsetId) {
        $subsetsT = new Subsets();
        $subset = $subsetsT->fetchById($subsetId);

        if ($subset) {
            $boardNumbers = $subset->getBoardNumbers();
            $project = $subset->getComponent(true)->getProject();
        }
    }

    echo json_encode(array(
        'projectCode' => ($project) ? $project->code : null,
        'subsetName' => ($subset) ? $subset->name : null,
        'boardNumbers' => $boardNumbers,
    ));
} else if (isset($_REQUEST['getTeamListForSubset'])) {
    $subsetId = (int)$_REQUEST['subsetId'];
    $teams = array();
    $subset = null;
    $project = null;

    if ($subsetId) {
        $subsetsT = new Subsets();
        $subset = $subsetsT->fetchById($subsetId);

        if ($subset) {
            mysql_query("SET NAMES utf8");
            $teams = $subset->getTeams();
            $project = $subset->getComponent(true)->getProject();
        }
    }

    echo json_encode(array(
        'projectCode' => ($project) ? $project->code : null,
        'subsetName' => ($subset) ? $subset->name : null,
        'teams' => $teams,
    ));
}

/**
 * @param int $user_id
 * @param Projects $projectsClass
 * @param bool $get_project_array
 * @return mixed
 */
function getUserProjects($user_id, $projectsClass, $get_project_array = false)
{
    return $projectsClass->getUserProjects($user_id, $get_project_array);
}

/**
 * @param int $userId
 * @return int[]
 */
function getUserProjectsForSearch($userId)
{
    $projectIds = array();

    $res = mysql_query("SELECT pr.id
							FROM projects pr
							WHERE
							  pr.active=1
							  AND pr.shipped_product=0
							  AND pr.production_coordinator={$userId}
							  ORDER BY pr.code");

    while ($row = mysql_fetch_assoc($res)) {
        $projectIds[] = (int)$row['id'];
    }

    return $projectIds;
}