<?php
require_once('class.Users.php');
require_once('class.VariableTypes.php');
require_once('class.Subsets.php');

/**
 * @property int $subset_id
 * @property int $variable_type_id
 * @property bool $required
 * @property int $dt_updated
 * @property int $updated_by
 */
class SubsetCoarseVariableRequirement extends Zend_Db_Table_Row_Abstract
{
    private $user = null;
    private $variableType = null;
    private $subset = null;

    private static $usersClass = null;
    private static $variableTypesClass = null;
    private static $subsetsClass = null;

    /**
     * @return User
     */
    public function getUser()
    {
        if(!$this->user)
        {
            if(!self::$usersClass) self::$usersClass = new Users();
            $this->user = self::$usersClass->fetchById($this->updated_by);
        }
        return $this->user;
    }

    /**
     * @return VariableType
     */
    public function getVariableType()
    {
        if(!$this->variableType)
        {
            if(!self::$variableTypesClass) self::$variableTypesClass = new VariableTypes();
            $this->variableType = self::$variableTypesClass->fetchById($this->variable_type_id);
        }
        return $this->variableType;
    }

    /**
     * @return Subset
     */
    public function getSubset()
    {
        if(!$this->subset)
        {
            if(!self::$subsetsClass) self::$subsetsClass = new Subsets();
            $this->subset = self::$subsetsClass->fetchById($this->subset_id);
        }
        return $this->subset;
    }

    public function getUpdateAtDisplay($format = 'm/d/y')
    {
        return date($format, strtotime($this->dt_updated));
    }
}
