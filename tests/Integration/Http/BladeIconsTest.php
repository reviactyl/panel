<?php

namespace Tests\Integration\Http;

use BladeUI\Icons\Components\Svg;
use Illuminate\Support\Facades\Blade;

class BladeIconsTest extends HttpTestCase
{
    public function test_panel_views_skip_icon_registration_until_compilation_needs_it(): void
    {
        view('templates.base.core');
        $this->assertArrayNotHasKey('tabler-x', Blade::getClassComponentAliases());

        $compiled = Blade::compileString('<x-tabler-x class="close" />');
        $this->assertStringContainsString(Svg::class, $compiled);
        $this->assertStringContainsString('<svg', Blade::render('<x-tabler-x class="close" />'));
    }

    public function test_non_panel_views_resolve_dynamic_icons_even_when_already_compiled(): void
    {
        view('filament.components.support-modal');
        $this->assertSame(Svg::class, Blade::getClassComponentAliases()['tabler-x']);
        $this->assertStringContainsString('<svg', Blade::render('<x-dynamic-component component="tabler-x" />'));
    }
}
