<?php

namespace Tests\Feature;

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    public function test_uses_isolated_mysql_database(): void
    {
        // Check database driver
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName()
        );

        // Check the actual MySQL connection
        $result = DB::selectOne(
            'SELECT DATABASE() AS db_name, CURRENT_USER() AS db_user'
        );

        $this->assertSame(
            'storelab_test',
            $result->db_name
        );

        $this->assertStringStartsWith(
            'storelab_test_user@',
            $result->db_user
        );
    }
}
