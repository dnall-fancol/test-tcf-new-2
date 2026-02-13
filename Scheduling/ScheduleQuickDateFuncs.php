<?php

require_once('../includes/class.Milestones.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofgroupMilestones.php');

class ScheduleQuickDateFuncs
{
    const DATE_TYPE_ESTIMATED = 'es';
    const DATE_TYPE_ACTUAL = 'ac';
    const DATE_TYPE_ACTUAL_AND_ESTIMATED = 'as';

    private static $DEFAULT_ACTUAL_ESTIMATED_FORMAT = array('actual_date' => null, 'estimated_date' => null);

    /**
     * @param string $milestoneSystemName
     * @param int $subsetId
     * @param string|null $dateType
     * @param bool $useCache
     * @return string|null
     * @throws Exception
     */
    public static function dateForMilestoneAndSubset($milestoneSystemName, $subsetId, $dateType = null,
                                                     $useCache = true, $useMemoryCache = false)
    {
        $cacheSearch = "dtms_{$milestoneSystemName}_{$subsetId}_{$dateType}";

        if ($useMemoryCache && array_key_exists($cacheSearch, self::$memoryCache)) {
            return self::$memoryCache[$cacheSearch];
        }

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        $complete = array();
        $incomplete = array();
        $allEstimates = array();
        $numNoEstimateOrActual = 0;

        $qGeneralSubset = "select proofgroup_milestones.estimated_date,
                                    proofgroup_milestones.actual_date
                             from milestones
                                      inner join project_milestones on milestones.id = project_milestones.milestone_id
                                      inner join proofgroup_milestones
                                                 on project_milestones.id = proofgroup_milestones.project_milestone_id
                             where milestones.system_name = '{$milestoneSystemName}'
                               and proofgroup_milestones.subset_id = {$subsetId}
                               and proofgroup_milestones.applicable = 1";

        $resGeneralSubset = mysql_query($qGeneralSubset);

        while ($rowGeneralSubset = mysql_fetch_assoc($resGeneralSubset)) {
            self::addDatesToGroups($rowGeneralSubset['estimated_date'], $rowGeneralSubset['actual_date'],
                $allEstimates, $complete, $incomplete, $numNoEstimateOrActual);
        }

        $pg = self::parseGroups($allEstimates, $incomplete, $complete, $numNoEstimateOrActual, $dateType);
        self::saveCache($cacheSearch, $pg, $subsetId);

        if ($useMemoryCache) {
            self::$memoryCache[$cacheSearch] = $pg;
        }

        return $pg;
    }

    public static function clearMemoryCache()
    {
        self::$memoryCache = array();
    }

    private static $memoryCache = array();

    /**
     * @param string $milestoneSystemName
     * @param int $projectId
     * @param int $boardNumber
     * @param int|null $specificSubsetIdOnly
     * @param string|null $dateType
     * @param bool $useCache
     * @return string|null|array
     */
    public static function dateForMilestoneAndBoard($milestoneSystemName, $projectId, $boardNumber,
                                                    $specificSubsetIdOnly = null, $dateType = null,
                                                    $useCache = true, $useMemoryCache = false)
    {
        $cacheSearch = "dtmb_{$milestoneSystemName}_{$projectId}_{$boardNumber}_{$specificSubsetIdOnly}_{$dateType}";

        if ($useMemoryCache && array_key_exists($cacheSearch, self::$memoryCache)) {
            return self::$memoryCache[$cacheSearch];
        }

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        /**
         * If the old style of Project-Board dates exists, then use it.
         */
        if ($scheduled = self::dateForMilestoneAndSpecificBoardOldVersion($milestoneSystemName, $projectId,
            $boardNumber, $dateType, $useCache)) {
            self::saveCache($cacheSearch, $scheduled, null, $projectId, $boardNumber);
            return $scheduled;
        }

        if ($specificSubsetIdOnly) {
            $subsetIdsInBoard = array($specificSubsetIdOnly);
        } else {
            $subsetIdsInBoard = self::subsetIdsInBoard($projectId, $boardNumber);
        }

        $subsetIdsWithBoardSpecific = array();
        $complete = array();
        $incomplete = array();
        $allEstimates = array();
        $numNoEstimateOrActual = 0;

        if (count($subsetIdsInBoard)) {
            $subsetIdsInBoardStringList = implode(',', $subsetIdsInBoard);

            /**
             * Get any board specific dates for Subset-Board.
             */
            $qBoardSpecific = "select proofgroup_milestones.estimated_date,
                                    proofgroup_milestones.actual_date,
                                    proofgroup_milestones.subset_id
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = '{$milestoneSystemName}'
                   and project_milestones.project_id = {$projectId} 
                   and proofgroup_milestones.board_number = {$boardNumber}
                   and proofgroup_milestones.applicable = 1
                   and proofgroup_milestones.subset_id IN ({$subsetIdsInBoardStringList})";

            $resBoardSpecific = mysql_query($qBoardSpecific);

            if ($resBoardSpecific === false) {
                error_log("Schedule cache board query returned false: {$qBoardSpecific}");
            }

            while ($rowBoardSpecific = mysql_fetch_assoc($resBoardSpecific)) {
                $subsetIdsWithBoardSpecific[] = $rowBoardSpecific['subset_id'];
                self::addDatesToGroups($rowBoardSpecific['estimated_date'], $rowBoardSpecific['actual_date'],
                    $allEstimates, $complete, $incomplete, $numNoEstimateOrActual);
            }

            // Remove subsets from the list that had Subset-Board specific dates.
            $subsetIdsWithoutBoardSpecific = array_diff($subsetIdsInBoard, $subsetIdsWithBoardSpecific);

            if (count($subsetIdsWithoutBoardSpecific)) {
                /**
                 * Get any general dates for Subset for subsets that do not have a Subset-Board specific date.
                 */
                $subsetIdsInBoardRemovedSpecificStringList = implode(',', $subsetIdsWithoutBoardSpecific);

                $qGeneralSubset = "select proofgroup_milestones.estimated_date,
                                    proofgroup_milestones.actual_date
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = '{$milestoneSystemName}'
                   and proofgroup_milestones.subset_id IN ({$subsetIdsInBoardRemovedSpecificStringList})
                   and proofgroup_milestones.applicable = 1";

                $resGeneralSubset = mysql_query($qGeneralSubset);

                while ($rowGeneralSubset = mysql_fetch_assoc($resGeneralSubset)) {
                    self::addDatesToGroups($rowGeneralSubset['estimated_date'], $rowGeneralSubset['actual_date'],
                        $allEstimates, $complete, $incomplete, $numNoEstimateOrActual);
                }
            }
        }

        $pg = self::parseGroups($allEstimates, $incomplete, $complete, $numNoEstimateOrActual, $dateType);
        self::saveCache($cacheSearch, $pg, null, $projectId, $boardNumber);

        if ($useMemoryCache) {
            self::$memoryCache[$cacheSearch] = $pg;
        }

        return $pg;
    }

    public static function dateTableRowForSubset($subsetId, $useCache = true)
    {
        $cacheSearch = "datblrs_{$subsetId}";

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        $projectId = self::projectIdForSubsetId($subsetId);
        $projectMilestonesClass = new ProjectMilestones();
        $milestonesClass = new Milestones();
        $projectMilestones = $projectMilestonesClass->fetchByProjectId($projectId);
        $row = array();

        if (!count($projectMilestones)) {
            self::saveCache($cacheSearch, $row, $subsetId);
            return $row;
        }

        foreach ($projectMilestones as $projectMilestone) {
            $milestone = $milestonesClass->fetchById($projectMilestone->milestone_id);

            $milestoneRes = self::dateForMilestoneAndSubset($milestone->system_name, $subsetId,
                self::DATE_TYPE_ACTUAL_AND_ESTIMATED, $useCache);

            if ($milestoneRes) {
                $col = $milestoneRes;
            } else {
                $col = self::$DEFAULT_ACTUAL_ESTIMATED_FORMAT;
            }

            $row[$milestone->system_name] = $col;
        }

        self::saveCache($cacheSearch, $row, $subsetId);
        return $row;
    }

    public static function dateTableRowForBoard($projectId, $boardNumber, $specificSubsetIdOnly = null,
                                                $useCache = true)
    {
        $cacheSearch = "datblrb_{$projectId}_{$boardNumber}_{$specificSubsetIdOnly}";

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        $projectMilestonesClass = new ProjectMilestones();
        $milestonesClass = new Milestones();
        $projectMilestones = $projectMilestonesClass->fetchByProjectId($projectId);
        $row = array();

        if (!count($projectMilestones)) {
            self::saveCache($cacheSearch, $row, null, $projectId, $boardNumber);
            return $row;
        }

        foreach ($projectMilestones as $projectMilestone) {
            $milestone = $milestonesClass->fetchById($projectMilestone->milestone_id);

            $milestoneRes = self::dateForMilestoneAndBoard($milestone->system_name, $projectId, $boardNumber,
                $specificSubsetIdOnly, self::DATE_TYPE_ACTUAL_AND_ESTIMATED, $useCache);

            if ($milestoneRes) {
                $col = $milestoneRes;
            } else {
                $col = self::$DEFAULT_ACTUAL_ESTIMATED_FORMAT;
            }

            $row[$milestone->system_name] = $col;
        }

        self::saveCache($cacheSearch, $row, null, $projectId, $boardNumber);
        return $row;
    }

    /**
     * @param $subset_id
     * @param bool $run_milestones
     * @param bool $use_milestone_name_index
     * @param string $date_format
     * @param null $project_id
     * @return array
     * This is a quick attempt to implement the new Subset-Board system into an old function that needs work.
     */
    public static function getScheduleFormattedTableDates($subset_id,
                                                          $run_milestones = true,
                                                          $use_milestone_name_index = false,
                                                          $date_format = "m/d/y",
                                                          $project_id = null,
                                                          $useCache = true)
    {
        if ($run_milestones) {
            $useCache = false;
        }

        $cacheSearch = "sftbld_{$subset_id}_{$use_milestone_name_index}_{$date_format}_{$project_id}";

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        $subset = null;

        if (!$project_id) {
            $subsetsTable = new Subsets();
            $subset = $subsetsTable->fetchById($subset_id);
            $projectIdEither = $subset->getComponent()->project_id;
        } else {
            $projectIdEither = $project_id;
        }

        if ($run_milestones) {
            if ($project_id) {
                ScheduleAPI::run_milestones($project_id, $subset_id, 'board');
            } else {
                ScheduleAPI::run_milestones($projectIdEither, $subset_id, 'subset');
            }
        }

        $projectMilestonesClass = new ProjectMilestones();
        $milestonesClass = new Milestones();
        $projectMilestones = $projectMilestonesClass->fetchByProjectId($projectIdEither);
        $subset_milestones = array('dates' => array());

        if (!$project_id && $subset) {
            $subset_milestones['subset'] = array('id' => $subset->id, 'name' => $subset->name);
        }

        if (!$project_id) {
            $cacheSubsetId = $subset_id;
            $cacheBoard = null;
        } else {
            $cacheSubsetId = null;
            $cacheBoard = $subset_id;
        }

        if (!count($projectMilestones)) {
            self::saveCache($cacheSearch, $subset_milestones, $cacheSubsetId, $cacheBoard, $project_id);
            return $subset_milestones;
        }

        foreach ($projectMilestones as $projectMilestone) {
            $milestone = $milestonesClass->fetchById($projectMilestone->milestone_id);

            if ($project_id) {
                $milestoneRes = self::dateForMilestoneAndBoard($milestone->system_name, $project_id, $subset_id,
                    null, self::DATE_TYPE_ACTUAL_AND_ESTIMATED, $useCache);
            } else {
                $milestoneRes = self::dateForMilestoneAndSubset($milestone->system_name, $subset_id,
                    self::DATE_TYPE_ACTUAL_AND_ESTIMATED, $useCache);
            }

            if ($milestoneRes) {
                $row = $milestoneRes;
            } else {
                $row = self::$DEFAULT_ACTUAL_ESTIMATED_FORMAT;
            }

            $est_dt = null;
            $est_dt_disp = '';
            $row['milestone_name'] = $milestone->name;

            if ($row['estimated_date']) {
                $est_dt = strtotime($row['estimated_date']);
                $est_dt_disp = date($date_format, $est_dt);
            }

            if ($row['actual_date']) {
                $row['actual_date_raw'] = date($date_format, strtotime($row['actual_date']));
                $row['actual_date_disp'] = "<span title=\"Estimate: {$est_dt_disp}\" class=\"satisfied_schedule\">" . $row['actual_date_raw'] . "</span>";
                $row['satisfied'] = true;
            } else {
                $row['actual_date_disp'] = '';
                $row['actual_date_raw'] = '';
                $row['satisfied'] = false;
            }

            $now_dt = strtotime('now');
            $row['estimated_date_raw'] = $est_dt_disp;
            $past_due = ($est_dt && $est_dt < $now_dt);

            if ($row['estimated_date']) {
                if ($row['satisfied'] || !$past_due) {
                    $row['estimated_date_disp'] = "<span>{$est_dt_disp}</span>";
                } else {
                    $row['estimated_date_disp'] = "<span class=\"past_due_schedule\">{$est_dt_disp}</span>";
                }
            } else {
                $row['estimated_date_disp'] = '';
                $row['estimated_date_raw'] = '';
            }

            if ($use_milestone_name_index) {
                $subset_milestones['dates'][$milestone->name] = $row;
            } else {
                $subset_milestones['dates'][] = $row;
            }
        }

        self::saveCache($cacheSearch, $subset_milestones, $cacheSubsetId, $cacheBoard, $project_id);
        return $subset_milestones;
    }

    /**
     * @param array $allEstimates
     * @param array $incomplete
     * @param array $complete
     * @param int $numNoEstimateOrActual
     * @param string|null $dateType
     * @return array|string
     */
    private static function parseGroups($allEstimates, $incomplete, $complete, $numNoEstimateOrActual,
                                        $dateType = null)
    {
        if ($dateType === self::DATE_TYPE_ACTUAL_AND_ESTIMATED) {
            $scheduled = self::$DEFAULT_ACTUAL_ESTIMATED_FORMAT;
        } else {
            $scheduled = null;
        }

        $earliestIncomplete = null;
        $latestComplete = null;
        $hasIncomplete = false;

        if ($numNoEstimateOrActual > 0) {
            $hasIncomplete = true;
        }

        // If there are incomplete dates, then use those. Oldest first.
        // Otherwise, use any complete dates. Newest first.
        if (count($incomplete)) {
            $hasIncomplete = true;
            sort($incomplete);
            $earliestIncomplete = $incomplete[0];
        }

        if (count($complete)) {
            rsort($complete);
            $latestComplete = $complete[0];
        }

        if ($dateType) {
            $scheduledEstimate = null;
            $scheduledActual = null;

            // show the earliest estimate that isn't complete
            // or if all complete show the latest estimate
            if ($hasIncomplete && $earliestIncomplete) {
                $scheduledEstimate = $earliestIncomplete;
            } else {
                if (count($allEstimates)) {
                    rsort($allEstimates);
                    $scheduledEstimate = $allEstimates[0];
                }
            }

            // only show an actual date if all milestones are complete
            if (!$hasIncomplete && $latestComplete) {
                $scheduledActual = $latestComplete;
            }

            if ($dateType === self::DATE_TYPE_ESTIMATED) {
                $scheduled = $scheduledEstimate;
            } else if ($dateType === self::DATE_TYPE_ACTUAL) {
                $scheduled = $scheduledActual;
            } else if ($dateType === self::DATE_TYPE_ACTUAL_AND_ESTIMATED) {
                if ($scheduledEstimate) {
                    $scheduled['estimated_date'] = $scheduledEstimate;
                }

                if ($scheduledActual) {
                    $scheduled['actual_date'] = $scheduledActual;
                }
            }
        } else {
            if ($earliestIncomplete) {
                $scheduled = $earliestIncomplete;
            } else if ($latestComplete) {
                $scheduled = $latestComplete;
            }
        }

        return $scheduled;
    }

    private static function addDatesToGroups($estimatedDate, $actualDate,
                                             &$allEstimates, &$complete, &$incomplete, &$numNoEstimateOrActual)
    {
        if ($estimatedDate) {
            $allEstimates[] = $estimatedDate;
        }

        if ($actualDate) {
            if (!in_array($actualDate, $complete, true)) {
                $complete[] = $actualDate;
            }
        } else {
            if ($estimatedDate) {
                if (!in_array($estimatedDate, $incomplete, true)) {
                    $incomplete[] = $estimatedDate;
                }
            } else {
                $numNoEstimateOrActual++;
            }
        }
    }

    /**
     * @param string $milestoneSystemName
     * @param int $projectId
     * @param int $boardNumber
     * @param string|null $dateType
     * @param bool $useCache
     * @return string|null|array
     */
    private static function dateForMilestoneAndSpecificBoardOldVersion($milestoneSystemName, $projectId, $boardNumber,
                                                                       $dateType = null, $useCache = true)
    {
        $cacheSearch = "dmbo_{$milestoneSystemName}_{$projectId}_{$boardNumber}_{$dateType}";

        if ($useCache) {
            $cacheRes = self::fetchCache($cacheSearch);

            if ($cacheRes !== false) {
                return $cacheRes;
            }
        }

        $q = "select proofgroup_milestones.estimated_date, 
                       proofgroup_milestones.actual_date 
                from proofgroup_milestones
                     inner join project_milestones
                        on project_milestones.id = proofgroup_milestones.project_milestone_id
                     inner join milestones on milestones.id = project_milestones.milestone_id
                where milestones.system_name = '{$milestoneSystemName}'
                        and project_milestones.project_id = {$projectId}
                        and proofgroup_milestones.board_number = {$boardNumber}
                        and proofgroup_milestones.subset_id IS NULL
                        and proofgroup_milestones.applicable = 1
                        and proofgroup_milestones.estimated_date IS NOT NULL";

        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);
        $complete = array();
        $incomplete = array();
        $allEstimates = array();
        $numNoEstimateOrActual = 0;

        if ($row) {
            self::addDatesToGroups($row['estimated_date'], $row['actual_date'],
                $allEstimates, $complete, $incomplete, $numNoEstimateOrActual);
        }

        $scheduled = self::parseGroups($allEstimates, $incomplete, $complete, $numNoEstimateOrActual, $dateType);

        if ($dateType === self::DATE_TYPE_ACTUAL_AND_ESTIMATED
            && is_array($scheduled)
            && $scheduled['estimated_date'] === null
            && $scheduled['actual_date'] === null) {
            $scheduled = null;
        }

        self::saveCache($cacheSearch, $scheduled, null, $projectId, $boardNumber);
        return $scheduled;
    }

    private static function subsetIdsInBoard($projectId, $boardNumber)
    {
        $qSubsetIdsInBoard = "SELECT DISTINCT subsets.id 
                                FROM projects 
                                    INNER JOIN components ON projects.id = components.project_id
                                    INNER JOIN subsets ON components.id = subsets.component_id
                                    INNER JOIN cards ON subsets.id = cards.subset_id
                                    INNER JOIN card_panels ON cards.id = card_panels.card_id
                                WHERE
                                    projects.id = {$projectId}
                                    AND cards.active = 1
                                    AND card_panels.board = {$boardNumber}";

        $resSubsetIdsInBoard = mysql_query($qSubsetIdsInBoard);
        $ids = array();

        while ($row = mysql_fetch_assoc($resSubsetIdsInBoard)) {
            $ids[] = $row['id'];
        }

        return $ids;
    }

    private static function projectIdForSubsetId($subsetId)
    {
        $projectId = null;

        $q = "SELECT projects.id 
                FROM projects 
                    INNER JOIN components ON projects.id = components.project_id
                    INNER JOIN subsets ON components.id = subsets.component_id
                WHERE
                    subsets.id = {$subsetId}";

        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);

        if ($row) {
            $projectId = $row['id'];
        }

        return $projectId;
    }

    private static function saveCache($search, $result,
                                      $subsetId = null, $projectId = null, $board = null)
    {
        if (!$subsetId) {
            $subsetId = 'NULL';
        }

        if (!$projectId) {
            $projectId = 'NULL';
        }

        if (!$board) {
            $board = 'NULL';
        }

        mysql_query("INSERT INTO schedule_cache_queries 
                            (search, result, created_at, subset_id, project_id, board) 
                            VALUES ('{$search}', '" . json_encode(array('res' => $result)) . "', NOW(), {$subsetId}, {$projectId}, {$board})");
    }

    private static function fetchCache($search)
    {
        $res = mysql_query("SELECT result FROM schedule_cache_queries WHERE search = '{$search}' LIMIT 1");

        if ($res === false) {
            error_log("Schedule cache query returned false: {$search}");
        } else {
            $row = mysql_fetch_assoc($res);

            if ($row) {
                $dec = json_decode($row['result'], true);

                if ($dec && is_array($dec)) {
                    return $dec['res'];
                }
            }
        }

        return false;
    }

    public static function clearCacheForSubset($subsetId)
    {
        mysql_query("DELETE FROM schedule_cache_queries WHERE subset_id = {$subsetId}");
    }

    public static function clearCacheForBoard($projectId, $board)
    {
        mysql_query("DELETE FROM schedule_cache_queries WHERE project_id = {$projectId} AND board = {$board}");
    }
}
