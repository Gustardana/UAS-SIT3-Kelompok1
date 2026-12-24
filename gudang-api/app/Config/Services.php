<?php

namespace Config;

use App\Libraries\AuthContext;
use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function authContext(bool $getShared = true): AuthContext
    {
        if ($getShared) {
            /** @var AuthContext $instance */
            $instance = static::getSharedInstance('authContext');

            return $instance;
        }

        return new AuthContext();
    }
}
