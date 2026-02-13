<?php
require_once('class.SubjectList.php');

class SubjectLists extends TableBaseAbstract
{
    protected $_name = 'subject_lists';
	protected $_rowClass = 'SubjectList';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchAllById($id)
	{
		return $this->fetchAll($this->select()->where('id = ?', $id));
	}

	public function fetchByFileName($fileName)
	{
		return $this->fetchRow($this->select()->where('file_name = ?', $fileName));
	}

    public function fetchByProjectId($projectId)
	{
		return $this->fetchAll($this->select()->where('project_id = ?', $projectId));
	}

    public function fetchCurrentByProjectId($projectId, $osleDownload = null)
    {
        $sel = $this->select()
            ->where('project_id = ?', $projectId)
            ->where('completed_upload = 1')
            ->order('id DESC')
            ->limit(1);

        if ($osleDownload !== null) {
            $sel->where('osle_download = ?', $osleDownload);
        }

        return $this->fetchRow($sel);
    }

    public function fetchCurrentVersionByProjectId($projectId)
	{
        $res = mysql_query("SELECT * FROM subject_lists
                            WHERE
                                project_id={$projectId}
                                AND completed_upload=1
                            ORDER BY id DESC
                            LIMIT 1");

        return mysql_fetch_assoc($res);
	}

	public function fetchRecentUploadsWithChanges($limit = null)
	{
		if($limit == null)
		{
			$limit = 10;
		}

		return $this->fetchAll($this->select()->where('import_log IS NOT NULL')
                                              ->order('id desc')
                                              ->limit($limit));
	}

    public function is_project_pending_updates($projectId) {
        $other_subset_edited = mysql_query("SELECT
                                        osle_history.column_name AS locked_column_name
                                    FROM subsets su
                                    INNER JOIN components co ON su.component_id = co.id
                                    INNER JOIN projects pr ON co.project_id = pr.id
                                    INNER JOIN cards ON su.id = cards.subset_id
                                    INNER JOIN card_panels ON cards.id = card_panels.card_id
                                    INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                                    INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
                                    INNER JOIN osle_history ON card_subjects.id = osle_history.subject_id
                                                           AND osle_history.sync_date IS NULL
                                    WHERE pr.id='{$projectId}'");

        if(mysql_num_rows($other_subset_edited) > 0) {
            return true;
        } else {
            return false;
        }
    }

    public function get_projects_pending_updates($projectId = null) {
        $where = " pr.active = 1 ";
        $projectId = (int)$projectId;

        if ($projectId) {
            $where = " pr.id = {$projectId} ";
        }

        $other_subset_edited = mysql_query("SELECT DISTINCT pr.id AS project_id
                                            FROM projects pr
                                            INNER JOIN components co ON pr.id = co.project_id
                                            INNER JOIN subsets su ON co.id = su.component_id
                                            INNER JOIN cards ON su.id = cards.subset_id
                                            INNER JOIN card_panels ON cards.id = card_panels.card_id
                                            INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
                                            INNER JOIN osle_history ON card_subjects.id = osle_history.subject_id
                                                                   AND osle_history.sync_date IS NULL
                                            WHERE {$where}");
        $projects = array();

        while($row = mysql_fetch_assoc($other_subset_edited)) {
            $projects[$row['project_id']] = $row['project_id'];
        }

        return $projects;
    }

    public function get_pending_project_updates($project_id) {
        $getSubjectsRes = mysql_query("
					SELECT
					    CONCAT (card_subjects.first_name, ' ', card_subjects.last_name) AS full_name,
						subset_panels.panel_code,
						cards.topps_card_id,
						osle_history.column_name,
						osle_history.changed_to,
						osle_history.changed_from,
						osle_history.user_id,
						osle_history.changed_date,
						users.username
					FROM subsets
					INNER JOIN components ON subsets.component_id = components.id
                    INNER JOIN projects ON components.project_id = projects.id
					INNER JOIN cards ON subsets.id = cards.subset_id
					INNER JOIN card_panels ON cards.id = card_panels.card_id
					INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
					INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
					INNER JOIN osle_history ON card_subjects.id = osle_history.subject_id
									        AND osle_history.sync_date IS NULL
				    LEFT JOIN users ON osle_history.user_id = users.id
					WHERE
						projects.id='{$project_id}'");

        $pending = Array();
        while($row = mysql_fetch_assoc($getSubjectsRes)) {
            $pending["{$row['topps_card_id']}-{$row['panel_code']}"]['changes'][] = $row;
            $pending["{$row['topps_card_id']}-{$row['panel_code']}"]['name'] = $row['full_name'];
        }
        return $pending;
    }
}
