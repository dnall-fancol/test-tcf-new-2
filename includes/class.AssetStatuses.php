<?php
require_once('class.AssetStatuse.php');

class AssetStatuses extends TableBaseAbstract
{
    protected $_name = 'asset_statuses';
    protected $_rowClass = 'AssetStatuses';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
    
	
    public function fetchAllAssetStatuses()
    {
        return $this->fetchAll($this->select()->order('record_name'));
    }

    	
    public function fetchPivotAssetStatuses($project_code = null, $email = null)
    {
       
        $q = "SELECT projects.code, projects.id as project_id, subsets.name, subsets.id as subset_id, components.name as component, count(*) as qty, 
                                SUM(case when is_checked_out = 1 then 1 else 0 END) as check_out,	
                                SUM(case when has_cropster_note = 1 then 1 else 0 END) as cropster_note,	
                                SUM(case when has_silo = 1 then 1 else 0 END) as silo,	
                                SUM(case when needs_se = 1 then 1 else 0 END) as se	
                                    
                                FROM asset_statuses

                                inner join card_images on card_images.image_name= asset_statuses.record_name
                                inner join card_panels on card_panels.id = card_images .card_panel_id
                                inner join cards on cards.id = card_panels.card_id
                                inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
                                inner join subsets on subsets.id = subset_panels.subset_id
                                inner join components on components.id = subsets.component_id
                                inner join projects on projects.id = components.project_id	
                                WHERE cards.active = 1 AND projects.active = 1 ";
        if($project_code != null){
            $q .= " AND projects.code = '{$project_code}'";
        }elseif($email != null){
            $q .= " AND asset_statuses.checkout_user = '{$email}'";
        }
        $q .= "                  group by  projects.name, subsets.name
                                 order by projects.code, subsets.name";
        
        $res = mysql_query($q);
        $pivot = array();
        while($row = mysql_fetch_assoc($res))
        {
            $pivot[] = $row;
        }
        return $pivot;
    }

    
    public function fetchProjects($orderBy = null)
    {        
        $q = "SELECT DISTINCT(SUBSTRING(record_name, 1, 6)) AS code
            FROM asset_statuses	";
        if($orderBy != null){
            $q .= "order by ".$orderBy;
        }
        $res = mysql_query($q);
        $project = array();
        while($row = mysql_fetch_assoc($res))
        {
            $project[] = $row;
        }
        return $project;
    }
}