<?php

require_once('class.Cumulus_Queue_Action.php');

class Cumulus_Queue_Actions  extends Zend_Db_Table_Abstract{

	protected $_name = 'action_queue';
	protected $_rowClass = 'Cumulus_Queue_Action';

	public function __construct($config = array())
	{
		$config['db'] = 'dbCumulusQueue';
		parent::__construct($config);
	}
	
	public function fetchById($id){
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	

    public function insert(array $data){
        // add a timestamp
        if (empty($data['date_modified'])) {
            $data['date_modified'] = date("Y-m-d H:i:s", time());
        }
        return parent::insert($data);
    }
 
    
	public function image_name($image_name){
		return $this->fetchRow($this->select()->where('image_name = ?', $image_name));
	}
	

	public function update(array $data){
		//$where = $this->getAdapter()->quoteInto('bug_id = ?', 1234);
		$where = $this->fetchAll($this->select()
								->where('image_name = ?', $data['image_name'] )
								->where('action = ?', $data['action'] )
								->where('image_record_id = ?', $data['image_record_id'] )
							);
		return parent::update($data, $where);
	}
	public function saveCropsterData( array $data ){
		$row = $this->fetchRow($this->select()
								->where('image_name = ?', $data['image_name'] )
								->where('action = ?', $data['action'] )
								->where('image_record_id = ?', $data['image_record_id'] )
							);
							
		// add a timestamp
		if (empty($data['date_created'])) {
			$data['date_created'] = date("Y-m-d H:i:s", time());
		}
		$this->insert( $data );
	}
	public function saveCumulusThumb( array $data ){
		//error_reporting(E_ALL);
		$row = $this->fetchRow($this->select()
								->where('image_name = ?', $data['image_name'] )
								->where('action = ?', $data['action'] )
								->where('image_record_id = ?', $data['image_record_id'] )
							);
							
		// add a timestamp
		if (empty($data['date_created'])) {
			$data['date_created'] = date("Y-m-d H:i:s", time());
		}
		$this->insert( $data );
	}
	public function save( array $data ){
		//error_reporting(E_ALL);
		$row = $this->fetchRow($this->select()
								->where('image_name = ?', $data['image_name'] )
								->where('action = ?', $data['action'] )
								->where('image_record_id = ?', $data['image_record_id'] )
							);
							
		// add a timestamp
		if (empty($data['date_created'])) {
			$data['date_created'] = date("Y-m-d H:i:s", time());
		}
		$this->insert( $data );
	}
    
    
/*
	public function update(array $data, $where){
		// add a timestamp
//		if (empty($data['date_modified'])) {
//			$data['date_modified'] = time();
//		}
//		return parent::update($data, $where);
	}
*/




/*
id 
catalog_name 
image_name
image_ext
action 	
action_param_1 
last_message 
last_error 
date_created 
date_modified
 */
 
}


?>