<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Messages.php');
require_once('../includes/class.Projects.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

@session_start();
	
    class SendMessage 
    {
        protected $senderUserId;
        protected $recipientUserIdArr = Array();
        protected $messageSubject;
        protected $messageBody;
        protected $referenceLinksStr = '';
        protected $imagesStr = '';
		protected $test = false;
		public $messageId = null;
		public $messagesTable = null;
		public $childrenMessages = null;
		public $messageRow = null;
		public $regardingProject = null;
		public $childrenMessagesHtml = '';
		public $rexOnly = false;

        public function __construct($senderUserId, $recipientUserId, $messageSubject, $messageBody, $messageId = null, $referencesPages = null, $images = null)
        {
			if(TCF_APP_ENV == 'DEV')
				$this->test = true;
			
            $this->senderUserId = $senderUserId;
            $this->messageSubject = $messageSubject;
            $this->messageBody = $messageBody;

			if($messageId != null)
                $this->messageId = $messageId;
            
            $this->setRecipientArray($recipientUserId);

            
            if($images != null)
                $this->setImagesString(json_decode($images, true));
            
            if($referencesPages != null)
                $this->setReferencePages(json_decode($referencesPages, true));

			if($messageId)
			{
				$this->messagesTable = new Messages();
				$projectsTable = new Projects();
				$this->messageRow = $this->messagesTable->fetchById($messageId);
				$project = $projectsTable->fetchById($this->messageRow->link_project_id);
				
				if($this->messageRow->rex_only == 1)
				{
					$this->rexOnly = true;
				}
				
				if($project)
					$this->regardingProject = $project['code'];
				else
					$this->regardingProject = null;
					
				$this->childrenMessages = $this->messagesTable->fetchResponses($messageId);
				
				$this->childrenMessagesHtml .= "<br/><br/><b>Message created by ";
				$this->childrenMessagesHtml .= "<span style='color: #067EBD;'>" . MiscMessaging::getSpecificUserInfo($this->messageRow->user_id, 'Full Name') . "</span>";
	            $this->childrenMessagesHtml .= " on " . date("m-d-Y  g:i A", strtotime($this->messageRow->date_added)) . "</b><br/>";
				$this->childrenMessagesHtml .= MiscMessaging::cleanDisplayInput($this->messageRow->message);
				
				foreach($this->childrenMessages as $row)
		        {
					if($row->subject == 'Assignment Changed')
					{
						$subWording = 'Assignment changed by ';
					}
					else if($row->subject == 'Message Closed Change Note')
					{
						$subWording = 'Message closed by ';
					}
					else if($row->subject == 'Message Opened Change Note')
					{
						$subWording = 'Message opened by ';
					}
					else
					{
						$subWording = 'Reply posted by ';	
					}

					$this->childrenMessagesHtml .= "<br/><br/><div style='margin-left: 30px;'><b>{$subWording}";
					$this->childrenMessagesHtml .= "<span style='color: #067EBD;'>" . MiscMessaging::getSpecificUserInfo($row->user_id, 'Full Name') . "</span>";
		            $this->childrenMessagesHtml .= " on " . date("m-d-Y  g:i A", strtotime($row->date_added)) . "</b><br/>";
					$this->childrenMessagesHtml .= MiscMessaging::cleanDisplayInput($row['message']) . "</div>";
				}
			}
            
            $this->sendEmail();
        }
        
        protected function setImagesString($images)
        {
            foreach($images as $imageFileName => $imageDescription)
            {
                $this->imagesStr .= "<p>{$imageDescription}</p>";					
		        $this->imagesStr .= "<img src=\"{$imageFileName}\" />";
            }
        }
        
        protected function setReferencePages($referencesPages)
        {
            foreach($referencesPages as $referenceLinkTitle => $referenceLinkURL)
            {
                $this->referenceLinksStr .= "<li><a href=\"{$referenceLinkURL}\" style=\"color: #2A5DB0;\">{$referenceLinkTitle}</a></li>";
            }
        }
        
        protected function sendEmail()
        {
            include('emailLayoutStr.php');
            
			$message  = "$emailString";
			
            $subject = "{$this->messageSubject}";  
         	$usersTable = new Users();
            
    	    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    	    Zend_Mail::setDefaultTransport($transport);
            
            $senderInfo = $this->getUserInfoFromUserId($this->senderUserId);

			if($this->test == true)
			{
				if(in_array(24, $this->recipientUserIdArr) && in_array(58, $this->recipientUserIdArr))
				{
					$this->recipientUserIdArr = Array();
					$this->recipientUserIdArr[] = 24;
					$this->recipientUserIdArr[] = 58;
				}
				else if(in_array(24, $this->recipientUserIdArr))
				{
					$this->recipientUserIdArr = Array();
					$this->recipientUserIdArr[] = 24;
				}
				else if(in_array(58, $this->recipientUserIdArr))
				{
					$this->recipientUserIdArr = Array();
					$this->recipientUserIdArr[] = 58;
				}
				else
				{
					$this->recipientUserIdArr = Array();
					return;
				}
			}
			
			$this->recipientUserIdArr = array_unique($this->recipientUserIdArr);
			
    	    $iterator = 0;
            foreach($this->recipientUserIdArr as $recipient)
            {  
				if($this->messageId && $iterator == 0)
				{
					$message .= $this->childrenMessagesHtml;
					$message .= "<br/><br/><br/>[[Rex Message ID: {$this->messageId}]] [[Rex Message Sender: $recipient]]";
				}
	
				$recipientInfoArr = $usersTable->fetchById($recipient);
				
				// if the message is rex only it should only send to users with Rex in their company name
				if($this->rexOnly == true && strpos($recipientInfoArr->company, 'Rex') === false)
				{
					$iterator++;
					continue;
				}
				
				// Currently Topps users are not receiving messaging emails.
				// Only sending emails to Topps for this specific project until they figure out the system. 
				/*if($this->regardingProject && $this->regardingProject == '11ODBB')
				{
					$testOverride = true;
				}
				else
				{
					$testOverride = false;
				}*/
				
                if(!empty($recipient) && is_numeric($recipient))
                {
					if($recipient != $_SESSION['Login']['UserID'] || $recipient == 24 || $recipient == 58)
					{
            	    	$mail = new Zend_Mail();
                    
	                    $recipientInfo = $this->getUserInfoFromUserId($recipient);
                    
	                    if($recipientInfo) // make sure user exists
	                    {
	                		$mail->addTo("{$recipientInfo['email']}", "{$recipientInfo['first_name']} {$recipientInfo['last_name']}");
	                	    //$mail->setFrom("{$senderInfo['email']}", "{$senderInfo['first_name']} {$senderInfo['last_name']}");
							
							if(isset($senderInfo)) {
								$mail->setFrom("Tcf.messaging@rex3.com", "TCF {$senderInfo['username']}");
							} else {
								$mail->setFrom("Tcf.messaging@rex3.com", "TCF");
							}
                        
	                	    $mail->setSubject($subject);
							
	                	    $mail->setBodyHtml($message);
                        
	                	    try 
	                        {
	                	        $mail->send();
	                	    } 
	                        catch (Exception $e) 
	                        {
                                error_log($e);
                                $notT = new Notifications();
                                $notT->createFromZendMail($mail);
	                	    }
	                    }
					}
                }
				$iterator++;
            }
        }
        
        protected function setRecipientArray($recipientUserId)
        {            
            if(is_array($recipientUserId))
            {
				foreach($recipientUserId as $key => $val)
				{
					$this->recipientUserIdArr[] = $val;
				}
            }
	    	else if(is_numeric($recipientUserId))
            {
                // only one recipient
                array_unshift($this->recipientUserIdArr, $recipientUserId);
            }
            else if(json_decode($recipientUserId) != NULL)
            {
                // if we are sending to multiple recipients
                $this->recipientUserIdArr = json_decode($recipientUserId, true);
            }
            else
            {
                // error
            }

			$this->recipientUserIdArr = array_unique($this->recipientUserIdArr);
        }
        
        protected function getUserInfoFromUserId($userId)
        {
            $usersTable = new Users();
            $user = $usersTable->fetchById($userId);               
            
            return $user;            
        }
    }      
    
?>