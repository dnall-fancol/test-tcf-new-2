<?php

require_once('class.Users.php');
require_once('class.Projects.php');

class X3ProjectExportFile extends Zend_Db_Table_Row_Abstract
{
    public static $allModules = array(
        'basic project',
        'project prepress schedule',
        'members',
        'proof sets',
        'design masters',
        'design masters dupe',
        'design groups',
        'basic design',
        'design prepress schedule',
        'design subjects',
        'design panels',
        'design images',
        'design variables',
        'cards',
        'card images',
        'card subjects',
        'card variables',
        'variables',
    );

    private $_moduleNames;

    public function moduleNames()
    {
        if ($this->_moduleNames === null) {
            $this->_moduleNames = explode(",", $this->modules);
        }

        return $this->_moduleNames;
    }

    public function includeModule($modName)
    {
        return in_array($modName, $this->moduleNames(), true);
    }

    public function includesOnlyModule($modName)
    {
        return in_array($modName, $this->moduleNames(), true) && count($this->moduleNames()) === 1;
    }

    public function includesOnlyProjectLevelModules()
    {
        $incs = array(
            $this->includeModule('design masters'),
            $this->includeModule('proof sets'),
        );

        $numInc = 0;

        foreach ($incs as $inc) {
            if ($inc) {
                $numInc++;
            }
        }

        $numTotal = count($this->moduleNames());

        return ($numInc && $numInc === $numTotal);
    }

    public function project()
    {
        $p = null;

        if ($this->project_id) {
            $projectsT = new Projects();
            $p = $projectsT->fetchById($this->project_id);
        }

        return $p;
    }

    public function projectCode()
    {
        $pc = '';
        $project = $this->project();

        if ($project) {
            $pc = $project->code;
        }

        return $pc;
    }

    public function user()
    {
        $u = null;

        if ($this->user_id) {
            $usersT = new Users();
            $u = $usersT->fetchById($this->user_id);
        }

        return $u;
    }

    public function username()
    {
        $username = '';
        $user = $this->user();

        if ($user) {
            $username = $user->username;
        }

        return $username;
    }

    public function httpDownloadUrl()
    {
        return URL_APPLICATION_BASE . 'RequestReports/misc-files/X3ProjectExports/' . $this->file_name;
    }

    public function httpDownloadLink()
    {
        return "<a target='_blank' href='{$this->httpDownloadUrl()}'>{$this->file_name}</a>";
    }

    public function formatUIDate($col)
    {
        $dt = '';

        if ($this->{$col}) {
            $dt = date('n/j g:iA', strtotime($this->{$col}));
        }

        return $dt;
    }
}
