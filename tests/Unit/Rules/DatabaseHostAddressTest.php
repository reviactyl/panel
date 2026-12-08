<?php

namespace Tests\Unit\Rules;

use App\Models\DatabaseHost;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DatabaseHostAddressTest extends TestCase
{
    #[DataProvider('hosts')]
    public function test_database_host_validation(mixed $host, bool $valid): void
    {
        $factory = new Factory(new Translator(new ArrayLoader(), 'en'));

        foreach ([DatabaseHost::getRulesForField('host'), DatabaseHost::getRulesForUpdate(1)['host']] as $rules) {
            $validator = $factory->make(['host' => $host], ['host' => $rules]);

            $this->assertSame($valid, $validator->passes());
        }
    }

    public static function hosts(): array
    {
        return [
            ['2001:db8::10', true],
            ['2001:db8:0:1:2:3:4:10', true],
            ['::1', true],
            ['::ffff:192.0.2.10', true],
            ['127.0.0.1', true],
            ['database.example.com', true],
            ['database_1', true],
            ['localhost', true],
            ['2001:db8:::10', false],
            ['2001:db8::gg', false],
            ['[2001:db8::10]', false],
            ['database.example.com:3306', false],
            ['127.0.0.1;dbname=mysql', false],
            ['mysql://localhost', false],
            ["localhost\n", false],
            ['', false],
            [null, false],
            [123, false],
            [['localhost'], false],
        ];
    }
}
