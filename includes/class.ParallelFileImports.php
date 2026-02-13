<?php
require_once('class.ParallelFileImport.php');

class ParallelFileImports extends TableBaseAbstract
{
    protected $_name = 'parallel_file_imports';
    protected $_rowClass = 'ParallelFileImport';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByFilePath($file_path)
    {
        return $this->fetchRow($this->select()->where('file_path = ?', $file_path));
    }
}
