<?php

require_once('class.ContactListGlobalRecipient.php');

class ContactListGlobalRecipients extends TableBaseAbstract
{
    protected $_name = 'contact_list_global_recipients';
    protected $_rowClass = 'ContactListGlobalRecipient';

    /**
     * @param int $id
     * @return ContactListRecipient|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $contactable
     * @param ContactList|null $contactList
     * @return false|string
     */
    public function contactableError($contactable, $contactList = null)
    {
        if (!in_array($contactable, $contactList->acceptableProjectContacts(), true)
            && (strpos($contactable, '@') === false || !filter_var($contactable, FILTER_VALIDATE_EMAIL))) {
            return "Please provide an email address or an acceptable project contact.";
        }

        return false;
    }
}
