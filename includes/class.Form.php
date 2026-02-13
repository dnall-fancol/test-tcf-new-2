<?php

/**
 * @property int $id
 * @property int $project_id
 * @property string $name
 * @property string $name_description
 * @property string $description_alt
 * @property string $created_at
 * @property int $created_by_user_id
 * @property int $num_slots_total
 * @property int $num_slots_wide
 * @property float $space_between_v
 * @property float $space_between_h
 * @property float $bleed
 * @property int $slug_visible
 * @property string|null $packz_template_path
 * @property string|null $packz_template_data
 */
class Form extends Zend_Db_Table_Row_Abstract
{
    public static $defaultGripper = 25.4;
    public static $defaultSpaceBetween = 0.125;
    public static $defaultBleed = 0.063;
    public static $defaultBleedScatter = 0.1875;

    /**
     * @return FormSubset[]
     */
    public function getFormSubsets()
    {
        $formSubsetsT = new FormSubsets();
        return $formSubsetsT->fetchByFormId($this->id);
    }

    /**
     * @return FormCard[]
     */
    public function getFormCards($withCPSOnly = false)
    {
        $formCardsT = new FormCards();
        return $formCardsT->fetchByFormId($this->id, $withCPSOnly);
    }

    /**
     * @return FormCard[]
     */
    public function getFormCardsForSide($side)
    {
        $formCardsT = new FormCards();
        return $formCardsT->fetchByFormIdAndSide($this->id, $side);
    }

    /**
     * @param int $subsetId
     * @return FormSubset|null
     */
    public function getFormSubsetForSubsetId($subsetId)
    {
        $formSubsetsT = new FormSubsets();
        return $formSubsetsT->fetchByFormIdAndSubsetId($this->id, $subsetId);
    }

    public function getProject()
    {
        $projectsT = new Projects();
        return $projectsT->fetchById($this->project_id);
    }

    public function sanitizeNameForImpoSave($forSpecificSide = null)
    {
        $name = trim($this->getFormNameFormatted($forSpecificSide));
        $project = $this->getProject();

        if ($project) {
            $name = str_replace($project->code, '', $name);
        }

        $name = trim(trim($name, '_'));
        $name = str_replace('__', '_', $name);
        return substr($name, 0, 24);
    }

    public function getFormNameFormatted($forSpecificSide = null)
    {
        $formName = trim($this->name_description);

        if (empty($formName)) {
            $formName = "F{$this->name}";
        }

        $sidesInForm = $this->sidesInForm();

        if (count($sidesInForm)) {
            if ($forSpecificSide
                && in_array($forSpecificSide, $sidesInForm, true)) {
                $sideStrToAdd = "_" . $forSpecificSide;

                if (!self::strEndsWith($formName, $sideStrToAdd)) {
                    $formName .= $sideStrToAdd;
                }
            } else {
                $formName .= "_" . implode('', $sidesInForm);
            }
        }

        return trim($formName);
    }

    protected $_sidesInForm = null;

    public function sidesInForm()
    {
        if ($this->_sidesInForm !== null) {
            return $this->_sidesInForm;
        }

        $sides = array();

        $res = mysql_query("select distinct card_panel_side from form_cards where form_id = {$this->id} and card_panel_id is not null order by card_panel_side desc");

        while ($row = mysql_fetch_assoc($res)) {
            $sides[] = $row['card_panel_side'];
        }

        $this->_sidesInForm = $sides;
        return $sides;
    }

    public function subsetsInForm()
    {
        $subsets = array();

        $res = mysql_query("select distinct su.id, su.name, su.rampage_name 
                            from form_cards fc
                            inner join card_panels cp on cp.id = fc.card_panel_id
                            inner join cards ca on ca.id = cp.card_id
                            inner join subsets su on ca.subset_id = su.id
                            where fc.form_id = {$this->id} 
                                and su.rampage_name is not null 
                                and su.rampage_name != ''
                            order by su.name");

        while ($row = mysql_fetch_assoc($res)) {
            $subsets[] = $row;
        }

        return $subsets;
    }

    public static $externalRequestModuleKeyPrefix = "cf_form_";

    public function getExternalRequestModuleKey()
    {
        return self::getExternalRequestModuleKeyWithFormId($this->id);
    }

    public static function getExternalRequestModuleKeyWithFormId($id)
    {
        return self::$externalRequestModuleKeyPrefix . "{$id}";
    }

    public function getExternalModuleKeyWithSide($side)
    {
        return $this->getExternalRequestModuleKey() . "_" . $side;
    }

    public function getImpositionForFormSide($side)
    {
        $sidesInForm = $this->sidesInForm();
        $impo = null;

        if (in_array($side, $sidesInForm, true)) {
            $res = mysql_query("select id, name, numslots, description, project_id, revision
                                from imposition 
                                where project_id = {$this->project_id} 
                                    and description = '" . $this->getExternalModuleKeyWithSide($side) . "'
                                order by id desc
                                limit 1");

            $impo = mysql_fetch_assoc($res);
        }

        return $impo;
    }

    public function getAllImpositionsForForm()
    {
        return mysql_query("select id, name, numslots, description, project_id, revision
                                from imposition 
                                where project_id = {$this->project_id} 
                                    and description like '" . $this->getExternalRequestModuleKey() . "%'
                                order by id desc
                                ");
    }

    public static function isImpositionDescriptionNewForm($impositionDescription)
    {
        return strpos($impositionDescription, Form::$externalRequestModuleKeyPrefix) === 0;
    }

    public static function doesImpositionDescriptionIncludeSide($impositionDescription, $side)
    {
        return self::strEndsWith($impositionDescription, "_{$side}");
    }

    protected static function strEndsWith($haystack, $needle)
    {
        $length = strlen($needle);
        return $length > 0 ? substr($haystack, -$length) === $needle : true;
    }

    public function getImpositionsIndexedBySide()
    {
        $impos = array();

        foreach ($this->sidesInForm() as $side) {
            $impos[$side] = $this->getImpositionForFormSide($side);
        }

        return $impos;
    }

    public function getPositionIndexedFormCards()
    {
        $indexedPositions = array();

        $resCards = mysql_query("select pr.code as project_code, 
                                        su.rampage_name, 
                                        ca.topps_card_id, 
                                        subp.panel_code as card_panel_code, 
                                        fc.card_panel_side, 
                                        fc.position, 
                                        fc.rotation,
                                        case when ct.name = 'Normal' and subp.panel_code = 'A' then 1 else 0 end as hide_panel_code 
                            from form_cards fc
                            inner join card_panels cp on cp.id = fc.card_panel_id
                            inner join subset_panels subp on cp.subset_panel_id = subp.id
                            inner join cards ca on ca.id = cp.card_id
                            inner join subsets su on ca.subset_id = su.id
                            inner join card_types ct on ct.id = su.card_type
                            inner join components co on su.component_id = co.id
                            inner join projects pr on co.project_id = pr.id
                            where fc.form_id = {$this->id} 
                            order by fc.position");

        while ($rowCard = mysql_fetch_assoc($resCards)) {
            $indexedPositions[(int)$rowCard['position']] = $rowCard;
        }

        return $indexedPositions;
    }

    public function getPositionIndexedFormCardsTemplate()
    {
        $indexedPositions = array();

        $resCards = mysql_query("select pr.code as project_code, 
                                        su.rampage_name, 
                                        ca.topps_card_id, 
                                        subp.panel_code as card_panel_code, 
                                        fc.card_panel_side, 
                                        fc.position, 
                                        fc.rotation,
                                        case when ct.name = 'Normal' and subp.panel_code = 'A' then 1 else 0 end as hide_panel_code 
                            from form_cards fc
                            left join card_panels cp on cp.id = fc.card_panel_id
                            left join subset_panels subp on cp.subset_panel_id = subp.id
                            left join cards ca on ca.id = cp.card_id
                            left join subsets su on ca.subset_id = su.id
                            left join card_types ct on ct.id = su.card_type
                            left join components co on su.component_id = co.id
                            left join projects pr on co.project_id = pr.id
                            where fc.form_id = {$this->id} 
                            order by fc.position");

        while ($rowCard = mysql_fetch_assoc($resCards)) {
            $indexedPositions[(int)$rowCard['position']] = $rowCard;
        }

        return $indexedPositions;
    }

    public function getHybridRequests($processorRequest = 'CloudHybridGridImposition')
    {
        return self::getExternalRequestsForModuleKey($this->getExternalRequestModuleKey(), $processorRequest);
    }

    public static function getExternalRequestsForModuleKey($moduleKey, $processorRequest = 'CloudHybridGridImposition')
    {
        $prSql = "";

        if ($processorRequest) {
            $prSql = " and er.processor_request = '{$processorRequest}' ";
        }

        return mysql_query("select er.id, 
                            er.status, 
                            er.created_at, 
                            er.created_by
                    from external_requests er
                    where 
                        er.module_key = '{$moduleKey}'
                        {$prSql} 
                    order by er.id desc");
    }

    public function isScatter()
    {
        return (stripos($this->description_alt, 'scatter') !== false || stripos($this->name_description, 'scatter') !== false);
    }

    public function getDefaultBleed()
    {
        return $this->isScatter() ? self::$defaultBleedScatter : self::$defaultBleed;
    }

    public function getPackzTemplateName()
    {
        $name = 'None';

        if ($this->packz_template_path) {
            $name = basename($this->packz_template_path);
        }

        return $name;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        unset($arr['packz_template_data']);
        return $arr;
    }
}
