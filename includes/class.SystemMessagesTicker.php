<?php

require_once('config.inc.php');
require_once('class.Projects.php');
require_once('class.Cards.php');
require_once('class.SystemMessage.php');

class SystemMessagesTicker 
{
	public $projectId = null;
	public $projectsTable = null;
	public $projectRow = null;
	public $systemMessages = Array();
	public $systemMessageTypes = Array();
	
	public function __construct($projectId, $cron = false)
	{
		$this->projectsTable = new Projects();
		$this->projectId = $projectId;
		$this->projectRow = $this->projectsTable->fetchById($this->projectId);
		
		$this->getSystemMessageTypes();
		
		if($cron)
		{
			$this->getNewVariableUploads();
			$this->getSubjectListUpdates();
			$this->getNewSubsetUpdates();
			$this->getNewPublishedCardUpdates();
			$this->getNewApprovedCardUpdates();
		}
		else
		{
			$this->buildSystemMessagesArray();
		}
	}
	
	public function buildSystemMessagesArray()
	{
		$res = mysql_query("SELECT
								messages_system.title,
								messages_system.message,
								messages_system.date_added,
								messages_system.id,
								system_message_types.name AS message_type_name
							FROM
								messages_system
							INNER JOIN
								system_message_types ON messages_system.system_message_type_id = system_message_types.id
							WHERE
								messages_system.project_id='$this->projectId'
							ORDER BY
								messages_system.date_added DESC");
		
		while($row = mysql_fetch_assoc($res))
		{
			$this->systemMessages[] = new SystemMessage($row['id'], $row['title'], $row['message'], 
											$row['date_added'], $row['message_type_name'], $this->projectId);
		}
	}
	
	public function getSystemMessageTypes()
	{
		$res = mysql_query("SELECT * FROM system_message_types");
		
		while($row = mysql_fetch_assoc($res))
		{
			$this->systemMessageTypes[$row['name']] = $row['id'];
		}
	}
	
	public function getSubjectListUpdates()
	{
		$getSubjectListUpdatesRes = mysql_query("SELECT id, file_name, notes, inserted, user_id FROM subject_lists 
											     WHERE project_id='{$this->projectId}' AND date(inserted)=CURDATE()
												 AND completed_upload='1'
											     ORDER BY inserted DESC");
		
		if(mysql_num_rows($getSubjectListUpdatesRes) > 0)
		{										
			while($getSubListRow = mysql_fetch_assoc($getSubjectListUpdatesRes))
			{
				if($getSubListRow['user_id'] != "")
					$uploadedBy = " by " . self::getSpecificUserInfo($getSubListRow['user_id'], 'Full Name');
				else
					$uploadedBy = "";
			
				$message = "New subject list uploaded{$uploadedBy}. <br/>
							<a href='http://toppscardfactory.rex3.com/Excel_V2/recentUploads.php?slId={$getSubListRow['id']}' target='_blank'>View updates</a>";
			
				if($getSubListRow['notes'] != "")
					$message .= "<br />Attached note: " . $getSubListRow['notes'] . " ";
					
				$systemMessage = new SystemMessage(null, "SL Upload: {$getSubListRow['file_name']}", "{$message}", 
										$getSubListRow['inserted'], "Subject List Update", $this->projectId);
				
				$systemMessage->saveSystemMessage();
			}
		}
	}
	
	public static function getSpecificUserInfo($id, $specificInfoColumn) 
    {
        $res = mysql_query("SELECT * FROM users WHERE id='$id'");
        $obj = mysql_fetch_object($res);
        
        if(is_object($obj))
        {            
            if($specificInfoColumn == 'Full Name') 
            {                
                return $obj->first_name . " " . $obj->last_name;                
            } 
            else 
            {                
                return $obj->$specificInfoColumn;                  
            }            
        } 
        else 
        {           
            return "";  
        }            
    }
	
	public function getNewSubsetUpdates()
	{
		$getSubsetUpdatesRes = mysql_query("SELECT 
												subsets.name, subsets.dt_updated, components.project_id 
											FROM 
												subsets 
											INNER JOIN
												components ON subsets.component_id = components.id
											WHERE 
												components.project_id='{$this->projectId}' AND date(subsets.dt_updated)=CURDATE()
											ORDER BY 
												subsets.dt_updated DESC");
		
		if(mysql_num_rows($getSubsetUpdatesRes) > 0)
		{										
			while($getSubsetRow = mysql_fetch_assoc($getSubsetUpdatesRes))
			{
				$systemMessage = new SystemMessage(null, "Subset Information Update", "New Subset: " . $getSubsetRow['name'], 
										$getSubListRow['dt_updated'], "Subset Information Update", $this->projectId);
				
				$systemMessage->saveSystemMessage();
			}
		}
	}
	
	public function getNewPublishedCardUpdates()
	{
		$getCardUpdatesRes = mysql_query("SELECT COUNT(DISTINCT proof_set_pages.topps_card_id) AS total_published,
			 										 proof_set_pages.project_code
			  							  FROM proof_set_pages 
										  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
									      WHERE proof_set_pages.project_code='{$this->projectRow['code']}'
										  AND date(proof_sets.date_published)=CURDATE()
										  ORDER BY proof_set_pages.id DESC");
									
		if(mysql_num_rows($getCardUpdatesRes) > 0)
		{							
			while($getCardRow = mysql_fetch_assoc($getCardUpdatesRes))
			{
				if($getCardRow['total_published'])
				{
					$systemMessage = new SystemMessage(null, "Cards Published", "Cards published: " . $getCardRow['total_published'], 
											strtotime("-24 hours"), "Cards Published", $this->projectId);

					$systemMessage->saveSystemMessage();
				}
			}
		}
	}
	
	public function getNewApprovedCardUpdates()
	{
		$getCardUpdatesRes = mysql_query("SELECT COUNT(DISTINCT proof_set_pages.topps_card_id) AS total_approved,
			 										 proof_set_pages.project_code 
										  FROM proof_set_pages 
										  WHERE proof_set_pages.project_code='{$this->projectRow['code']}' 
											AND proof_set_pages.status='A' 
											AND date(proof_set_pages.dt_updated)=CURDATE()
										  ORDER BY proof_set_pages.id DESC");
		
		if(mysql_num_rows($getCardUpdatesRes) > 0)
		{						
			while($getCardRow = mysql_fetch_assoc($getCardUpdatesRes))
			{
				if($getCardRow['total_approved'])
				{
					$systemMessage = new SystemMessage(null, "Cards Approved", "Cards approved: " . $getCardRow['total_approved'], 
											strtotime("-24 hours"), "Cards Approved", $this->projectId);

					$systemMessage->saveSystemMessage();
				}
			}
		}
	}
	
	public function getNewVariableUploads()
	{
		$getCardUpdatesRes = mysql_query("SELECT data_repository.note, data_repository.dt_updated,
												 data_repository.project_id, data_repository.topps_card_id,
												 variable_types.name, data_repository.updated_by
										  FROM data_repository 
										  INNER JOIN variable_types ON data_repository.variable_type_id = variable_types.id
										  WHERE data_repository.project_id='{$this->projectRow['id']}'
											AND date(data_repository.dt_updated)=CURDATE()
										  GROUP BY data_repository.project_id
										  ORDER BY data_repository.dt_updated");
		
		if(mysql_num_rows($getCardUpdatesRes) > 0)
		{
			$cardsTable = new Cards();
			while($getCardRow = mysql_fetch_assoc($getCardUpdatesRes))
			{
				$cardsStr = '';
				$cardIdsStr = '';
				$res = mysql_query("SELECT topps_card_id, id
									FROM data_repository
									WHERE 
										project_id='{$this->projectId}'
									  AND
										note='{$getCardRow['note']}'
									  AND
										updated_by='{$getCardRow['updated_by']}'
									  AND
										DATE(dt_updated)=CURDATE()");
				while($row = mysql_fetch_assoc($res))
				{
					$cardsStr .= "{$row['topps_card_id']},";
					$cardIdsStr .= "{$row['id']},";
				}
				$cardIdsStr = substr($cardIdsStr, 0, -1);
				$card = $cardsTable->fetchByToppsCardId($this->projectId, $getCardRow['topps_card_id']);
				
				$subsetRes = mysql_query("SELECT subsets.id AS subset_id, components.id AS component_id 
										  FROM subsets 
										  INNER JOIN cards on subsets.id = cards.subset_id 
										  INNER JOIN components ON subsets.component_id = components.id 
										  WHERE cards.id='{$card['id']}' LIMIT 1");
								
				$subset = mysql_fetch_assoc($subsetRes);
				
				$systemMessage = new SystemMessage(null, "Text Upload", 
										"Upload Note: <a target='_blank' href='../DataRepository/dataRepositoryReport.php?project={$this->projectId}
													  &component={$subset['component_id']}-{$subset['subset_id']}
													  &subset={$subset['subset_id']}&type=
													  &sort_by=cardid&btnSubmit=1&specificCards={$cardsStr}&specificCardIds={$cardIdsStr}' title='View Card 
													  Variables'>{$getCardRow['note']}</a>", 
										$getCardRow['dt_updated'], "Text Upload", $this->projectId);

				$systemMessage->saveSystemMessage();
			}
		}
	}
}

?>