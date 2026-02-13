<?php
require_once('class.User.php');
require_once('class.UserRoles.php');
require_once('class.Roles.php');

class Users extends TableBaseAbstract
{
    protected $_name = 'users';
    protected $_rowClass = 'User';

    public static $idCache = array();

    public function fetchAllUsers()
    {
        return $this->fetchAll($this->select()->where('first_name != ?', 'test')->order('first_name'));
    }

    public function fetchAllActiveUsers()
    {
        return $this->fetchAll($this->select()->where('first_name != ?', 'test')->where('active = ?', '1')->order('first_name'));
    }

    public static function fetchActive(array $orders = array('first_name', 'last_name'),
                                             $rexOnly = false,
                                             $ignoreNotAssigned = false)
    {
        $select = Users::getInstance()->select()
            ->where('first_name != ?', 'test')
            ->where('active = ?', '1');

        if ($rexOnly) {
            $select->where("company LIKE 'Rex%'");
        }

        if ($ignoreNotAssigned) {
            $select->where("username != 'not_assigned'");
        }

        foreach ($orders as $order) {
            $select->order($order);
        }

        return Users::getInstance()->fetchAll($select);
    }

    public function getUsersForJobJacketsAssignees()
    {
        $roleNames = array(
            'Rex Coordinator',
            'VDS Composition Data',
        );

        $sel = $this->select()
            ->setIntegrityCheck(false)
            ->from(array('ro' => 'roles'), array())
            ->join(array('ur' => 'user_roles'), 'ur.role_id = ro.id', array())
            ->join(array('u' => 'users'), 'ur.user_id = u.id')
            ->where('ro.role_name IN (?)', $roleNames)
            ->where('u.active = 1')
            ->where("username != 'not_assigned'")
            ->where("company LIKE 'Rex%'")
            ->where('first_name != ?', 'test')
            ->order(array('u.first_name', 'u.last_name'))
            ->group('u.id');

        return $this->fetchAll($sel);
    }

    /**
     * @return User[]
     */
    public function getUsersFromJobJackets()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('jj' => 'job_jackets'), array())
            ->join(array('us' => 'users'), 'us.id = jj.assigned_user_id')
            //->where('us.active = 1')
            ->order(array('us.first_name', 'us.last_name'))
            ->group('us.id');

        return $this->fetchAll($sel);
    }

    public static function getInstance()
    {
        static $instance;

        if (!($instance instanceof Users)) {
            $instance = new Users();
        }

        return $instance;
    }

    /**
     * @param int $id
     * @param bool $use_cache
     * @return User|null
     */
    public function fetchById($id, $use_cache = false)
    {
        if ($use_cache === true) {
            if (isset(self::$idCache[$id])) {
                return self::$idCache[$id];
            }

            self::$idCache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
            return self::$idCache[$id];
        }

        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public static $usernameCache = array();

    /**
     * @param string $username
     * @param bool $useCache
     * @return User|null
     */
    public function fetchByUserName($username, $useCache = false)
    {
        if ($useCache
            && array_key_exists($username, self::$usernameCache)) {
            return self::$usernameCache[$username];
        }

        $user = $this->fetchRow($this->select()->where('username = ?', $username));

        if ($useCache) {
            self::$usernameCache[$username] = $user;
        }

        return $user;
    }

    public function fetchByToken($token)
    {
        return $this->fetchRow($this->select()->where('token = ?', $token));
    }


    public static $emailCache = array();

    /**
     * @param string $email
     * @return User|null
     */
    public function fetchByEmail($email, $useCache = false)
    {
        if ($useCache
            && array_key_exists($email, self::$emailCache)) {
            return self::$emailCache[$email];
        }

        $user = $this->fetchRow(
            $this->select()
                ->where('email = ?', $email)
                ->order(array('active DESC', 'id ASC'))
        );

        if ($useCache) {
            self::$emailCache[$email] = $user;
        }

        return $user;
    }

    /**
     * @param string $email
     * @return User[]
     */
    public function fetchAllByEmail($email)
    {
        return $this->fetchAll(
            $this->select()
                ->where('email = ?', $email)
                ->order(array('active DESC', 'id ASC'))
        );
    }

    public function searchUsers($searchString)
    {
        return $this->fetchAll($this->select()->where('email LIKE ?', $searchString . '%')
            ->orWhere('first_name LIKE ?', $searchString . '%')
            ->orWhere('last_name LIKE ?', $searchString . '%'));
    }

    public function setPassword($username, $password)
    {
        $is_exists = $this->fetchByUserName($username);
        if (count($is_exists) > 0) {
            $data_array = array(
                "password" => new Zend_Db_Expr($this->getAdapter()->quoteInto('PASSWORD(?)', $password))
            );
            $is_exists->setFromArray($data_array);
            $return_result = $is_exists->save();
        } else {
            return FALSE;
        }
    }

    public function updateUserDetails($vals = array())
    {
        $is_exists = $this->fetchById($vals["user_id"]);
        if (count($is_exists) > 0) {
            $data_array = array(
                "first_name" => $vals["first_name"],
                "last_name" => $vals["last_name"],
                "username" => $vals["username"],
                "email" => $vals["email"],
                "company" => $vals["company"],
                "updated_by" => $vals["userID"]
            );
            $is_exists->setFromArray($data_array);
            $return_value = $is_exists->save();
            if (is_numeric($return_value) && $return_value > 0) {
                return TRUE;
            } else {
                return $return_value;
            }
        } else {
            return FALSE;
        }
    }

    public function addUserRole($vals = array())
    {
        $is_exists = $this->fetchById($vals["user_id"]);
        if (count($is_exists) > 0) {
            $userRolesClass = new UserRoles();
            $id = $userRolesClass->insertUserRole($vals["user_id"], $vals["new_role"], $vals["userID"]);
            return TRUE;
        } else {
            return FALSE;
        }
    }

    /**
     * @param string|array $roleName
     *
     * @return User[]
     */
    public function getUsersByRoleName($roleName)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('ro' => 'roles'), array())
            ->join(array('ur' => 'user_roles'), 'ur.role_id = ro.id', array())
            ->join(array('u' => 'users'), 'ur.user_id = u.id')
            ->order(array('u.first_name', 'u.last_name'));

        if (is_array($roleName)) {
            $sel->where('ro.role_name IN (?)', $roleName);
        } else {
            $sel->where('ro.role_name = ?', $roleName);
        }

        $sel->where('u.active = 1');
        $sel->group('u.id');

        return $this->fetchAll($sel);
    }

    public function getUsersByRole($role, $order_by = 'u.username')
    {
        if (is_array($role)) {
            $where = '';
            $i = 0;

            foreach ($role as $role_) {
                if ($i != 0) $where .= " OR ";
                $where .= "ro.role_name='{$role_}' ";
                $i++;
            }
        } else {
            $where = "ro.role_name='{$role}'";
        }

        $res = mysql_query("SELECT u.*
                            FROM roles ro
                            INNER JOIN user_roles ur ON ro.id = ur.role_id
                            INNER JOIN users u ON ur.user_id = u.id
                            WHERE
                                ({$where})
                                AND u.active=1
                            GROUP BY u.id
                            ORDER BY {$order_by}");

        return $res;
    }

    public function deleteUserRole($vals = array())
    {
        $userRolesClass = new UserRoles();
        $user_roles = $userRolesClass->getAllUserRoles();
        foreach ($user_roles as $user_role) {
            if ((isset($vals[$user_role->role_id]) && $vals[$user_role->role_id] == "on")) {
                $result = $userRolesClass->deleteUserRole($vals["user_id"], $user_role->role_id);
            }
        }
        return TRUE;
    }

    public function createNewUser($vals = array())
    {
        $is_exist = $this->fetchByUserName($vals["username"]);
        if (count($is_exist) == 0) {
            $is_valid = $this->emailIsValid($vals["email"]);
            if ($is_valid) {
                $token = uniqid('', TRUE);
                $data_array = array(
                    "username" => $vals["username"],
                    "first_name" => $vals["first_name"],
                    "last_name" => $vals["last_name"],
                    "email" => $vals["email"],
                    "company" => $vals["company"],
                    "token" => $token,
                    "updated_by" => $vals["userID"],
                    "token_expires" => date("Y-m-d H:i:s", mktime(date("H"), date("i"), date("s"), date("m"), date("d") + 1, date("Y")))
                );
                $user_id = $this->insert($data_array);
                if ($user_id) {
                    $encoded_token = base64_encode($token);;
                    $message = "<html><head></head><body>";
                    $message .= "A new account has been created for you for Topps Card Factory.<br><br>";
                    $message .= "For your convenience, no password has been set for your account. You should set your own password as soon as possible.<br><br>";
                    $message .= "Your username is : " . $vals["username"] . "<br><br>";
                    $message .= "You can set your password by ";
                    $message .= "<a href=\"" . URL_APPLICATION_BASE . "login/setPassword.php?token=" . $encoded_token . "\"><b>Clicking Here</b></a>";
                    $message .= "<br><br>You should set your password within 24 hours of receipt of this email, otherwise this link will expire.<br><br><br><br>";
                    $message .= "Thanks<br>";
                    $message .= "Topps Card Factory Team<br><br>";
                    $message .= "If you have trouble viewing email or going to link, copy paste following link into a new browser window: <br> " . URL_APPLICATION_BASE . "login/setPassword.php?token=" . $encoded_token;
                    $message .= "</body></html>";
                    $subject = "New Topps Card Factory Account";
                    $this->sendEmailNotification(ucfirst($vals["first_name"]) . " " . ucfirst($vals["last_name"]), $vals["email"], $subject, $message);
                    //return "User has been created successfully";
                    header("Location: http://toppscardfactory.rex3.com/AdministrativeCenter/manageUserRoles.php?user_id=" . $user_id);
                } else {
                    return "There was an error while creating user, please try again";
                }
            } else {
                return "Entered email address is not valid";
            }
        } else {
            return "Username \"" . $vals["username"] . "\" already exists <br> Please chose different username";
        }
    }

    function emailIsValid($email)
    {
        $isValid = true;
        $atIndex = strrpos($email, "@");
        if (is_bool($atIndex) && !$atIndex) {
            $isValid = false;
        } else {
            $domain = substr($email, $atIndex + 1);
            $local = substr($email, 0, $atIndex);
            $localLen = strlen($local);
            $domainLen = strlen($domain);
            if ($localLen < 1 || $localLen > 64) {
                // local part length exceeded
                $isValid = false;
            } else if ($domainLen < 1 || $domainLen > 255) {
                // domain part length exceeded
                $isValid = false;
            } else if ($local[0] == '.' || $local[$localLen - 1] == '.') {
                // local part starts or ends with '.'
                $isValid = false;
            } else if (preg_match('/\\.\\./', $local)) {
                // local part has two consecutive dots
                $isValid = false;
            } else if (!preg_match('/^[A-Za-z0-9\\-\\.]+$/', $domain)) {
                // character not valid in domain part
                $isValid = false;
            } else if (preg_match('/\\.\\./', $domain)) {
                // domain part has two consecutive dots
                $isValid = false;
            } else if (!preg_match('/^(\\\\.|[A-Za-z0-9!#%&`_=\\/$\'*+?^{}|~.-])+$/', str_replace("\\\\", "", $local))) {
                // character not valid in local part unless
                // local part is quoted
                if (!preg_match('/^"(\\\\"|[^"])+"$/',
                    str_replace("\\\\", "", $local))) {
                    $isValid = false;
                }
            }
            //added by chaitan sukhadia
            //domain part of email address can have only 2 or 3 words separated by dots i.e yahoo.com, yahoo.co.uk
            $domain_array = explode(".", $domain);
            if (count($domain_array) < 2 || count($domain_array) > 3) {
                $isValid = FALSE;
            }
            /*$valid_domain_array = array("gmail.com", "hotmail.com", "yahoo.com", "yahoo.co.uk", "yahoo.co.in", "live.com");
            if(!in_array($domain, $valid_domain_array))
            {
                if ($isValid && !(checkdnsrr($domain,"MX") || checkdnsrr($domain,"A")))
                {
                    // domain not found in DNS
                    $isValid = false;
                }
            }*/
        }
        return $isValid;
    }

    public function sendEmailNotification($name, $email, $subject, $message)
    {
        require_once('Zend/Mail.php');
        require_once('Zend/Mail/Transport/Smtp.php');
        // Create transport
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();
        $mail->addTo($email, $name);
        $mail->addTo($email, $name);
        $mail->setFrom("noreply@rex3.com", "No Reply Auto Generated Message");
        $mail->setSubject($subject);
        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function setNewPassword($vals = array())
    {
        $user_data = $this->fetchByToken($vals["token"]);
        if (count($user_data) == 0) {
            return "1|Link token is not valid";
        } else {
            $token_expire_time = strtotime($user_data["token_expires"]);
            $current_time = strtotime(date("Y-m-d H:i:s"));
            if ($current_time > $token_expire_time) {
                return "2|Token is expired";
            } else {
                $data_array = array("password" => new Zend_Db_Expr($this->getAdapter()->quoteInto('PASSWORD(?)', $vals["new_password"])));
                $user_data->setFromArray($data_array);
                $return_result = $user_data->save();
                return "3|Password changed successfully";
            }
        }
    }

    public function resendToken($vals = array())
    {
        $user_data = $this->fetchByToken($vals["token"]);
        if (count($user_data) == 0) {
            return "1|Link token is not valid";
        } else {
            $token = uniqid('', TRUE);
            $encoded_token = base64_encode($token);
            $data_array = array(
                "token" => $token,
                "token_expires" => date("Y-m-d H:i:s", mktime(date("H"), date("i"), date("s"), date("m"), date("d") + 1, date("Y")))
            );
            $user_data->setFromArray($data_array);
            $return_result = $user_data->save();
            $message = "<html><head></head><body>";
            $message .= "A new request has been received to set the password of your Topps Card Factory account.<br><br>";
            $message .= "Your username is : " . $user_data["username"] . "<br><br>";
            $message .= "You can set your password by ";
            $message .= "<a href=\"" . URL_APPLICATION_BASE . "login/setPassword.php?token=" . $encoded_token . "\"><b>Clicking Here</b></a>";
            $message .= "<br><br>If you have initiated this request, change your password by clicking on link above. Otherwise, ignore this email, and your password will not change.";
            $message .= "<br><br>You should set your password within 24 hours of receipt of this email, otherwise this link will expire.<br><br><br><br>";
            $message .= "Thanks<br>";
            $message .= "Topps Card Factory Team<br><br>";
            $message .= "If you have trouble viewing email or going to link, copy paste following link into a new browser window: <br> " . URL_APPLICATION_BASE . "login/setPassword.php?token=" . $encoded_token;
            $message .= "</body></html>";
            $subject = "Topps Card Factory account password";
            $this->sendEmailNotification(ucfirst($user_data["first_name"]) . " " . ucfirst($user_data["last_name"]), $user_data["email"], $subject, $message);
            return "A new email has been sent to " . $user_data["email"] . "<br>Please set your password using link provided in it";
        }
    }

    public function deactivateUser($userID)
    {
        $is_exists = $this->fetchById($userID);
        if (count($is_exists) > 0) {
            $data_array = array("active" => "0");
            $is_exists->setFromArray($data_array);
            $return_result = $is_exists->save();
            return "<font color=\"#FF0000\"><strong>User has been deactivated successfully</strong></font>";
        } else {
            return "<font color=\"#FF0000\"><strong>No user found with the supplied userID</strong></font>";
        }
    }

    public function activateUser($userID)
    {
        $is_exists = $this->fetchById($userID);
        if (count($is_exists) > 0) {
            $data_array = array("active" => "1", "updated_by" => $vals["userID"]);
            $is_exists->setFromArray($data_array);
            $return_result = $is_exists->save();
            return "<font color=\"#FF0000\"><strong>User has been activated successfully</strong></font>";
        } else {
            return "<font color=\"#FF0000\"><strong>No user found with the supplied userID</strong></font>";
        }
    }

    public function convertUsersResToZendResults($res)
    {
        $result = array();
        while ($row = mysql_fetch_assoc($res)) {
            $result[] = $this->fetchById($row['id']);
        }
        return $result;
    }
}
