<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Subsets.php');
require_once('../Scheduling/class.ScheduleAPI.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

abstract class ScheduleQueries {
    public $time_seconds_to_load;
    protected $time_start;
    protected $time_end;
    protected $query_display_name = '';
    protected $send_to_users = array();

    protected function prepare() {
        $this->time_start = microtime(true);
        ScheduleAPI::run_all_milestones();
    }

    protected function complete() {
        $this->time_end = microtime(true);
        $this->time_seconds_to_load = round($this->time_end - $this->time_start);
    }

    protected function send_mail($email_body) {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $message = "<b>Schedule Query:</b> {$this->query_display_name} <br/><br/>";
        $message .= $email_body;

        if(TCF_APP_ENV == 'PROD' && count($this->send_to_users)) {
            foreach($this->send_to_users as $user) {
                if($user)
                    $mail->addTo($user['email'], "{$user['first_name']} {$user['last_name']}");
            }
        } else {
            $mail->addTo("kevinrio@gmail.com", "Kevin Rio");
        }

        $mail->setFrom("noreply@rex3.com", "Scheduling Query");
        $mail->setSubject("Query report ready: {$this->query_display_name}");
        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function set_users_array($users_id_arr) {
        $usersClass = new Users();
        $users_arr = array();

        foreach($users_id_arr as $user_id) {
            if(!empty($user_id) && is_numeric($user_id)) {
                $user_ = $usersClass->fetchById($user_id);
                if($user_) $users_arr[$user_id] = $user_;
            }
        }

        return $users_arr;
    }
}

class QueryR1PostedIncompletePreviousComplete extends ScheduleQueries {
    public static $query_inc_r1_pg = "  SELECT
                                            pgm.*, m.sequence_no, pm.project_id, pr.code project_code
                                        FROM milestones m
                                        INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                        INNER JOIN projects pr ON pm.project_id = pr.id
                                        INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                        WHERE
                                            m.name='R1 Proofs'
                                            AND pgm.actual_date IS NULL
                                        ORDER BY
                                            pr.code";

    public function __construct($users_to_send) {
        $this->send_to_users = $users_to_send;
        $this->prepare();
        $subsetsClass = new Subsets();
        $this->query_display_name = 'R1 Posted incomplete, previous milestones ready';
        $res_inc_r1_pg = mysql_query(self::$query_inc_r1_pg);

        $r1_pub_ready_display = array();
        $email_body = '';

        while($r1pub_pgm = mysql_fetch_assoc($res_inc_r1_pg)) {
            if($r1pub_pgm['subset_id']) {
                $group_where = " AND pgm.subset_id={$r1pub_pgm['subset_id']} ";
                $group_type = 'subset';
            } else {
                $group_where = " AND pm.project_id={$r1pub_pgm['project_id']} AND pgm.board_number={$r1pub_pgm['board_number']} ";
                $group_type = 'board';
                $group_ident = $r1pub_pgm['board_number'];
            }

            $res_inc_seq = mysql_query("SELECT pgm.id
                                        FROM milestones m
                                        INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                        INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                        WHERE
                                            m.sequence_no < {$r1pub_pgm['sequence_no']}
                                            {$group_where}
                                            AND pgm.actual_date IS NULL");

            if(mysql_num_rows($res_inc_seq) == 0) {
                if($group_type == 'subset') {
                    $subset_o = $subsetsClass->fetchById($r1pub_pgm['subset_id']);
                    $group_ident = $subset_o['name'];
                    $r1pub_pgm['subset_o'] = $subset_o;
                }

                $r1pub_pgm['group_type'] = $group_type;

                $r1_pub_ready_display[$r1pub_pgm['project_code']][$group_ident][] = $r1pub_pgm;
            }
        }

        foreach($r1_pub_ready_display as $project_code => $disp) {
            $email_body .= "<u><b>{$project_code}</b></u> <br/><br/>";

            foreach($disp as $group_ident => $group) {
                foreach($group as $group_val) {
                    $prefix = ($group_val['group_type'] == 'subset') ? '' : 'Board: ';
                    $email_body .= "{$prefix}{$group_ident} <br/>";
                }
            }

            $email_body .= "<br/>";
        }

        $this->complete();
        $email_body .= "<br/><br/> Load time: {$this->time_seconds_to_load}s <br/>";
        $this->send_mail($email_body);
    }
}

// This class is optimized to just output the information in HTML format.
// It making it much faster than putting it into an array and iterating a second time
class QueryR1PostedIncompletePreviousCompleteForDisplay extends QueryR1PostedIncompletePreviousComplete {
    public $display = array();

    public function __construct() {
        $subsetsClass = new Subsets();

        $res_inc_r1_pg = mysql_query("  SELECT
                                            pgm.*,
                                            m.sequence_no,
                                            pm.project_id,
                                            pr.code project_code,
                                            CONCAT(SUBSTRING(u.first_name, 1, 1), '. ', u.last_name) coordinator_name
                                        FROM milestones m
                                        INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                        INNER JOIN projects pr ON pm.project_id = pr.id
                                        INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                        LEFT JOIN users u ON pr.production_coordinator = u.id
                                        WHERE
                                            m.name='R1 Proofs'
                                            AND pgm.actual_date IS NULL
                                            AND pgm.estimated_date IS NOT NULL
                                            AND pr.active = 1
                                            AND pr.shipped_product = 0
                                        ORDER BY
                                            pr.code");

        while($r1pub_pgm = mysql_fetch_assoc($res_inc_r1_pg)) {
            if($r1pub_pgm['subset_id']) {
                $group_where = " AND pgm.subset_id={$r1pub_pgm['subset_id']} ";
                $group_type = 'subset';
            } else {
                $group_where = " AND pm.project_id={$r1pub_pgm['project_id']} AND pgm.board_number={$r1pub_pgm['board_number']} ";
                $group_type = 'board';
            }

            $res_inc_seq = mysql_query("SELECT pgm.id
                                        FROM milestones m
                                        INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                        INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                        WHERE
                                            m.sequence_no < {$r1pub_pgm['sequence_no']}
                                            {$group_where}
                                            AND pgm.actual_date IS NULL");

            if(mysql_num_rows($res_inc_seq) == 0) {
                $composition_method_front = null;
                $composition_method_back = null;

                if($group_type == 'subset') {
                    $subset_o = $subsetsClass->fetchById($r1pub_pgm['subset_id']);
                    $group_display_name = $subset_o['name'];
                    $group_dash_link = "../Dashboard/DashSubsetDetails.php?subsetId={$subset_o['id']}";
                    $is_subset_dnc = $subset_o->all_dnc();
                    $composition_method_front = $subset_o->get_composition_method('front');
                    $composition_method_back = $subset_o->get_composition_method('back');

                    if($is_subset_dnc !== DNCStatus::NoDNC
                        || (($composition_method_front && $composition_method_front->method === 'Manual Design') && ($composition_method_back && $composition_method_back->method === 'Manual Design')))
                    {
                        $cards = null;
                    }
                    else
                    {
                        $cards = mysql_query("SELECT card_object, card_panel_code, card_panel_side
                                              FROM subset_status_summary_panel_side
                                              WHERE subset_id={$subset_o['id']}");
                    }
                } else {
                    $group_display_name = 'Board: ' . $r1pub_pgm['board_number'];
                    $group_dash_link = "../Dashboard/DashSubsetDetails.php?boardId={$r1pub_pgm['board_number']}&projectId={$r1pub_pgm['project_id']}&showByBoard=1";

                    $cards = mysql_query("  SELECT sss.card_object, sss.card_panel_code, sss.card_panel_side
                                            FROM projects pr
                                            INNER JOIN components co ON pr.id = co.project_id
                                            INNER JOIN subsets su ON co.id = su.component_id
                                            INNER JOIN cards ca ON su.id = ca.card_id
                                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                                            INNER JOIN subset_status_summary_panel_side sss ON cp.id = sss.card_panel_id
                                            WHERE
                                                pr.id = {$r1pub_pgm['project_id']}
                                                AND cp.board = {$r1pub_pgm['board_number']}
                                        ");
                }

                if($cards !== null && mysql_num_rows($cards)) {
                    $groups_ = array();
                    while($row_card = mysql_fetch_assoc($cards)) {
                        $group_pan_side_str = "{$row_card['card_panel_code']}-{$row_card['card_panel_side']}";

                        if ($row_card['card_panel_side'] === 'F'
                            && $composition_method_front
                            && $composition_method_front->method === 'Manual Design') {
                            continue;
                        } else if ($row_card['card_panel_side'] === 'B'
                            && $composition_method_back
                            && $composition_method_back->method === 'Manual Design') {
                            continue;
                        }

                        if(!isset($groups_[$group_pan_side_str])) {
                            $card_object = json_decode($row_card['card_object'], true);
                            if(!$card_object['active']) continue;
                            if(stripos($card_object['variable_count'], "Variables not setup") !== false) continue;
                            if($card_object['status'] == 'Pending Composition') {
                                $groups_[$group_pan_side_str] = array (
                                    'side' => $row_card['card_panel_side'],
                                    'panel_code' => $row_card['card_panel_code']
                                );
                            }
                        }
                    }

                    if(count($groups_)) {
                        foreach($groups_ as $group_str => $vv) {
                            if($group_type == 'subset') {
                                $sub_pan_side_images = CardImagesNoZ::fetchBySubset (
                                    $subset_o,
                                    array('code' => $r1pub_pgm['project_code']),
                                    $vv['side'],
                                    $vv['panel_code'],
                                    true,
                                    true
                                );
                            } else {
                                $sub_pan_side_images = CardImagesNoZ::fetchByBoard (
                                    array('code' => $r1pub_pgm['project_code']),
                                    $r1pub_pgm['board_number'],
                                    $vv['side'],
                                    $vv['panel_code'],
                                    true,
                                    true
                                );
                            }

                            $needs_crop = false;
                            $needs_pu = false;

                            if (mysql_num_rows($sub_pan_side_images) > 0) {
                                $allImageNames = array();

                                while($row_image = mysql_fetch_assoc($sub_pan_side_images)) {
                                    if (!in_array($row_image['image_name'], $allImageNames, true)) {
                                        $allImageNames[] = $row_image['image_name'];
                                    }

                                    if ($row_image['pickup_image'] && !in_array($row_image['pickup_image'], $allImageNames, true)) {
                                        $allImageNames[] = $row_image['pickup_image'];
                                    }
                                }

                                if (count($allImageNames)) {
                                    $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
                                    $cipGather->search();
                                }

                                mysql_data_seek($sub_pan_side_images, 0);
                            }

                            while($row_image = mysql_fetch_assoc($sub_pan_side_images)) {
                                $img = new CardImagesNoZ($row_image);
                                $img->set_essential_vars($r1pub_pgm['project_code'], array(), true, true);
                                $img->get_cropster_status();

                                if($img->needs_crop)
                                    $needs_crop = true;

                                if($img->is_pickup && $img->pickup_status_ == 'not_copied')
                                    $needs_pu = true;
                            }

                            if($needs_pu)
                                $pu_col = '<img class="frame_status_led" src="../ProofReviewCenter/img/redCircle.png">';
                            else
                                $pu_col = '<img class="frame_status_led" src="../ProofReviewCenter/img/greenCircle.png">';

                            if($needs_crop)
                                $crop_col = '<img class="frame_status_led" src="../ProofReviewCenter/img/redCircle.png">';
                            else
                                $crop_col = '<img class="frame_status_led" src="../ProofReviewCenter/img/greenCircle.png">';

                            echo "
                                <tr>
                                    <td>{$r1pub_pgm['project_code']}</td>
                                    <td>{$r1pub_pgm['coordinator_name']}</td>
                                    <td><a target='_blank' href='{$group_dash_link}'>{$group_display_name}-{$group_str}</a></td>
                                    <td>{$pu_col}</td>
                                    <td>{$crop_col}</td>
                                </tr>
                            ";
                        }
                    }
                }
            }
        }
    }
}

if(isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if(isset($_REQUEST['R1PostedIncompletePreviousComplete'])) {
        $users_to_send = ScheduleQueries::set_users_array(array($_REQUEST['user_id']));
        $query = new QueryR1PostedIncompletePreviousComplete($users_to_send);
    }
}

?>
