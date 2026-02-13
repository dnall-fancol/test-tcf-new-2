<?php

require_once('class.ContactListRecipient.php');

class ContactListRecipients extends ContactListGlobalRecipients
{
    protected $_name = 'contact_list_recipients';
    protected $_rowClass = 'ContactListRecipient';

    /**
     * @param int $id
     * @return ContactListRecipient|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $contactListId
     * @param string $contactable
     * @return ContactListRecipient|null
     */
    public function fetchByContactListIdAndContactable($contactListId, $contactable)
    {
        return $this->fetchRow(
            $this->select()
                ->where('contact_list_id = ?', $contactListId)
                ->where('contactable = ?', $contactable)
        );
    }

    /**
     * @param int $contactListId
     * @param string|null $orderBy
     * @return ContactListRecipient[]
     */
    public function fetchAllContactListId($contactListId, $orderBy = null)
    {
        $q = $this->select()
            ->where('contact_list_id = ?', $contactListId);

        if ($orderBy) {
            $q->order($orderBy);
        }

        return $this->fetchAll($q);
    }
}
