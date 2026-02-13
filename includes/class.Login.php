<?php

require_once('class.Users.php');
require_once('class.UserRoles.php');
require_once('class.RolePermissions.php');
require_once('class.Resources.php');
require_once('class.Roles.php');
require_once('../Messaging/class.userPreferences.php');

class Login extends Zend_Auth_Adapter_DbTable
{
	//protected $_zendDb = Zend_Db_Table::getDefaultAdapter();
	protected $_tableName = "users";
	protected $_identityColumn = "username";
	protected $_credentialColumn = "password";
	protected $_credentialTreatment = "PASSWORD(?)";
    public $cumulus;
	public $sendToImageUpload = false;

    public function __construct(Zend_Db_Adapter_Abstract $zendDb = null, $tableName = null, $identityColumn = null,
                                $credentialColumn = null, $credentialTreatment = null)
    {
        if (is_null($zendDb))
		{
			parent::__construct(Zend_Db_Table::getDefaultAdapter(), $tableName, $identityColumn, $credentialColumn, $credentialTreatment);
		}
		else
		{
			parent::__construct($zendDb, $tableName, $identityColumn, $credentialColumn, $credentialTreatment);
		}
	}

	public function doLogin($vals = array())
	{
		$username = $vals["username"];
		$this->setIdentity($vals["username"]);
		$this->setCredential($vals["password"]);

		$select = $this->getDbSelect();
		$select->where(" active='1' ");

		$result = $this->authenticate();
		$message = "";
		switch ($result->getCode())
		{
			case Zend_Auth_Result::SUCCESS:
				$message = "Successful login";
				
				if(isset($vals["api_request"]) && filter_var($vals["api_request"], FILTER_VALIDATE_BOOLEAN) == true) break;
				
				$userClass = new Users();
				$resourcesClass = new Resources();
				$userRolesClass = new UserRoles();
				$rolesClass = new Roles();
				$rolePermissionsClass = new RolePermissions();
				$all_roles = array();
				$user_roles = array();
				$resource_array = array();
				$user_permissions = array();
				$user_info = $userClass->fetchByUserName($username);
				$resources = $resourcesClass->getResources();
				$roles = $userRolesClass->getUserRolesByUserId($user_info["id"]);
				foreach($roles as $key=>$role)
				{
					array_push($user_roles, $role->role_id);
				}
				foreach($resources as $key => $resource)
				{
					array_push($resource_array, $resource->id);
				}
				for($j=0, $max_j=count($resource_array); $j<$max_j; $j++)
				{
					for($i=0, $max=count($user_roles); $i<$max; $i++)
					{
						$permissions = $rolePermissionsClass->getPemissionsByResourceAndRole($resource_array[$j],$user_roles[$i]);
						if(count($permissions) > 0)
						{
							$resource_name = $resourcesClass->fetchById($resource_array[$j]);
							if($permissions["create"])
							{
								$user_permissions[$resource_name["resource_name"]]["create"] = $permissions["create"];
							}
							if($permissions["read"])
							{
								$user_permissions[$resource_name["resource_name"]]["read"] = $permissions["read"];
							}
							if($permissions["update"])
							{
								$user_permissions[$resource_name["resource_name"]]["update"] = $permissions["update"];
							}
							if($permissions["delete"])
							{
								$user_permissions[$resource_name["resource_name"]]["delete"] = $permissions["delete"];
							}
						}
					}
				}
				$_SESSION['Login']['UserID'] = $user_info["id"];
				$_SESSION["user_permissions"] = $user_permissions;
                $_SESSION['Login']['uniqueId'] = session_id();

				$userPrefs = new MessagingUserPreferences($user_info["id"]);

		        if(isset($this->cumulus) && count($this->cumulus) == 2)
				{
					$User = $this->getUser();
					$UserFullName = "{$User["username"]}";
					header("Location: http://dam.rex3.com/rexthree/ShowRecord.jsp?catalogName={$this->cumulus['c']}&recordID={$this->cumulus['r']}&encoding=UTF-8&user={$UserFullName}");
		        }
				else if($this->sendToImageUpload)
				{
					$User = $this->getUser();
					header("Location: http://dam.rex3.com/ImageUpload/index.jsp?user={$User["id"]}");
		        }
				else if(isset($this->refURL) && !empty($this->refURL))
				{
					header("Location: " . base64_decode($this->refURL) . "");
		        }
				else if(isset($userPrefs->login_default_page) && !empty($userPrefs->login_default_page))
				{
                    $User = $this->getUser();

					if($userPrefs->login_default_page == "Dashboard")
						header("Location: ../Dashboard/DashMain.php");
					else if($userPrefs->login_default_page == "Project Admin")
						header("Location: ../ObjectManagementTools/ProjectList.php");
					else if($userPrefs->login_default_page == "Proof Review Center")
						header("Location: ../ProofReviewCenter/selectProofSet.php");
					else if($userPrefs->login_default_page == "Proof Archive")
						header("Location: ../ProofReviewCenter/proofSetList.php");
					else if($userPrefs->login_default_page == "Cropster")
						header("Location: ../Cropster/");
					else if($userPrefs->login_default_page == "Upload Subject List")
						header("Location: ../Excel_V2/index.php");
					else if($userPrefs->login_default_page == "Messaging")
						header("Location: ../Messaging/messages.php");
                    else if($userPrefs->login_default_page == 'Prepress Task List')
                        header("Location: ../Scheduling/milestoneReport.php?user={$User->id}&btnSubmit=Show+Tasks&rows=");
                    else if($userPrefs->login_default_page == "PCR View")
	                    header("Location: ../ProductChangeRequest/index.php");
					else
						header("Location: ../ProofReviewCenter/selectProofSet.php");
		        }
				else if(in_array($rolesClass->getRoleIdByRoleName("Topps Coordinator"), $user_roles) || in_array($rolesClass->getRoleIdByRoleName("Topps User"), $user_roles))
				{
					header("Location: ../Dashboard/DashMain.php");
				}
				else
				{
					header("Location: ../ProofReviewCenter/selectProofSet.php");
		        }

                exit();
			break;
			case Zend_Auth_Result::FAILURE:
				$message = "Login failed";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_IDENTITY_NOT_FOUND:
				$message = "username is invalid or user is disabled";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_IDENTITY_AMBIGUOUS:
				$message = "username is ambiguous";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_CREDENTIAL_INVALID:
				//$message = "wrong password";
				//$message .= "<br>Now checking temp password column";
				$this->_credentialColumn = "temp_password";
				$this->setIdentity($vals["username"]);
				$this->setCredential($vals["password"]);
				$result = $this->authenticate();
				//$message .= "<br>Check on temp password column complete";
				switch ($result->getCode())
				{
					case Zend_Auth_Result::SUCCESS:
						header("Location: " . URL_APPLICATION_BASE . "Login/setPassword.php?username=".$vals["username"]);
					break;
					case Zend_Auth_Result::FAILURE:
						$message .= "Login failed";
					break;
					case Zend_Auth_Result::FAILURE_IDENTITY_NOT_FOUND:
						$message .= "Username not found";
					break;
					case Zend_Auth_Result::FAILURE_IDENTITY_AMBIGUOUS:
						$message .= "Username is ambiguous";
					break;
					case Zend_Auth_Result::FAILURE_CREDENTIAL_INVALID:
						$message .= "Incorrect password";
					break;
					case Zend_Auth_Result::FAILURE_UNCATEGORIZED:
						$message .= "Uncategorized error";
					break;
					default:
						$message = "Don't know what happened";
					break;
				}
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_UNCATEGORIZED:
				$message = "Uncategorized error";
				return $message;
			break;
			default:
				$message = "Don't know what happened";
				return $message;
			break;
		}
	}

	public function doLogout()
	{
		// clear everything - session is cleared also!
    	$this->getInstance()->clearIdentity();
    	//$this->_redirect('dev/login/index');
	}

	public function validateSession()
	{
		if (!isset($_SESSION['Login']['UserID'])
			|| !isset($_SESSION['Login']['Error']))
		{
			Login::Logout();
		}
	}

    public static function deleteUserSessionEntry() {

        if(isset($_SESSION['Login']['uniqueId'])) {

            $uniqueId = $_SESSION['Login']['uniqueId'];
            mysql_query("DELETE FROM user_sessions WHERE session_id='$uniqueId'");
        }
    }

    public function getSpecificUserInfo($id, $specificInfoColumn)
    {
        if ($id) {
            $res = mysql_query("SELECT * FROM users WHERE id='$id'");
            $obj = mysql_fetch_object($res);

            if (is_object($obj)) {
                if ($specificInfoColumn === 'Full Name') {
                    return trim($obj->first_name . " " . $obj->last_name);
                } else {
                    return $obj->$specificInfoColumn;
                }
            }
        }

        return "";
    }

    public static function getAllUsersForDMSelect()
    {
        $res = mysql_query("SELECT DISTINCT
                                users.id AS user_id,
                                users.first_name,
                                users.last_name,
                                users.company,
                                roles.role_name
                            FROM resources
                            INNER JOIN role_permissions ON resources.id = role_permissions.resource_id
                            INNER JOIN user_roles ON role_permissions.role_id = user_roles.role_id
                            INNER JOIN roles ON roles.id = user_roles.role_id
                            INNER JOIN users ON users.id = user_roles.user_id
                            WHERE
                                (roles.role_name='Proof Reviewer' 
                                    OR roles.role_name='Designer')
                                AND users.active=1
                            GROUP BY users.id
                            ORDER BY
                                users.first_name ASC, users.last_name ASC");

        return $res;
    }

    public function getAllUsersWithProofRole($include_designers = false)
    {
        $extra = '';

        if ($include_designers) {
            $extra .= " OR roles.role_name='Designer'";
        }

        return mysql_query("SELECT DISTINCT
                                users.id AS user_id,
                                users.first_name,
                                users.last_name,
                                users.company,
                                roles.role_name
                            FROM
                                resources
                            INNER JOIN
                                role_permissions ON resources.id = role_permissions.resource_id
                            INNER JOIN
                                user_roles ON role_permissions.role_id = user_roles.role_id
                            INNER JOIN
                                roles ON roles.id = user_roles.role_id
                            INNER JOIN
                                users ON users.id = user_roles.user_id
                            WHERE
                                (roles.role_name='Proof Reviewer'{$extra})
                                AND users.active=1
                            GROUP BY users.id
                            ORDER BY
                                users.first_name ASC");
    }

    public static function checkIfUserHasRole($role, $userId)
    {
            $res = mysql_query("SELECT DISTINCT
                                    users.id AS user_id,
                                    users.first_name,
                                    users.last_name
                                FROM
                                    resources
                                INNER JOIN
                                    role_permissions ON resources.id = role_permissions.resource_id
                                INNER JOIN
                                    user_roles ON role_permissions.role_id = user_roles.role_id
                                INNER JOIN
                                    roles ON roles.id = user_roles.role_id
                                INNER JOIN
                                    users ON users.id = user_roles.user_id
                                WHERE
                                    roles.role_name='$role' AND users.id='$userId'
                                ORDER BY
                                    users.first_name ASC");

            if(mysql_num_rows($res) > 0)
                return true;
            else
                return false;
    }

    public function checkIfUserCurrentlyAssignedProof($proofId, $userId)
    {
            $res = mysql_query("SELECT * FROM proof_sets WHERE id='$proofId' AND assigned_to='$userId'");

            if(mysql_num_rows($res) > 0)
                return true;
            else
                return false;
    }

	public function getUser()
	{
		if (!isset($_SESSION['Login']['UserID']) || is_null($_SESSION['Login']['UserID']))
		{
			return NULL;
		}

		$users = new Users();
        return $users->fetchById($_SESSION['Login']['UserID']);
	}

	public function setNewPassword($vals = array())
	{
		$this->_credentialColumn = "temp_password";
		$this->setIdentity($vals["username"]);
		$this->setCredential($vals["old_password"]);
		$result = $this->authenticate();
		switch ($result->getCode())
		{
			case Zend_Auth_Result::SUCCESS:
				$usersClass = new Users();
				$response = $usersClass->setPassword($vals["username"], $vals["new_password"]);
				if($response===FALSE)
				{
					$message = "Username not found";
					return $message;
				}
				$message = "Password changed successfully";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE:
				$message = "Login failed";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_IDENTITY_NOT_FOUND:
				$message = "username not found";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_IDENTITY_AMBIGUOUS:
				$message = "username is ambiguous";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_CREDENTIAL_INVALID:
				$message = "Entered old password is wrong";
				return $message;
			break;
			case Zend_Auth_Result::FAILURE_UNCATEGORIZED:
				$message = "Uncategorized error";
				return $message;
			break;
			default:
				$message = "Don't know what happened";
				return $message;
			break;
		}
	}
	public function sendPasswordResetLink($vals = array())
	{
		$userClass = new Users();
		$user_data = $userClass->fetchByUserName($vals["username"]);
		if(count($user_data)==0)
		{
			return "Username is incorrect";
		}
		else
		{
			$token = uniqid('',TRUE);
			$encoded_token = base64_encode($token);
			$data_array = array(
									"token" => $token,
									"token_expires" => date("Y-m-d H:i:s", mktime(date("H"), date("i"), date("s"), date("m"), date("d")+1, date("Y")))
								);
			$user_data->setFromArray($data_array);
			$return_result = $user_data->save();
			$message  = "<html><head></head><body>";
			$message .= "A new request has been received to set the password of your Topps Card Factory account.<br><br>";
            $message .= "Your username is : " . $user_data["username"] . "<br><br>";
			$message .= "You can set your password by ";
			$message .= "<a href=\"".URL_APPLICATION_BASE."login/setPassword.php?token=".$encoded_token."\"><b>Clicking Here</b></a>";
			$message .= "<br><br>If you have initiated this request, change your password by clicking on link above. Otherwise, ignore this email, and your password will not change.";
			$message .= "<br><br>You should set your password within 24 hours of receipt of this email, otherwise this link will expire.<br><br><br><br>";
			$message .= "Thanks<br>";
			$message .= "Topps Card Factory Team<br><br>";
			$message .= "If you have trouble viewing email or going to link, copy paste following link into a new browser window: <br> ".URL_APPLICATION_BASE."login/setPassword.php?token=".$encoded_token;
			$message .= "</body></html>";
			$subject = "Topps Card Factory account password";
			$userClass->sendEmailNotification(ucfirst($user_data["first_name"])." ".ucfirst($user_data["last_name"]), $user_data["email"], $subject, $message);
			return "A new email has been sent to ".$user_data["email"]."<br>Please set your password using link provided in it";
		}
	}

    public static function curPageURL() {

     $pageURL = 'http';

     if ($_SERVER["HTTPS"] == "on")
        $pageURL .= "s";

     $pageURL .= "://";

     if ($_SERVER["SERVER_PORT"] != "80")
        $pageURL .= $_SERVER["SERVER_NAME"].":".$_SERVER["SERVER_PORT"].$_SERVER["REQUEST_URI"];
     else
        $pageURL .= $_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

     return $pageURL;
    }

    public static function checkUserPermissionAccess($resource, $permission = 'read') {

        if(isset($_SESSION["user_permissions"][$resource][$permission])) {

            return true;

        } else {

            header("Location: ../permissionError.php");
            exit();
            return false;
        }
    }

}

?>