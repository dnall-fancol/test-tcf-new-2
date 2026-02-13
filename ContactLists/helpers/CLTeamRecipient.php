<?php

class CLTeamRecipient
{
    protected $email;
    protected $team;

    public function __construct($email, $team)
    {
        $this->email = strtolower($email);
        $this->team = $team;
    }

    public function contactList()
    {
        return null;
    }

    /**
     * @param Project|null $project
     * @return string|null
     */
    public function getEmailAddress($project = null)
    {
        return $this->email;
    }

    public function getTeam()
    {
        return $this->team;
    }

    public function getContactableType()
    {
        return ContactableTypeEnum::Team;
    }

    public function getDescription()
    {
        return null;
    }
}
