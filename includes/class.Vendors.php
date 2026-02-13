<?php
require_once('class.Vendor.php');

class Vendors extends TableBaseAbstract
{
    protected $_name = 'vendors';
    protected $_rowClass = 'Vendor';

    private static $fetchByIdCache = array();

    /**
     * @param int $id
     * @param bool $useCache
     * @return Vendor|null
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache && isset(self::$fetchByIdCache[$id])) {
            return self::$fetchByIdCache[$id];
        }

        $vendor = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$fetchByIdCache[$id] = $vendor;
        }

        return $vendor;
    }

    public function fetchArrayOfAllCompanyNames()
    {
        $arr = array();
        $companies = $this->fetchAll($this->select()->order('company'));
        foreach ($companies as $cat) {
            $arr[] = $cat->company;
        }
        return $arr;
    }

    public function fetchAllRetouchingVendors()
    {
        return $this->fetchAll($this->select()->where('is_retoucher = 1')->order('company'));
    }

    public function fetchAllPrintVendors()
    {
        return $this->fetchAll($this->select()->where('is_printer = 1')->order('company'));
    }
}
