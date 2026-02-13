<?php

require_once('class.LicensorProofSetPage.php');

class LicensorProofSetPages extends TableBaseAbstract
{
    protected $_name = 'licensor_pages';
	protected $_rowClass = 'LicensorProofSetPage';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByLicensorProofSetId($licensorProofSetId)
	{
		return $this->fetchAll($this->select()->where('licensor_id = ?', $proofSetId));
	}
}
