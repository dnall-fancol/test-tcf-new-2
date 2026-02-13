<?php

class AccessControl extends Zend_Acl { 
 
    private $_db; 
    public $_getUserRoleName = null; 
    public $_getUserRoleId = null; 
    public $_user = null; 

    public function __construct($user) 
    { 
        $this->_user = $user ? $user : 'Guest'; 
 
        //$params = array('dbname' => ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'MyDB.db3'); 
        //$this->_db = Zend_Db::factory('PDO_SQLITE', $params); 
          
        self::roleResource(); 
 
        $getUserRole = $_SESSION["role_id"];
 
        $this->addRole(new Zend_Acl_Role($this->_user), $this->_getUserRoleName); 
    } 
 
    private function initRoles() 
    { 
        $roles = $this->_db->fetchAll( 
        $this->_db->select() 
            ->from('user_roles') 
            ->order(array('role_id DESC'))); 
 
        $this->addRole(new Zend_Acl_Role($roles[0]['role_name'])); 
 
        for ($i = 1; $i < count($roles); $i++) { 
            $this->addRole(new Zend_Acl_Role($roles[$i]['role_name']), $roles[$i-1]['role_name']); 
        } 
    } 
 
    private function initResources() 
    { 
        self::initRoles(); 
 
        $resources = $this->_db->fetchAll( 
        $this->_db->select() 
            ->from('resources')); 
 
        foreach ($resources as $key=>$value){ 
            if (!$this->has($value['resource'])) { 
                $this->add(new Zend_Acl_Resource($value['resource'])); 
            } 
        } 
    } 
 
    private function roleResource() 
    { 
        self::initResources(); 
 
        $acl = $this->_db->fetchAll( 
        $this->_db->select() 
            ->from('user_roles') 
            ->from('resources') 
            ->from('resource_permission') 
            ->where('user_roles.role_id = resource_permission.role_id')); 
 
        foreach ($acl as $key=>$value) { 
            $this->allow($value['role_name'], $value['resource_name'],NULL); 
        } 
    } 
 
    public function listRoles() 
    { 
        return $this->_db->fetchAll( 
        $this->_db->select() 
            ->from('user_roles')); 
    } 
 
    public function getRoleId($roleName) 
    { 
        return $this->_db->fetchRow( 
        $this->_db->select() 
            ->from('user_roles', 'role_id') 
            ->where('user_roles.role_name = "' . $roleName . '"')); 
    } 
 
    public function insertAclUser() 
    { 
        $data = array( 
            'role_id' => $this->_getUserRoleId, 
            'user_name' => $this->_user); 
 
        return $this->_db->insert('acl_users',$data); 
    } 
 
    public function listResources() 
    { 
        return $this->_db->fetchAll( 
        $this->_db->select() 
            ->from('resources') 
            ->from('resource_permission') 
            ->where('resource_id = id')); 
    } 
 
    public function listResourcesByGroup($group) 
    { 
        $result = null; 
        $group = $this->_db->fetchAll($this->_db->select() 
            ->from('resources') 
            ->from('resource_permission') 
            ->where('resources.resource = "' . $group . '"') 
            ->where('uid = resource_uid') 
        ); 
 
        foreach ($group as $key=>$value) { 
            if($this->isAllowed($this->_user, $value['resource'], $value['permission'])) { 
                $result[] = $value['permission']; 
            } 
        } 
 
        return $result; 
    } 
 
    public function isUserAllowed($resource, $permission) 
    { 
        return ($this->isAllowed($this->_user, $resource, $permission)); 
    } 
} 

?>