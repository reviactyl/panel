<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

DB::purge('sqlite');
$template = getenv('BROWSER_DATABASE_TEMPLATE');
if (! $template) {
    Artisan::call('migrate', ['--force' => true]);

    return;
}

// Each fixture gets a private copy that closes with the PHP process.
$database = tmpfile();
$path = stream_get_meta_data($database)['uri'];
if (! copy($template, $path)) {
    throw new RuntimeException('Could not copy the browser database template.');
}
config(['database.connections.sqlite.database' => $path]);
