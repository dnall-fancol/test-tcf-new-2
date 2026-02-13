<?php

require_once('class.RolePermission.php');

class RolePermissions extends TableBaseAbstract
{
    protected $_name = 'role_permissions';
	protected $_rowClass = 'RolePermission';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	public function getAllRolePermissions()
	{
		return $this->fetchAll($this->select());
	}
	public function getPermissionsByResourceId($resource_id)
	{
		return $this->fetchAll($this->select()->where('resource_id = ?', $resource_id));
	}
	public function getPemissionsByRoleId($role_id)
	{
		return $this->fetchAll($this->select()->where('role_id = ?', $role_id));
	}
	public function getPemissionsByResourceAndRole($resource_id, $role_id)
	{
		return $this->fetchRow($this->select()->where('resource_id = ?', $resource_id)->where('role_id = ?', $role_id));
	}
	public function addRolePermissions($data_array)
	{
		$data['id'] = $this->insert($data_array);
		return $data['id'];
	}
	public function deleteRolePermissionsByRoleId($role_id)
	{
		$this->delete($this->getAdapter()->quoteInto(" role_id = ? ", $role_id));
	}
	public function updateRolePermissions($data_array)
	{
		$is_exists = $this->getPemissionsByResourceAndRole($data_array["resource_id"], $data_array["role_id"]);
		if(count($is_exists) > 0)
		{
			$is_exists->setFromArray($data_array);
			$return_result = $is_exists->save();
			return TRUE;
		}
		else
		{
			$id = $this->addRolePermissions($data_array);
			return TRUE;
		}
	}
	public function deleteRolePermission($resource_id, $role_id)
	{
		$is_exists = $this->getPemissionsByResourceAndRole($resource_id, $role_id);
		if(count($is_exists) > 0)
		{
			$this->delete($this->getAdapter()->quoteInto(" role_id = ? ", $role_id) . " AND " . $this->getAdapter()->quoteInto(" resource_id = ? ", $resource_id));
			return TRUE;
		}
	}
}

?>