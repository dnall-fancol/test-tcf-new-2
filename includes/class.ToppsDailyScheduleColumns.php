<?php

require_once('class.ToppsDailyScheduleColumn.php');

class ToppsDailyScheduleColumns extends TableBaseAbstract
{
    protected $_name = 'topps_daily_schedule_columns';
    protected $_rowClass = 'ToppsDailyScheduleColumn';

    public static $idCache = array();

    public function fetchById($id, $use_cache = false)
    {
        if($use_cache === true)
        {
            if(isset(self::$idCache[$id]))
            {
                return self::$idCache[$id];
            }
            self::$idCache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
            return self::$idCache[$id];
        }
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    private static $nameCache = array();

    public function fetchByName($name, $use_cache = false)
    {
        if ($use_cache === true && array_key_exists($name, self::$nameCache)) {
            return self::$nameCache[$name];
        }

        $row = $this->fetchRow($this->select()->where('name = ?', $name));

        if ($use_cache === true) {
            self::$nameCache[$name] = $row;
        }

        return $row;
    }

    public function fetchCols()
    {
        return $this->fetchAll(
            $this->select()->order('table_column_order ASC')
        );
    }
}