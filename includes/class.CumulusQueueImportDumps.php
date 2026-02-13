<?php

require_once('class.CumulusQueueImportDump.php');

class CumulusQueueImportDumps extends Zend_Db_Table_Abstract
{
    protected $_name = 'import_dump';
    protected $_rowClass = 'CumulusQueueImportDump';

    public function __construct($config = array())
    {
        $config['db'] = 'dbCumulusQueue';
        parent::__construct($config);
    }

    /**
     * @param $id
     * @return CumulusQueueImportDump
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function insert(array $data)
    {
        if (empty($data['date_modified'])) {
            $data['date_modified'] = date("Y-m-d H:i:s");
        }

        return parent::insert($data);
    }

    public function image_name($image_name)
    {
        return $this->fetchRow($this->select()->where('image_name = ?', $image_name));
    }

    public function update(array $data)
    {
        $where = $this->fetchAll($this->select()
            ->where('image_name = ?', $data['image_name'])
            ->where('action = ?', $data['action'])
            ->where('image_record_id = ?', $data['image_record_id'])
        );

        return parent::update($data, $where);
    }

    public function saveCropsterData(array $data)
    {
        $row = $this->fetchRow($this->select()
            ->where('image_name = ?', $data['image_name'])
            ->where('action = ?', $data['action'])
            ->where('image_record_id = ?', $data['image_record_id'])
        );

        // add a timestamp
        if (empty($data['date_modified'])) {
            $data['date_modified'] = date("Y-m-d H:i:s");
        }

        $this->insert($data);
    }

    public function saveCumulusThumb(array $data)
    {
        $row = $this->fetchRow($this->select()
            ->where('image_name = ?', $data['image_name'])
            ->where('action = ?', $data['action'])
            ->where('image_record_id = ?', $data['image_record_id'])
        );

        // add a timestamp
        if (empty($data['date_modified'])) {
            $data['date_modified'] = date("Y-m-d H:i:s");
        }

        $this->insert($data);
    }

    public function save(array $data)
    {
        $row = $this->fetchRow($this->select()
            ->where('image_name = ?', $data['image_name'])
            ->where('action = ?', $data['action'])
            ->where('image_record_id = ?', $data['image_record_id'])
        );

        // add a timestamp
        if (empty($data['date_modified'])) {
            $data['date_modified'] = date("Y-m-d H:i:s");
        }

        $this->insert($data);
    }
}
