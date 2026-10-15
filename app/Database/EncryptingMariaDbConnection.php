<?php

namespace App\Database;

use Illuminate\Database\MariaDbConnection;

class EncryptingMariaDbConnection extends MariaDbConnection
{
    use DecryptsResults;
}
