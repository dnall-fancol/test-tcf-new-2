<?php
require_once('config.inc.php');

class ImageBillingOptions {
    public $subset_id;
    public $pickup_rollup_disable;
    public $count_each_effect;
    public $count_each_retouch_correction;
    public $effect_price;

    public function __construct($row) {
        $this->subset_id = $row['subset_id'];

        if(is_null($row['pickup_rollup_disable']))
            $this->pickup_rollup_disable = 1;
        else
            $this->pickup_rollup_disable = (!empty($row['pickup_rollup_disable'])) ? $row['pickup_rollup_disable'] : 0;

        if(is_null($row['count_each_effect']))
            $this->count_each_effect = 1;
        else
            $this->count_each_effect = (!empty($row['count_each_effect'])) ? 1 : 0;

        $this->count_each_retouch_correction = (is_null($row['count_each_retouch_correction']) || $row['count_each_retouch_correction']) ? 1 : 0;

        $this->effect_price = (!empty($row['effect_price'])) ? $row['effect_price'] : 0;
    }

    public function rollup_pickups() {
        if(empty($this->pickup_rollup_disable))
            return true;
        else
            return false;
    }

    public function get_checkbox($prop) {
        if(!empty($prop)) {
            return "<input checked='checked' type='checkbox' name='{$prop}'/>";
        } else {
            return "<input type='checkbox' name='{$prop}'/>";
        }
    }

    public function save() {
        $res = mysql_query("SELECT subset_id FROM image_billing_options WHERE subset_id={$this->subset_id}");
        if(mysql_num_rows($res) > 0)
            $this->update();
        else
            $this->insert();
    }

    public function insert() {
        mysql_query("INSERT INTO image_billing_options
                     SET
                        subset_id={$this->subset_id},
                        pickup_rollup_disable={$this->pickup_rollup_disable},
                        count_each_effect={$this->count_each_effect},
                        count_each_retouch_correction={$this->count_each_retouch_correction},
                        effect_price={$this->effect_price}");
    }

    public function update() {
        //echo "{$this->pickup_rollup_disable}-{$this->count_each_effect}-{$this->effect_price}-{$this->subset_id}";
        mysql_query("UPDATE image_billing_options
                     SET
                        pickup_rollup_disable={$this->pickup_rollup_disable},
                        count_each_effect={$this->count_each_effect},
                        count_each_retouch_correction={$this->count_each_retouch_correction},
                        effect_price={$this->effect_price}
                     WHERE subset_id={$this->subset_id}");
    }

    public static function get_image_billing_option($subset_id) {
        $res = mysql_query("SELECT * FROM image_billing_options WHERE subset_id={$subset_id}");
        $row = mysql_fetch_assoc($res);
        return new ImageBillingOptions($row);
    }
}

if(isset($_POST)) {
    if(isset($_POST['ibo'])) {
        $ibo = json_decode($_POST['ibo'], true);
        $ibo_ = new ImageBillingOptions($ibo);
        $ibo_->save();
    }
}
