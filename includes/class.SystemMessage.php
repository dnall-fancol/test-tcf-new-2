<?php

class SystemMessage
{
	public $id;
	public $title;
	public $message;
	public $date_added;
	public $date_updated;
	public $system_message_type_id;
	public $system_message_type_name;
	public $project_id;
	public $inDb = false;
	
	public function __construct($id = null, $title = null, $message = null, $date_added = null, $system_message_type_name = null, $project_id = 0)
	{
		if($id)
		{
			$res = mysql_query("SELECT * FROM messages_system WHERE id='{$id}' LIMIT 1");
			$row = mysql_fetch_assoc($res);
			foreach($row as $key => $val)
			{
				$this->{$key} = $val;
			}
			$this->inDb = true;
		}
		else
		{
			$this->title = $title;
			$this->message = mysql_real_escape_string($message); 
			$this->date_added = $date_added;
			$this->system_message_type_name = $system_message_type_name;
			$this->system_message_type_id = self::getSystemMessageTypeId($this->system_message_type_name);
			$this->project_id = $project_id;
			
			$this->checkIfSameMessageTypeInDb();
		}
	}
	
	public function checkIfSameMessageTypeInDb()
	{
		$res = mysql_query("SELECT id FROM messages_system 
							WHERE project_id='{$this->project_id}' 
							AND system_message_type_id='{$this->system_message_type_id}' 
							AND date(date_added)=CURDATE()
							LIMIT 1");
				
		if(mysql_num_rows($res) > 0)
		{
			$this->inDb = true;
			$row = mysql_fetch_assoc($res);
			$this->id = $row['id'];
		}
	}
	
	public static function getSystemMessageTypeId($typeName)
	{
		$res = mysql_query("SELECT id FROM system_message_types WHERE name='{$typeName}'");
		$row = mysql_fetch_assoc($res);
		return $row['id'];
	}
	
	public function saveSystemMessage()
	{
		if($this->inDb)
		{
			mysql_query("UPDATE messages_system SET title='{$this->title}', message='{$this->message}', date_added='{$this->date_added}', 
													system_message_type_id='{$this->system_message_type_id}', 
													system_message_type_name='{$this->system_message_type_name}', project_id='{$this->project_id}' WHERE id='{$this->id}'");
		}
		else
		{
			mysql_query("INSERT INTO messages_system 
						 SET title='{$this->title}', message='{$this->message}', date_added=NOW(), 
							 system_message_type_id='{$this->system_message_type_id}', project_id='{$this->project_id}'");
							
			$this->id = mysql_insert_id();
		}
	}
}

?>