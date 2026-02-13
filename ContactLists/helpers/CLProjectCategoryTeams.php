<?php

class CLProjectCategoryTeams
{
    protected static $map = array(
        'Editorial' => array(
            'Baseball' => array(
                'Managing' => 'kandrews@collectfanatics.com',
                'Supervising' => 'bcortese@collectfanatics.com',
                'team' => array(
                    'swilleford@collectfanatics.com',
                    'rjerkins@collectfanatics.com',
                    'npapacek@collectfanatics.com',
                    'nditommaso@collectfanatics.com',
                    'myan@collectfanatics.com',
                    'opipia@collectfanatics.com',
                ),
            ),
            'Football' => array(
                'Managing' => 'kandrews@collectfanatics.com',
                'Supervising' => 'dhall@collectfanatics.com',
                'team' => array(
                    'abillops@collectfanatics.com',
                    'csimpson@collectfanatics.com',
                ),
            ),
            'Basketball' => array(
                'Managing' => 'kandrews@collectfanatics.com',
                'Supervising' => 'remrich@collectfanatics.com',
                'team' => array(
                    'staylor@collectfanatics.com',
                    'amesseroux@collectfanatics.com',
                    'vorozco@collectfanatics.com',
                    'jchung@collectfanatics.com',
                    'hzarroug@collectfanatics.com',
                ),
            ),
            'Soccer' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'tfahmy@collectfanatics.com',
                'team' => array(
                    'mmcgrail@collectfanatics.com',
                    'athiam@collectfanatics.com',
                    'sborg@collectfanatics.com',
                    'zwilson@collectfanatics.com',
                    'jutorres@collectfanatics.com',
                ),
            ),
            'Entertainment' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'knewman@collectfanatics.com',
                'team' => array(
                    'jstrykowski@collectfanatics.com',
                    'mdean@collectfanatics.com',
                    'jsherwin@collectfanatics.com',
                ),
            ),
            'UFC' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'yjaskoll@collectfanatics.com',
                'team' => array(
                    'pestiler@collectfanatics.com',
                    'cangelori@collectfanatics.com',
                    'ndechristopher@collectfanatics.com',
                ),
            ),
            'F1 Racing' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'yjaskoll@collectfanatics.com',
                'team' => array(
                    'pestiler@collectfanatics.com',
                    'cangelori@collectfanatics.com',
                    'ndechristopher@collectfanatics.com',
                ),
            ),
            'Tennis' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'yjaskoll@collectfanatics.com',
                'team' => array(
                    'pestiler@collectfanatics.com',
                    'cangelori@collectfanatics.com',
                    'ndechristopher@collectfanatics.com',
                ),
            ),
            'NHL' => array(
                'Managing' => 'yjaskoll@collectfanatics.com',
                'Supervising' => 'yjaskoll@collectfanatics.com',
                'team' => array(
                    'pestiler@collectfanatics.com',
                    'cangelori@collectfanatics.com',
                    'ndechristopher@collectfanatics.com',
                ),
            ),
        ),
    );

    protected $teamName;
    protected $teamKeys;
    protected $projectCategoryName;

    public function __construct($teamName, Project $project, $teamKeys = null)
    {
        $this->teamName = $teamName;
        $this->teamKeys = $teamKeys;

        if (!empty(self::$map[$this->teamName])) {
            $this->getFirstProjectCategoryWithTeam($project);
        }
    }

    public function getFirstProjectCategoryWithTeam(Project $project)
    {
        $curCategory = $project->getProjectCategory();

        while ($curCategory) {
            if (!empty(self::$map[$this->teamName][$curCategory->name])) {
                $this->projectCategoryName = $curCategory->name;
                break;
            }

            $curCategory = $curCategory->getParentProjectCategory();
        }
    }

    public function getEmailAddresses()
    {
        $recipients = array();

        if ($this->projectCategoryName
            && !empty(self::$map[$this->teamName])
            && !empty(self::$map[$this->teamName][$this->projectCategoryName])) {
            if ((empty($this->teamKeys) || in_array('team', $this->teamKeys, true)) && !empty(self::$map[$this->teamName][$this->projectCategoryName]['team'])) {
                foreach (self::$map[$this->teamName][$this->projectCategoryName]['team'] as $email) {
                    $recipients[] = $email;
                }
            }

            if ((empty($this->teamKeys) || in_array('Supervising', $this->teamKeys, true)) && !empty(self::$map[$this->teamName][$this->projectCategoryName]['Supervising'])) {
                $recipients[] = self::$map[$this->teamName][$this->projectCategoryName]['Supervising'];
            }

            if ((empty($this->teamKeys) || in_array('Managing', $this->teamKeys, true)) && !empty(self::$map[$this->teamName][$this->projectCategoryName]['Managing'])) {
                $recipients[] = self::$map[$this->teamName][$this->projectCategoryName]['Managing'];
            }
        }

        return array_unique($recipients);
    }

    public function getRecipients()
    {
        $recipients = array();

        foreach ($this->getEmailAddresses() as $email) {
            $recipients[] = new CLTeamRecipient($email, $this->teamName);
        }

        return $recipients;
    }
}
