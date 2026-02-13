<?php

require_once('config.inc.php');
require_once('class.DataEntryTypeColumn.php');

class ColumnAliasMapping {
    public $id;
    public $subset_id;
    public $project_id;
    public $board_num;
    public $entry_type_column_id;
    public $alias;

    public $EntryTypeColumn;

    public static $subset_map_cache = array();
    public static $subset_column_map_cache = array();

    public static $sl_uploader_column_map = Array(
        'panel_code' => 'Panel ID', 'subject_number' => 'Subject Num', 'plate_number' => 'Plate Change ID',
        'card_number' => 'Card Number', 'team' => 'Team', 'position' => 'Position',
        'topps_card_id' => 'Card ID', 'first_name' => 'First Name', 'last_name' => 'Last Name',
        'card_title' => 'Card Title', 'form' => 'Form', 'orientation' => 'Orientation',
        'board' => 'Board', 'inactive' => 'Inactive', 'legal' => 'Legal', 'rex_var_1' => 'RexVar1',
        'rex_var_2' => 'RexVar2', 'rex_var_3' => 'RexVar3', 'rex_var_4' => 'RexVar4',
        'rex_var_5' => 'RexVar5', 'rex_var_6' => 'RexVar6', 'rex_var_7' => 'RexVar7',
        'rex_var_8' => 'RexVar8', 'rex_var_9' => 'RexVar9', 'rex_var_10' => 'RexVar10',
        'rex_var_11' => 'RexVar11', 'rex_var_12' => 'RexVar12', 'rex_var_13' => 'RexVar13',
        'rex_var_14' => 'RexVar14', 'rex_var_15' => 'RexVar15', 'rex_var_16' => 'RexVar16',
        'rex_var_17' => 'RexVar17', 'rex_var_18' => 'RexVar18', 'rex_var_19' => 'RexVar19',
        'rex_var_20' => 'RexVar20', 'rex_var_21' => 'RexVar21', 'rex_var_22' => 'RexVar22',
        'rex_var_23' => 'RexVar23', 'rex_var_24' => 'RexVar24', 'rex_var_25' => 'RexVar25',
        'pickup_image_front' => 'Pickup Image Front', 'pickup_image_back' => 'Pickup Image Back',
        'pickup_variable_front' => 'Pickup Variable Front', 'pickup_variable_back' => 'Pickup Variable Back',
        'pickup_card_front' => 'Pickup Card Front', 'pickup_card_back' => 'Pickup Card Back',
        'alternate' => 'Alternate', 'exclude_from_checklist' => 'Exclude From Checklist',
        'do_not_compose' => 'Do Not Compose', 'total_card_quantity' => 'Total Card Quantity',
        'subset' => 'Subset', 'sell_sheet_image' => 'Sell Sheet Image', 'box_image' => 'Box Image',
        'quantity_base' => 'Base',
        'quantity_parallel_1' => 'Parallel 1',
        'quantity_parallel_2' => 'Parallel 2',
        'quantity_parallel_3' => 'Parallel 3',
        'quantity_parallel_4' => 'Parallel 4',
        'quantity_parallel_5' => 'Parallel 5',
        'quantity_parallel_6' => 'Parallel 6',
        'quantity_parallel_7' => 'Parallel 7',
        'quantity_parallel_8' => 'Parallel 8',
        'quantity_parallel_9' => 'Parallel 9',
        'quantity_parallel_10' => 'Parallel 10',
        'quantity_parallel_11' => 'Parallel 11',
        'quantity_parallel_12' => 'Parallel 12',
        'quantity_parallel_13' => 'Parallel 13',
        'quantity_parallel_14' => 'Parallel 14',
        'quantity_parallel_15' => 'Parallel 15',
        'quantity_parallel_16' => 'Parallel 16',
        'quantity_parallel_17' => 'Parallel 17',
        'quantity_parallel_18' => 'Parallel 18',
        'quantity_parallel_19' => 'Parallel 19',
        'quantity_parallel_20' => 'Parallel 20',
        'quantity_parallel_21' => 'Parallel 21',
        'quantity_parallel_22' => 'Parallel 22',
        'quantity_parallel_23' => 'Parallel 23',
        'quantity_parallel_24' => 'Parallel 24',
        'quantity_parallel_25' => 'Parallel 25',
        'quantity_parallel_26' => 'Parallel 26',
        'quantity_parallel_27' => 'Parallel 27',
        'quantity_parallel_28' => 'Parallel 28',
        'quantity_parallel_29' => 'Parallel 29',
        'quantity_parallel_30' => 'Parallel 30',
        'quantity_parallel_31' => 'Parallel 31',
        'quantity_parallel_32' => 'Parallel 32',
        'quantity_parallel_33' => 'Parallel 33',
        'quantity_parallel_34' => 'Parallel 34',
        'quantity_parallel_35' => 'Parallel 35',
        'quantity_parallel_36' => 'Parallel 36',
        'quantity_parallel_37' => 'Parallel 37',
        'quantity_parallel_38' => 'Parallel 38',
        'quantity_parallel_39' => 'Parallel 39',
        'quantity_parallel_40' => 'Parallel 40',
        'quantity_parallel_41' => 'Parallel 41',
        'quantity_parallel_42' => 'Parallel 42',
        'quantity_parallel_43' => 'Parallel 43',
        'quantity_parallel_44' => 'Parallel 44',
        'quantity_parallel_45' => 'Parallel 45',
        'quantity_parallel_46' => 'Parallel 46',
        'quantity_parallel_47' => 'Parallel 47',
        'quantity_parallel_48' => 'Parallel 48',
        'quantity_parallel_49' => 'Parallel 49',
        'quantity_parallel_50' => 'Parallel 50',
        'quantity_parallel_51' => 'Parallel 51',
        'quantity_parallel_52' => 'Parallel 52',
        'quantity_parallel_53' => 'Parallel 53',
        'quantity_parallel_54' => 'Parallel 54',
        'quantity_parallel_55' => 'Parallel 55',
        'quantity_parallel_56' => 'Parallel 56',
        'quantity_parallel_57' => 'Parallel 57',
        'quantity_parallel_58' => 'Parallel 58',
        'quantity_parallel_59' => 'Parallel 59',
        'quantity_parallel_60' => 'Parallel 60',
        'quantity_1' => 'Quantity 1', 'quantity_2' => 'Quantity 2','quantity_3' => 'Quantity 3','quantity_4' => 'Quantity 4',
        'quantity_5' => 'Quantity 5','quantity_6' => 'Quantity 6','quantity_7' => 'Quantity 7','quantity_8' => 'Quantity 8',
        'quantity_9' => 'Quantity 9','quantity_10' => 'Quantity 10','quantity_11' => 'Quantity 11','quantity_12' => 'Quantity 12',
        'quantity_13' => 'Quantity 13','quantity_14' => 'Quantity 14','quantity_15' => 'Quantity 15',
        'quantity_16' => 'Quantity 16','quantity_17' => 'Quantity 17','quantity_18' => 'Quantity 18',
        'quantity_19' => 'Quantity 19','quantity_20' => 'Quantity 20',
        'alternate_quantity_1' => 'Alternate Quantity 1','alternate_quantity_2' => 'Alternate Quantity 2',
        'alternate_quantity_3' => 'Alternate Quantity 3','alternate_quantity_4' => 'Alternate Quantity 4',
        'alternate_quantity_5' => 'Alternate Quantity 5','alternate_quantity_6' => 'Alternate Quantity 6',
        'alternate_quantity_7' => 'Alternate Quantity 7','alternate_quantity_8' => 'Alternate Quantity 8',
        'alternate_quantity_9' => 'Alternate Quantity 9','alternate_quantity_10' => 'Alternate Quantity 10',
        'auto_total' => 'Auto Total', 'topps_subject_id' => 'Topps Subject ID', 'auto_type_id' => 'Auto Type',
        'relic_type_id' => 'Relic Type',
        'prospect' => 'Prospect',
        'multi_signer' => 'Multi-Signer',
        'sell_sheet' => 'Sell Sheet',
        'inscription' => 'Inscription',
        'inscription_detail' => 'Inscription Detail',
        'product_builder_json' => 'product_builder_json',
        'product_builder_has_autos' => 'product_builder_has_autos',
        'product_builder_has_relics' => 'product_builder_has_relics',
    );

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, $k))
                $this->{$k} = $v;
        }

        $this->EntryTypeColumn = DataEntryTypeColumn::fetch_by_id($this->entry_type_column_id);
    }

    public static function fetch_all_maps_by_group_ident($group_type, $group_ident, $use_cache = false) {
        $group_unq = "{$group_type}_{$group_ident}";

        if($use_cache && isset(self::$subset_map_cache[$group_unq]))
            return self::$subset_map_cache[$group_unq];

        if($group_type == 'subset')
          $where = " subset_id={$group_ident} ";
        else {
          $group_exp = explode("_", $group_ident);
          $where = " project_id={$group_exp[0]} AND board_num={$group_exp[1]} ";
        }

        $res = mysql_query("SELECT * FROM subset_column_aliases
                            WHERE {$where}");

        $maps = self::load_res($res);

        if($use_cache)
            self::$subset_map_cache[$group_unq] = $maps;

        return $maps;
    }

    public static function fetch_map_by_subset_id_column_name($subset_id, $column_name, $use_cache = false) {
        $unq_str = "{$subset_id}_{$column_name}";

        if($use_cache && isset(self::$subset_column_map_cache[$unq_str]))
            return self::$subset_column_map_cache[$unq_str];

        $res = mysql_query("SELECT sca.*
                            FROM subset_column_aliases sca
                            INNER JOIN data_entry_type_columns detc ON sca.entry_type_column_id = detc.id
                            WHERE
                                sca.subset_id={$subset_id}
                                AND detc.`column_name`='{$column_name}'");

        $map = array_shift(self::load_res($res));

        if($use_cache)
            self::$subset_column_map_cache[$unq_str] = $map;

        return $map;
    }

    public function save() {
        mysql_query("UPDATE subset_column_aliases
                     SET alias='{$this->alias}'
                     WHERE id={$this->id}");
    }

    public static function get_column_real_map($sl_column) {
        return array_search($sl_column, self::$sl_uploader_column_map);
    }

    public static function load_res($res) {
        $a = array();
        while($row = mysql_fetch_assoc($res)) {
            $a[] = new ColumnAliasMapping($row);
        }
        return $a;
    }

    public static function get_alias_for_col_arr($arr, $col) {
        foreach($arr as $map) {
            if($map->EntryTypeColumn->column_name == $col)
                return $map;
        }

        return null;
    }

    public static function delete_alias($id) {
        mysql_query("DELETE FROM subset_column_aliases
                     WHERE id={$id}");
    }

    public static function save_alias($subset_id, $entry_type_column_id, $alias, $group_type = 'subset') {
        if($group_type == 'subset') {
          $where_group_set = "  subset_id={$subset_id} ";
          $where_group_search = $where_group_set;
        } else {
          $group_exp = explode("_", $subset_id);
          $where_group_set = " project_id={$group_exp[0]}, board_num={$group_exp[1]} ";
          $where_group_search = " project_id={$group_exp[0]} AND board_num={$group_exp[1]} ";
        }

        $res = mysql_query("SELECT id FROM subset_column_aliases
                            WHERE
                                {$where_group_search}
                                AND entry_type_column_id={$entry_type_column_id}");

        $row = mysql_fetch_assoc($res);
        $alias = trim($alias);
        $alias_insert = mysql_real_escape_string($alias);

        if($alias == '' || empty($alias)) {
            if($row)
                self::delete_alias($row['id']);

            return;
        }

        if($row) {
            mysql_query("UPDATE subset_column_aliases
                         SET alias='{$alias_insert}'
                         WHERE id={$row['id']}");
        } else {
            mysql_query("INSERT INTO subset_column_aliases
                         SET
                             alias='{$alias_insert}',
                             {$where_group_set},
                             entry_type_column_id={$entry_type_column_id}");
        }
    }
}

if(isset($_POST)) {
    if(isset($_POST['save_alias'])) {
        if(isset($_POST['group_type']) && $_POST['group_type'] == 'board')
          $group_type = 'board';
        else
          $group_type = 'subset';

        ColumnAliasMapping::save_alias($_POST['subset_id'], $_POST['entry_type_column_id'], $_POST['alias'], $group_type);
    }
}

?>
