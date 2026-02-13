<?php
require_once('class.LicensingBlacklistSubject.php');
require_once('class.LicensingBlacklistSubjectProjectExclusions.php');
require_once('class.Users.php');
require_once('class.Components.php');

class LicensingBlacklistSubjects extends TableBaseAbstract
{
    protected $_name = 'licensing_blacklist_subjects';
    protected $_rowClass = 'LicensingBlacklistSubject';

    /**
     * @param int $id
     * @return LicensingBlacklistSubject
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $first_name
     * @param string $last_name
     * @return LicensingBlacklistSubject
     */
    public function fetchByName($first_name, $last_name)
    {
        return $this->fetchRow($this->select()->where('first_name = ?', $first_name)->where('last_name = ?', $last_name));
    }

    /**
     * @return LicensingBlacklistSubject[]
     */
    public function fetchStartPage()
    {
        return $this->fetchAll();
    }

    /**
     * @param string $first_name
     * @param string $last_name
     * @return LicensingBlacklistSubject[]
     */
    public function findByName($first_name, $last_name)
    {
        $sel = $this->select()->order(array('first_name', 'last_name'));
        if($first_name || $last_name)
        {
            $sel->where('first_name LIKE ?', '%'.$first_name.'%')
                ->where('last_name LIKE ?', '%'.$last_name.'%');
        }
        return $this->fetchAll($sel);
    }

    /**
     * @return LicensingBlacklistSubject[]
     */
    public function getBlacklistedMap()
    {
        $map = array();
        $all = $this->fetchAll();
        foreach($all as $sub)
        {
            $map[$sub->getName()] = $sub;
        }
        return $map;
    }
}
