<?php

require_once('class.Message.php');
require_once('class.SubsetPanels.php');
require_once('class.Subsets.php');
require_once('class.Projects.php');
require_once('class.Users.php');

class Messages extends TableBaseAbstract
{
    protected $_name = 'messages';
	protected $_rowClass = 'Message';
	
	public function fetchById($id)
	{
	    $res = mysql_query("SELECT 
                                messages.subject,
                                messages.message,
                                messages.is_addressed,
                                messages.in_response_to,
                                messages.has_been_responded_to,
                                messages.date_added,
                                messages.user_id,
                                messages.message_type_id,
                                messages.message_category_id,
                                messages.message_sub_category_id,
                                messages.assigned_to,
                                message_types.name AS message_type,
                                messages.link_project_id,
                                messages.link_subset_id,
                                messages.link_subset_panel_id,
                                messages.link_card_id,
								messages.addressed_by_id,
								messages.addressed_date,
                                messages.id,
								messages.rex_only,
								messages.include_coordinators,
								messages.followup
                            FROM
                                messages
                            INNER JOIN
                                message_types ON messages.message_type_id = message_types.id                                
                            WHERE
                                messages.id='$id'");
               
        return mysql_fetch_object($res);        
	}

    public function fetchByIdZ($id) {
        return $this->fetchRow($this->select()->where("id = ?", $id));
    }
    
    public function fetchByType($message_category_id, $message_type)
	{
        $message_type_id = $this->fetchMessageTypeIdFromName($message_type);
        
		return $this->fetchAll($this->select()->where("message_category_id = ?", $message_category_id) 
                                              ->where("message_type_id = ?", $message_type_id)
                                              ->where("is_addressed = ?", '0')
                                              ->where("in_response_to = ?", '0'));
	}
    
    public function fetchByProjectOnly($projectId, $includeSubsets = false)
	{   
		if($includeSubsets)
		{
			return $this->fetchAll($this->select()->where("link_project_id = ?", $projectId)
	                                              ->where("is_addressed = ?", '0')
	                                              ->where("in_response_to = ?", '0'));
		}
		else
		{
			return $this->fetchAll($this->select()->where("link_project_id = ?", $projectId)
												  ->where("link_subset_id = ?", 0)	
	                                              ->where("link_subset_panel_id = ?", 0)
	                                              ->where("link_card_id = ?", 0)
	                                              ->where("is_addressed = ?", '0')
	                                              ->where("in_response_to = ?", '0'));
		}
	}
    
    public function fetchBySubsetOnly($subsetId)
	{
		return $this->fetchAll($this->select()->where("link_subset_id = ?", $subsetId)
                                              ->where("is_addressed = ?", '0')
                                              ->where("in_response_to = ?", '0'));
	}
    
    public function fetchFSTypeNameFromFSTypeId($fileSentTypeId)
	{        
        $res = mysql_query("SELECT name FROM message_types_files_sent WHERE id='$fileSentTypeId'");
        $FSTypeRow = mysql_fetch_object($res);
        
        return $FSTypeRow->name;
	}
    
    public function fetchDateFromSchedulingType($schedulingDateId)
	{        
        $res = mysql_query("SELECT schedule_date FROM messaging_schedule_dates WHERE id='$schedulingDateId'");
        $dateRow = mysql_fetch_object($res);
        
        return date("m/d/Y", strtotime($dateRow->schedule_date));
	}
    
    public function fetchByPanelIncludeCards($subsetPanelId)
	{
		return $this->fetchAll($this->select()->where("link_subset_panel_id = {$subsetPanelId}")
                                              ->where("is_addressed = ?", '0') 
                                              ->where("in_response_to = ?", '0'));
	}
    
    public function fetchLatest($message_category_id, $message_type)
	{         
	    $message_type_id = $this->fetchMessageTypeIdFromName($message_type);
        
        $row = $this->fetchRow($this->select()->where("message_category_id = ?", $message_category_id) 
                                              ->where("message_type_id = ?", $message_type_id) 
                                              ->where("is_addressed = ?", '0') 
                                              ->order('id DESC')
                                              ->limit(1));
                                              
        return $row;
	}
    
    public function checkIfUserRelatedToMessage($messageId, $userId)
    {
        $res = mysql_query("SELECT
                                messages.user_id,
                                messages.assigned_to,
                                message_user_relations.recipient_id
                            FROM
                                messages
                            INNER JOIN
                                message_user_relations ON messages.id = message_user_relations.message_id                                
                            WHERE
                                messages.id='$messageId'
                              AND  
                                (messages.user_id='$userId'
                              OR
                                messages.assigned_to='$userId'
                              OR
                                message_user_relations.recipient_id='$userId')");
           
        if(mysql_num_rows($res) > 0)
            return true;
        else
            return false;
    }
    
    public function fetchLatestForProjectMessages($subsetId)
	{    
	   $res = mysql_query("SELECT * FROM messages WHERE link_subset_id='$subsetId' AND is_addressed='0' ORDER BY id DESC LIMIT 1");
       return mysql_fetch_object($res);
	} 
    
	public function getNumberOfMessagesInType($id, $messageType, $userIsTopps = false)
	{
		if($messageType == 'Subset Panel Note')
		{
			if($userIsTopps == true)
		    	$res = mysql_query("SELECT id FROM messages WHERE is_addressed='0' AND rex_only='0' AND in_response_to='0' AND (link_subset_panel_id='$id' OR link_card_id='$id')");	
			else
				$res = mysql_query("SELECT id FROM messages WHERE is_addressed='0' AND in_response_to='0' AND (link_subset_panel_id='$id' OR link_card_id='$id')");	
				
			return mysql_num_rows($res);
		}
		else if($messageType == 'Subset Note')
		{
			if($userIsTopps == true)
            	$res = mysql_query("SELECT id FROM messages WHERE is_addressed='0' AND rex_only='0' AND in_response_to='0' AND link_subset_id='$id'");	
			else
				$res = mysql_query("SELECT id FROM messages WHERE is_addressed='0' AND in_response_to='0' AND link_subset_id='$id'");	
				
			return mysql_num_rows($res);
		}	
		else if($messageType == 'Project Note')
		{
			if($userIsTopps == true)
	        	$res = mysql_query("SELECT id FROM messages WHERE link_project_id='$id' AND rex_only='0' AND is_addressed='0' AND in_response_to='0'");
			else
				$res = mysql_query("SELECT id FROM messages WHERE link_project_id='$id' AND is_addressed='0' AND in_response_to='0'");
				
			return mysql_num_rows($res); 
		}
	}
	
	public function getNumMessagesInSpecificType($id, $typeid)
	{
		$messages = $this->fetchAll($this->select()->where("message_category_id = ?", $id) 
                                                  ->where("message_type_id = ?", $typeid) 
                                                  ->where("is_addressed = ?", '0'));

		return count($messages);									
	}

    public function fetchLatestForProjectList($projectId, $limit = '1')
	{
	   $res = mysql_query("SELECT * FROM messages WHERE link_project_id='$projectId' AND is_addressed='0' ORDER BY id DESC LIMIT {$limit}");
       
		if($limit === '1')
			return mysql_fetch_object($res);
		else
			return $res;
	} 
    
    static function LatestCmp( $a, $b )
    { 
      if(  $a->id ==  $b->id ){ return 0 ; } 
      return ($a->id > $b->id) ? -1 : 1;
    }        
    
    public function fetchLatestForSubsetPanel($subsetPanelId)
	{    
	   $res = mysql_query("SELECT * FROM messages WHERE link_subset_panel_id='$subsetPanelId' AND is_addressed='0' ORDER BY id DESC LIMIT 1");
       return mysql_fetch_object($res);       
	}
    
    public function fetchMessageTypeIdFromName($message_type)
	{
	    $res = mysql_query("SELECT id FROM message_types WHERE name='$message_type'");
        $obj = mysql_fetch_object($res);
        return $obj->id;
	}
    
    public static function getMessagingTypeNameFromId($id)
    {
        $res = mysql_query("SELECT name FROM message_types WHERE id='$id'");
        $obj = mysql_fetch_object($res);
            
        return $obj->name;      
    }
    
    public function fetchMessagesRelatedTo($messageId)
    {
        return $this->fetchAll($this->select()->where("id = ?", $messageId)
                                              ->orWhere("in_response_to = ?", $messageId)
                                              ->order('date_added'));
    }
    
    public function fetchLatestSubsetMessageFromProject($projectId)
	{        	   
        $message_type_id = $this->fetchMessageTypeIdFromName('Subset Note');
        
	    require_once('class.Subsets.php');        
        $subsetsTable = new Subsets();
        
        $subsets = $subsetsTable->fetchByProject($projectId);
        $subsetIds = Array();
        
        foreach ($subsets as $subset)
		{
			$subsetIds[] = $subset->id;
		}
        
        if(count($subsetIds) > 0)
        {        
            return $this->fetchRow($this->select()->where("message_type_id = ?", $message_type_id)
                                                  ->where("is_addressed = ?", '0')
                                                  ->where("message_category_id IN (?)", $subsetIds)
                                                  ->order('id DESC')
                                                  ->limit(1));
        }
        else
        {
            return null;
        }
	}
    
    public function fetchResponses($messageId)
	{                                              
	    return $this->fetchAll($this->select()->where("in_response_to = ?", $messageId)
						  ->order('date_added'));
	}
    
    public function fetchAssignedTo($messageId)
	{                                              
        return $this->fetchAll($this->select()->where("in_response_to = ?", $messageId)
                                               ->order('date_added'));
	}
    
    public function getAssignedToArray($messageId)
    {
        return mysql_query("SELECT * FROM message_user_relations WHERE message_id='{$messageId}'");
    }  
    
    public function hasReply($messageId)
    {
        return $this->fetchRow($this->select()->where("in_response_to = ?", $messageId)
                                              ->order('id DESC')
                                              ->limit(1));
    }   
    
    public function getUserMessages($userId, $showClosed = false)
    {
        if($showClosed == true)
            $addressedStr = "";
        else
            $addressedStr = "messages.is_addressed=0 AND";
	
        return mysql_query("SELECT 
                                messages.id,
                                messages.subject,
                                messages.date_added,
                                message_types.name,
                                messages.user_id,
                                messages.assigned_to,
                                messages.link_project_id,
                                messages.link_subset_id
                            FROM messages
                            INNER JOIN message_types ON messages.message_type_id = message_types.id
                            WHERE
                                messages.assigned_to={$userId}
                                AND
                                {$addressedStr}
                                messages.in_response_to=0
                            GROUP BY messages.id
                            ORDER BY messages.date_added DESC");
    }

    public function get_user_assigned_messages($user_id) {
        return $this->fetchAll($this->select()->where("assigned_to = ?", $user_id)
                                              ->where("is_addressed = ?", 0)
                                              ->where("in_response_to = ?", 0)
                                              ->order('date_added'));
    }
    
    public function getUserSubscriptions($userId, $showClosed = false)
    {
		if($showClosed == true)
			$addressedStr = "";
		else
			$addressedStr = "messages.is_addressed='0' AND";
	    
        $res = mysql_query("SELECT 
                                messages.id,
                                messages.subject,
                                messages.date_added,
                                message_types.name,
                                messages.user_id,
								messages.assigned_to,
								messages.link_project_id,
								messages.link_subset_id,
								messages.rex_only
                            FROM 
                                messages
                            INNER JOIN
                                message_types ON messages.message_type_id = message_types.id
                            INNER JOIN
                                message_user_relations ON messages.id = message_user_relations.message_id
                            WHERE
                                message_user_relations.recipient_id='$userId'
                              AND  
                                message_user_relations.is_hidden='0'  
                              AND  
                                {$addressedStr}
                                messages.in_response_to='0' 
                              AND
                                messages.assigned_to != '$userId'
                            GROUP BY
                                messages.id
                            ORDER BY
                                messages.date_added DESC");
        //echo mysql_error();
        return $res;
    }
    
    public function getUserSentMessages($userId, $showClosed = false)
    {
	if($showClosed == true)
	    $addressedStr = "";
	else
	    $addressedStr = "messages.is_addressed='0' AND";
	    
        return mysql_query("SELECT 
                                messages.id,
                                messages.subject,
                                messages.date_added,
                                message_types.name,
                                messages.user_id,
				messages.link_project_id,
				messages.link_subset_id,
				messages.assigned_to
                            FROM 
                                messages
                            INNER JOIN
                                message_types ON messages.message_type_id = message_types.id
                            WHERE  
                                user_id='{$userId}'
                              AND
                                {$addressedStr}
                                messages.in_response_to='0'  
                            GROUP BY
                                messages.id
                            ORDER BY
                                messages.date_added DESC");
    } 

	public function getUserClosedMessages($userId)
    {
        return mysql_query("SELECT 
                                messages.id,
                                messages.subject,
                                messages.date_added,
                                message_types.name,
                                messages.user_id,
								messages.link_project_id,
								messages.link_subset_id,
								messages.assigned_to,
								messages.rex_only
                            FROM 
                                messages
                            INNER JOIN
                                message_types ON messages.message_type_id = message_types.id
							INNER JOIN
								message_user_relations ON messages.id = message_user_relations.message_id
                            WHERE
								messages.is_addressed='1'
                              AND
                                messages.in_response_to='0'
							  AND
								messages.addressed_date 
									BETWEEN DATE_SUB(NOW() , INTERVAL 4 DAY) AND NOW()
							  AND
								(messages.user_id='{$userId}'
							  	OR
								message_user_relations.recipient_id='{$userId}'
								OR
								messages.assigned_to='{$userId}')
                            GROUP BY
                                messages.id
                            ORDER BY
                                messages.date_added DESC
							LIMIT 15");
    }
    
    public function buildProjectMessagesTreeArray($filters = Array(), $showMyProjects = false)
    {
        $filtersStr = '';
		
		if(!array_key_exists("is_addressed", $filters))
			$filters["is_addressed"] = "0";
		else
			unset($filters["is_addressed"]);
        
        if(count($filters) > 0)
        {
            foreach($filters as $column => $id)
            {
				if($column != 'showMyProjects')
                	$filtersStr .= " AND messages.{$column}='{$id}' ";
            }
        }
		
        $messagesRes = mysql_query("SELECT
                                        messages.id AS message_id,
                                        messages.subject,
                                        messages.date_added,
                                        message_types.name AS message_type_name,
                                        users.first_name,
                                        users.last_name,
										users.username,
                                        messages.link_project_id,
                                        messages.link_subset_id,
                                        messages.link_subset_panel_id,
                                        messages.link_card_id,
										messages.is_addressed,
										messages.message
                                    FROM
                                        messages
                                    INNER JOIN
                                        message_types ON messages.message_type_id = message_types.id
                                    INNER JOIN
                                        users ON messages.assigned_to = users.id
                                    WHERE
                                        in_response_to='0'
                                      AND
                                        link_project_id != '0'
                                      $filtersStr");
                                       
        return $this->buildTreeArray($messagesRes, $showMyProjects);
    } 

	public function buildTreeArray($messagesRes, $showMyProjects)
	{
		$openMessagesArr = Array();
		$projectsTable = new Projects();
		
		if($showMyProjects != false)
			$usersProjects = $projectsTable->getUsersMyProjects($showMyProjects);
		
		while($row = mysql_fetch_assoc($messagesRes))
        {
			if($showMyProjects != false)
			{
				if(!in_array($row['link_project_id'], $usersProjects))
					continue;
			}
				
            if($row['link_card_id'] != 0)
            {
				if(self::checkIfRecordExists('subsets', $row['link_subset_id']))
		            $openMessagesArr[$row['link_project_id']][$row['link_subset_id']][$row['link_subset_panel_id']][$row['link_card_id']]['Messages'][] = $row;
            }
            else if($row['link_subset_panel_id'] != 0)
            {
				if(self::checkIfRecordExists('subsets', $row['link_subset_id']))
	                $openMessagesArr[$row['link_project_id']][$row['link_subset_id']][$row['link_subset_panel_id']]['Messages'][] = $row;
            }
            else if($row['link_subset_id'] != 0)
            {
				if(self::checkIfRecordExists('subsets', $row['link_subset_id']))
	                $openMessagesArr[$row['link_project_id']][$row['link_subset_id']]['Messages'][] = $row;
            }
            else if($row['link_project_id'] != 0)
            {
                $openMessagesArr[$row['link_project_id']]['Messages'][] = $row;
            }
        }
        
        return $openMessagesArr;
	}

	public static function checkIfRecordExists($table, $id)
	{
		$res = mysql_query("SELECT id FROM $table WHERE id='$id'");
		
		if(mysql_num_rows($res) == 0)
			return false;
		else
			return true;
	}
    
    public function getUsersWithAssignments($showClosed = null)
    {
		if($showClosed == null)
		    $isAddressed = "is_addressed='0' AND";
		else
		    $isAddressed = "";
	
        return mysql_query("SELECT DISTINCT users.id, users.first_name, users.last_name FROM messages INNER JOIN users ON messages.assigned_to = users.id
                            WHERE $isAddressed in_response_to='0' AND link_project_id != '0'");
    } 
    
    public function getUsersCreatedBy($showClosed = null)
    {
		if($showClosed == null)
		    $isAddressed = "is_addressed='0' AND";
		else
		    $isAddressed = "";
	    
        return mysql_query("SELECT DISTINCT users.id, users.first_name, users.last_name FROM messages INNER JOIN users ON messages.user_id = users.id
                            WHERE $isAddressed in_response_to='0' AND link_project_id != '0'");
    }  

	public function getProjectsWithMessages($showClosed = null)
    {
		if($showClosed == null)
		    $isAddressed = "is_addressed='0' AND";
		else
		    $isAddressed = "";
	    
        return mysql_query("SELECT DISTINCT projects.code, projects.id FROM messages INNER JOIN projects ON messages.link_project_id = projects.id
                            WHERE $isAddressed in_response_to='0' AND link_project_id != '0'");
    }
    
    public function fastLookup($table, $column, $id)
    {
        $res = mysql_query("SELECT $column FROM $table WHERE id='$id' LIMIT 1");
        $row = mysql_fetch_assoc($res);
        return $row[$column];        
    }  

    public function getMessageSubscribers($messageId)
	{
		return mysql_query("SELECT DISTINCT recipient_id FROM message_user_relations WHERE message_id='{$messageId}'");
	}
	
	public function getMessageSubscribersArr($messageId)
	{
		$res = mysql_query("SELECT DISTINCT recipient_id FROM message_user_relations WHERE message_id='{$messageId}' AND is_hidden='0'");
		$usersArr = Array();
		$usersTable = new Users();
		while($row = mysql_fetch_assoc($res))
		{
			$usersArr[] = $usersTable->fetchById($row['recipient_id']);
		}
		return $usersArr;
	}
	
	public function getAllUsersSubscribedToMessage($messageRow)
	{
		if($messageRow->include_coordinators == '1')
		{
			return mysql_query("SELECT DISTINCT 
								mur.recipient_id 
							FROM 
								message_user_relations AS mur
							WHERE 
								mur.message_id='{$messageRow->id}'
							
							UNION
							
							SELECT DISTINCT 
								mucs.user_id
							FROM
								message_user_category_subscriptions AS mucs
							WHERE
								mucs.category_type='project'
							   AND
								mucs.category_id='{$messageRow->link_project_id}'
								
							UNION
							SELECT DISTINCT pc.production_coordinator
							FROM projects AS pc
							WHERE pc.id='{$messageRow->link_project_id}'
							UNION
							SELECT DISTINCT pt.production_coordinator_topps
							FROM projects AS pt
							WHERE pt.id='{$messageRow->link_project_id}'
							UNION
							SELECT DISTINCT abm.assistant_brand_manager
							FROM projects AS abm
							WHERE abm.id='{$messageRow->link_project_id}'
							UNION
							SELECT DISTINCT ad.art_director
							FROM projects AS ad
							WHERE ad.id='{$messageRow->link_project_id}'
							UNION
							SELECT DISTINCT ld.lead_designer
							FROM projects AS ld
							WHERE ld.id='{$messageRow->link_project_id}'
							UNION
							SELECT DISTINCT sle.subject_list_editor
							FROM projects AS sle
							WHERE sle.id='{$messageRow->link_project_id}'");
		}
		else
		{
			return mysql_query("SELECT DISTINCT 
								mur.recipient_id 
							FROM 
								message_user_relations AS mur
							WHERE 
								mur.message_id='{$messageRow->id}'
							
							UNION
							
							SELECT DISTINCT 
								mucs.user_id
							FROM
								message_user_category_subscriptions AS mucs
							WHERE
								mucs.category_type='project'
							   AND
							mucs.category_id='{$messageRow->link_project_id}'");
		}
	}

    public function find_messages($created_by = null, $assigned_to = null, $message_type = null, $project = null,
                                  $current_status = null, $created_date = null, $has_text = null,
                                  $include_replies = null) {
        $results = array();
        $where = ' m.id ';

        if(!empty($created_by))
            $where .= " AND m.user_id = {$created_by} ";

        if(!empty($assigned_to))
            $where .= " AND m.assigned_to = {$assigned_to} ";

        if(!empty($message_type))
            $where .= " AND m.message_type_id = {$message_type} ";

        if(!empty($project))
            $where .= " AND m.link_project_id = {$project} ";

        if(!empty($current_status)) {
            $current_status = strtolower($current_status);
            if($current_status == 'addressed') {
                $where .= " AND m.is_addressed = 1 ";
            } else if($current_status == 'open') {
                $where .= " AND m.is_addressed = 0 ";
            }
        }

        if(empty($include_replies))
            $where .= " AND m.in_response_to = 0 ";

        if(!empty($created_date)) {
            $created_date = date("Y-m-d", strtotime($created_date));
            $where .= " AND date(m.date_added) = '{$created_date}' ";
        }

        if(!empty($has_text))
            $where .= " AND (m.subject LIKE '%{$has_text}%' OR m.message LIKE '%{$has_text}%') ";

        if(!empty($where)) $where = 'WHERE ' . $where;

        $res = mysql_query("SELECT
                                m.*,
                                mt.name message_type,
                                pr.code project_code,
                                CONCAT(SUBSTRING(u_created.first_name, 1, 1), '. ', u_created.last_name) from_user,
                                CONCAT(SUBSTRING(u_assigned.first_name, 1, 1), '. ', u_assigned.last_name) assigned_user
                            FROM messages m
                            INNER JOIN message_types mt ON m.message_type_id = mt.id
                            LEFT JOIN projects pr ON m.link_project_id = pr.id
                            LEFT JOIN users u_assigned ON m.assigned_to = u_assigned.id
                            LEFT JOIN users u_created ON m.user_id = u_created.id
                            {$where}");

        while($row = mysql_fetch_assoc($res)) {
            $row['date_added'] = date("m/d/Y g:i A", strtotime($row['date_added']));
            $results[] = $row;
        }

        return $results;
    }
}
?>