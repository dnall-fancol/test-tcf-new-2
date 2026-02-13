<?php

require_once('class.Subsets.php');
require_once('class.Components.php');
require_once('class.Users.php');
require_once('class.SubsetDataRequestMessages.php');

class SubsetDataRequestTickets extends Zend_Db_Table_Abstract
{
    protected $_name = 'subset_data_request_tickets';
	protected $_sequence = true;
	
	public static $ticket_priority =  array("1" => "HIGH",
											"2" => "MEDIUM",
											"3" => "NORMAL",);

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function deleteTicketById($id)
	{
		$_messages = new SubsetDataRequestMessages();

		$ticket = $this->fetchRow($this->select()->where('id = ?', $id));
		$ticket->delete();
		
		$ticket_messages = $_messages->fetchByTicketId($id);
		
		if($ticket_messages){
			foreach($ticket_messages as $message){
				$message->delete();
			}
			return true;
		}
		
		function recursiveRemoveDirectory($destination_folder)
		{
			foreach(glob("{$destination_folder}/*") as $file)
			{
				if(is_dir($file)) { 
					recursiveRemoveDirectory($file);
				} else {
					unlink($file);
				}
			}
			rmdir($destination_folder);
		}
		
		$destination_folder = "../UploadedFiles/DataRequestCenterAttachments/ticket_".$id;
		recursiveRemoveDirectory($destination_folder);
	}

	public function fetchBySubsetId($subset_id)
	{
		return $this->fetchAll($this->select()->where('subset_id = ?', $subset_id));
	}
	
	public function fetchByProjectId($project_id)
	{
		$projectTickets = $this->fetchAll($this->select()->where('project_id = ?', $project_id)->order('id ASC'));
		$subsets = array();
		foreach($projectTickets as $ticket){
				$subsets[$ticket->subset_id][] = $ticket->toArray();
		}
		return $subsets;
	}

	public function fetchBySubsetIdAndStatusOpen($subset_id)
	{
		$q = $this->select()->where('subset_id = ?', $subset_id)->where("status = 'O'");
		return $this->fetchAll($q);
	}

	public function fetchRequirementsById($id)
	{
		$q = $this->select()->where('id = ?', $id);
		$ticket = $this->fetchRow($q);
		return json_decode($ticket->requirements);
	}
	
	public function fetchMissingDataById($id)
	{
		$q = $this->select()->where('id = ?', $id);
		$ticket = $this->fetchRow($q);
		return json_decode($ticket->missing_data);
	}
	
	public function setMissingData($ticket_id,$data_supplied,$user_id,$fromXml)
	{
		$q = $this->select()->where('id = ?', $ticket_id);
		$ticket = $this->fetchRow($q);

		$missing_data = json_decode($ticket->missing_data);
		$data_supplied = json_decode($data_supplied, true);
		$message = '';
		$messageTable = new SubsetDataRequestMessages();
		$usersClass = new Users();
		
		if($fromXml){
			$messageType = 'xml_url_submitted';
			$suppliedType = 'fulfilled';
		}else{
			$messageType = 'data_supplied';
			$suppliedType = 'pending';
		}
		
		$i=0;
		foreach ($data_supplied as $variable_supplied){
			
			$var_name = array_keys($data_supplied);
			$var_name = $var_name[$i];
			$card_count=count($variable_supplied);
			if($card_count>0){
				$message .= "\n".strtoupper($var_name).":\t";
			}
			$ci = 0;
			foreach($variable_supplied as $card_id){
				$ci++;
				$deli = '';
				$missing_data->$card_id->$var_name->$suppliedType = 1;
				if($ci<$card_count) $deli=", ";
				$message .= $card_id.$deli;
			}
			$i++;
		}
		
		$ticket->missing_data = json_encode($missing_data);
		$ticket->save();

		$message_id = $this->addMessage($ticket_id,trim($message),$user_id,$messageType);
		if($message_id){
			$newMessage_array = $messageTable->fetchById($message_id)->toArray();
					
			$posted_by = $usersClass->fetchById($newMessage_array['updated_by']);
			$posted_by_name = $posted_by->first_name .' '. $posted_by->last_name;
			$dt_posted = date( "m/d/y g:i A",strtotime($newMessage_array['dt_posted']));
			
			$newMessage_array['posted_by'] = $posted_by_name;
			$newMessage_array['dt_posted'] = $dt_posted;

			return $newMessage_array;
		}else{
			return false;
		}
	}
	
	public function setStatus($id,$status)
	{
		$q = $this->select()->where('id = ?', $id);
		$ticket = $this->fetchRow($q);
		$status = substr(trim(strtoupper($status)),0,1);
		
		if($status == 'C'){
			$ticket->status = $status;
			$ticket->dt_closed = date('Y-m-d H:i:s');
			$ticket->save();
			return true;
		}else		
		if($status == 'O'
		|| $status == 'P'){
			$ticket->status = $status;
			$ticket->save();
			return true;
		}else{
			return false;
		}
	}

	public function getStatus($id)
	{
		$q = $this->select()->where('id = ?', $id);
		$ticket = $this->fetchRow($q);
		return $ticket->status;
	}
	
	public function setToFulfilled($ticket_id,$SVT)
	{
		$q = $this->select()->where('id = ?', $ticket_id);
		$ticket = $this->fetchRow($q);
		
		$requirements = json_decode($ticket->requirements);
		$requirements->$SVT->fulfilled = 1;
		
		$ticket->requirements = json_encode($requirements);
		$ticket->save();
		
		return json_decode($ticket->requirements);
	}
	
	public function createSubsetDataRequestTicket($newTicket)
	{
		$subset_id		= $newTicket['subset_id'];
		$ticket_title	= $newTicket['ticket_title'];
		$ticket_message	= $newTicket['message'];
		$missing_data	= json_encode($newTicket['missing_data']);
		$user_id		= $newTicket['user_id'];
		$priority		= $newTicket['priority'];
		$requirements	= json_encode($newTicket['requirements']);
		
		if(isset($newTicket['priority']))$priority = $newTicket['priority'];
		
		$subsets = new Subsets();
		$components = new Components();
				
		$_subset = $subsets->fetchById($subset_id);
		$_component = $components->fetchById($_subset->component_id);
		$project_id = $_component->project_id;

		$ticket_array = array(
							"project_id" 	=> $project_id,
							"subset_id" 	=> $subset_id,
							"updated_by"	=> $user_id,
							"dt_created"	=> date('Y-m-d H:i:s'),
							"title"			=> $ticket_title,
							"priority"		=> $priority,
							"requirements"	=> $requirements,
							"missing_data"	=> $missing_data,
							"status"		=> "O"	//Open
						);
		
		$new_ticket = $this->createRow($ticket_array)->save();
			
		if($new_ticket){

			$ticket_id = $new_ticket;
			$new_message = $this->addMessage($ticket_id,$ticket_message,$user_id,'initial_request');
			
			//return 'Success - New Ticket Created - ID: '.$ticket_id."<br/>".$new_message;
			return $ticket_id;
		}else{
			return 'Failed';
		}
	}
	
	public function updateMissingData($ticket_id, $missing_data)
	{
		$ticket = $this->fetchRow($this->select()->where('id = ?', $ticket_id));
		$ticket->missing_data = json_encode($missing_data);
		$ticket->save();
		
		return json_decode($ticket->missing_data);
	}
	
	public function addMessage($ticket_id,$ticket_message,$user_id,$type = 'response',$attJson=null)
	{
		$_messages = new SubsetDataRequestMessages();
		$message_array = array(
							"ticket_id" 	=> $ticket_id,
							"message"		=> $ticket_message,
							"type"			=> $type,
							"attachments"	=> $attJson,
							"updated_by"	=> $user_id,
							"dt_posted"		=> date('Y-m-d H:i:s')
						);
		$new_message = $_messages->addToTicket($message_array);
		if($new_message){
			$this->dtUpdateStamp($ticket_id);
			return $new_message;
		}else{
			return false;
		}		
	}

	public function fetchMessages($id)
	{
		$_messages = new SubsetDataRequestMessages();
		$ticket_messages = $_messages->fetchByTicketId($id);
		return $ticket_messages->toArray();
	}

	public function dtUpdateStamp($id)
	{
		$q = $this->select()->where('id = ?', $id);
		$ticket = $this->fetchRow($q);
		$ticket->dt_updated = date('Y-m-d H:i:s');
		$ticket->save();
	}
	

}

?>