<?php

/**
 * @property int $id
 * @property string $contactable
 * @property string $created_at
 * @property int $created_by_user_id
 */
class ContactListGlobalRecipient extends Zend_Db_Table_Row_Abstract
{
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
        $email = null;

        if (self::isEmailAddressType($this->contactable)) {
            $email = $this->contactable;
        } else if ($project && self::isProjectManagerType($this->contactable, $this->contactList())) {
            $projectContactUser = $project->get_manager($this->contactable);

            if ($projectContactUser && $projectContactUser->username !== 'not_assigned') {
                $email = $projectContactUser->email;
            }
        }

        if ($email) {
            $email = strtolower($email);
        }

        return $email;
    }

    /**
     * @param string $contactable
     * @param ContactList|null $contactList
     * @return bool
     */
    public static function isProjectManagerType($contactable, $contactList = null)
    {
        if ($contactList) {
            $acceptableProjectContacts = $contactList->acceptableProjectContacts();
        } else {
            $acceptableProjectContacts = ContactLists::defaultAcceptableProjectContacts();
        }

        return in_array($contactable, $acceptableProjectContacts, true);
    }

    /**
     * @param string $contactable
     * @return bool
     */
    public static function isEmailAddressType($contactable)
    {
        return (strpos($contactable, '@') !== false && filter_var($contactable, FILTER_VALIDATE_EMAIL));
    }

    public static function convertContactableProjectManagerToReadable($contactable)
    {
        return str_replace('_', ' ', $contactable);
    }

    public static function convertContactableProjectManagerToShort($contactable)
    {
        $s = ContactLists::projectContactToShort($contactable);

        if ($s === $contactable) {
            $split = explode('_', strtoupper($contactable));
            $s = '';

            foreach ($split as $sPart) {
                $s .= $sPart[0];
            }
        }

        return $s;
    }

    public function getContactableType()
    {
        if (self::isEmailAddressType($this->contactable)) {
            return ContactableTypeEnum::Email;
        } else if (self::isProjectManagerType($this->contactable, $this->contactList())) {
            return ContactableTypeEnum::ProjectManager;
        } else {
            return null;
        }
    }

    public function getDescription()
    {
        return null;
    }
}
