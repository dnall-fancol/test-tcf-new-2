<?php

require_once('class.CardImageHistory.php');

class CardImageHistories extends TableBaseAbstract
{
    protected $_name = 'card_image_histories';
    protected $_rowClass = 'CardImageHistory';

    public function quickCreate($event,
                                $imageName,
                                $cardImageId = null,
                                $cardImageAssetId = null,
                                $log = null)
    {
        if ($log === null) {
            $log = new Zend_Db_Expr('NULL');
        } else {
            $log = json_encode($log);
        }

        return $this->insert(array(
            'event' => $event,
            'image_name' => $imageName,
            'card_image_id' => ($cardImageId === null) ? new Zend_Db_Expr('NULL') : $cardImageId,
            'card_image_asset_id' => ($cardImageAssetId === null) ? new Zend_Db_Expr('NULL') : $cardImageAssetId,
            'log' => $log,
        ));
    }

    public function insert(array $data)
    {
        $data['created_at'] = date("Y-m-d H:i:s");
        return parent::insert($data);
    }
}
