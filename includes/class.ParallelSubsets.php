<?php
require_once('class.ParallelSubset.php');
require_once('class.ParallelTypes.php');
require_once('class.ParallelSubsetNotes.php');

class ParallelSubsets extends TableBaseAbstract
{
    protected $_name = 'parallel_subsets';
    protected $_rowClass = 'ParallelSubset';

    public static $idCache = array();

    /**
     * @param int $id
     * @param bool $use_cache
     * @return ParallelSubset
     */
    public function fetchById($id, $use_cache = false)
    {
        if($use_cache === true)
        {
            if(isset(self::$idCache[$id]))
            {
                return self::$idCache[$id];
            }
            self::$idCache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
            return self::$idCache[$id];
        }
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $subset_id
     * @return ParallelSubset[]
     */
    public function fetchBySubsetId($subset_id)
    {
        $sel = $this->select()
                    ->from('parallel_subsets')
                    ->join('parallel_types', 'parallel_subsets.parallel_type_id = parallel_types.id', array())
                    ->where('parallel_subsets.subset_id = ?', $subset_id)
                    ->order(array("parallel_subsets.priority DESC", 'parallel_subsets.num_parallels DESC', "parallel_types.name ASC"));
        return $this->fetchAll($sel);
    }

	/**
	 * @param $subset_id
	 * @param $parallel_type_id
	 *
	 * @return ParallelSubset
	 */
    public function fetchBySubsetIdAndParallelTypeId($subset_id, $parallel_type_id)
    {
        return $this->fetchRow(
            $this->select()
                ->where('subset_id = ?', $subset_id)
                ->where('parallel_type_id = ?', $parallel_type_id)
        );
    }

    public function fetchParallelSubsetSubsetId($parallelSubsetId)
    {
        $res = mysql_query("SELECT subset_id FROM parallel_subsets WHERE id = ".$parallelSubsetId);
        $row = mysql_fetch_assoc($res);
        return ($row) ? $row['subset_id'] : null;
    }
}
