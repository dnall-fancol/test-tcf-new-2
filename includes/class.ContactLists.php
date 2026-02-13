<?php

require_once('class.Projects.php');
require_once('class.ContactList.php');
require_once('class.ContactListGlobalRecipients.php');
require_once('class.ContactListRecipients.php');
require_once('../ContactLists/helpers/ContactableTypeEnum.php');
require_once('../ContactLists/helpers/CLTeamRecipient.php');
require_once('../ContactLists/helpers/CLTeams.php');
require_once('../ContactLists/helpers/CLProjectCategoryTeams.php');
require_once('../ContactLists/helpers/CLGeneralEmailRecipient.php');

class ContactLists extends TableBaseAbstract
{
    protected $_name = 'contact_lists';
    protected $_rowClass = 'ContactList';

    /**
     * @param int $id
     * @return ContactList|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return ContactList|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    public static function defaultAcceptableProjectContacts()
    {
        return array_keys(self::projectContactMap());
    }

    public static function projectContactToShort($contactable)
    {
        $short = $contactable;
        $map = self::projectContactMap();

        if (isset($map[$contactable])) {
            $short = $map[$contactable];
        }

        return $short;
    }

    protected static function projectContactMap()
    {
        return array(
            'production_coordinator' => 'Rex PC',
            'production_coordinator_topps' => 'Topps PC',
            'brand_manager' => 'BM',
            'assistant_brand_manager' => 'ABM',
            'art_director' => 'Art Dir',
            'lead_designer' => 'Des 1',
            'designer' => 'Des 2',
            'subject_list_editor' => 'Editor',
            'project_manager_topps' => 'Topps PM',
            'associate_project_manager' => 'APM',
            'production_assistant' => 'PA',
            'mastered_by' => 'Masterer',
        );
    }

    public static $NUM_KEYWORDS = 4;
}
