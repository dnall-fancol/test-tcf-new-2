<?php

require_once('class.Subsets.php');
require_once('class.Components.php');

class SubsetDataRequestMessages extends Zend_Db_Table_Abstract
{
    protected $_name = 'subset_data_request_messages';
	protected $_sequence = true;

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByTicketId($id)
	{
		return $this->fetchAll($this->select()->where('ticket_id = ?', $id)->order('id ASC'));
	}
	
	public function addToTicket($newMessage_array)
	{
		$newMessage = $this->createRow($newMessage_array)->save();
		
		if($newMessage){
			$message_id = $newMessage;
			//return 'Success - New Message Added to ticket '.$newMessage_array['ticket_id'].' - ID: '.$messag_id;
			return $message_id;
		}else{
			return false;
		}
	}
}

?>