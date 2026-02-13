<?php

require_once('class.ToppsSubjectIdReport.php');
require_once('class.Projects.php');

class ToppsSubjectIdReportCron
{
    public function invoke()
    {
        $report = new ToppsSubjectIdReport(self::loadProjects(), true);
        $report->invoke();
    }

    /**
     * @return Project[]
     */
    public static function loadProjects($hours = 24)
    {
        $projectsToReport = array();
        $projectsT = new Projects();
        $db = Zend_Registry::get('dbCardFactory');

        $q = "SELECT DISTINCT pr.id
            FROM projects pr
            INNER JOIN project_categories pc ON pr.project_category_id = pc.id
            INNER JOIN subject_lists sl ON pr.id = sl.project_id
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels capn ON ca.id = capn.card_id
            INNER JOIN card_subjects casu ON capn.id = casu.card_panel_id
            WHERE
                pc.active = 1
                AND sl.faulty = 0
                AND sl.completed_upload = 1
                AND sl.inserted BETWEEN DATE_SUB(NOW(), INTERVAL {$hours} HOUR) AND NOW()
                AND casu.topps_subject_id != ''
            GROUP BY pr.id";

        $queryResult = $db->query($q)->fetchAll();

        foreach ($queryResult as $rqRow) {
            $project = $projectsT->fetchById($rqRow['id']);

            if ($project) {
                $projectsToReport[] = $project;
            }
        }

        return $projectsToReport;
    }
}
