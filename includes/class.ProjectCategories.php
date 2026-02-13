<?php
require_once('class.ProjectCategory.php');
require_once('class.ProjectScheduleTemplates.php');
require_once('class.DesignMilestoneIntervals.php');

class ProjectCategories extends TableBaseAbstract
{
    protected $_name = 'project_categories';
    protected $_rowClass = 'ProjectCategory';

    private static $fetchByIdCache = array();

    /**
     * @param $id
     * @return ProjectCategory|null
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache && array_key_exists($id, self::$fetchByIdCache)) {
            return self::$fetchByIdCache[$id];
        }

        $cat = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$fetchByIdCache[$id] = $cat;
        }

        return $cat;
    }

    private static $fetchByNameCache = array();

    /**
     * @param string $name
     * @return ProjectCategory|null
     */
    public function fetchByName($name, $useCache = false)
    {
        if ($useCache && array_key_exists($name, self::$fetchByNameCache)) {
            return self::$fetchByNameCache[$name];
        }

        $cat = $this->fetchRow($this->select()->where('name = ?', $name));

        if ($useCache) {
            self::$fetchByNameCache[$name] = $cat;
        }

        return $cat;
    }

    /**
     * @param string $orderBy
     * @return ProjectCategory[]
     */
    public function fetchActive($orderBy = 'name')
    {
        return parent::fetchAll($this->select()->where('active = 1')->order($orderBy));
    }

    public function fetchAll($orderBy = 'name')
    {
        return parent::fetchAll($this->select()->order($orderBy));
    }
}
