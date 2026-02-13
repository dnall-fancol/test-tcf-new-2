<?php

/**
 * @property int $id
 * @property int $contact_list_id
 * @property string $contactable
 * @property string $created_at
 * @property string $description
 * @property int $created_by_user_id
 */
class ContactListRecipient extends ContactListGlobalRecipient
{
    public function contactList()
    {
        $cL = new ContactLists();
        return $cL->fetchById($this->contact_list_id);
    }

    public function getDescription()
    {
        return $this->description;
    }
}
