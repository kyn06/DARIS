<?php

namespace App\Database;

use Illuminate\Database\MySqlConnection;

class EncryptingMySqlConnection extends MySqlConnection
{
    use DecryptsResults;
}
