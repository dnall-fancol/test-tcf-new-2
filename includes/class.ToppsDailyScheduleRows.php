<?php

require_once('class.ToppsDailyScheduleRow.php');
require_once('class.ToppsDailyScheduleCells.php');
require_once('class.ToppsDailyScheduleColumns.php');
require_once('class.Subsets.php');
require_once('class.ProjectBoards.php');

class ToppsDailyScheduleRows extends TableBaseAbstract
{
    protected $_name = 'topps_daily_schedule_rows';
    protected $_rowClass = 'ToppsDailyScheduleRow';

    /**
     * @param $id
     * @return ToppsDailyScheduleRow
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public static $lastTdsFetchIdPriorityMap = array();

    /**
     * @param int|array $project_id
     * @param null|int $for_group
     * @param null|int $manually_hidden
     * @param null|int $front_back_impo_complete
     * @return ToppsDailyScheduleRow[]
     */
    public function fetchByProjectId($project_id,
                                     $for_group = null,
                                     $manually_hidden = null,
                                     $front_back_impo_complete = 0,
                                     $forPriorityList = false,
                                     $teamName = null)
    {
        $sel = $this->select();

        if ($forPriorityList) {
            $projectIds = (array)$project_id;
            $projectSql = "";
            $manuallyHiddenSql = "";
            $frontBackImpoCompleteSql = "";
            $unions = array();

            if (count($projectIds)) {
                $projectSql = " and prepress_priorities.project_id in (" . implode(',', $projectIds) . ")";
            }

            if ($manually_hidden !== null) {
                $manuallyHiddenSql = " and topps_daily_schedule_rows.manually_hidden = {$manually_hidden}";
            }

            if ($front_back_impo_complete !== null) {
                $frontBackImpoCompleteSql = " and topps_daily_schedule_rows.front_back_impo_complete = {$front_back_impo_complete}";
            }

            if ($for_group === null || $for_group === 'subset') {
                $unions[] = "select topps_daily_schedule_rows.id, prepress_priorities.priority_order 
                            from prepress_priorities
                            inner join topps_daily_schedule_rows 
                                        on prepress_priorities.group_id = topps_daily_schedule_rows.subset_id 
                            where prepress_priorities.active = 1 
                                and prepress_priorities.group_type = 'subset'
                                {$projectSql}
                                {$manuallyHiddenSql}
                                {$frontBackImpoCompleteSql}";
            }

            if ($for_group === null || $for_group === 'board') {
                $unions[] = "select topps_daily_schedule_rows.id, prepress_priorities.priority_order
                            from prepress_priorities
                            inner join topps_daily_schedule_rows 
                                        on prepress_priorities.project_id = topps_daily_schedule_rows.project_id 
                                            and prepress_priorities.group_id = topps_daily_schedule_rows.board 
                            where prepress_priorities.active = 1 
                                and prepress_priorities.group_type = 'board'
                                {$projectSql}       
                                {$manuallyHiddenSql}       
                                {$frontBackImpoCompleteSql}";
            }

            if ($for_group === 'imposition') {
                throw new Exception("Priority list does not support imposition. Remove imposition filter.");
            }

            $unionsQ = implode(" union ", $unions);
            $unionsQ .= " order by priority_order";

            $resPri = mysql_query($unionsQ);

            $tdsRowIds = array();

            while ($rowPri = mysql_fetch_assoc($resPri)) {
                $tdsRowIds[] = $rowPri['id'];

                if (!isset(self::$lastTdsFetchIdPriorityMap[$rowPri['id']])) {
                    self::$lastTdsFetchIdPriorityMap[$rowPri['id']] = $rowPri['priority_order'];
                }
            }

            if (!count($tdsRowIds)) {
                return array();
            }

            $sel->where("id IN (?)", $tdsRowIds);
        } else {
            if (is_array($project_id)) {
                $sel->where('project_id IN(?)', $project_id);

                if ($teamName && count($project_id) === 1) {
                    $subsetIdsWithTeam = array();

                    $resTeamsInProject = mysql_query("SELECT DISTINCT st.subset_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN subset_teams st ON su.id = st.subset_id
                            WHERE pr.id = {$project_id[0]} AND st.team = '{$teamName}'");

                    while ($rowTeamInProject = mysql_fetch_assoc($resTeamsInProject)) {
                        $subsetIdsWithTeam[] = $rowTeamInProject['subset_id'];
                    }

                    if (count($subsetIdsWithTeam)) {
                        $sel->where("subset_id IN (?)", $subsetIdsWithTeam);
                    } else {
                        //return array();
                    }
                }
            } else {
                $sel->where('project_id = ?', $project_id);
            }

            if ($manually_hidden !== null) {
                $sel->where('manually_hidden = ?', $manually_hidden);
            }

            if ($front_back_impo_complete !== null) {
                $sel->where('front_back_impo_complete = ?', $front_back_impo_complete);
            }

            if ($for_group !== null) {
                if ($for_group === 'imposition') {
                    $sel->where("(imposition_name != '' OR imposition_id != 0)");
                } else if ($for_group === 'subset') {
                    $sel->where("subset_id != 0");
                } else if ($for_group === 'board') {
                    $sel->where("board != 0");
                }
            }
        }

        return $this->fetchAll($sel);
    }

    public function fetchByImpositionId($impositionId)
    {
        return $this->fetchRow($this->select()->where('imposition_id = ?', $impositionId));
    }

    /**
     * @param int|null $project_id
     * @param int|null $subset_id
     * @param int|null $imposition_id
     * @param string|null $imposition_name
     * @param int|null $board
     * @return ToppsDailyScheduleRow
     */
    public function fetchByGroup($project_id = null, $subset_id = null, $imposition_id = null, $imposition_name = null, $board = null)
    {
        $sel = $this->select();

        if ($subset_id)
            $sel->where('subset_id = ?', $subset_id);
        else if ($imposition_id && $project_id)
            $sel->where('project_id = ?', $project_id)->where('imposition_id = ?', $imposition_id);
        else if ($imposition_name && $project_id)
            $sel->where('project_id = ?', $project_id)->where('imposition_name = ?', $imposition_name);
        else if ($board && $project_id)
            $sel->where('project_id = ?', $project_id)->where('board = ?', $board);
        else if ($project_id)
            $sel->where('project_id = ?', $project_id);
        else
            return null;

        return $this->fetchRow($sel);
    }

    /**
     * @return ToppsDailyScheduleRow[]
     */
    public function fetchAllFrequent()
    {
        $sel = $this->select();
        $sel->where('manually_hidden = 0');
        $sel->where('front_back_impo_complete = 0');
        return $this->fetchAll($sel);
    }

    /**
     * @param $projectId
     * @param $jobPartNumber
     * @return ToppsDailyScheduleRow|null
     * @throws Exception
     */
    public function findByJobPartNumberInCell($projectId, $jobPartNumber)
    {
        $columnsT = new ToppsDailyScheduleColumns();
        $col = $columnsT->fetchByName('part');

        if (!$col) {
            throw new Exception('Unable to find part column in TDS.');
        }

        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('row' => 'topps_daily_schedule_rows'))
            ->join(array('cell' => 'topps_daily_schedule_cells'), 'row.id = cell.row_id', array())
            ->join(array('part' => 'topps_daily_schedule_cell_parts'), 'cell.id = part.cell_id', array())
            ->where('row.project_id = ?', $projectId)
            ->where('cell.column_id = ?', $col->id)
            ->where('part.raw_value = ?', $jobPartNumber);

        return $this->fetchRow($sel);
    }
}
