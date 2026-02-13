<?php

require_once('config.inc.php');
require_once('class.ProjectMilestones.php');
require_once('class.Projects.php');
require_once('class.Users.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class MilestoneUserInfo {
    public $id;
    public $user_id;
    public $project_milestone_id;
    public $proofgroup_milestone_id;
    public $manual_closed_requested;
    public $manual_closed;
    public $manual_closed_by;
    public $manual_closed_dt;
    public $dt_updated;

    public $project_milestone = null;
    public $proofgroup_milestone = null;
    public $user = null;

    public static $usersT = null;

    private static $to_select = "SELECT mui.*
                                 FROM milestone_user_info mui";

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, $k))
                $this->{$k} = $v;
        }
    }

    public function get_milestone_support_instances() {
        $pgMs = new Proofgroupmilestones();
        $prMs = new ProjectMilestones();
        self::$usersT = new Users();

        $this->project_milestone = $prMs->fetchById($this->project_milestone_id);
        $this->proofgroup_milestone = $pgMs->fetchById($this->proofgroup_milestone_id);
        $this->user = self::$usersT->fetchById($this->user_id);
    }

    public static function fetchProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id = null) {
        $extra_where = '';

        if($proofgroup_milestone_id)
            $extra_where .= " AND mui.proofgroup_milestone_id={$proofgroup_milestone_id}";

        $res = mysql_query(self::$to_select."
                            WHERE
                                mui.user_id={$user_id}
                                AND mui.project_milestone_id={$project_milestone_id}
                                {$extra_where}");

        $info = mysql_fetch_assoc($res);
        
        if($info)
            return new MilestoneUserInfo($info);
        else
            return null;
    }

    public function send_manual_close_request() {
        $this->manual_closed_requested = 1;
        mysql_query("UPDATE milestone_user_info SET manual_closed_requested=1 WHERE id={$this->id}");
    }

    public function close($user_id) {
        $this->manual_closed = 1;
        $this->manual_closed_by = $user_id;
        mysql_query("UPDATE milestone_user_info
                     SET manual_closed=1, manual_closed_by={$user_id}, manual_closed_dt=NOW()
                     WHERE id={$this->id}");
    }

    public static function fetchAllUserInfo($user_id, $group_arr_by = 'proofgroup') {
        $res = mysql_query(self::$to_select."
                            WHERE
                                mui.user_id={$user_id}");

        return self::load_res($res, $group_arr_by);
    }

    public static function createProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id) {
        if(!$proofgroup_milestone_id)
            $pgmi = 'NULL';
        else
            $pgmi = $proofgroup_milestone_id;

        mysql_query("INSERT INTO milestone_user_info
                     SET
                        user_id={$user_id},
                        project_milestone_id={$project_milestone_id},
                        proofgroup_milestone_id={$pgmi}");

        return self::fetchProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id);
    }

    public static function fetchOrCreateProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id) {
        $pgInfo = self::fetchProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id);
        if($pgInfo)
            return $pgInfo;
        else
            return self::createProofgroupInfo($user_id, $project_milestone_id, $proofgroup_milestone_id);
    }

    protected  static function load_res($res, $group_arr_by = null) {
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            if($group_arr_by) {
                if($group_arr_by == 'proofgroup')
                    $arr[$row['proofgroup_milestone_id']] = new MilestoneUserInfo($row);
            } else {
                $arr[] = new MilestoneUserInfo($row);
            }
        }
        return $arr;
    }

    public static function send_manual_close_request_($selected_arr) {
        $last_project_id = null;
        $usersTable = null;

        foreach($selected_arr as $to_req_close) {
            $userInfo = self::fetchOrCreateProofgroupInfo($to_req_close['user_id'], $to_req_close['project_milestone_id'],
                                                          $to_req_close['proofgroup_milestone_id']);
            $userInfo->send_manual_close_request();
            $userInfo->get_milestone_support_instances();
            $last_project_id = $userInfo->project_milestone->project_id;
            $usersTable = MilestoneUserInfo::$usersTable;
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail('utf-8');
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");

        if(TCF_APP_ENV == 'PROD') {
            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
            if($last_project_id) {
                $projectsT = new Projects();
                $project = $projectsT->fetchById($last_project_id);

                if($project->production_coordinator) {
                    $usercoord = $usersTable->fetchById($project->production_coordinator);

                    if($usercoord)
                        $mail->addTo($usercoord->email, "{$usercoord->first_name} {$usercoord->last_name}");
                }

                if($project->production_coordinator_topps) {
                    $usercoord = $usersTable->fetchById($project->production_coordinator_topps);

                    if($usercoord)
                        $mail->addTo($usercoord->email, "{$usercoord->first_name} {$usercoord->last_name}");
                }
            }
        }

        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
        $mail->setSubject("Task close request - {$userInfo->username}");

        $emailBody = "{$userInfo->username} has requested that some tasks be closed.<br/><br/>";
        $emailBody .= "Please <a href='".URL_APPLICATION_BASE."Scheduling/milestoneReport.php?user=75&pending_close_only=1&btnSubmit=Show+Tasks'>Click here</a> to view the tasks.";

        $mail->setBodyHtml($emailBody);

        try { $mail->send(); } catch (Exception $e) { }
    }

    public static function close_selected($selected_arr, $user_id) {
        foreach($selected_arr as $to_req_close) {
            $userInfo = self::fetchOrCreateProofgroupInfo($to_req_close['user_id'], $to_req_close['project_milestone_id'],
                                                          $to_req_close['proofgroup_milestone_id']);
            $userInfo->close($user_id);
        }
    }

    public static function get_all_milestones_for_user($user_id) {
        return mysql_query("SELECT
                                pr.id AS project_id,
                                pr.name AS project_name,
                                pr.code AS project_code,
                                su.id AS subset_id,
                                su.name AS subset_name,
                                ms.name AS milestone_name,
                                ms.resolution_method,
                                ms.threshold,
                                pr_ms.id AS project_milestone_id,
                                pg_ms.id AS proofgroup_milestone_id,
                                pg_ms.estimated_date,
                                pg_ms.actual_date
                            FROM users u
                            INNER JOIN user_roles ur ON u.id = ur.user_id
                            INNER JOIN milestones ms ON ur.role_id = ms.role_id
                            INNER JOIN project_milestones pr_ms ON ms.id = pr_ms.milestone_id
                            INNER JOIN projects pr ON pr_ms.project_id = pr.id
                            INNER JOIN proofgroup_milestones pg_ms ON pg_ms.project_milestone_id = pr_ms.id
                            INNER JOIN project_subscriptions sub ON pr.id = sub.project_id
                                                                 AND u.id = sub.user_id
                            INNER JOIN subsets su ON pg_ms.subset_id = su.id
                            WHERE
                                u.id={$user_id}
                                AND pg_ms.applicable=1
                                AND pg_ms.actual_date IS NULL");
    }
}

if(isset($_POST)) {
    if(isset($_POST['send_manual_close_request'])) {
        MilestoneUserInfo::send_manual_close_request_(json_decode($_POST['send_manual_close_request'], true));
    } else if(isset($_POST['close_selected'])) {
        MilestoneUserInfo::close_selected(json_decode($_POST['close_selected'], true), $_POST['user_id']);
    }
}

?>