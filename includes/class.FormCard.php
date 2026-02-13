<?php

/**
 * @property int $id
 * @property int $form_id
 * @property int $card_panel_id
 * @property string $card_panel_side
 * @property string $created_at
 * @property int $created_by_user_id
 * @property int $assigned_by_user_id
 * @property string $assigned_at
 * @property string $rotation
 * @property int $position
 */
class FormCard extends Zend_Db_Table_Row_Abstract
{
    protected $_form = null;
    public static $cpsCache = array();

    public function getForm()
    {
        if ($this->_form !== null) {
            return $this->_form;
        }

        $formsT = new Forms();
        $this->_form = $formsT->fetchById($this->form_id);
        return $this->_form;
    }

    public function getCardPanel()
    {
        $cardPanelsT = new CardPanels();
        return $cardPanelsT->fetchById($this->card_panel_id);
    }

    public function toArray()
    {
        $array = parent::toArray();

        if ($this->card_panel_id) {
            $cardPanel = $this->getCardPanel();

            if ($cardPanel) {
                $array['card_panel'] = $cardPanel->toArray();
                $card = $cardPanel->getCard();
                $array['card'] = $card->toArray();
                $array['subset'] = $card->getSubset()->toArray();
                $array['subset_panel'] = $cardPanel->getSubsetPanel()->toArray();
            }
        }

        return $array;
    }

    public function toGrid()
    {
        $array = parent::toArray();
        $array['card_panel_code'] = '';
        $array['subset_name'] = '';
        $array['topps_card_id'] = '';
        $array['subject_name'] = '';
        $array['proof_status'] = '';
        $array['orientation'] = '';
        $array['card_number'] = '';
        $array['date_published'] = '';
        $array['date_published_format'] = '';
        $array['date_checked_in'] = '';
        $array['date_checked_in_format'] = '';
        $array['file_name'] = '';
        $array['active'] = 1;
        $array['licensor'] = null;

        if ($this->card_panel_id) {
            $cpsUnqStr = "{$this->card_panel_id}_{$this->card_panel_side}";
            $cps = null;

            if (array_key_exists($cpsUnqStr, self::$cpsCache)) {
                $cps = self::$cpsCache[$cpsUnqStr];
            } else {
                $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    cp.id={$this->card_panel_id}
                                ");

                $panel = mysql_fetch_assoc($res);

                if ($panel) {
                    $panel['card_panel_side'] = $this->card_panel_side;
                    $cps = new CardPanelSide($panel, true, false, false);
                }

                self::$cpsCache[$cpsUnqStr] = $cps;
            }

            if ($cps) {
                $array['card_panel_code'] = $cps->card_panel_code;
                $array['subset_name'] = $cps->subset_name;
                $array['topps_card_id'] = $cps->topps_card_id;
                $array['subject_name'] = $cps->get_subject_for_printable_page();
                $array['proof_status'] = $cps->status_str;
                $array['orientation'] = $cps->orientation;
                $array['active'] = (int)$cps->card_active;
                $array['card_number'] = $cps->get_card_number_from_first_subject();

                if ($cps->latest_proof_set_page && !empty($cps->latest_proof_set_page['date_published'])) {
                    $array['date_published'] = $cps->latest_proof_set_page['date_published'];
                    $array['date_published_format'] = date("n/j H:i", strtotime($cps->latest_proof_set_page['date_published']));
                }

                if ($cps->latest_proof_set_page && !empty($cps->latest_proof_set_page['date_checked_in'])) {
                    $array['date_checked_in'] = $cps->latest_proof_set_page['date_checked_in'];
                    $array['date_checked_in_format'] = date("n/j H:i", strtotime($cps->latest_proof_set_page['date_checked_in']));
                }

                $panelCodeDisp = ($cps->card_panel_code === 'A' && $cps->card_type_name === 'Normal') ? '' : $cps->card_panel_code;
                $sideDisp = ($cps->card_panel_side === 'F') ? 'FR' : 'BK';
                $array['file_name'] = "{$cps->project_code}_{$cps->topps_card_id}{$panelCodeDisp}_{$sideDisp}";

                if ($cps->status_str !== 'Never proofed') {
                    $licensors = Licensor::fromCardPanelSides(array($cps));

                    if (count($licensors) && isset($licensors[0])) {
                        $array['licensor'] = $licensors[0]->proxyHttp();
                    }
                }
            }
        }

        return $array;
    }
}
