<?php

require_once('../includes/config.inc.php');

class ProofArchiveFunctions
{
    public static function getProjectsWithPublishedProofs($showInactive = false)
    {
        $res = mysql_query("SELECT projects.code AS project_code 
		                  	  FROM projects
						      ORDER BY projects.code");

        $projectsArr = array();

        while ($row = mysql_fetch_assoc($res)) {
            $projectsArr[] = $row['project_code'];
        }

        echo json_encode($projectsArr);
    }

    public static function getSubsetsWithPublishedProofsFromProject($project_code)
    {
        $query = "SELECT DISTINCT
						subsets.id, subsets.name
					FROM proof_sets ps
					INNER JOIN proof_set_pages psp ON psp.proof_set_id = ps.id AND psp.is_blank = 0 AND psp.project_code='{$project_code}'
					INNER JOIN cards ON psp.topps_card_id = cards.topps_card_id and cards.active = 1
					INNER JOIN subsets ON subsets.id = cards.subset_id
					INNER JOIN components ON subsets.component_id = components.id
					INNER JOIN projects ON projects.id = components.project_id
					WHERE ps.date_published !='0000-00-00 00:00:00' AND projects.code='{$project_code}'
					ORDER BY subsets.name";

        $res = mysql_query($query);
        $i = 0;
        $projectsArr = array();

        while ($row = mysql_fetch_assoc($res)) {
            $projectsArr[$i]['id'] = $row['id'];
            $projectsArr[$i]['name'] = $row['name'];
            $i++;
        }

        echo json_encode($projectsArr);
    }

    public static function getGroupsWithPublishedProofsFromProject($project_code)
    {
        $groups = array(
            'subsets' => array(),
            'boards' => array(),
            'impositions' => array(),
        );

        $query = "SELECT DISTINCT
						su.id, 
						su.name
					FROM projects pr 
                    INNER JOIN components co ON pr.id = co.project_id
					INNER JOIN subsets su ON co.id = su.component_id
					INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
					INNER JOIN card_panels cp ON ca.id = cp.card_id
					INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id AND psp.is_blank = 0 
					INNER JOIN proof_sets ps ON ps.id = psp.proof_set_id
					INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
					WHERE 
					    pr.code = '{$project_code}'
					    AND ps.date_published != '0000-00-00 00:00:00' 
					    AND pst.name='subset'
					    AND ps.date_checked_in != '0000-00-00 00:00:00' 
					ORDER BY su.name";

        $res = mysql_query($query);

        while ($row = mysql_fetch_assoc($res)) {
            $groups['subsets'][] = array(
                'id' => $row['id'],
                'name' => $row['name'],
            );
        }

        $query = "SELECT DISTINCT cp.board
                FROM projects pr
                         INNER JOIN components co ON pr.id = co.project_id
                         INNER JOIN subsets su ON co.id = su.component_id
                         INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
                         INNER JOIN card_panels cp ON ca.id = cp.card_id AND cp.board != 0
                         INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id AND psp.is_blank = 0
                         INNER JOIN proof_sets ps ON ps.id = psp.proof_set_id
                         INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE pr.code = '{$project_code}'
                  AND ps.date_published != '0000-00-00 00:00:00'
                  AND pst.name = 'board'
                  AND ps.date_checked_in != '0000-00-00 00:00:00'
                ORDER BY cp.board";

        $res = mysql_query($query);

        while ($row = mysql_fetch_assoc($res)) {
            $groups['boards'][] = array(
                'id' => $row['board'],
                'name' => $row['board'],
            );
        }

        $query = "SELECT DISTINCT ps.imposition_id,
                imposition.name
                FROM projects pr
                         INNER JOIN components co ON pr.id = co.project_id
                         INNER JOIN subsets su ON co.id = su.component_id
                         INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
                         INNER JOIN card_panels cp ON ca.id = cp.card_id AND cp.board != 0
                         INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id AND psp.is_blank = 0
                         INNER JOIN proof_sets ps ON ps.id = psp.proof_set_id
                         INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                         INNER JOIN imposition ON ps.imposition_id = imposition.id
                WHERE
                    pr.code = '{$project_code}'
                    AND ps.date_published != '0000-00-00 00:00:00'
                  AND ps.imposition_id != 0
                  AND pst.name = 'imposed'
                  AND ps.date_checked_in != '0000-00-00 00:00:00'
                ORDER BY imposition.name";

        $res = mysql_query($query);

        while ($row = mysql_fetch_assoc($res)) {
            $groups['impositions'][] = array(
                'id' => $row['imposition_id'],
                'name' => $row['name'],
            );
        }

        echo json_encode($groups);
    }
}

if (isset($_REQUEST['getProjectsWithProofs'])) {
    if (isset($_REQUEST['showInactive'])) {
        ProofArchiveFunctions::getProjectsWithPublishedProofs(true);
    } else {
        ProofArchiveFunctions::getProjectsWithPublishedProofs();
    }
} else if (isset($_REQUEST['getSubsetsWithProofs'])) {
    ProofArchiveFunctions::getSubsetsWithPublishedProofsFromProject($_REQUEST['getSubsetsWithProofs']);
} else if (isset($_REQUEST['getGroupsWithProofs'])) {
    ProofArchiveFunctions::getGroupsWithPublishedProofsFromProject($_REQUEST['getGroupsWithProofs']);
}
