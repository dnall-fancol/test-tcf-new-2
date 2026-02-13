<?php

require_once('class.Role.php');
require_once('class.Resources.php');
require_once('class.RolePermissions.php');
require_once('class.UserRoles.php');
require_once('class.Users.php');

class Roles extends TableBaseAbstract
{
    protected $_name = 'roles';
	protected $_rowClass = 'Role';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    protected static $_fetchByNameCache = array();

    public function fetchByName($role_name, $useCache = false)
    {
        if (array_key_exists($role_name, self::$_fetchByNameCache)) {
            return self::$_fetchByNameCache[$role_name];
        }

        $row = $this->fetchRow($this->select()->where('role_name = ?', $role_name));

        if ($useCache) {
            self::$_fetchByNameCache[$role_name] = $row;
        }

        return $row;
    }

	public function getRoles()
	{
		return $this->fetchAll($this->select()->order("role_name"));	
	}
	public function getRoleIdByRoleName($roleName)
	{
		$role =  $this->fetchRow($this->select()->where('role_name = ?', $roleName));
		return $role["id"];
	}
	public function addNewRole($vals = array())
	{
		$is_exist = $this->fetchByName($vals["role_name"]);
		if(count($is_exist)==0)
		{
			$data_array = array (
									"role_name" 	=> $vals["role_name"],
									"updated_by" 	=> $vals["userID"]
								 );	
			$role_id = $this->insert($data_array);
			return $role_id;	
		}
		else
		{
			return "The name \"".$vals["role_name"]."\" already exists for another role";
		}
	}
	public function assignNewResource($vals = array())
	{
        $rolePermissionsClass = new RolePermissions();
		$data_array = array(
								"resource_id" => $vals["new_resource"],
								"role_id" => $vals["role_id"]
						 	);
		if(isset($vals["new_create"]) && $vals["new_create"]=="on")
		{
			$data_array["create"] = 1;
			$data_array["updated_by"] = $vals["userID"];		}
		if(isset($vals["new_read"]) && $vals["new_read"]=="on")
		{
			$data_array["read"] = 1;
			$data_array["updated_by"] = $vals["userID"];
		}
		if(isset($vals["new_update"]) && $vals["new_update"]=="on")
		{
			$data_array["update"] = 1;
			$data_array["updated_by"] = $vals["userID"];
		}
		if(isset($vals["new_delete"]) && $vals["new_delete"]=="on")
		{
			$data_array["delete"] = 1;
			$data_array["updated_by"] = $vals["userID"];
		}
		$result = $rolePermissionsClass->addRolePermissions($data_array);
		return $result;
	}
	public function updateRole($vals = array())
	{
		$resourcesClass = new Resources();
		$rolesPermissionsClass = new RolePermissions();
		$roles = $this->getRoles();
		$resources = $resourcesClass->getResources();
		foreach($resources as $resource)
		{
			$data_array = array("resource_id" => $resource->id, "role_id" => $vals["role_id"]);
			if(isset($vals[$vals["role_id"]."_".$resource->id."_C"]) && $vals[$vals["role_id"]."_".$resource->id."_C"]=="on")
			{
				$data_array["create"] = 1;
				$data_array["updated_by"] = $vals["userID"];
			}
			else
			{
				$data_array["create"] = 0;
				$data_array["updated_by"] = $vals["userID"];
			}
			if(isset($vals[$vals["role_id"]."_".$resource->id."_R"]) && $vals[$vals["role_id"]."_".$resource->id."_R"]=="on")
			{
				$data_array["read"] = 1;
				$data_array["updated_by"] = $vals["userID"];
			}
			else
			{
				$data_array["read"] = 0;
				$data_array["updated_by"] = $vals["userID"];
			}
			if(isset($vals[$vals["role_id"]."_".$resource->id."_U"]) && $vals[$vals["role_id"]."_".$resource->id."_U"]=="on")
			{
				$data_array["update"] = 1;
				$data_array["updated_by"] = $vals["userID"];
			}
			else
			{
				$data_array["update"] = 0;
				$data_array["updated_by"] = $vals["userID"];
			}
			if(isset($vals[$vals["role_id"]."_".$resource->id."_D"]) && $vals[$vals["role_id"]."_".$resource->id."_D"]=="on")
			{
				$data_array["delete"] = 1;
				$data_array["updated_by"] = $vals["userID"];
			}
			else
			{
				$data_array["delete"] = 0;
				$data_array["updated_by"] = $vals["userID"];
			}
			$result = $rolesPermissionsClass->updateRolePermissions($data_array);
			
			if(isset($vals["delete_".$resource->id]) && $vals["delete_".$resource->id]=="on")
			{
				$this->getAdapter()->beginTransaction();
				try
				{
					$result = $rolesPermissionsClass->deleteRolePermission($resource->id, $vals["role_id"]);
					$this->getAdapter()->commit();
				}
				catch (Exception $e) 
				{
					$this->getAdapter()->rollback();
				}

			}
		}
		return TRUE;
	}
	public function updateRoleName($vals = array())
	{
		$is_exist = $this->fetchByName($vals["role_name"]);
		if(count($is_exist)==0)
		{
			$adapter = $this->fetchByName($vals["old_name"]);
			$data_array = array (
									"role_name" 	=> $vals["role_name"],
									"updated_by" 	=> $vals["userID"]
								 );	
			$adapter->setFromArray($data_array);
			$return_result = $adapter->save();
			return TRUE;
		}
		else
		{
			return "The name \"".$vals["role_name"]."\" already exists for another role";
		}
	}
	public function deleteRole($vals = array())
	{
		$rolesPermissionsClass = new RolePermissions();
		$userRolesClass = new UserRoles();
		
		$this->getAdapter()->beginTransaction();
		try
		{
			$result = $userRolesClass->deleteUserRoleByRoleId($vals["role_id"]);
			$result = $rolesPermissionsClass->deleteRolePermissionsByRoleId($vals["role_id"]);
			$this->delete($this->getAdapter()->quoteInto(" id = ? ", $vals["role_id"]));
			$this->getAdapter()->commit();
			return TRUE;
		}
		catch (Exception $e) 
		{
			$this->getAdapter()->rollback();
			return FALSE;
		}
	}	
}

?>