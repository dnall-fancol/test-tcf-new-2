<?php

require_once('class.Users.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

/**
 * @property int $id
 * @property string $created_at
 * @property string $generator
 * @property string $settings
 * @property int $created_by_user_id
 * @property string $generated_file_name
 * @property string $started_at
 * @property string $errors
 */
class DelayedRequestReport extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return RRDReportGeneratorAbstract
     */
    public function getGeneratorInstance()
    {
        if (!class_exists($this->generator)) {
            $genPath = PATH_APPLICATION_BASE . "RequestReportsDelayed/ReportGenerators/{$this->generator}.php";
            require_once($genPath);
        }

        return new $this->generator($this);
    }

    public function sendSuccessEmail($ccEmails)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
        $baseGenName = basename($this->generated_file_name);
        $baseGenNameSplitForUser = explode('_', $baseGenName);
        array_pop($baseGenNameSplitForUser);
        $userFriendlyName = implode(' ', $baseGenNameSplitForUser);
        $subject = 'TCF Report ' . $userFriendlyName;
        $mail->setSubject($subject);
        $url = str_replace('http://', 'https://', URL_APPLICATION_BASE) . $this->generated_file_name;
        $messageDesc = "Your report has been generated.<br/>";
        $messageDesc .= "<b>File name:</b> {$baseGenName}<br/><br/>";
        $messageDesc .= "<a href=\"{$url}\" target=\"_blank\">Download Report Here</a>";
        $message = "<html><head></head><body>{$messageDesc}</body></html>";
        $mail->setBodyHtml($message);

        $createdByUser = null;
        $hasCCs = TCF_APP_ENV === 'PROD' && is_array($ccEmails) && count($ccEmails);
        $usersT = new Users();
        $addedPrimaryRecipient = false;

        if ($this->created_by_user_id && (int)$this->created_by_user_id !== 68) {
            $createdByUser = $usersT->fetchById($this->created_by_user_id);

            if ($createdByUser) {
                $mail->addTo($createdByUser->email, $createdByUser->getFullName());
                $addedPrimaryRecipient = true;
            }
        }

        if ($hasCCs) {
            foreach ($ccEmails as $ccEmail => $ccName) {
                if (!$createdByUser || $ccEmail !== $createdByUser->email) {
                    if (!$addedPrimaryRecipient) {
                        $mail->addTo($ccEmail, $ccName);
                        $addedPrimaryRecipient = true;
                    } else {
                        $mail->addCc($ccEmail, $ccName);
                    }
                }
            }
        }

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function humanGeneratorName()
    {
        return str_replace(array('RRD', 'Generator'), '', $this->generator);
    }
}
