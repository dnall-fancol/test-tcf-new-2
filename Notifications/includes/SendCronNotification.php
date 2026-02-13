<?php

class SendCronNotification
{
    /**
     * @var Notification
     */
    private $notification;

    /**
     * @var NotificationAttempt
     */
    private $attempt;

    private $logEntries;

    public function __construct(Notification $notification)
    {
        $this->logEntries = array();
        $this->notification = $notification;
    }

    public function startAttempt()
    {
        $notiAttemptsT = new NotificationAttempts();

        $attemptId = $notiAttemptsT->insert(array(
            'notification_id' => $this->notification->id,
            'created_at' => date("Y-m-d H:i:s"),
        ));

        $this->attempt = $notiAttemptsT->fetchById($attemptId);
    }

    public function send()
    {
        $this->startAttempt();

        try {
            $this->notification->send($this->attempt);
        } catch (Exception $e) {
            error_log($e);
            echo $e->getMessage();
            echo $e->getTraceAsString();
            $this->logEntries[] = $e->getMessage();
            $this->logEntries[] = $e->getTraceAsString();
        }

        if (count($this->logEntries)) {
            $this->attempt->log = implode("\n", $this->logEntries);
        } else {
            $this->attempt->log = new Zend_Db_Expr('NULL');
        }

        $this->notification->save();
        $this->attempt->save();
    }
}
