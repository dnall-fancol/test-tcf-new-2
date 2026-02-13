<?php
require_once('class.CardPanel.php');
require_once('class.SubsetPanels.php');
require_once('class.CardSubjects.php');
require_once('class.Cards.php');
require_once('class.Subsets.php');

if (defined('CLI') && CLI)
    require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.CardPanelSide.php');
else
    require_once('../ProofReviewCenter/class.CardPanelSide.php');

class CardPanels extends TableBaseAbstract
{
    protected $_name = 'card_panels';
    protected $_rowClass = 'CardPanel';

    public static $idCache = array();

    /**
     * @param int $id
     * @param bool $use_cache
     *
     * @return CardPanel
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

    /**
     * @param int $cardId
     * @param int $subPanelId
     * @return CardPanel|null
     */
    public function fetchByCardIdAndSubPanelId($cardId, $subPanelId)
    {
        return $this->fetchRow($this->select()->where('card_id = ?', $cardId)
            ->where('subset_panel_id = ?', $subPanelId));
    }

    public function fetchByCardId($id)
    {
        return $this->fetchAll($this->select()->where('card_id = ?', $id));
    }

    public function fetchBySubsetPanelId($id, $fileter_dnc = false)
    {
        $select = $this->getAdapter()->select()
            ->from('card_panels')
            ->join('cards', 'cards.id=card_panels.card_id', array())
            ->where('cards.active = ?', 1)
            ->where('card_panels.subset_panel_id = ?', $id);

        if ($fileter_dnc) {
            $select->where("cards.do_not_compose = ''");
        }

        return $this->getAdapter()->fetchAll($select);
    }

    public function getCardPanelReturnedStatus($subset_panel_id, $board_no = NULL, &$is_all_approved = false,
                                               $side = 'F', $r_version = 1, &$num_supplied, &$num_required)
    {
        $R1_returned = FALSE;
        $returned_count = 0;
        $total_count = 0;
        $cardPanels = $this->fetchBySubsetPanelId($subset_panel_id, true);
        $approved_count = 0;

        if (count($cardPanels) > 0) {
            foreach ($cardPanels as $cardPanel) {
                if ($board_no === NULL) {
                    $total_count++;
                    $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);

                    if ($cardPanelSide->composed) {
                        $cardPanelSide->get_all_cps_proof_pages_and_sets();
                        $proof_set = $cardPanelSide->get_specific_proof_round($r_version, true);

                        if (($cardPanelSide->status === 'A' || $cardPanelSide->status_on_last_returned_ps() === 'A') ||
                            ($proof_set && $proof_set->is_returned) ||
                            ($cardPanelSide->get_latest_version_number(true) >= intval($r_version))) {
                            $R1_returned = TRUE;
                            $returned_count++;
                        }

                        if ($cardPanelSide->status === 'A') {
                            $approved_count++;
                        }
                    }
                } else {
                    if ($board_no == $cardPanel["board"]) {
                        $total_count++;
                        $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);

                        if ($cardPanelSide->composed) {
                            $cardPanelSide->get_all_cps_proof_pages_and_sets();
                            $proof_set = $cardPanelSide->get_specific_proof_round($r_version, true);
                            if (($cardPanelSide->status === 'A' || $cardPanelSide->status_on_last_returned_ps() === 'A') ||
                                ($proof_set && $proof_set->is_returned) ||
                                ($cardPanelSide->get_latest_version_number(true) >= intval($r_version))) {
                                $R1_returned = TRUE;
                                $returned_count++;
                            }

                            if ($cardPanelSide->status === 'A') {
                                $approved_count++;
                            }
                        }
                    }
                }
            }
        } else {
            return "Card Panels not defined";
        }

        $num_required += $total_count;
        $num_supplied += $returned_count;

        if ($R1_returned) {
            if ($approved_count == $total_count) {
                $is_all_approved = true;
            }

            return round((100 * $returned_count) / $total_count);
        }

        return "Not Returned";
    }

    public function getCardPanelR2Status($called_for, $subset_panel_id, $board_no = NULL,
                                         $side = 'F', $project_id = null,
                                         &$num_supplied, &$num_required, $r_version = 2)
    {
        $subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
        $project_object = MilestoneResolutionFunctions::gProject($project_id);
        $required = 0;
        $supplied = 0;
        $percentage = 0;

        if ($called_for === 'subset_board') {
            $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('subset_board', "{$subsetPanelDetails['subset_id']}_{$board_no}", $subsetPanelDetails->panel_code, $side, $project_object->id, true, true);
        } else if ($board_no && $project_id) {
            $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('board', $board_no, $subsetPanelDetails->panel_code, $side, $project_object->id, true, true);
        } else {
            $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('subset', $subsetPanelDetails['subset_id'], $subsetPanelDetails->panel_code, $side, $project_object->id, true, true);
        }

        foreach ($card_panel_sides as $cps) {
            $cps->get_all_cps_proof_pages_and_sets();
            $required++;

            if ($cps->status === 'A') {
                $supplied++;
            } else {
                foreach ($cps->all_proof_set_pages as $all_psp) {
                    if ($all_psp['proof_set']->version >= $r_version) {
                        $supplied++;
                        break;
                    }
                }
            }
        }

        $num_supplied += $supplied;
        $num_required += $required;

        if ($required > 0) {
            $percentage = round((100 * $supplied) / ($required));
        }

        return $percentage;
    }

    public function getCardPanelR1Status($subset_panel_id, $board_no = NULL,
                                         $side = 'F', &$num_supplied, &$num_required)
    {
        $R1_published = FALSE;
        $published_count = 0;
        $total_count = 0;
        $cardPanels = $this->fetchBySubsetPanelId($subset_panel_id, true);

        if (count($cardPanels) > 0) {
            foreach ($cardPanels as $cardPanel) {
                if ($board_no === NULL) {
                    $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);
                    $total_count++;

                    if ($cardPanelSide->composed) {
                        $R1_published = TRUE;
                        $published_count++;
                    }
                } else {
                    if ($board_no == $cardPanel["board"]) {
                        $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);
                        $total_count++;

                        if ($cardPanelSide->composed) {
                            $R1_published = TRUE;
                            $published_count++;
                        }
                    }
                }
            }
        } else {
            return "Card Panels not defined";
        }

        $num_required += $total_count;
        $num_supplied += $published_count;

        if ($R1_published) {
            return round((100 * $published_count) / $total_count);
        }

        return "Not Published";
    }

    public function getBoardFrontR2Status($project_id, $board_no, $subset_panel_id)
    {
        $total_count = array('F' => 0, 'B' => 0); // no of cards not approved in R1 = no of cards rejected in r1 + no of cards added after R1
        $total_shown_R2 = array('F' => 0, 'B' => 0);
        $cps_rej_in_r1 = array();
        $cps_in_r1 = array();
        $projectsClass = new Projects();
        $projectDetails = $projectsClass->fetchById($project_id);
        $subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
        $proofs = Proof::get_proofs_by_group($projectDetails["code"], $subsetPanelDetails["panel_code"], "F", "board", $board_no, FALSE);
        foreach ($proofs as $proof) {
            if ($proof->version == 1 || $proof->version == 2) {
                $proof->get_pages();
            }
            if ($proof->version == 1) {
                foreach ($proof->pages as $page) {
                    $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side'], true, true);
                    if (!$cps->card_active) {
                        continue;
                    }
                    $unq_str = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
                    if ($page['status'] == 'R') {
                        $cps_rej_in_r1[$unq_str] = true;
                    }
                    $cps_in_r1[$unq_str] = true;
                }
            } else if ($proof->version == 2) {
                $total_shown_R2['F'] = $proof->num_cps;
                foreach ($proof->pages as $page) {
                    $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side'], true, true);
                    if (!$cps->card_active) {
                        continue;
                    }
                    $unq_str = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
                    // cps that were rejected on R1 and shown again
                    if (isset($cps_rej_in_r1[$unq_str])) {
                        $total_count['F']++;
                    }
                    // cps that were not shown on R1 and are new
                    if (!isset($cps_in_r1[$unq_str])) {
                        $total_count['F']++;
                    }
                }
            }
        }
        $percentage = 0;
        if ($total_count['F'] > 0) {
            $percentage = round((100 * $total_shown_R2['F']) / ($total_count['F']));
        }
        return $percentage;
    }

    public function getBoardBackR2Status($project_id, $board_no, $subset_panel_id)
    {
        $total_count = array('F' => 0, 'B' => 0); // no of cards not approved in R1 = no of cards rejected in r1 + no of cards added after R1
        $total_shown_R2 = array('F' => 0, 'B' => 0);
        $cps_rej_in_r1 = array();
        $cps_in_r1 = array();
        $projectsClass = new Projects();
        $projectDetails = $projectsClass->fetchById($project_id);
        $subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
        $proofs = Proof::get_proofs_by_group($projectDetails["code"], $subsetPanelDetails["panel_code"], "B", "board", $board_no, FALSE);
        foreach ($proofs as $proof) {
            if ($proof->version == 1 || $proof->version == 2) {
                $proof->get_pages();
            }
            if ($proof->version == 1) {
                foreach ($proof->pages as $page) {
                    $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side'], true, true);
                    if (!$cps->card_active) {
                        continue;
                    }
                    $unq_str = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
                    if ($page['status'] == 'R') {
                        $cps_rej_in_r1[$unq_str] = true;
                    }
                    $cps_in_r1[$unq_str] = true;
                }
            } else if ($proof->version == 2) {
                $total_shown_R2['B'] = $proof->num_cps;
                foreach ($proof->pages as $page) {
                    $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side'], true, true);
                    if (!$cps->card_active) {
                        continue;
                    }
                    $unq_str = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
                    // cps that were rejected on R1 and shown again
                    if (isset($cps_rej_in_r1[$unq_str])) {
                        $total_count['B']++;
                    }
                    // cps that were not shown on R1 and are new
                    if (!isset($cps_in_r1[$unq_str])) {
                        $total_count['B']++;
                    }
                }
            }
        }
        $percentage = 0;
        if ($total_count['B'] > 0) {
            $percentage = round((100 * $total_shown_R2['B']) / ($total_count['B']));
        }
        return $percentage;
    }

    public function getCardPanelR1ImposedPublishedStatus($subset_panel_id,
                                                         $board_no = NULL,
                                                         $side = 'F',
                                                         &$num_supplied,
                                                         &$num_required,
                                                         $round = 1)
    {
        $R1_published = FALSE;
        $published_count = 0;
        $total_count = 0;
        $cardPanels = $this->fetchBySubsetPanelId($subset_panel_id, true);

        if (count($cardPanels) > 0) {
            foreach ($cardPanels as $cardPanel) {
                if ($board_no === NULL) {
                    $total_count++;
                    $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);

                    if ($cardPanelSide->composed) {
                        $cardPanelSide->get_all_cps_proof_pages_and_sets();

                        if (($cardPanelSide->status === 'A' && $cardPanelSide->shown_on_imposition()) || $cardPanelSide->shown_on_imposition($round, false, true)) {
                            $R1_published = TRUE;
                            $published_count++;
                        } else {
                            continue;
                        }
                    }
                } else {
                    if ($board_no == $cardPanel["board"]) {
                        $total_count++;
                        $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);

                        if ($cardPanelSide->composed) {
                            $cardPanelSide->get_all_cps_proof_pages_and_sets();

                            if (($cardPanelSide->status === 'A' && $cardPanelSide->shown_on_imposition()) || $cardPanelSide->shown_on_imposition($round, false, true)) {
                                $R1_published = TRUE;
                                $published_count++;
                            } else {
                                continue;
                            }
                        }
                    }
                }
            }
        } else {
            return "Card Panels not defined";
        }

        $num_supplied += $published_count;
        $num_required += $total_count;

        if ($R1_published) {
            return round((100 * $published_count) / $total_count);
        }

        return "Imposed Proof Not Published";
    }

    public function getCardPanelImposedReturnedStatus($subset_panel_id, $board_no = NULL, $side = 'F', &$num_supplied, &$num_required, $round = 1)
    {
        $returned = FALSE;
        $published_count = 0;
        $total_count = 0;
        $cardPanels = $this->fetchBySubsetPanelId($subset_panel_id, true);

        if (count($cardPanels) > 0) {
            foreach ($cardPanels as $cardPanel) {
                if ($board_no === NULL) {
                    $total_count++;
                    $cardPanelSide = CardPanelSide::get_card_panel_side($cardPanel["id"], $side, true, true);

                    if ($cardPanelSide->composed) {
                        $cardPanelSide->get_all_cps_proof_pages_and_sets();
                        if (($cardPanelSide->status === 'A' && $cardPanelSide->shown_on_imposition(false, false, false, true)) || $cardPanelSide->shown_on_imposition($round, false, true, true)) {
                            $returned = TRUE;
                            $published_count++;
                        } else {
                            continue;
                        }
                    }
                }
            }
        } else {
            return "Card Panels not defined";
        }
        $num_supplied += $published_count;
        $num_required += $total_count;
        if ($returned) {
            return round((100 * $published_count) / $total_count);
        } else {
            return "Imposed Proof Not Returned";
        }
    }

    public function getProjectCodeBycardPanelId($cardPanelId)
    {

        if (!is_numeric($cardPanelId)) {
            throw new Exception('Missing parameter: cardPanelId');
        }

        $select = $this->getAdapter()->select()
            ->from('card_panels', 'subset_panel_id')
            ->where('card_panels.id = ?', $cardPanelId)
            ->join('subset_panels', 'subset_panels.id=card_panels.subset_panel_id', array('subset_id'))
            ->join('subsets', 'subsets.id=subset_panels.subset_id', array('component_id'))
            ->join('components', 'components.id=subsets.component_id', array('project_id'))
            ->join('projects', 'projects.id=components.project_id', array('code'));

        $result = $this->getAdapter()->fetchRow($select);

        return $result;
    }

    public function fetchByBoard($projectId, $board, $excludeInactive = false, $exlcudeDoNotCompose = false)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';
        $exlcudeDoNotCompose = ($exlcudeDoNotCompose) ? ' AND ca.do_not_compose="" ' : '';

        return mysql_query("SELECT cp.*, ca.topps_card_id , sp.panel_code
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON sp.id = cp.subset_panel_id
                            WHERE
                                pr.id={$projectId}
                                AND cp.board={$board}
                                {$excludeInactive}
                                {$exlcudeDoNotCompose}
                            ORDER BY ca.topps_card_id");
    }

    public function fetchBySubset($subset_id, $excludeInactive = false, $exlcudeDoNotCompose = false)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';
        $exlcudeDoNotCompose = ($exlcudeDoNotCompose) ? ' AND ca.do_not_compose="" ' : '';

        return mysql_query("SELECT cp.*, ca.topps_card_id , sp.panel_code
                            FROM subsets su
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON sp.id = cp.subset_panel_id
                            WHERE
                                su.id={$subset_id}
                                {$excludeInactive}
                                {$exlcudeDoNotCompose}
                            ORDER BY ca.topps_card_id");
    }
}

?>