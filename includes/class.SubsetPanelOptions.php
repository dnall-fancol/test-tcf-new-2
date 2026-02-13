<?php

require_once('class.SubsetPanelOption.php');
require_once('class.SubsetPanel.php');
require_once('class.Subsets.php');
require_once('class.CardPanelOptionGetters.php');
require_once('class.CardPanelOptionSetters.php');
require_once('class.CardPanelOptionLists.php');

class SubsetPanelOptions extends TableBaseAbstract {
    protected $_name = 'subset_panel_options';
    protected $_rowClass = 'SubsetPanelOption';

    public function fetchById($id){
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchBySubsetPanelIdAndSide($subsetPanelId, $side){

        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subsetPanelId)
                                               ->where('card_panel_side = ?', $side));
    }

    public function fetchBySubsetPanelId($subsetPanelId){
        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subsetPanelId));
    }

    public function fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, $side ){
        return $this->fetchAll($this->select()->where('subset_panel_id = ?',      $subsetPanelId)
                                               ->where('card_panel_option_id = ?', $cardPanelOptionId)
                                               ->where('card_panel_side = ?',      $side));
    }

    public function getColumnsForOSLE($subset_id) {
        $subsetPanelsTable = new SubsetPanels();
        $subset_panels = $subsetPanelsTable->fetchPanelsBySubsetId($subset_id, 'panel_code');
        $needed_columns = array();

        foreach($subset_panels as $subset_panel) {
            $subset_panel_options = $this->fetchBySubsetPanelId($subset_panel->id);

            foreach($subset_panel_options as $subset_panel_option) {

                $list = $subset_panel_option->get_list();
                $card_panel_option = $subset_panel_option->get_card_panel_option();

                $possibilities = ',' . $subset_panel->panel_code . ':::' . $list->label;

                if($card_panel_option && $card_panel_option->label != 'Orientation') {
                    if(!isset($needed_columns["{$card_panel_option->id}_{$subset_panel_option->card_panel_side}"])) {
                        $needed_columns["{$card_panel_option->id}_{$subset_panel_option->card_panel_side}"] = array(
                            'subset_panel_option' => $card_panel_option->label,
                            'side' => $subset_panel_option->card_panel_side,
                            'card_panel_option_id' => $card_panel_option->id,
                            'options' => $possibilities,
                            'card_panel_option' => $card_panel_option,
                            'subset_panel' => $subset_panel
                        );
                    } else {
                        $needed_columns["{$card_panel_option->id}_{$subset_panel_option->card_panel_side}"]['options'] .=
                            $possibilities;
                    }

                }
            }
        }

        return $needed_columns;
    }

    public function fetchXMLByCardPanel( $cardPanel ) {
        $cardPanelOptionGetters = new CardPanelOptionGetters( );
        $xml = new xmlWriter();
        $xml->openMemory();
        $xml->writeRaw( $cardPanelOptionGetters->callGetter( $cardPanel ) );
        return $xml->outputMemory();
    }

    public static function xmlencode($value){
        $value = str_replace('&', '&amp;', $value);
        $value = str_replace('<', '&lt;', $value);
        $value = str_replace('>', '&gt;', $value);
        $value = str_replace('"', '&quot;', $value);
        $value = str_replace("'", '&apos;', $value);
        return $value;
    }

    public static function displayError($error){
        header('Content-type: text/xml');
        header('Pragma: no-cache');
        echo CardPanelOptions::getErrorXML($error);
        exit;
    }

    public static function getErrorXML($error){
        return "<?xml version=\"1.0\" encoding=\"UTF-8\" ?><root><error>1</error><message>" . CardPanelOptions::xmlencode($error) . "</message></root>";
    }
}

?>