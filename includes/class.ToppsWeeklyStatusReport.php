<?php

require_once('class.Users.php');

class ToppsWeeklyStatusReport extends Zend_Db_Table_Row_Abstract
{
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
        return URL_APPLICATION_BASE . 'RequestReports/misc-files/ToppsWeeklyStatusReports/' . $this->file_name;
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
