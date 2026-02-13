<?php
require_once('class.Messages.php');
require_once('class.ProjectSubscriptions.php');

/**
 * Class User
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $username
 * @property string $email
 */
class User extends Zend_Db_Table_Row_Abstract {

    private static $messagesTable = null;
    public $user_role_context = '';

    public function getFirstInitialLastName() {
        return substr($this->first_name, 0, 1) . '. ' . $this->last_name;
    }

	public function getInitials() {
		$initials = array();
		$initials[] = (strlen($this->first_name)) ? $this->first_name[0] : '';
		$initials[] = (strlen($this->last_name)) ? $this->last_name[0] : '';
		return $initials;
	}

    public function getFullName() {
        return trim($this->first_name .' '. $this->last_name);
    }

    private function initializeMessagesTable() {
        if(!isset(self::$messagesTable))
            self::$messagesTable = new Messages();
    }

    public function getAssignedMessages() {
        $this->initializeMessagesTable();

        return self::$messagesTable->get_user_assigned_messages($this->id);
    }

    public function is_rex_user() {
        if(stripos($this->company, 'rex') !== false)
            return true;
        else
            return false;
    }

    public function is_topps_user() {
       return !$this->is_rex_user();
    }

    public function getUserCompanyType() {
        if(stripos($this->company, 'Rex') !== false) {
            return 'rex';
        } else {
            return 'topps';
        }
    }

    /**
     * @return ProjectSubscription[]
     */
    public function getProjectSubscriptions() {
        $prSubsT = new ProjectSubscriptions();
        return $prSubsT->fetchByUser($this->id);
    }

    /**
     * @return Project[]
     */
    public function getProjectsFromSubscriptions() {
        $projectsT = new Projects();
        return $projectsT->getProjectsFromSubscriptionsByUserId($this->id);
    }

    protected static $hasRoleCache = array();

    public function hasRole($role)
    {
        if (!$role instanceof Role) {
            $rolesT = new Roles();

            if (is_int($role)) {
                $role = $rolesT->fetchById($role);
            } else if (is_string($role)) {
                $role = $rolesT->fetchByName($role, true);
            } else {
                $role = null;
            }
        }

        if ($role) {
            $cacheKey = "{$this->id}_id_{$role->id}";

            if (array_key_exists($cacheKey, self::$hasRoleCache)) {
                return self::$hasRoleCache[$cacheKey];
            }

            $userRolesT = new UserRoles();
            $userRole = $userRolesT->fetchByUserIdAndRoleId($this->id, $role->id);
            self::$hasRoleCache[$cacheKey] = $userRole;
            if ($userRole) return true;
        }

        return false;
    }

    public function has_perm($perm_str, $specific_action = null) {
        if(!$specific_action)
            return (isset($_SESSION["user_permissions"][$perm_str])) ? true : false;

        if(isset($_SESSION["user_permissions"][$perm_str])
            && !empty($_SESSION["user_permissions"][$perm_str][$specific_action]))
            return true;

        return false;
    }

    public function toArray() {
        $arr = parent::toArray();

	    unset($arr['password']);
	    unset($arr['temp_password']);
	    unset($arr['token']);
	    unset($arr['token_expires']);

        $arr['firstInitialLastName'] = $this->getFirstInitialLastName();
        return $arr;
    }
}
