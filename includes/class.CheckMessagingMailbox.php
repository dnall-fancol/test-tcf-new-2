<?php

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

require_once('config.inc.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Storage/Pop3.php');

class CheckMessagingMailbox 
{
	public $emailBoxStream;
	public $arrayOfEmails = Array();
	public $test = false;
	
	public function __construct()
	{
		$this->emailBoxStream = new Zend_Mail_Storage_Pop3(array('host'     => 'email.rex3.com',
		                                         				 'user'     => 'tcf.messaging',
						                                         'password' => 'rexmail3'));
		$this->getArrayOfEmails();
	}
	
	public function getArrayOfEmails()
	{
		foreach ($this->emailBoxStream as $messageNum => $message)
		{
			$parsedEmail = new EmailMessageParser($this->getLatestReplyToMessage($message), $message);
			if($parsedEmail->authenticated)
				$this->arrayOfEmails[] = $parsedEmail;
			else if($this->test)
				echo "From: {$message->from} Subject: {$message->subject} Error: {$parsedEmail->notAuthenticatedReason} :: {$parsedEmail->rexInResponseMessageId} <br/><br/><br/>";
			
			if(!$this->test)
				$this->emailBoxStream->removeMessage($messageNum);
		}
		$this->uploadMessagesToDb();
	}
	
	public function getLatestReplyToMessage($message)
	{
		$part = $message;
		while ($part->isMultipart()) {
		    $part = $message->getPart(1);
		}
		
		return str_replace($part->contentType, '', $part->getContent());
	}
	
	public function uploadMessagesToDb()
	{
		if($this->test)
		{
			foreach($this->arrayOfEmails as $email)
			{
				echo '___Mail___' . "<br/><br/>";
				echo "Sender ID: {$email->rexMessageSenderId} Message ID: {$email->rexInResponseMessageId} <br/> Message: <pre>{$email->messageResponseText}</pre> <br/>";
			}
		}
		else
		{
			foreach($this->arrayOfEmails as $email)
			{
				$res = mysql_query("SELECT * FROM messages WHERE id='{$email->rexInResponseMessageId}' LIMIT 1");
				$row = mysql_fetch_assoc($res);
				$msg_res_slashed = mysql_real_escape_string($email->messageResponseText);
				$query = "INSERT INTO messages SET message='{$msg_res_slashed}', user_id='{$email->rexMessageSenderId}', in_response_to='{$email->rexInResponseMessageId}',
							 subject='Reply: {$row['subject']}', is_addressed='{$row['is_addressed']}', date_added=NOW(), message_type_id='{$row['message_type_id']}',
							 message_category_id='{$row['message_category_id']}', message_sub_category_id='{$row['message_sub_category_id']}', addressed_by_id='{$row['addressed_by_id']}',
							 addressed_date=NULL, assigned_to='0', link_subset_id='0', link_project_id='0', link_subset_panel_id='0', link_card_id='0'";
				mysql_query($query);
				//mysql_query("UPDATE messages SET is_addressed='0' WHERE id='{$email->rexInResponseMessageId}'");
				//echo "{$query} <br/><br/><br/>";
			}
		}
	}
}

class EmailMessageParser
{
	public $emailBody;
	public $completeMessage;
	public $emailSender;
	public $rexMessageSenderId;
	public $rexInResponseMessageId;
	public $messageResponseText;
	public $authenticated = false;
	public $notAuthenticatedReason = false;
	
	public function __construct($emailBody, $completeMessage)
	{
		$this->emailBody = $emailBody;
		$this->completeMessage = $completeMessage;
		$this->emailSender = 'krio@collectfanatics.com';
		$this->authenticateEmail();
	}
	
	public function getRexMessageSenderId()
	{
		$pattern = "/\[\[Rex Message Sender: (\d+)\]\]/";
		preg_match($pattern, $this->completeMessage, $matches);
		$this->emailSender = $matches[1];
		
		$res = mysql_query("SELECT id FROM users WHERE id='{$this->emailSender}' LIMIT 1");
		if(mysql_num_rows($res) > 0)
		{
			$row = mysql_fetch_assoc($res);
			$this->rexMessageSenderId = $row['id'];
			$this->getRexInResponseMessageId();
		}
		else
		{
			$this->setError('Cannot find a rex user with id provided.');
		}
	}
	
	public function setError($reason)
	{
		$this->authenticated = false;
		$this->notAuthenticatedReason = $reason;
	}
	
	public function getMessageResponseText()
	{
		$this->messageResponseText = str_replace("[[Rex Message ID: {$this->rexInResponseMessageId}]]", '', $this->emailBody);
		$this->messageResponseText = str_replace("[[Rex Message Sender: {$this->emailSender}]]", '', $this->messageResponseText);
		
		$this->filterOutReplyText();
	}
	
	public function filterOutReplyText()
	{
		$pattersToFilter = Array("/(.)*(\s)*TCF Message:/", "/On (.)+ wrote:/", "/(.)*(\s)*-----Original Message-----/");
		
		$this->messageResponseText = preg_replace($pattersToFilter, '~~~~~', $this->messageResponseText);
		
		$posRemove = strpos($this->messageResponseText, "~~~~~");
		if($posRemove !== false)
			$this->messageResponseText = substr($this->messageResponseText, 0, $posRemove);
		
		$this->messageResponseText = trim($this->messageResponseText);
		
		if(strlen($this->messageResponseText) < 4)
		{
			$this->messageResponseText = "";
			$this->authenticated = false;
			$this->notAuthenticatedReason = "Final message string failed filtering. Less than 4 characters.";
		}	
	}
	
	public function getRexInResponseMessageId()
	{
		$matches = Array();
		$pattern = "/\[\[Rex Message ID: (\d+)\]\]/";
		preg_match($pattern, $this->completeMessage, $matches);
		$this->rexInResponseMessageId = $matches[1];
		$this->authenticateMessageId();
		$this->getMessageResponseText();
	}
	
	public function authenticateMessageId()
	{
		$res = mysql_query("SELECT id FROM messages WHERE id='{$this->rexInResponseMessageId}'");
		if(mysql_num_rows($res) == 0) {
			$this->setError('Cannot find a message with id provided.');
		}
	}
	
	public function authenticateEmail()
	{
		// Make sure that this is a message we want to parse
		if(strpos($this->completeMessage, 'Rex Message ID:') === false)
		{
			$this->setError('Cannot find a message id in email body.');
		}
		else if(strpos($this->completeMessage, 'Rex Message Sender:') === false)
		{
			$this->setError('Cannot find a message sender in email body.');
		}
		else
		{
			$this->authenticated = true;
			$this->getRexMessageSenderId();
		}
	}
}

$emails = new CheckMessagingMailbox();

?>