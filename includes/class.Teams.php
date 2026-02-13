<?php

require_once('class.Team.php');

class Teams extends TableBaseAbstract
{
    protected $_name = 'teams';
    protected $_rowClass = 'Team';

    public function fetchById($id, $formatId = false)
    {
        if ($formatId) {
            $id = strtolower(preg_replace("/[^A-Za-z0-9]/", '', $id));
        }

        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
