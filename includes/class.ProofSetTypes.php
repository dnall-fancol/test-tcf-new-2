<?php
require_once('class.ProofSetType.php');

class ProofSetTypes extends TableBaseAbstract
{
    protected $_name = 'proof_set_types';
    protected $_rowClass = 'ProofSetType';

    /**
     * @param $id
     * @return ProofSetType
     */
    public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('name = ?', $name));
	}
}
