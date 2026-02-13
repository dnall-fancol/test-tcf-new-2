<?php

require_once("../includes/class.Users.php");

class JobJacketAssignmentChoicesHelper
{
    public static function createUsernameMap(&$list, $locationName)
    {
        $allUsernames = array();

        foreach ($list as &$departmentInfo) {
            if (isset($departmentInfo['usernames'][$locationName])) {
                foreach ($departmentInfo['usernames'][$locationName] as &$username) {
                    $username = self::formatUsername($username);
                    $allUsernames[$username] = null;
                }
            } else {
                foreach ($departmentInfo['usernames'] as &$locUsernames) {
                    foreach ($locUsernames as &$username) {
                        $username = self::formatUsername($username);
                        $allUsernames[$username] = null;
                    }
                }
            }
        }

        return $allUsernames;
    }

    public static function formatUsername($username)
    {
        return strtolower(trim($username));
    }

    public static function fillUsernameMapWithUsers(&$allUsernames)
    {
        $usersT = new Users();

        $allUsers = $usersT->fetchAll(
            $usersT->select()
                ->where('username IN (?)', array_keys($allUsernames))
        );

        foreach ($allUsers as $allUser) {
            $allUsernames[self::formatUsername($allUser->username)] = $allUser;
        }
    }

    public static function getUsernameListByRoleName($roleName)
    {
        $res = mysql_query("SELECT users.username
            FROM users 
            INNER JOIN user_roles ur on users.id = ur.user_id
            INNER JOIN roles ro ON ur.role_id = ro.id
            WHERE ro.role_name = '{$roleName}' AND users.active = 1");

        $usernames = array();

        while ($row = mysql_fetch_assoc($res)) {
            $usernames[] = $row['username'];
        }

        return $usernames;
    }

    public static function addUsersToList(&$list, $locationName)
    {
        $allUsernames = self::createUsernameMap($list, $locationName);
        self::fillUsernameMapWithUsers($allUsernames);

        foreach ($list as &$departmentInfo) {
            $addedUserIds = array();

            if (isset($departmentInfo['usernames'][$locationName])) {
                sort($departmentInfo['usernames'][$locationName]);

                foreach ($departmentInfo['usernames'][$locationName] as $depUsername) {
                    if (isset($allUsernames[$depUsername])
                        && $allUsernames[$depUsername]
                        && !in_array($allUsernames[$depUsername]->id, $addedUserIds, true)) {
                        $departmentInfo['users'][] = $allUsernames[$depUsername];
                        $addedUserIds[] = $allUsernames[$depUsername]->id;
                    }
                }
            } else {
                $allUsernamesForDept = array();

                foreach ($departmentInfo['usernames'] as &$locUsernames) {
                    foreach ($locUsernames as $username) {
                        $allUsernamesForDept[] = $username;
                    }
                }

                sort($allUsernamesForDept);

                foreach ($allUsernamesForDept as $depUsername) {
                    if (isset($allUsernames[$depUsername])
                        && $allUsernames[$depUsername]
                        && !in_array($allUsernames[$depUsername]->id, $addedUserIds, true)) {
                        $departmentInfo['users'][] = $allUsernames[$depUsername];
                        $addedUserIds[] = $allUsernames[$depUsername]->id;
                    }
                }
            }
        }
    }

    /**
     * @param string $departmentName
     * @param string $locationName
     * @param int $addEmptyOption
     * @param JobJacket|null $jobJacket
     * @return string
     */
    public static function buildAssignmentSelectInnerHTML($departmentName,
                                                          $locationName,
                                                          $addEmptyOption = false,
                                                          $jobJacket = null)
    {
        $jjAssignee = null;
        $jjAssigneeFoundInList = false;

        if ($jobJacket) {
            $jjAssignee = $jobJacket->assignee();
        }

        $assignmentChoices = assignmentChoices($locationName);
        $html = '';

        if ($addEmptyOption) {
            $html .= '<option value=""></option>';
        }

        $html .= '<option value="none">None</option>';

        foreach ($assignmentChoices as $assigneesDepName => $assigneesDepList) {
            if ($departmentName
                && !in_array($departmentName, $assigneesDepList['showWithDepartments'], true)) {
                continue;
            }

            $html .= "<optgroup label='{$assigneesDepName}'>";

            foreach (SecondaryDepartmentHelper::secondariesForDepartment($assigneesDepName) as $_secondaryDepName) {
                $selCXS = ($jobJacket && !$jobJacket->assigned_user_id && $jobJacket->secondary_department === $_secondaryDepName) ? 'selected="selected"' : '';
                $html .= "<option {$selCXS} value='{$_secondaryDepName}'>{$_secondaryDepName}</option>";
            }

            foreach ($assigneesDepList['users'] as $assigneeUser) {
                $sel = ($jobJacket && (int)$jobJacket->assigned_user_id === (int)$assigneeUser->id) ? 'selected="selected"' : '';
                $html .= "<option {$sel} value='{$assigneeUser->id}'>{$assigneeUser->getFirstInitialLastName()}</option>";

                if ($jjAssignee && (int)$jjAssignee->id === (int)$assigneeUser->id) {
                    $jjAssigneeFoundInList = true;
                }
            }

            $html .= "</optgroup>";
        }

        if ($jjAssignee && !$jjAssigneeFoundInList) {
            $html .= "<option selected='selected' value='{$jjAssignee->id}'>{$jjAssignee->getFirstInitialLastName()}</option>";
        }

        return $html;
    }
}

function assignmentChoices($locationName = null, $mergeDepartments = true)
{
    $flPCs = array(
        'cmartinez',
        'lmicali',
        'ntinneny',
        'dvalle',
        'crashbrook',
        'tbledsoe',
        'gdennis',
        'whassanali',
        'vdrogalis',
    );

    $coppellPCs = array(
        'alynn',
        'mjackson',
    );

    if ($mergeDepartments) {
        $coppellPCs = array_unique(array_merge($coppellPCs, $flPCs));
    }

    $flRetouchers = array(
        'aortega',
        'astreeter',
        'ctaveras',
        'foliveros',
        'gortiz',
        'grojas',
        'kshum',
        'lcroston',
        'lmicali',
        'oborsten',
        'jtamvakis',
        'rsoberon',
        'rteachout',
        'seanw',
        'mmiller',
        'msita',
        'kgillespie',
    );

    $coppellRetouchers = array(
        'pjohnson',
        'agandolfo',
        'sstone',
        'vmoore',
        'kwood',
        'jpares',
        'jwalker',
        'siacona',
        'sjablonoski',
        'kfulton',
        'sjoaquin',
        'romalley',
        'ulathon',
        'mjackson',
        'alynn',
        'salt_retouching',
        'lmicali',
        'kgillespie',
    );

    if ($mergeDepartments) {
        $coppellRetouchers = array_unique(array_merge($coppellRetouchers, $flRetouchers));
    }

    $vds = array(
        'alarrazabal',
        'cgonzalez',
        'dgolan',
        'cbuitrago',
        'cmarrero',
        'dsantiago',
        'fcisneros',
        'hmueller',
        'jthomas',
        'jtorres',
        'vbouchereau',
        'mcifuentes',
        'nsoberon',
        'jliu',
        'aescasena',
        'eciuculin',
        'lfontil',
        'wtrammell',
        'jcunha',
        'vramirez',
        'bmcneal',
        'tjentzsch',
        'dhenriquez',
        'nrosario',
        'astreeter',
        'bguerrier',
        'dmehciz',
        'jfilgueiras',
        'kgillespie',
        'mhoover',
        'jgore',
    );

    $assembly = JobJacketAssignmentChoicesHelper::getUsernameListByRoleName('Assembly');

    $preflight = array(
        'kgillespie',
        'mhoover',
        'meggleston',
    );

    if ($mergeDepartments) {
        $preflight = array_unique(array_merge($vds, $assembly, $preflight));
    }

    $list = array(
        'VDS' => array(
            'usernames' => array(
                'FL' => $vds,
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'VDS',
            ),
        ),
        'Data' => array(
            'usernames' => array(
                'FL' => array(
                    'cmarrero',
                    'fcisneros',
                    'cgonzalez',
                    'dgolan',
                    'wtrammell',
                    'jcunha',
                    'dhenriquez',
                ),
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'Data',
            ),
        ),
        'QC' => array(
            'usernames' => array(
                'FL' => array(
                    'tcalvo',
                    'acastillo',
                    'kgarcia',
                    'jdibono',
                    'tcureton',
                    'eprevius',
                    'acolominas',
                    'fcastillo',
                ),
                'Coppell' => array(
                    'aterry',
                    'cchatman',
                    'dpatsch',
                    'goropeza',
                    'gscott',
                    'jelewis',
                    'jortiz',
                    'jruizdecastilla',
                    'kelewis',
                    'kfulton',
                    'mdivitto',
                    'meggleston',
                    'rfigueroa',
                    'sjablonoski',
                    'skomorowski',
                ),
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'QC',
            ),
        ),
        'CTP' => array(
            'usernames' => array(
                'FL' => array(
                    'lkerlew',
                    'lrodriguez',
                    'acastillo',
                    'kpeters',
                    'rcannata',
                    'fcastillo',
                    'eprevius',
                    'pduffy',
                ),
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'CTP',
            ),
        ),
        'CSR' => array(
            'usernames' => array(
                'FL' => $flPCs,
                'Coppell' => $coppellPCs,
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'Production',
            ),
        ),
        'Img Lib / Retouch' => array(
            'usernames' => array(
                'FL' => $flRetouchers,
                'Coppell' => $coppellRetouchers,
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'Image Librarian',
                'Retouching',
            ),
        ),
        'Producer' => array(
            'usernames' => array(
                'FL' => array(
                    'acifuentes',
                    'mcifuentes',
                ),
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'VDS',
            ),
        ),
        'Assembly' => array(
            'usernames' => array(
                'Coppell' => $assembly,
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'Assembly',
            ),
        ),
        'Preflight' => array(
            'usernames' => array(
                'FL' => $preflight,
            ),
            'users' => array(),
            'showWithDepartments' => array(
                'Preflight',
            ),
        ),
    );

    if ($mergeDepartments) {
        $list['QC']['usernames']['FL'] = array_unique(array_merge($list['QC']['usernames']['FL'], $list['VDS']['usernames']['FL']));
    }

    if (TCF_APP_ENV === 'DEV') {
        $list['QC']['usernames']['FL'][] = 'not_assigned';
        $list['QC']['usernames']['Coppell'][] = 'not_assigned';
        $list['Assembly']['usernames']['Coppell'][] = 'krio';
        $list['QC']['usernames']['FL'][] = 'krio';
        $list['VDS']['usernames']['FL'][] = 'krio';
        $list['Img Lib / Retouch']['usernames']['FL'][] = 'krio';
    }

    JobJacketAssignmentChoicesHelper::addUsersToList($list, $locationName);
    return $list;
}

function isUserInAssignmentChoicesKey($username, $groupDeptName, $locationName = null)
{
    $username = JobJacketAssignmentChoicesHelper::formatUsername($username);
    $list = assignmentChoices();

    if (isset($list[$groupDeptName])) {
        foreach ($list[$groupDeptName]['usernames'] as $deptLocationName => $deptUsernames) {
            if ($locationName && $locationName !== $deptLocationName) {
                continue;
            }

            foreach ($deptUsernames as $deptUsername) {
                if (JobJacketAssignmentChoicesHelper::formatUsername($deptUsername) === $username) {
                    return true;
                }
            }
        }
    }

    return false;
}

class SecondaryDepartmentHelper
{
    public static function allSecondaries()
    {
        $secondaries = array();

        foreach (self::secondaryDepartmentsList() as $secondaryDepartments) {
            $secondaries = array_merge($secondaries, $secondaryDepartments);
        }

        sort($secondaries);
        return $secondaries;
    }

    public static function secondariesForDepartment($department)
    {
        return self::secondariesForDepartments(array($department));
    }

    public static function secondariesForDepartments($departments)
    {
        $secondaries = array();
        $list = self::secondaryDepartmentsList();

        foreach ($departments as $department) {
            if (!empty($list[$department])) {
                $secondaries = array_merge($secondaries, $list[$department]);
            }
        }

        $secondaries = array_unique($secondaries);
        sort($secondaries);
        return $secondaries;
    }

    public static function secondaryExists($secondary)
    {
        return in_array($secondary, self::allSecondaries(), true);
    }

    public static function departmentHasSecondary($department, $secondary)
    {
        return in_array($secondary, self::secondariesForDepartment($department), true);
    }

    public static function departmentHasSecondaries($department)
    {
        return count(self::secondariesForDepartment($department)) > 0;
    }

    public static function secondaryDepartmentsList()
    {
        return array(
            'VDS' => array(
                'CXS',
            ),
            'Img Lib / Retouch' => array(
                'RETOUCH',
                'STAGE',
            ),
            'Image Librarian' => array(
                'RETOUCH',
                'STAGE',
            ),
        );
    }
}
