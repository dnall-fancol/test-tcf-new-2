<?php

class PCRRequest extends Zend_Db_Table_Row_Abstract
{
    private $_project;
    private $_change_type;
    private $_change_types;
    private $_subsets;
    private $_created_by;
    private $_status_last_updated_by;
    private $_status;
    private $_logs;
    private $_priority;

    /**
     * @param bool $clear
     *
     * @return null|Project
     */
    public function project($clear = false)
    {
        if ($clear === true) {
            $this->_project = null;
        }
        if ($this->_project === null) {
            $projectsT = new Projects();
            $this->_project = $projectsT->fetchById($this->project_id);
        }
        return $this->_project;
    }

    /**
     * @param $clear
     * @return PCRChangeType[]
     */
    public function change_types($clear = false)
    {
        if ($clear === true) {
            $this->_change_types = null;
        }

        if ($this->_change_types === null) {
            $pcrCTT = new PCRChangeTypes();
            $this->_change_types = $pcrCTT->fetchThroughRequestChangeTypes($this->id);
        }

        return $this->_change_types;
    }

    public function change_type($clear = false)
    {
        if ($clear === true) {
            $this->_change_type = null;
        }
        if ($this->_change_type === null) {
            $changeTypesT = new PCRChangeTypes();
            $this->_change_type = $changeTypesT->fetchById($this->change_type_id);
        }
        return $this->_change_type;
    }

    public function priority($clear = false)
    {
        if ($clear === true) {
            $this->_priority = null;
        }
        if ($this->_priority === null) {
            $prioritiesT = new PCRPriorities();
            $this->_priority = $prioritiesT->fetchById($this->priority_id);
        }
        return $this->_priority;
    }

    public function subsets()
    {
        if ($this->_subsets === null) {
            $subsetsT = new PCRSubsets();
            $this->_subsets = $subsetsT->fetchAllByRequestId($this->id);
        }
        return $this->_subsets;
    }

    public function subset_ids()
    {
        $subset_ids = array();
        foreach ($this->subsets() as $subset) {
            if ($subset->subset_id) {
                $subset_ids[] = $subset->subset_id;
            }
        }
        return $subset_ids;
    }

    public function additional_subset_ids()
    {
        $subset_ids = array();
        foreach ($this->subsets() as $subset) {
            if ($subset->pcr_subset_id) {
                $subset_ids[] = $subset->pcr_subset_id;
            }
        }
        return $subset_ids;
    }

    public function created_by()
    {
        if ($this->_created_by === null) {
            $usersT = new Users();
            $this->_created_by = $usersT->fetchById($this->created_by_user_id);
        }
        return $this->_created_by;
    }

    public function status_last_updated_by()
    {
        if ($this->_status_last_updated_by === null) {
            $usersT = new Users();
            $this->_status_last_updated_by = $usersT->fetchById($this->status_last_updated_by_user_id);
        }
        return $this->_status_last_updated_by;
    }

    public function getStatusLastUpdatedAtFormatted()
    {
        if ($this->status_last_updated_at != '0000-00-00 00:00:00') {
            return date('m/d/y', strtotime($this->status_last_updated_at));
        }
        return '';
    }

    public function status($clear = false)
    {
        if ($clear === true) {
            $this->_status = null;
        }
        if ($this->_status === null) {
            $statusesT = new PCRStatuses();
            $this->_status = $statusesT->fetchById($this->status_id);
        }
        return $this->_status;
    }

    public function logs()
    {
        if ($this->_logs === null) {
            $logsT = new PCRLogs();
            $this->_logs = $logsT->fetchAllByRequestId($this->id);
        }
        return $this->_logs;
    }

    public function sendSubmittedEmail()
    {
        $project = $this->project(true);
        $emailList = $this->getEmailList($project, 'Submitted');

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        foreach ($emailList as $emailL) {
            $mail->addTo($emailL);
        }

        $messageDesc = $this->getEmailFormattedDescription();

        $mail->setFrom("noreply@rex3.com", "TCF");
        $subject = 'PCR Submitted for ' . $project->code . '.';
        if ($this->urgent) {
            $subject = 'URGENT ' . $subject . ' Please review immediately.';
        }
        $mail->setSubject($subject);
        $message = "<html><head></head><body>{$messageDesc}</body></html>";
        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function sendRejectedEmail()
    {
        $send_to = array();
        if (TCF_APP_ENV === 'PROD') {
            $send_to[] = $this->created_by();
        } else {
            $usersT = new Users();
            $send_to[] = $usersT->fetchByUserName('krio');
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        foreach ($send_to as $send_to_user) {
            $mail->addTo($send_to_user->email, $send_to_user->first_name . ' ' . $send_to_user->last_name);
        }

        $messageDesc = $this->getEmailFormattedDescription();

        $mail->setFrom("noreply@rex3.com", "TCF");

        if ($this->urgent) {
            $urgent = ' URGENT';
        } else {
            $urgent = '';
        }

        $mail->setSubject('Your' . $urgent . ' PCR has been rejected.');
        $message = "<html><head></head><body>{$messageDesc}</body></html>";
        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function hasChangeTypeId($hasId)
    {
        $changeTypes = $this->change_types();

        foreach ($changeTypes as $changeType) {
            if ($changeType->id == $hasId) {
                return true;
            }
        }

        return false;
    }

    public function hasChangeTypeName($hasName)
    {
        $changeTypes = $this->change_types();

        foreach ($changeTypes as $changeType) {
            if ($changeType->name == $hasName) {
                return true;
            }
        }

        return false;
    }

    public function getChangeTypeNames($clear = false)
    {
        $changeTypes = $this->change_types($clear);
        $names = array();

        foreach ($changeTypes as $changeType) {
            $names[] = $changeType->name;
        }

        return $names;
    }

    /**
     * @param Project $project
     * @param string $emailName
     * @return array
     */
    public function getEmailList(Project $project, $emailName)
    {
        $pcrEmailT = new PCREmails();
        $pcrContactsT = new PCRDistributionContacts();
        $pcrEmail = $pcrEmailT->fetchByName($emailName);
        $pcrDistType = $this->distributionType();
        $pcrContacts = $pcrContactsT->fetchAllByDistributionTypeIdAndEmail($pcrDistType->id, $pcrEmail->id);
        $acceptableProjectContacts = $pcrContactsT->acceptableProjectContacts();
        $emailList = array();

        foreach ($pcrContacts as $pcrContact) {
            if ($pcrContact->pcr_change_type_id
                && !$this->hasChangeTypeId($pcrContact->pcr_change_type_id)) {
                continue;
            }

            $emailForContact = null;

            if (filter_var($pcrContact->contact, FILTER_VALIDATE_EMAIL)) {
                $emailForContact = $pcrContact->contact;
            } else if (in_array($pcrContact->contact, $acceptableProjectContacts, true)) {
                $projectContactUser = $project->get_manager($pcrContact->contact);

                if ($projectContactUser
                    && !in_array($projectContactUser->username, array('not_assigned', 'not_required'), true)) {
                    $emailForContact = $projectContactUser->email;
                }
            }

            if ($emailForContact) {
                $emailForContact = strtolower($emailForContact);

                if (!in_array($emailForContact, $emailList, true)) {
                    $emailList[] = $emailForContact;
                }
            }
        }

        return $emailList;
    }

    public function sendApprovedEmail()
    {
        $project = $this->project(true);
        $emailList = $this->getEmailList($project, 'Approved');

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        foreach ($emailList as $emailL) {
            $mail->addTo($emailL);
        }

        $messageDesc = $this->getEmailFormattedDescription(true);

        $mail->setFrom("noreply@rex3.com", "TCF");
        $subject = 'PCR has been approved for ' . $project->code;
        if ($this->urgent) {
            $subject = 'URGENT ' . $subject;
        }
        $mail->setSubject($subject);
        $message = "<html><head></head><body>{$messageDesc}</body></html>";
        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function getEmailFormattedDescription($ifApprovedOrCompleteUseBOMStatus = false)
    {
        $m = '<b><a href="' . URL_APPLICATION_BASE . 'ProductChangeRequest/show.php?id=' . $this->id . '">View the PCR</a></b>';
        $m .= '<br/><br/>';
        $m .= '<b>Created by:</b> ' . $this->created_by()->getFirstInitialLastName();
        $m .= '<br/>';
        $m .= '<b>Created on:</b> ' . date('m/d/y', strtotime($this->created_at));
        if ($this->due_on != '0000-00-00') {
            $m .= '<br/>';
            $m .= '<b>Due on:</b> ' . date('m/d/y', strtotime($this->due_on));
        }
        $m .= '<br/>';
        $project = $this->project(true);
        $m .= '<b>Project:</b> ' . $project->code . ' - ' . $project->name;
        $m .= '<br/>';
        $m .= '<b>COA:</b> ' . $project->coa_code;
        $m .= '<br/>';
        if ($ifApprovedOrCompleteUseBOMStatus && $this->bom_approval_status !== 'Pending' && ($this->status(true)->name === 'Approved' || $this->status()->name === 'Completed')) {
            $statusDesc = 'Approved: ' . $this->bomApprovalDesc();
        } else {
            $statusDesc = $this->status(true)->name;
        }
        $m .= '<b>Status:</b> ' . $statusDesc;
        $m .= '<br/>';

        $m .= '<b>Change Type:</b> ' . implode(", ", $this->getChangeTypeNames(true));

        if ($this->hasChangeTypeName('Other')) {
            $m .= ': ' . $this->other_change_type_description;
        }

        $m .= '<br/>';

        $m .= '<b>Priority:</b> ' . $this->priority(true)->name . '<br/>';

        $subsetNames = array();
        foreach ($this->subsets() as $subset) {
            $subsetNames[] = $subset->name;
        }
        $m .= '<b>Component(s):</b> ' . implode(', ', $subsetNames);
        $m .= '<br/>';

        $m .= '<b>Business Case for Change:</b> ' . $this->business_case_for_change;
        $m .= '<br/>';
        $m .= '<b>Change Requested:</b> ' . $this->change_requested;

        if ($this->urgent) {
            $m .= '<br/><br/>';
            $m .= '<b><font color="#b10d12">This request is urgent.</font></b>';
        }

        if ($this->financial) {
            $m .= '<br/><br/>';
            $m .= '<b><font color="#b10d12">This request has financial implications.</font></b>';
        }

        if ($this->for_engineering_meeting) {
            $m .= '<br/><br/>';
            $m .= '<b><font color="#b10d12">This request has engineering implications.</font></b>';
        }

        return $m;
    }

    public function bomApprovalDesc()
    {
        if ($this->bom_approval_status === 'BOM') {
            return 'BOM Change Required';
        } else if ($this->bom_approval_status === 'No BOM') {
            return 'No BOM Change';
        } else {
            return 'N/A';
        }
    }

    /**
     * @return PCRDistributionType|null
     */
    public function distributionType()
    {
        return detectProjectDistributionType($this->project());
    }
}
