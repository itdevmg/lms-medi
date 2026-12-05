<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman data: RefreshDatabase mengosongkan tabel, jadi test hanya boleh berjalan
     * pada database khusus uji (berakhiran _test), tidak pernah pada database aplikasi.
     */
    protected function setUpTraits(): array
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Test dihentikan: database '{$database}' bukan database uji (harus berakhiran _test).");
        }

        return parent::setUpTraits();
    }
}
