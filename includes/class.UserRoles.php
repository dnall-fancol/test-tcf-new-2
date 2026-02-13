<?php
require_once('class.UserRole.php');
require_once('class.Users.php');

class UserRoles extends TableBaseAbstract
{
    protected $_name = 'user_roles';
    protected $_rowClass = 'UserRole';


	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByUserIdAndRoleId($user_id, $role_id)
    {
        return $this->fetchRow($this->select()->where('user_id = ?', $user_id)->where('role_id = ?', $role_id));
    }

	public function getAllUserRoles()
	{
		return $this->fetchAll($this->select());
	}

	public function getUserRolesByUserId($user_id)
	{
		return $this->fetchAll($this->select()->where('user_id = ?', $user_id));
	}

	public function getUsersByRoleId($role_id)
	{
		return $this->fetchAll($this->select()->where('role_id = ?', $role_id));
	}

	public function insertUserRole($user_id, $role_id, $updatedBy)
	{
		$data_array = array (
								"user_id" 	 => $user_id,
								"role_id" 	 => $role_id,
								"updated_by" => $updatedBy
							);
		$data['id'] = $this->insert($data_array);
		return $data['id'];
	}

	public function deleteUserRole($user_id, $role_id)
	{
		$this->delete($this->getAdapter()->quoteInto(" role_id = ? ", $role_id) . " AND " . $this->getAdapter()->quoteInto(" user_id = ? ", $user_id));
	}

	public function deleteUserRoleByRoleId($role_id)
	{
		$this->delete($this->getAdapter()->quoteInto(" role_id = ? ", $role_id));
	}
}

?>