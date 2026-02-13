<?php

/**
 * @property int $id
 * @property string $interface
 * @property int $user_id
 * @property string $name
 * @property string $created_at
 * @property string $state
 * @property int $shared
 */
class AGGridState extends Zend_Db_Table_Row_Abstract
{
    public function username()
    {
        $username = 'CF';

        if ($this->user_id) {
            $usersT = new Users();
            $user = $usersT->fetchById($this->user_id);

            if ($user) {
                $username = $user->username;
            }
        }

        return $username;
    }
}
