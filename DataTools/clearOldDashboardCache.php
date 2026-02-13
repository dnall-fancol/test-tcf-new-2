<?php
require_once('../includes/config.inc.php');
require_once('../includes/function.closeOldMilestoneDisputeMessages.php');
require_once('../includes/class.SyncAnnotationCategoryFullPathNames.php');

$monthsOfBilledToDelete = 3;

$resBoardStatus = mysql_query("DELETE bs FROM board_status bs
    INNER JOIN projects pr ON bs.project_id = pr.id
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resSubsetStatus = mysql_query("DELETE ss FROM subset_status ss
    INNER JOIN subsets su ON ss.subset_id = su.id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resProjectStatus = mysql_query("DELETE ps from project_status ps
    INNER JOIN projects pr ON ps.project_code = pr.code
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resSubsetStatusSummary = mysql_query("DELETE ssp FROM subset_status_summary_panel_side ssp
    INNER JOIN subsets su ON ssp.subset_id = su.id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resRefreshQueueProjects = mysql_query("DELETE q FROM dashboard_api_refresh_queue_projects q
    INNER JOIN projects pr ON q.project_id = pr.id
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resRefreshQueueSubsets = mysql_query("DELETE q FROM dashboard_api_refresh_queue_subsets q
    INNER JOIN subsets su ON q.subset_id = su.id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    WHERE
        pr.active = 0
        AND pr.shipped_product = 1
        AND pr.billed = 1
        AND DATE(pr.billed_date) + INTERVAL {$monthsOfBilledToDelete} MONTH <= CURDATE()");

$resRefreshQueueSubsets = mysql_query("DELETE q FROM dashboard_api_refresh_queue_subsets q
    LEFT JOIN subsets su ON q.subset_id = su.id
    WHERE
        su.id IS NULL");

mysql_query("delete cps
                from subset_status_summary_panel_side cps
                         inner join subsets su on cps.subset_id = su.id
                         inner join components co on su.component_id = co.id
                         inner join projects pr on co.project_id = pr.id
                where pr.active = 0
                and cps.dt_updated <= date_sub(now(), interval 3 month)");

closeOldMilestoneDisputeMessages();

mysql_query("update job_jackets
                        inner join pace_jobs pj on job_jackets.pace_job_id = pj.id
                        inner join projects on pj.project_id = projects.id
                    set job_jackets.is_archived = 1
                    where job_jackets.is_archived = 0
                      and projects.active = 0");

$syncAnnoCats = new SyncAnnotationCategoryFullPathNames();
$syncAnnoCats->update();

require_once('../includes/class.PCRRequests.php');

$pcrRequestsT = new PCRRequests();
$pcrRequestsT->runProjectArchival();
