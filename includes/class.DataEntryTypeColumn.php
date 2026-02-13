<?php

class DataEntryTypeColumn {
    public $id;
    public $data_entry_type_id;
    public $column_name;

    public static $loaded_columns = array();
    public static $entry_col_name_cache = array();

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, $k))
                $this->{$k} = $v;
        }
    }

    public static function fetch_by_id($id) {
        if(isset(self::$loaded_columns[$id]))
            return self::$loaded_columns;

        $res = mysql_query("SELECT * FROM data_entry_type_columns
                            WHERE id={$id}");

        $col = array_shift(self::load_res($res));
        self::$loaded_columns[$id] = $col;

        return $col;
    }

    public static function fetch_by_column_name($nm, $use_cache = false) {
        if($use_cache && isset(self::$entry_col_name_cache[$nm]))
            return self::$entry_col_name_cache[$nm];

        $res = mysql_query("SELECT * FROM data_entry_type_columns
                            WHERE `column_name`='{$nm}'");

        $col = array_shift(self::load_res($res));

        if($use_cache)
            self::$entry_col_name_cache[$nm] = $col;

        return $col;
    }

    public static function load_res($res) {
        $a = array();
        while($row = mysql_fetch_assoc($res)) {
            $a[] = new DataEntryTypeColumn($row);
        }
        return $a;
    }
}

?>
