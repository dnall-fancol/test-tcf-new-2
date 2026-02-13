<?php
class Role extends Zend_Db_Table_Row_Abstract
{
    public function fetchUserRoles()
    {
        $userRolesT = new UserRoles();
        return $userRolesT->getUsersByRoleId($this->id);
    }
}
