<?php

require_once('class.X3ProjectExportFile.php');

class X3ProjectExportFiles extends TableBaseAbstract
{
    protected $_name = 'x3_project_export_files';
    protected $_rowClass = 'X3ProjectExportFile';

    /**
     * @param int $id
     * @return X3ProjectExportFile
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return X3ProjectExportFile
     */
    public function fetchNextCron()
    {
        return $this->fetchRow(
            $this->select()
                ->where('started_at IS NULL')
                ->order('created_at ASC')
        );
    }

    /**
     * @param int $num
     * @return X3ProjectExportFile[]
     */
    public function fetchLatest($num)
    {
        return $this->fetchAll(
            $this->select()
                ->order(array(
                    'created_at DESC',
                    'id DESC',
                ))
                ->limit($num)
        );
    }
}
