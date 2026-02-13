<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Forms.php');
require_once('DashMiscInfo.php');
require_once('../ProofReviewCenter/class.AnnotationFlow.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

class CreatePSFromImpo {
    protected $projectsTable;
    protected $proofSetsTable;
    protected $imposition_id;
    protected $side;
    protected $impositions;
    protected $imposition;
    protected $project_id;
    protected $currentProject;
    protected $user_can_approve_entire_impositions;
    protected $note;
    protected $user;
    protected $new_impo_round;
    protected $extra_emails = array();

    protected $proof_set = array();
    protected $ps_created = array();

    public $inactive_slots_in_impo = array();
    protected $number_approved = 0;
    protected $number_pending = 0;

    public function __construct($imposition_id, $side, $note, $extra_emails = null) {
        $this->projectsTable = new Projects();
        $this->proofSetsTable = new ProofSets();
        @session_start();
        $res_u = mysql_query("SELECT * FROM users WHERE id={$_SESSION['Login']['UserID']}");
        $this->user = mysql_fetch_assoc($res_u);

        $this->imposition_id = $imposition_id;
        $this->note = trim($note);
        $this->parse_extra_emails($extra_emails);

        $this->side = strtoupper($side);
        $this->impositions = Imposition::get_by_id($this->imposition_id, true, $this->side);
        $this->imposition = $this->impositions[0];
        $this->project_id = $this->imposition->project_id;
        $this->currentProject = $this->projectsTable->fetchById($this->project_id);
        $this->user_can_approve_entire_impositions = (array_key_exists("Imposition Approval", $_SESSION["user_permissions"])) ? true : false;
        $this->new_impo_round = $this->imposition->get_next_round($this->side);
    }

    public function has_inactive_cards() {
        foreach($this->imposition->slots[$this->side] as $slot) {
            if(empty($slot->card_active)) {
                $this->inactive_slots_in_impo[] = array('topps_card_id'=>$slot->topps_card_id);
            }
        }

        if(count($this->inactive_slots_in_impo) > 0)
            return true;
        else
            return false;
    }

    protected function parse_extra_emails($extra_emails) {
        if(!$extra_emails) { return; }
        $ee = explode(',', $extra_emails);
        foreach($ee as $e) {
            $this->extra_emails[] = trim($e);
        }
    }

    protected function send_email() {
        $message = "<html><head></head><body>";

        $message .= "Imposition Name: {$this->f_name_disp} <br/>\n";
        $message .= "Imposition Round: {$this->new_impo_round} <br/><br/>\n\n";

        $message .= "Operator Note: {$this->note} <br/><br/>\n\n";

        $message .= "This imposed proofset created by: {$this->user['first_name']} {$this->user['last_name']} <br/><br/>\n\n";

        $message .= "Current Card Status for this imposition: <br/>\n";
        $message .= "Approved: {$this->number_approved} <br/>\n";
        $message .= "Pending Decision: {$this->number_pending} <br/>\n";

        if ($this->currentProject['impo_delivery_location_id']) {
            $impoLocationsT = new ImpoDeliveryLocations();
            $impoLoc = $impoLocationsT->fetchById($this->currentProject['impo_delivery_location_id']);

            if ($impoLoc) {
                $message .= "EPSON Destination: {$impoLoc->name} <br/>\n";
            }
        }

        $message .= "<br/>\n";

        $prc_msg = "View this Proofset in the Proof Review Center:";

        if(TCF_APP_ENV == 'DEV')
            $message .= "{$prc_msg} <a href='http://dev.rex3.com/Krio/ToppsCardFactory_NEW/ProofReviewCenter/ProofReviewCenter.php?id={$this->ps_created['id']}'>Click here</a> <br/>\n";
        else
            $message .= "{$prc_msg} <a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$this->ps_created['id']}'>Click here</a> <br/>\n";

        $message .= "</body></html>";
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();

        $usersT = new Users();
        $usersToEmail = array();
        $userIdsEmailed = array();

        if(TCF_APP_ENV === 'PROD') {
            if ($this->currentProject['code'] === '99ZZZZ') {
                $usersToEmail[] = $usersT->fetchByUserName("krio");
                $usersToEmail[] = $usersT->fetchByUserName("vsita");
            } else {
                $usersToEmail[] = $usersT->fetchByEmail("mpiscatelli@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByUserName("lrodriguez");
                $usersToEmail[] = $usersT->fetchByUserName("acastillo");
                $usersToEmail[] = $usersT->fetchByUserName("rcannata");
                $usersToEmail[] = $usersT->fetchByUserName("chaworth");
                $usersToEmail[] = $usersT->fetchByUserName("fcastillo");
                $usersToEmail[] = $usersT->fetchByUserName("eprevius");
                $usersToEmail[] = $usersT->fetchByEmail("lkerlew@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("pduffy@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("nkhanna@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("astand@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("abarron@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("kchisolm@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByUserName("Badams");
                $usersToEmail[] = $usersT->fetchByUserName("rafernandez");
                $usersToEmail[] = $usersT->fetchByEmail("mgo@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("fharami@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("dgolan@collectfanatics.com");

                $usersToEmail[] = $usersT->fetchByEmail("lrobin@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("Arobles@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("caguirre@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("cmiller@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("Dfreeman@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("eabella@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("Isampoll@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("Mrothe@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("rmckinnie@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("Rhicks@collectfanatics.com");
                $usersToEmail[] = $usersT->fetchByEmail("gwilliams@collectfanatics.com");

                $mail->addTo("DL-TCF-Proofset@collectfanatics.com", "DL-TCF-Proofset@collectfanatics.com");
            }

            if ($this->currentProject['production_coordinator_topps'])
                $usersToEmail[] = $usersT->fetchById($this->currentProject['production_coordinator_topps']);

            if ($this->currentProject['project_manager_topps'])
                $usersToEmail[] = $usersT->fetchById($this->currentProject['project_manager_topps']);

            if ($this->currentProject['associate_project_manager'])
                $usersToEmail[] = $usersT->fetchById($this->currentProject['associate_project_manager']);

            if ($this->currentProject['production_coordinator'])
                $usersToEmail[] = $usersT->fetchById($this->currentProject['production_coordinator']);

            if ($this->currentProject['production_assistant'])
                $usersToEmail[] = $usersT->fetchById($this->currentProject['production_assistant']);
        } else {
            $usersToEmail[] = $usersT->fetchByUserName("krio");
        }

        foreach($usersToEmail as $userToEmail) {
            if($userToEmail && !in_array($userToEmail->id, $userIdsEmailed)) {
                $mail->addTo($userToEmail->email, $userToEmail->getFullName());
                $userIdsEmailed[] = $userToEmail->id;
            }
        }

        foreach($this->extra_emails as $ee) {
            $mail->addTo("{$ee}", "{$ee}");
        }

        $mail->addTo("cmiller@collectfanatics.com", "Cindy Miller");

        $mail->setFrom("noreply@rex3.com", "Proofset");
        $mail->setSubject("Imposed Proofset Created: {$this->f_name_disp}");

        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function endsWith($haystack, $needle)
    {
        $length = strlen($needle);

        if (!$length) {
            return true;
        }

        return substr($haystack, -$length) === $needle;
    }

    public function create_imposition_proofset() {
        $page_number = 1;
        $side_disp = ($this->side === 'F') ? '_FR' : '_BK';
        $projectCode_disp = "{$this->currentProject['code']}_";

        if (self::endsWith($this->imposition->name, $side_disp)
            || self::endsWith($this->imposition->name, "_{$this->side}")) {
            $side_disp = '';
        }

        if (strpos($this->imposition->name, $projectCode_disp) !== false) {
            $projectCode_disp = '';
        }

        $this->f_name_disp = "{$projectCode_disp}{$this->imposition->name}{$side_disp}_Imposition";
        if(!empty($this->imposition->revision)) { $this->f_name_disp .= "_RD{$this->new_impo_round}"; }
        $this->f_name_disp = trim(trim($this->f_name_disp, '_'));
        $this->f_name_disp = str_replace('__', '_', $this->f_name_disp);
        $this->f_name_disp .= '.pdf';
        $assignedTo = 68;

        if (TCF_APP_ENV === 'PROD') {
            $usersT = new Users();

            if ($this->currentProject['code'] === '99ZZZZ') {
                $assignToUser = $usersT->fetchByUserName("krio");
            } else {
                $assignToUser = $usersT->fetchByEmail("jcureton@collectfanatics.com");
            }

            if ($assignToUser) {
                $assignedTo = $assignToUser->id;
            }
        } else if ($this->currentProject['production_coordinator_topps']) {
            $assignedTo = $this->currentProject['production_coordinator_topps'];
        }

        $this->proof_set = array('file_name' => $this->f_name_disp,
            'assigned_to' => $assignedTo,
            'production_coordinator' => $this->currentProject['production_coordinator'],
            'checked_out_by' => $_SESSION['Login']['UserID'],
            'proof_set_type' => 3,
            'file_path' => '',
            'proof_set_log' => $this->imposition->description,
            'impo_revision' => $this->imposition->revision,
            'imposition_id' => $this->imposition->imposition_id,
            'imposition_revision' => $this->imposition->revision,
            'note' => $this->note,
            'proof_version' => $this->new_impo_round);

        foreach($this->imposition->slots[$this->side] as $slot) {
            $pg_status = ($slot->status == 'A' || $slot->status == 'Approved') ? 'A': 'P';
            $ver = ($pg_status == 'P') ? $slot->proof_version + 1 : $slot->proof_version;
            $this->proof_set['pages'][] = array('project_code' => $slot->project_code,
                'topps_card_id' => $slot->topps_card_id,
                'card_panel_side' => $slot->panel_side,
                'card_panel_code' => $slot->panel_code,
                'version' => $ver,
                'status' => $pg_status,
                'page_number' => $page_number);

            if($pg_status == 'A')
                $this->number_approved++;
            else if($pg_status == 'P')
                $this->number_pending++;

            $page_number++;
        }
        //echo "<pre>"; print_r($this->proof_set); echo "</pre>";
        $ps = $this->proofSetsTable->imposition_proof_sets($this->proof_set);
        $this->ps_created = $ps;
        AnnotationFlow::flow_to_tcf_from_ps_id($this->ps_created['id']);

        if ($assignedTo && $this->ps_created && $this->ps_created['id']) {
            mysql_query("INSERT INTO proof_assignment_log SET assigned_to='{$assignedTo}', proof_set_id='{$this->ps_created['id']}', assigned_by='68'");
        }

        if ($this->ps_created && $this->ps_created['id'] && !empty($this->imposition->description)) {
            $formsT = new Forms();
            $form = $formsT->fetchByImpositionDescription($this->imposition->description);

            if ($form) {
                $formReqs = $form->getHybridRequests();
                $lastReq = mysql_fetch_assoc($formReqs);

                if ($lastReq && $lastReq['id']) {
                    HybridHelpers::generateLicensorsFromStitchJob($lastReq['id']);
                    HybridHelpers::generateStitchFromImposition($this->ps_created['id'], $this->f_name_disp, $this->side, $lastReq['id']);
                }
            }
        }

        echo json_encode($ps);

        $this->send_email();
    }
}

if(isset($_REQUEST)) {
    if(isset($_REQUEST['create_from_impo'])) {
        if(Imposition::imposition_has_pending_proof($_REQUEST['create_from_impo'], $_REQUEST['side'])) {
            echo json_encode(array('has_pending_proof' => true));
            exit();
        }

        if(isset($_REQUEST['extra_emails']) && !empty($_REQUEST['extra_emails']))
            $extra_emails = $_REQUEST['extra_emails'];
        else
            $extra_emails = null;

        $i_ps = new CreatePSFromImpo($_REQUEST['create_from_impo'], $_REQUEST['side'], $_REQUEST['ps_note'], $extra_emails);

        if(isset($_REQUEST['confirm_inactive_ok']) && !empty($_REQUEST['confirm_inactive_ok']))
            $confirm_inactive_ok = true;
        else
            $confirm_inactive_ok = false;

        if($i_ps->has_inactive_cards() && !$confirm_inactive_ok) {
            echo json_encode(array('has_inactive'=>true, 'inactive_cards'=>$i_ps->inactive_slots_in_impo));
        } else {
            $i_ps->create_imposition_proofset();
        }
    }
}
