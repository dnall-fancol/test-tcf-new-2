<?php

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class PCRStitchJobEmailConfirmation
{
    private $pcrStitchJob;

    public function __construct(PCRStitchJob $PCRStitchJob)
    {
        $this->pcrStitchJob = $PCRStitchJob;
    }

    public function send()
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $jobCreatedUser = $this->pcrStitchJob->created_by_user();
        $body = "<h2>PCR Stitch Job {$this->pcrStitchJob->id}</h2>";

        if ($this->pcrStitchJob->stitch_file_name
            && $this->pcrStitchJob->stitch_complete_at) {
            $body .= "<p>Stitch job completed successfully {$this->pcrStitchJob->completeAtFormat()}.</p>";
            $link = URL_APPLICATION_BASE . "ProductChangeRequest/download-stitch-job.php?stitchJobId={$this->pcrStitchJob->id}";
            $body .= "<p><a href='{$link}' target='_blank'>Click here to download</a></p>";
        } else {
            $body .= "<p>Stitch job encountered an error. Please contact dev.</p>";
        }

        $body .= "<br/>";
        $jobParts = $this->pcrStitchJob->pcr_stitch_job_parts();
        $body .= "<p>" . count($jobParts) . " PCRs included in this stitch job.</p>";
        $body .= "<br/>";
        $pcrRequestIds = array();

        foreach ($jobParts as $jobPart) {
            $pcrRequestIds[] = $jobPart->pcr_request_id;
        }

        $body .= "<p>" . implode("<br/>", $pcrRequestIds) . "</p>";

        if (TCF_APP_ENV === 'PROD' && $jobCreatedUser) {
            $mail->addTo($jobCreatedUser->email, $jobCreatedUser->getFullName());
        } else {
            $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("PCR Stitch Job {$this->pcrStitchJob->id}");
        $mail->setBodyHtml("<html><head></head><body>{$body}</body></html>");

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }
}
