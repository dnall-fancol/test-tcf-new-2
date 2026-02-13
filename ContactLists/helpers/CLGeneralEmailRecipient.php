<?php

class CLGeneralEmailRecipient
{
    protected $email;

    public function __construct($email, $lower = true)
    {
        $this->email = ($lower) ? strtolower($email) : $email;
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

    public function getContactableType()
    {
        return ContactableTypeEnum::Email;
    }

    public function getDescription()
    {
        return null;
    }
}
