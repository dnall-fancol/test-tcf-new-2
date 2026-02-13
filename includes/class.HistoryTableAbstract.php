<?php

abstract class HistoryTableAbstract extends TableBaseAbstract
{
	//override insert function to write inserted data to history table
	public function insert(Array $data)
	{
		//make sure a history table has been defined
		if (empty($this->_historyTable))
		{
			throw new Exception('Property must be defined: $_historyTable');
		}
	
		//make sure a history key has been defined
		if (empty($this->_historyKey))
		{
			throw new Exception('Property must be defined: $_historyKey');
		}
	
		$newKey = NULL;	//return value based on parent insert method
		
		//begin transaction
		$isActiveTransaction = FALSE;
		try
		{
			$this->getAdapter()->beginTransaction();
		}
		catch(Exception $e)
		{
			if($e->getMessage() == "There is already an active transaction")
			{
				$isActiveTransaction = TRUE;
			}
			else
			{
				throw $e;
			}
		}
		
		
		try
		{
			//instantiate hsitory table class
			$his = new Zend_Db_Table($this->_historyTable);

			//add new key to return value and history key data value
			$newKey = $data[$this->_historyKey] = parent::insert($data);
			
			//insert
			$his->insert($data);
			
			//commit
			if(!$isActiveTransaction)
			{
				$this->getAdapter()->commit();
			}
		}
		catch (Exception $e)
		{
			//rollback and throw exception
			if(!$isActiveTransaction)
			{
				$this->getAdapter()->rollback();
			}
			throw $e;
		}
		
		//return new pkey created by parent method
		return $newKey;
	}


	//override update function to write updated data to history table
	public function update(Array $data, $where)
	{
		//make sure a history table has been defined
		if (empty($this->_historyTable))
		{
			throw new Exception('Property must be defined: $_historyTable');
		}
	
		//make sure a history key has been defined
		if (empty($this->_historyKey))
		{
			throw new Exception('Property must be defined: $_historyKey');
		}
	
		$numRowsUpdated = 0;	//return value based on parent update method
		$his = NULL;	//history table class - instantiated below only if needed
		
		//begin transaction
		$isActiveTransaction = FALSE;
		try
		{
			$this->getAdapter()->beginTransaction();
		}
		catch(Exception $e)
		{
			if($e->getMessage() == "There is already an active transaction")
			{
				$isActiveTransaction = TRUE;
			}
			else
			{
				throw $e;
			}
		}

		try
		{
			//get the rows to update
			$rowsToUpdate = $this->fetchAll($where)->toArray();
			
			//if any piece of data will change on the row then add the row to the history table
			foreach ($rowsToUpdate as $row)
			{
				foreach ($data as $key => $val)
				{
					if (isset($row[$key]) && $row[$key] != $val)
					{
						//only instantiate the history class if we have to
						if (!$his instanceof Zend_Db_Table)
						{
							$his = new Zend_Db_Table($this->_historyTable);
						}
						
						//merge the data to insert into history
						$row = array_merge($row, $data);
						//set the history key to the current key
						$row[$this->_historyKey] = $row[$this->_primary[1]];
						//unset the current key so as not to clash with the history key
						unset($row[$this->_primary[1]]);
						//unset dt_updated if set, or else the original insert/update time will be used 
						if (isset($row['dt_updated']))
						{
							unset($row['dt_updated']);
						}
						//insert the row
						$his->insert($row);
						//skip the rest of the row
						continue 2;
					}
				}
			}
			
			//call the parent method and store the result to be returned
			$numRowsUpdated = parent::update($data, $where);

			//commit
			if(!$isActiveTransaction)
			{
				$this->getAdapter()->commit();	
			}
		}
		catch (Exception $e)
		{
			//rollback and thro exception
			if(!$isActiveTransaction)
			{
				$this->getAdapter()->rollback();
			}
			throw $e;
		}
		
		//return the number of rows updated by parent methoid
		return $numRowsUpdated;
	}
	

}


?>