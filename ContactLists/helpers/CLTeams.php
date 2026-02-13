<?php

class CLTeams
{
    protected static $map = array(
        'EDR' => array(
            'Supervising' => 'mpiscitelli@collectfanatics.com',
            'team' => array(
                'birigoyen@collectfanatics.com',
                'zpearson@collectfanatics.com',
                'tdurham@collectfanatics.com',
                'kdaniels@collectfanatics.com',
            ),
        )
    );

    protected $teamName;

    public function __construct($teamName)
    {
        $this->teamName = $teamName;
    }

    public function getEmailAddresses()
    {
        $recipients = array();

        if (!empty(self::$map[$this->teamName])) {
            if (!empty(self::$map[$this->teamName]['team'])) {
                foreach (self::$map[$this->teamName]['team'] as $email) {
                    $recipients[] = $email;
                }
            }

            if (!empty(self::$map[$this->teamName]['Supervising'])) {
                $recipients[] = self::$map[$this->teamName]['Supervising'];
            }
        }

        return array_unique($recipients);
    }

    public function getRecipients()
    {
        $recipients = array();

        foreach ($this->getEmailAddresses() as $email) {
            $recipients[] = new CLTeamRecipient($email, $this->teamName);
        }

        return $recipients;
    }
}
