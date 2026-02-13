<?php

require_once('config.inc.php');
require_once('class.Users.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class Billing {
    public $id;
    public $project_id;
    public $user_id;
    public $dt_created;
    public $name;
    public $note;

    public $subject_planning_level = '';
    public $subject_planning_price = 0;
    public $designs = 0;
    public $design_price = 0;
    public $compositions = 0;
    public $composition_price = 0;
    public $templates = 0;
    public $template_price = 0;
    public $templatesnonrex = 0;
    public $templatenonrex_price = 0;

    public $level_4_retouching = 0;
    public $level_4_price = 0;

    public $ct_simple = 0;
    public $ct_simple_price = 0;

    public $ct_complex = 0;
    public $ct_complex_price = 0;

    public $ct_variations = 0;
    public $ct_variations_price = 0;

    public $ct_manual = 0;
    public $ct_manual_price = 0;

    public $level_3_retouching = 0;
    public $level_3_price = 0;
    public $level_2_retouching = 0;
    public $level_2_price = 0;
    public $level_1_retouching = 0;
    public $level_1_price = 0;
    public $forms = 0;
    public $form_price = 0;
    public $imposed_proofs= 0;
    public $imposed_price = 0;
    public $pickups = 0;
    public $pickup_price = 0;
    public $miscs = 0;
    public $misc_price = 0;
    public $data_budget_analysis = 0;

    private $project = null;
    private $user = null;

    public function save() {
        if(!empty($this->id)) {
            $type = "UPDATE ";
            $where = " WHERE id={$this->id} ";
        } else {
            $type = "INSERT INTO ";
            $where = '';
        }

        $name = mysql_real_escape_string($this->name);
        $note = mysql_real_escape_string($this->note);

        mysql_query("{$type} billings
                     SET
                        project_id={$this->project_id},
                        user_id={$this->user_id},
                        name='{$name}',
                        note='{$note}',
                        subject_planning_level='{$this->subject_planning_level}',
                        subject_planning_price={$this->subject_planning_price},
                        designs={$this->designs},
                        design_price={$this->design_price},
                        compositions={$this->compositions},
                        composition_price={$this->composition_price},
                        templates={$this->templates},
                        template_price={$this->template_price},
                        templatesnonrex={$this->templatesnonrex},
                        templatenonrex_price={$this->templatenonrex_price},

                        level_4_retouching={$this->level_4_retouching},
                        level_4_price={$this->level_4_price},

                        ct_simple={$this->ct_simple},
                        ct_simple_price={$this->ct_simple_price},

                        ct_complex={$this->ct_complex},
                        ct_complex_price={$this->ct_complex_price},

                        ct_variations={$this->ct_variations},
                        ct_variations_price={$this->ct_variations_price},

                        ct_manual={$this->ct_manual},
                        ct_manual_price={$this->ct_manual_price},

                        level_3_retouching={$this->level_3_retouching},
                        level_3_price={$this->level_3_price},
                        level_2_retouching={$this->level_2_retouching},
                        level_2_price={$this->level_2_price},
                        level_1_retouching={$this->level_1_retouching},
                        level_1_price={$this->level_1_price},
                        forms={$this->forms},
                        form_price={$this->form_price},
                        imposed_proofs={$this->imposed_proofs},
                        imposed_price={$this->imposed_price},
                        pickups={$this->pickups},
                        pickup_price={$this->pickup_price},
                        miscs={$this->miscs},
                        misc_price={$this->misc_price},
                        data_budget_analysis={$this->data_budget_analysis}
                     {$where}");

        if(empty($this->id)) {
            $this->id = mysql_insert_id();
        }
    }

    public function __construct($arr, $already_decoded = false) {

        if(!$already_decoded)
            $arr = json_decode($arr, true);

        if(isset($arr['id']) && !empty($arr['id']))
            $this->id = $arr['id'];
        else
            $this->id = 0;

        $this->project_id = $arr['project_id'];
        @session_start();
        $this->user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        $this->name = $arr['name'];
        $this->note = $arr['note'];
        $this->subject_planning_level = $arr['subject_planning_level'];
        $this->subject_planning_price = $arr['subject_planning_price'];
        $this->designs = $arr['designs'];
        $this->design_price = $arr['design_price'];
        $this->compositions = $arr['compositions'];
        $this->composition_price = $arr['composition_price'];
        $this->templates = $arr['templates'];
        $this->template_price = $arr['template_price'];
        $this->templatesnonrex = $arr['templatesnonrex'];
        $this->templatenonrex_price = $arr['templatenonrex_price'];

        $this->level_4_retouching = $arr['level_4_retouching'];
        $this->level_4_price = $arr['level_4_price'];

        $this->ct_simple = $arr['ct_simple'];
        $this->ct_simple_price = $arr['ct_simple_price'];

        $this->ct_complex = $arr['ct_complex'];
        $this->ct_complex_price = $arr['ct_complex_price'];

        $this->ct_variations = $arr['ct_variations'];
        $this->ct_variations_price = $arr['ct_variations_price'];

        $this->ct_manual = $arr['ct_manual'];
        $this->ct_manual_price = $arr['ct_manual_price'];

        $this->level_3_retouching = $arr['level_3_retouching'];
        $this->level_3_price = $arr['level_3_price'];
        $this->level_2_retouching = $arr['level_2_retouching'];
        $this->level_2_price = $arr['level_2_price'];
        $this->level_1_retouching = $arr['level_1_retouching'];
        $this->level_1_price = $arr['level_1_price'];
        $this->forms = $arr['forms'];
        $this->form_price = $arr['form_price'];
        $this->imposed_proofs = $arr['imposed_proofs'];
        $this->imposed_price = $arr['imposed_price'];
        $this->pickups = $arr['pickups'];
        $this->pickup_price = $arr['pickup_price'];
        $this->miscs = $arr['miscs'];
        $this->misc_price = $arr['misc_price'];

        if(isset($arr['data_budget_analysis'])) {
            $this->data_budget_analysis = $arr['data_budget_analysis'];
        }

        $res_proj = mysql_query("SELECT id, name, code FROM projects WHERE id={$this->project_id}");
        $this->project = mysql_fetch_assoc($res_proj);

        $res_user = mysql_query("SELECT id, username, email FROM users WHERE id={$this->user_id}");
        $this->user = mysql_fetch_assoc($res_user);
    }

    public function send_budget_to_hbs() {
        $total = 0;
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $message  = "<html><head></head><body>";
        $message .= "{$this->user['username']} has created a new budget ({$this->name}) for {$this->project['code']} :: {$this->project['name']}. <br/><br/>";

        if(!$this->data_budget_analysis) {
            $total += $this->subject_planning_price;
            $message .= "Subject planning: {$this->subject_planning_level} = <b>\${$this->subject_planning_price}</b> <br/>";

            $design_total = $this->designs*$this->design_price;
            $total += $design_total;
            $message .= "Designs: {$this->designs} x {$this->design_price} = <b>\${$design_total}</b> <br/>";

            $comp_total = $this->compositions*$this->composition_price;
            $total += $comp_total;
            $message .= "Composition Instances: {$this->compositions} x {$this->composition_price} = <b>\${$comp_total}</b> <br/>";

            $temp_total = $this->templates*$this->template_price;
            $total += $temp_total;
            $message .= "Templates (Rex Design): {$this->templates} x {$this->template_price} = <b>\${$temp_total}</b> <br/>";

            $tempnonrex_total = $this->templatesnonrex*$this->templatenonrex_price;
            $total += $tempnonrex_total;
            $message .= "Templates (non-Rex Design): {$this->templatesnonrex} x {$this->templatenonrex_price} = <b>\${$tempnonrex_total}</b> <br/>";

            $ct_simple = $this->ct_simple*$this->ct_simple_price;
            $total += $ct_simple;
            $message .= "CT Simple: {$this->ct_simple} x {$this->ct_simple_price} = <b>\${$ct_simple}</b> <br/>";

            $ct_complex = $this->ct_complex*$this->ct_complex_price;
            $total += $ct_complex;
            $message .= "CT Complex: {$this->ct_complex} x {$this->ct_complex_price} = <b>\${$ct_complex}</b> <br/>";

            $ct_variations = $this->ct_variations*$this->ct_variations_price;
            $total += $ct_variations;
            $message .= "CT Variations: {$this->ct_variations} x {$this->ct_variations_price} = <b>\${$ct_variations}</b> <br/>";

            $ct_manual = $this->ct_manual*$this->ct_manual_price;
            $total += $ct_manual;
            $message .= "CT Manual: {$this->ct_manual} x {$this->ct_manual_price} = <b>\${$ct_manual}</b> <br/>";

            $l4 = $this->level_4_retouching*$this->level_4_price;
            $total += $l4;
            $message .= "Retouched Images L4: {$this->level_4_retouching} x {$this->level_4_price} = <b>\${$l4}</b> <br/>";
        }

        $l3 = $this->level_3_retouching*$this->level_3_price;
        $total += $l3;
        $message .= "Retouched Images High Complexity: {$this->level_3_retouching} x {$this->level_3_price} = <b>\${$l3}</b> <br/>";

        $l2 = $this->level_2_retouching*$this->level_2_price;
        $total += $l2;

        $message .= "Retouched Images Medium Complexity: {$this->level_2_retouching} x {$this->level_2_price} = <b>\${$l2}</b> <br/>";
        $l1 = $this->level_1_retouching*$this->level_1_price;
        $total += $l1;

        $message .= "Retouched Images Standard Complexity: {$this->level_1_retouching} x {$this->level_1_price} = <b>\${$l1}</b> <br/>";

        if(!$this->data_budget_analysis) {
            $form_total = $this->forms*$this->form_price;
            $total += $form_total;

            $message .= "Forms: {$this->forms} x {$this->form_price} = <b>\${$form_total}</b> <br/>";
            $pickup_total = $this->pickups*$this->pickup_price;
            $total += $pickup_total;

            $message .= "Pickups: {$this->pickups} x {$this->pickup_price} = <b>\${$pickup_total}</b> <br/>";
            $misc_total = $this->miscs*$this->misc_price;
            $total += $misc_total;

            $message .= "Misc: {$this->miscs} x {$this->misc_price} = <b>\${$misc_total}</b> <br/>";
            $imposed_total = $this->imposed_proofs*$this->imposed_price;
            $total += $imposed_total;

            $message .= "Imposed Proofs: {$this->imposed_proofs} x {$this->imposed_price} = <b>\${$imposed_total}</b> <br/><br/>";
        }

        $message .= "Total: <b>\${$total}</b> <br/><br/>";
        $message .= "Operator Note: {$this->note} <br/>";
        $message .= "</body></html>";

        if(TCF_APP_ENV == 'PROD') {
            $mail->addTo('vsita@collectfanatics.com', 'Vince Sita');
            /*
            $mail->addTo('hshusterman@rex3.com', 'Howard Shusterman');
            $mail->addBcc('krio@rex3.com', 'Kevin Rio');

            $usersTable = new Users();
            $coord_res = $usersTable->getUsersByRole('Rex Coordinator');
            while($obj_c = mysql_fetch_object($coord_res)) {
                $mail->addTo($obj_c->email, $obj_c->first_name." ".$obj_c->last_name);
            }
            */
        }

        $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("New budget created for {$this->project['code']} - {$this->name}");
        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function get_by_id_json($billing_id) {
        $res = mysql_query("SELECT
                                bi.*
                            FROM billings bi
                            WHERE
                                bi.id={$billing_id}");

        $row = mysql_fetch_assoc($res);
        return json_encode($row);
    }

    public static function get_by_id($billing_id) {
        $res = mysql_query("SELECT
                                bi.*
                            FROM billings bi
                            WHERE
                                bi.id={$billing_id}");

        return self::res_to_objects($res);
    }

    public static function get_by_project_json($project_id, $order_by = 'id') {

        if($order_by == 'name') {
            $order_by = " ORDER BY bi.name ";
        } else {
            $order_by = " ORDER BY bi.id DESC ";
        }

        $res = mysql_query("SELECT
                                bi.*
                            FROM billings bi
                            WHERE
                                bi.project_id={$project_id}
                            {$order_by}");

        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            $arr[] = $row;
        }

        return json_encode($arr);
    }

    public static function res_to_objects($res) {
        if(mysql_num_rows($res) == 1) {
            $row = mysql_fetch_assoc($res);
            $objs = new Billing($row, true);
        } else {
            $objs = array();
            while($row = mysql_fetch_assoc($res)) {
                $objs[] = new Billing($row, true);
            }
        }

        return $objs;
    }

    public static function get_current_prices() {
        $row = array();
        $row['design_price'] = 1200;
        $row['composition_price'] = 2;
        $row['template_price'] = 350;
        $row['templatenonrex_price'] = 650;

        $row['ct_simple_price'] = 100;
        $row['ct_complex_price'] = 200;
        $row['ct_variations_price'] = 100;
        $row['ct_manual_price'] = 80;

        $row['level_4_price'] = 225;
        $row['level_3_price'] = 150;
        $row['level_2_price'] = 75;
        $row['level_1_price'] = 32;
        $row['form_price'] = 300;
        $row['imposed_price'] = 65;
        $row['pickup_price'] = 5;
        $row['subject_planning_levels'] = array('A'=>5000, 'B'=>3000, 'C'=>1500);

        return $row;
    }

    public static function get_current_prices_json() {
        $row = self::get_current_prices();
        return json_encode($row);
    }
}

if(isset($_POST)) {
    if(isset($_POST['get_billings_for_project'])) {

        if(isset($_POST['order_billings_by']))
            $order_by = $_POST['order_billings_by'];
        else
            $order_by = 'id';

        echo Billing::get_by_project_json($_POST['get_billings_for_project'], $order_by);
    } else if(isset($_POST['load_budget'])) {
        echo Billing::get_by_id_json($_POST['load_budget']);
    } else if(isset($_POST['save_budget'])) {
        $b = new Billing($_POST['save_budget']);
        $b->save();
        echo Billing::get_by_id_json($b->id);
    } else if(isset($_POST['send_budget_to_hbs'])) {
        $b = Billing::get_by_id($_POST['send_budget_to_hbs']);
        $b->send_budget_to_hbs();
    } else if(isset($_POST['get_current_prices'])) {
        echo Billing::get_current_prices_json();
    }
}

?>