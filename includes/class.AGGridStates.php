<?php

require_once('class.AGGridState.php');

class AGGridStates extends TableBaseAbstract
{
    protected $_name = 'ag_grid_states';
    protected $_rowClass = 'AGGridState';

    const INTERFACE_AL_BOARD = 'Active List Board';
    const INTERFACE_AL_TEAM = 'Active List Team';
    const INTERFACE_AL_ALL = 'Active List All';

    /**
     * @param int $id
     * @return AGGridState
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $id
     * @param string $interface
     * @return AGGridState
     */
    public function fetchByIdAndInterface($id, $interface)
    {
        return $this->fetchRow(
            $this->select()
                ->where('id = ?', $id)
                ->where('interface = ?', $interface)
        );
    }

    /**
     * @param int $userId
     * @param string $interface
     * @param string $name
     * @return AGGridState
     */
    public function fetchByUserInterfaceName($userId, $interface, $name)
    {
        $q = $this->select();
        $q->where('interface = ?', $interface);
        $q->where('name = ?', $name);

        if ($userId) {
            $q->where('user_id = ?', $userId);
        } else {
            $q->where('user_id IS NULL');
        }

        return $this->fetchRow($q);
    }

    /**
     * @param int $userId
     * @param string $interface
     * @return AGGridState[]
     */
    public function fetchGridStatesForList($userId, $interface)
    {
        return $this->fetchAll(
            $this->select()
                ->where("user_id is NULL OR user_id = ? OR shared = 1", $userId)
                ->where('interface = ?', $interface)
                ->order('name')
        );
    }
}
