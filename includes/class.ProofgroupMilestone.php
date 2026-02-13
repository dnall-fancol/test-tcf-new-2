<?php

/**
 * Class Proofgroupmilestone
 * @property int $id
 * @property int $subset_id
 * @property string $estimated_date
 * @property string $actual_date
 * @property string $estimated_date_set_at
 * @property string $actual_date_set_at
 */
class Proofgroupmilestone extends Zend_Db_Table_Row_Abstract
{
    protected static $usersClass = null;

    public function get_disputed_to_full_name()
    {
        $res = mysql_query("SELECT CONCAT(users.first_name, ' ', users.last_name) AS full_name FROM users WHERE id={$this->disputed_to}");
        $row = mysql_fetch_assoc($res);
        return ($row) ? $row['full_name'] : '';
    }

    public function set_complete($result_text)
    {
        if (!empty($this->actual_date)) return;
        $this->actual_date = new Zend_Db_Expr('NOW()');
        $this->actual_date_set_at = date('Y-m-d H:i:s');
        $this->actual_date_set_dt = new Zend_Db_Expr('NOW()');
        $this->system_set_message = $result_text;

        $this->save();
    }

    public function isManuallySet()
    {
        if (!empty($this->actual_date) && !empty($this->manual_set_by)) {
            return true;
        }
        return false;
    }

    public function remove_complete($removeIfManuallySatisfied = false)
    {
        if ($removeIfManuallySatisfied || !$this->manual_set) {
            $this->actual_date = new Zend_Db_Expr('NULL');
            $this->actual_date_set_at = date("Y-m-d H:i:s");
            $this->actual_date_set_dt = new Zend_Db_Expr('NULL');
            $this->manual_set = 0;
            $this->manual_set_by = 0;
            $this->system_set_message = new Zend_Db_Expr('NULL');

            $this->save();
        }
    }

    public function set_complete_manually($User)
    {
        $wasSet = $this->actual_date || $this->manual_set;

        $this->actual_date = new Zend_Db_Expr('NOW()');
        $this->actual_date_set_at = date("Y-m-d H:i:s");
        $this->actual_date_set_dt = new Zend_Db_Expr('NOW()');
        $this->manual_set = 1;
        $this->manual_set_by = $User->id;
        $this->updated_by = $User->id;

        if (!$this->estimated_date) {
            $this->estimated_date = new Zend_Db_Expr('NOW()');
            $this->estimated_date_set_at = date("Y-m-d H:i:s");
            $this->estimated_date_override_user_id = $User->id;
            $this->estimated_date_override_dt = new Zend_Db_Expr('NOW()');
        }

        $this->save();

        if (!$wasSet) {
            $this->eventMilestoneManuallySet();
        }
    }

    public function eventMilestoneManuallySet()
    {
        $projectMilestone = $this->getProjectMilestone();
        $milestone = $projectMilestone->getMilestone();

        if ($milestone->system_name === 'prepro_meet') {
            $this->sendPreproMeetingCoordinatorEmail($milestone, $projectMilestone);
        }
    }

    public function sendPreproMeetingCoordinatorEmail(Milestone $milestone, ProjectMilestone $projectMilestone)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $project = $projectMilestone->getProject();
        $coordinator = $project->get_coordinator();

        if ($coordinator) {
            $group = $this->getName();

            if ($group) {
                $mail->addTo($coordinator->email, $coordinator->getFullName());
                $mail->setFrom("noreply@rex3.com", "TCF");
                $mail->setSubject("{$project->code} Prepro Complete {$group}");
                $message = "{$milestone->name} has been marked complete for {$project->code} {$group}.";
                $mail->setBodyHtml($message);

                try {
                    $mail->send();
                } catch (Exception $e) {
                    error_log($e);
                    $notT = new Notifications();
                    $notT->createFromZendMail($mail);
                }
            }
        }
    }

    public function get_edit_schedule_lock_display()
    {
        if (!$this->estimated_date_override_user_id) return ''; // estimated date has not been manually set

        if (!self::$usersClass) self::$usersClass = new Users();
        $estimate_set_by = self::$usersClass->fetchById($this->estimated_date_override_user_id);
        if (!$estimate_set_by) return '';
        $estimate_set_by_nm = $estimate_set_by->getFirstInitialLastName();
        $estimate_set_on_ = date("m-d-y", strtotime($this->estimated_date_override_dt));
        $title_str = "Estimate set by {$estimate_set_by_nm} on {$estimate_set_on_}."
            . "\nPushing dates to this subset milestone will be ignored."
            . "\nClick to remove the lock.";

        return "<img class='edit_proj_schedule_lock' src='../images/lock.png' title='{$title_str}' />";
    }

    /**
     * @return ProjectMilestone
     */
    public function getProjectMilestone()
    {
        $pmT = new ProjectMilestones();
        return $pmT->fetchById($this->project_milestone_id);
    }

    public $starredFromSubset = false;

    /*
     * Don't run this before the object may be saved. Only use before reporting.
     */
    public function setStarredFromSubset()
    {
        if ($this->star) return;
        if ($this->subset_id) {
            $subsetsT = new Subsets();
            $subset = $subsetsT->fetchById($this->subset_id);
            if ($subset->schedule_star) {
                $this->star = $subset->schedule_star;
                $this->star_by = $subset->schedule_star_by;
                $this->star_dt = $subset->schedule_star_dt;

                $this->starredFromSubset = true;
            }
        } else if ($this->board_number) {
            $boardsT = new ProjectBoards();
            if ($projectMilestone = $this->getProjectMilestone()) {
                if ($board = $boardsT->fetchByProjectIdAndBoard($projectMilestone->project_id, $this->board_number)) {
                    if ($board->schedule_star) {
                        $this->star = $board->schedule_star;
                        $this->star_by = $board->schedule_star_by;
                        $this->star_dt = $board->schedule_star_dt;

                        $this->starredFromSubset = true;
                    }
                }
            }
        }
    }

    public function getGroupType()
    {
        if ($this->board_number) {
            return ProofGroupMilestoneGroupType::Board;
        }

        return ProofGroupMilestoneGroupType::Subset;
    }

    public function getVariance()
    {
        $estTime = strtotime($this->estimated_date);
        $actualTime = strtotime($this->actual_date);
        $datediff = $actualTime - $estTime;
        return floor($datediff / (60 * 60 * 24));
    }

    public function getVarianceDisplayHTML()
    {
        $variance = $this->getVariance();
        if ($variance > 0) {
            return "<span class='pgm_past_due_variance'>+" . $variance . "</span>";
        } else {
            $sign = ($variance == 0) ? '' : '-';
            return "<span class='pgm_on_time_variance'>" . $sign . $variance . "</span>";
        }
    }

    public function getName()
    {
        $name = '';

        if ($this->subset_id) {
            $subset = $this->getSubset();

            if ($subset) {
                $name = $subset->name;
            }

            if ($this->board_number) {
                $name .= " - Board {$this->board_number}";
            }
        } else if ($this->board_number) {
            $name = "Board {$this->board_number}";
        }

        return $name;
    }

    protected $_projectBoard = null;

    public function getProjectBoard()
    {
        if ($this->_projectBoard !== null) return $this->_projectBoard;
        $projectBoardT = new ProjectBoards();
        $projectMilestone = $this->getProjectMilestone();
        $this->_projectBoard = $projectBoardT->fetchByProjectIdAndBoard($projectMilestone->project_id, $this->board_number);
        return $this->_projectBoard;
    }

    protected $_subset = null;

    public function getSubset()
    {
        if ($this->_subset !== null) return $this->_subset;
        $subsetsT = new Subsets();
        $this->_subset = $subsetsT->fetchById($this->subset_id);
        return $this->_subset;
    }

    public function toArray()
    {
        $arr = parent::toArray();

        if ($this->estimated_date) {
            $estDateTime = strtotime($this->estimated_date);

            if ($estDateTime) {
                $arr['estimated_date_formatted_disp'] = date("m/d/y", $estDateTime);
                $arr['date_display_class'] = 'default_text';

                if ($this->actual_date) {
                    $arr['date_display_class'] = 'achieved';
                } else if ($estDateTime < time()) {
                    $arr['date_display_class'] = 'past_due';
                }
            }
        }

        return $arr;
    }
}

final class ProofGroupMilestoneGroupType
{
    const Subset = 1;
    const Board = 2;

    protected function __construct()
    {
    }
}
