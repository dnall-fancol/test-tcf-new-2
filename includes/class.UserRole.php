<?php
class UserRole extends Zend_Db_Table_Row_Abstract
{
    private $user = null;
    private $role = null;

    public function getUser()
    {
        if($this->user === null)
        {
            $usersT = new Users();
            $this->user = $usersT->fetchById($this->user_id);
        }
        return $this->user;
    }

    public function getRole()
    {
        if($this->role === null)
        {
            $rolesT = new Roles();
            $this->role = $rolesT->fetchById($this->role_id);
        }
        return $this->role;
    }
}
