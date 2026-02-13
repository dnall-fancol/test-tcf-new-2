<?php

abstract class TableBaseAbstract extends Zend_Db_Table_Abstract
{
    public $auto_assign_updated_by_if_exists = true;

    //override insert method to add update user to insert data
    public function insert(Array $data)
    {
        $this->addUpdateUserToData($data);

        return parent::insert($data);
    }


    //override update method to add update user to update data
    public function update(Array $data, $where)
    {
        $this->addUpdateUserToData($data);

        return parent::update($data, $where);
    }

    //add update user to update data if available
    protected function addUpdateUserToData(Array & $data)
    {
        //if this table has an updated_by column, and there is a user id in the session,
        //then add the updated_by key to the data array with the user id value form the session
        if (!session_id()) {
            @session_start();
        }

        if ($this->auto_assign_updated_by_if_exists && in_array('updated_by', $this->info(Zend_Db_Table_Abstract::COLS))
            && !empty($_SESSION['Login']['UserID'])
        ) {
            $data['updated_by'] = $_SESSION['Login']['UserID'];
        }
    }

}
