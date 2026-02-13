<?php

require_once('class.Card.php');
require_once('class.CardPanels.php');
require_once('class.CardSubjects.php');
require_once('class.CumulusAssetRecords.php');
require_once('class.SubsetImages.php');

class CardImage extends Zend_Db_Table_Row_Abstract
{
	/***************************************
	No need to override the save function for the history table as
	it is already overridden by the table::update function
	***************************************/

    public $status = 'Not received';
    public $pickup_info_str = 'Not a pickup';
    public $rex_status = 'Not received';
    public $is_pickup = false;
    public $is_received = false;
    public $source_rex_status = '';
    public $subset = array();
    public $status_arr = array();
    public $cropster_status_str = '';
    public $source_subset = array();
    public $source_production_status = '';

    protected $pickup_status_ = 'not_copied';
    protected $pickup_image_obj = null;
    protected $get_source_subset = false;

    protected static $cars_table = null;
    protected static $card_images_table = null;

    public function build_dependent($get_source_subset = false) {
        $this->pickup_image = trim($this->pickup_image);
        if(!empty($this->pickup_image)) $this->is_pickup = true;
        if($this->is_pickup) {
            if($get_source_subset) $this->get_source_subset = true;
            $this->get_pickup_status();
        }
        $this->get_status();
        $this->get_source_subset();
        $this->get_source_production_status();
        unset($this->pickup_image_obj);
    }

    protected function get_status() {
        if(!empty($this->image_received)
            && $this->image_received != '0000-00-00 00:00:00') {
            $this->status = "Received";
            $this->rex_status = "Received";
            $this->is_received = true;

            if($this->is_pickup && $this->pickup_status_ == 'not_copied') {
                $this->status .= ' (Not copied)';
                $this->rex_status = "Not Picked up";
            }
        }

        $this->get_card_panel_production_info();
    }

    // ex: used when you have a pickup and want to show the source subset
    protected function get_subset() {
        $res = mysql_query("SELECT su.*
                            FROM subset_images si
                            INNER JOIN 	subset_panels sp ON si.subset_panel_id = sp.id
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            WHERE si.id={$this->subset_image_id}");

        $this->subset = mysql_fetch_assoc($res);
    }

	private $_cardSubject = null;

	public function getCardSubject() {
		if($this->_cardSubject === null) {
			$csT = new CardSubjects();
			$this->_cardSubject = $csT->fetchByCardPanelIdAndSubjectNumber($this->card_panel_id, $this->card_subject_number);
		}

		return $this->_cardSubject;
	}

    private $_cardSubjectViaSubsetImage = null;

    /**
     * @return CardSubject|null
     */
    public function getCardSubjectViaSubsetImage() {
        if($this->_cardSubjectViaSubsetImage === null) {
            if($subsetImage = $this->getSubsetImage()) {
                $csT = new CardSubjects();
                $this->_cardSubjectViaSubsetImage = $csT->fetchByCardPanelIdAndSubjectNumber($this->card_panel_id, $subsetImage->subject_number);
            }
        }

        return $this->_cardSubjectViaSubsetImage;
    }

    private $_subsetImage = null;

    public function getSubsetImage() {
        if($this->_subsetImage === null) {
            $csT = new SubsetImages();
            $this->_subsetImage = $csT->fetchById($this->subset_image_id);
        }

        return $this->_subsetImage;
    }

    public function isProjectActive() {
        $res = mysql_query("SELECT pr.active
            FROM card_panels cp
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subsets su ON ca.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            WHERE cp.id = {$this->card_panel_id}");
        $row = mysql_fetch_assoc($res);
        if($row && !$row['active']) return false;
        return true;
    }

    public function get_source_subset_name() {
        if($this->is_pickup && !empty($this->source_subset))
            return $this->source_subset['name'];
        else
            return '';
    }

    public function get_source_subset() {
        if($this->is_pickup && $this->pickup_image_obj) {
            $this->pickup_image_obj->get_subset();
            $this->source_subset = $this->pickup_image_obj->subset;
        }
    }

    protected function get_card_panel_production_info() {
        $res = mysql_query("SELECT *
                            FROM subset_status_summary_panel_side
                            WHERE
                                card_panel_id={$this->card_panel_id}
                                AND card_panel_side='{$this->card_panel_side}'");
        $row = mysql_fetch_assoc($res);
        $this->status_arr = json_decode($row['card_object'], true);
    }

    protected function get_source_production_status() {
        if($this->is_pickup && $this->pickup_image_obj && !empty($this->pickup_image_obj->status_arr))
            $this->source_production_status = $this->pickup_image_obj->status_arr['status'];
        else
            $this->source_production_status = '';
    }

    protected function get_pickup_status() {
        $pu_img_popup_link = "<span id='puimgpopup-{$this->pickup_image}' class='card_image_popup_display_image_name blue_img_link'>{$this->pickup_image}</span>";
        $this->source_rex_status = 'Not received';
        $is_copied = $this->is_image_pickup_copied();
        $this->get_pickup_from_obj();

        if($is_copied) {
            $this->pickup_info_str = "Has been pickedup - Source: {$pu_img_popup_link}";
            $this->pickup_status_ = 'copied';
        } else {
            $this->pickup_info_str = "Not pickedup yet - Source: {$pu_img_popup_link}";
            $this->pickup_status_ = 'not_copied';

            if($this->pickup_image_obj)
                $this->pickup_info_str .= " {$this->pickup_image_obj->status}";
            else
                $this->pickup_info_str .= " Not found in CF";
        }
    }

    protected function get_pickup_from_obj() {
        if(!self::$card_images_table) self::$card_images_table = new CardImages();
        if(!$this->pickup_image_obj) $this->pickup_image_obj = self::$card_images_table->fetchByImageName($this->pickup_image);

        if($this->pickup_image_obj) {
            $this->pickup_image_obj->build_dependent();
            $this->source_rex_status = $this->pickup_image_obj->rex_status;
        } else {
            return false;
        }

        return true;
    }

    // can currently only be used after build_dependent()
    public function get_cropster_status() {
        if(!empty($this->cropster_data)) {
            $this->cropster_status_str = 'Cropping Data Received';
            return;
        }

        if($this->is_pickup && !empty($this->is_pipped)) {
            $this->cropster_status_str = "PU Pip'd - Cropping Not Req";
            return;
        }

        if(!empty($this->hide_from_cropster)) {
            $this->cropster_status_str = 'Hidden';
            return;
        }

        if(!empty($this->status_arr) &&
            ($this->status_arr['status'] == 'DNC' || strtoupper($this->status_arr['status']) == 'DO NOT COMPOSE')) {
            $this->cropster_status_str = 'DNC - Cropping Not Req';
            return;
        }

        if(!empty($this->override_frame_name)) {
            $frame_name = $this->override_frame_name;
        } else {
            $sd = ($this->card_panel_side == 'F') ? 'front' : 'back';
            $res = mysql_query("SELECT
                                    IF((cp.orientation = 'V' OR cp.orientation = 'L'),
                                        sp.default_frame_{$sd}_vertical,
                                        sp.default_frame_{$sd}_horizontal
                                    ) AS `card_frame_name`
                                FROM card_panels cp
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                WHERE cp.id={$this->card_panel_id}");

            $row = mysql_fetch_assoc($res);
            $frame_name = $row['card_frame_name'];
        }

        $project_code = substr($this->image_name, 0, 6);
        if (!strlen(trim($frame_name))
                || !file_exists(PATH_CROPSTER_FRAMES . '\\' . $project_code . '\\' . $frame_name)) {
            $this->cropster_status_str = 'Cropping Req - No Frame';
            return;
        }

        if(($this->is_pickup && $this->pickup_status_ == 'copied') || (!$this->is_pickup && $this->is_received)) {
            $this->cropster_status_str = 'Cropping Req - Cropster Ready';
            return;
        }
    }

    // this function checks to see if THIS image, which is a pickup has been copied yet
    // it does not follow he actual pickup path to the source image
    // use get_pickup_from_obj() then build_dependent() for that
    public function is_image_pickup_copied() {
        if(!self::$cars_table) self::$cars_table = new CumulusAssetRecords('cumulus_mirror_topps_production');

        $cumulusAssetSelect = self::$cars_table->select()
                                   ->where(self::$cars_table->getColumnName('NameNoExt') . ' = ?', $this->image_name);

        if(self::$cars_table->fetchRow($cumulusAssetSelect))
            return true;
        else
            return false;
    }

	public function getCardImageName()
	{
		$query = "SELECT CONCAT(projects.code, '_', cards.topps_card_id, subset_panels.panel_code, card_images.card_panel_side, card_images.image_position)
				  AS card_image_name
				  FROM card_images
				  INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
				  INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
				  INNER JOIN cards ON cards.id = card_panels.card_id
				  INNER JOIN subsets ON subsets.id = cards.subset_id
				  INNER JOIN components ON components.id = subsets.component_id
				  INNER JOIN projects ON projects.id = components.project_id
				  WHERE card_images.id = '" . $this->id . "'";

		$row = $this->getTable()->getAdapter()->query($query)->fetch();

		if (!$row)
		{
			throw new Exception('Row not found for current image. (ID: ' . $this->id . ')');
		}

		return $row['card_image_name'];
	}

	public function setLockedForRetouching($lockStatus)
	{
		//normalize
		if ($lockStatus)
		{
			$lockStatus = 1;
		}
		else
		{
			$lockStatus = 0;
		}

		$this->locked_for_retouching = $lockStatus;
		$this->save();
	}

	public function setNeedsRecropping($bool)
	{
		if ($bool)
		{
			$this->locked_for_retouching = 0;
			$this->needs_recropping = 1;
			$this->save();
		}
		else
		{
			$this->needs_recropping = 0;
			$this->save();
		}
	}


	public function setNeedsRetouching($bool)
	{
		if ($bool)
		{
			$this->needs_retouching = 1;
			$this->save();
		}
		else
		{
			$this->needs_retouching = 0;
			$this->save();
		}
	}

	public function getCard()
	{
		static $card;

		if (!$card instanceof Card
			|| $card->id != $this->card_id)
		{
			$cardTable = new Cards();
			$card = $cardTable->fetchById($this->card_id);
		}

		return $card;
	}

	public function getCardFrameName()
	{
		if (strlen($this->override_frame_name))
		{
			return $this->override_frame_name;
		}

		$cardFrameName = '';
		$cardPanel = $this->getCardPanel();

		if (!$cardPanel)
		{
			throw new Exception('Error getting Card Panel.');
		}

		$subsetPanel = $cardPanel->getSubsetPanel();

		if (!$subsetPanel)
		{
			throw new Exception('Error getting Subset Panel.');
		}

		if ($this->card_panel_side == 'B')
		{
			if ($cardPanel->orientation == 'H' || $cardPanel->orientation == 'R')
			{
				$cardFrameName = $subsetPanel->default_frame_back_horizontal;
			}
			else
			{
				$cardFrameName = $subsetPanel->default_frame_back_vertical;
			}
		}
		else
		{
			if ($cardPanel->orientation == 'H' || $cardPanel->orientation == 'R')
			{
				$cardFrameName = $subsetPanel->default_frame_front_horizontal;
			}
			else
			{
				$cardFrameName = $subsetPanel->default_frame_front_vertical;
			}
		}

		return $cardFrameName;
	}


	public function getCardPanel()
	{
		$cardPanelsTable = new CardPanels();

		return $cardPanelsTable->fetchById($this->card_panel_id);
	}

    public function copyCropsterDataToCardImageAsset()
    {
        $assetsT = new CardImageAssets();

        $asset = $assetsT->fetchRow($assetsT->select()
            ->where('card_image_id = ?', $this->id)
            ->where('is_active_assignment = 1'));

        if ($asset) {
            if (!$this->cropster_data) {
                $asset->cropster_data = new Zend_Db_Expr('NULL');
            } else {
                $asset->cropster_data = $this->cropster_data;
            }

            $asset->save();
        }
    }
}
