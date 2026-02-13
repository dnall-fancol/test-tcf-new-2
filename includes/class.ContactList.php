<?php

/**
 * @property int $id
 * @property string $name
 * @property string $created_at
 * @property int $created_by_user_id
 * @property string|null $keyword_1
 * @property string|null $keyword_2
 * @property string|null $keyword_3
 * @property string|null $keyword_4
 * @property string|null $description
 * @property int $include_globals
 * @property int $include_edr_team
 * @property int $include_editorial_team
 */
class ContactList extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return ContactListRecipient[]
     */
    public function recipients()
    {
        $rT = new ContactListRecipients();
        return $rT->fetchAllContactListId($this->id, 'contactable');
    }

    /**
     * @param string $contactable
     * @return ContactListRecipient|null
     */
    public function recipient($contactable)
    {
        $rT = new ContactListRecipients();
        return $rT->fetchByContactListIdAndContactable($this->id, $contactable);
    }

    /**
     * @param string $contactable
     * @return bool
     */
    public function recipientExists($contactable)
    {
        return $this->recipient($contactable) !== null;
    }

    public function acceptableProjectContacts()
    {
        return ContactLists::defaultAcceptableProjectContacts();
    }

    /**
     * @param Project|null $project
     * @return array
     */
    public function getEmailAddresses($project = null)
    {
        $emailAddresses = array();

        foreach ($this->recipients() as $recipient) {
            $emailAddress = $recipient->getEmailAddress($project);

            if ($emailAddress && !in_array($emailAddress, $emailAddresses, true)) {
                $emailAddresses[] = $emailAddress;
            }
        }

        return $emailAddresses;
    }

    public function keywords()
    {
        $keywords = array();

        for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) {
            $keyword = trim($this["keyword_$i"]);

            if (!empty($keyword)) {
                $keywords[] = $keyword;
            }
        }

        return $keywords;
    }

    public function getKeyword($index)
    {
        return trim($this["keyword_$index"]);
    }

    public function getKeywordsAsString()
    {
        $keywords = $this->keywords();

        if (empty($keywords)) {
            return '';
        }

        return implode(', ', $keywords);
    }
}
