<?php

class JobJacketActivity extends Zend_Db_Table_Row_Abstract
{
    public function jobJacket()
    {
        $jjT = new JobJackets();
        return $jjT->fetchById($this->job_jacket_id);
    }

    public function department()
    {
        $departmentsT = new Departments();
        return $departmentsT->fetchById($this->department_id);
    }

    public function location()
    {
        $locationsT = new Locations();
        $location = null;

        if ($this->location_id) {
            $location = $locationsT->fetchById($this->location_id);
        }

        return $location;
    }

    public function assignee()
    {
        $usersT = new Users();
        $assignee = null;

        if ($this->assigned_user_id) {
            $assignee = $usersT->fetchById($this->assigned_user_id);
        }

        return $assignee;
    }

    public function creator()
    {
        $usersT = new Users();
        $assignee = null;

        if ($this->created_by) {
            $assignee = $usersT->fetchById($this->created_by);
        }

        return $assignee;
    }

    public function description()
    {
        $dt = date("n/j/y g:ia", strtotime($this->created_at));
        $jjaCreator = $this->creator();
        $jjaDepartment = $this->department();
        $jjaLocation = $this->location();
        $jjaAssignee = $this->assignee();
        $jjaCreatorUN = 'unknown';
        $jjaAssigneeUN = 'None';

        if ($jjaCreator) {
            $jjaCreatorUN = $jjaCreator->username;
        }

        if ($jjaAssignee) {
            $jjaAssigneeUN = $jjaAssignee->username;
        }

        $prefix = "On {$dt} {$jjaCreatorUN} ";

        if ($this->operation === 'create') {
            return $prefix . "created the job jacket";
        } else if ($this->operation === 'move') {
            return $prefix . "moved the department to {$jjaDepartment->name}";
        } else if ($this->operation === 'locate' && $jjaLocation) {
            return $prefix . "set location to {$jjaLocation->name}";
        } else if ($this->operation === 'assign') {
            return $prefix . "assigned to {$jjaAssigneeUN}";
        } else if ($this->operation === 'secondary_department') {
            return $prefix . "assigned to {$this->secondary_department}";
        } else if ($this->operation === 'rush') {
            $desc = $prefix . "set rush to ";
            $desc .= ($this->is_rush) ? JobJacketRushEnum::description($this->is_rush) : 'unknown';
            return $desc;
        } else if ($this->operation === 'archive') {
            return $prefix . "archived";
        } else if ($this->operation === 'unarchive') {
            return $prefix . "unarchived";
        } else if ($this->operation === 'hold') {
            return $prefix . "placed on hold";
        } else if ($this->operation === 'unhold') {
            return $prefix . "released hold";
        } else if ($this->operation === 'rt change') {
            return $this->dateColDescription($prefix, 'rt_due', 'retouch due');
        } else if ($this->operation === 'r1_proofs_due') {
            return $this->dateColDescription($prefix, 'proof_due', 'proof due');
        } else if ($this->operation === 'vds change') {
            return $this->dateColDescription($prefix, 'vds_due', 'vds due');
        } else if ($this->operation === 'image_librarian_due') {
            return $this->dateColDescription($prefix, 'image_librarian_due', 'image librarian due');
        } else if ($this->operation === 'data_due') {
            return $this->dateColDescription($prefix, 'data_due', 'data due');
        } else if ($this->operation === 'note') {
            $n = $prefix . "updated one of the note fields";
            $n .= "<br/>RT/PC:<br/>" . nl2br(htmlspecialchars($this->note));
            $n .= "<br/><br/>or<br/>";
            $n .= "<br/>VDS/QC:<br/>" . nl2br(htmlspecialchars($this->note_vds_qc));
            return $n;
        } else if ($this->operation === 'note_normal') {
            return $prefix . "updated RT/PC note<br/>" . nl2br(htmlspecialchars($this->note));
        } else if ($this->operation === 'note_vds') {
            return $prefix . "updated VDS/QC note<br/>" . nl2br(htmlspecialchars($this->note_vds_qc));
        } else {
            return "";
        }
    }

    public function dateColDescription($prefix, $col, $colFriendly)
    {
        $rtDue = 'unknown';

        if ($this->{$col}) {
            $rtDue = date("m/d/Y", strtotime($this->{$col}));
        }

        return $prefix . "updated {$colFriendly} to {$rtDue}";
    }
}
