<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
	
    class SendMessage 
    {
        protected $senderUserId;
        protected $recipientUserIdArr = Array();
        protected $messageSubject;
        protected $messageBody;
        protected $referenceLinksStr = '';
        protected $imagesStr = '';
		public $messageId = null;
               
        public function __construct($senderUserId, $recipientUserId, $messageSubject, $messageBody, $messageId = null, $referencesPages = null, $images = null)
        {
            $this->senderUserId = $senderUserId;
            $this->messageSubject = $messageSubject;
            $this->messageBody = $messageBody;
            
            $this->setRecipientArray($recipientUserId);

			if($messageId != null)
                $this->messageId = $messageId;
            
            if($images != null)
                $this->setImagesString(json_decode($images, true));
            
            if($referencesPages != null)
                $this->setReferencePages(json_decode($referencesPages, true));
            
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
            
    	    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    	    Zend_Mail::setDefaultTransport($transport);
            
            $senderInfo = $this->getUserInfoFromUserId($this->senderUserId);
    	    
            foreach($this->recipientUserIdArr as $recipient)
            {  
                if(!empty($recipient) && is_int($recipient))
                {
            	    $mail = new Zend_Mail();
                    
                    $recipientInfo = $this->getUserInfoFromUserId($recipient);
                    
                    if($recipientInfo) // make sure user exists
                    {
                		$mail->addTo("{$recipientInfo['email']}", "{$recipientInfo['first_name']} {$recipientInfo['last_name']}");
                	    $mail->setFrom("{$senderInfo['email']}", "{$senderInfo['first_name']} {$senderInfo['last_name']}");
                        
                	    $mail->setSubject($subject);

						if($this->messageId)
						{
							$message .= "<br/><br/><br/>[[Rex Message ID: {$this->messageId}]] [[Rex Message Sender: $recipient]]";
						}
						
                	    $mail->setBodyHtml("TCF Message: <br/>" . $message);
                        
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
        }
        
        protected function setRecipientArray($recipientUserId)
        {            
            if(is_int($recipientUserId))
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
        }
        
        protected function getUserInfoFromUserId($userId)
        {
            $usersTable = new Users();
            $user = $usersTable->fetchById($userId);               
            
            return $user;            
        }
    } 
    
    if(isset($_REQUEST['sendMessage']))
    {
        if(isset($_REQUEST['images']) && !empty($_REQUEST['images']) && json_decode($_REQUEST['images']) != NULL)
            $images = $_REQUEST['images'];
        else
            $images = null;
            
        if(isset($_REQUEST['referencePages']) && !empty($_REQUEST['referencePages']) && json_decode($_REQUEST['referencePages']) != NULL)
            $referencePages = $_REQUEST['referencePages'];
        else
            $referencePages = null;
        
        @session_start();
        //$sendMessage = new SendMessage($_SESSION['Login']['UserID'], $_REQUEST['userRecipientId'], $_REQUEST['subject'], 
                                       //$_REQUEST['message'], $referencePages, $images);
        $sendMessage = new SendMessage(24, 24, 'Testing the subject', "Testing the body for the emails!");  
    }        
    
?>