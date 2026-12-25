<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/MapVisualizationHelper.php';

$mapDesigner = new class() {
    use \Burki24\SymconModuleHelper\MapVisualizationHelper {
        MapVisualizationAssets as public assets;
        MapMarkerSizeField as public sizeField;
        MapMarkerDiameter as public diameter;
        MapFontSizeField as public fontField;
        MapFontSize as public font;
        MapBorderMode as public mode;
        MapBorderField as public border;
        MapZoneStyle as public zone;
        MapColorCSS as public color;
        MapColorField as public colorField;
        MapDesignerColors as public colors;
        MapColorGuidePanel as public guide;
    }

    public string $language = 'de';

    protected function HelperTranslationLanguageOverride(): string
    {
        return $this->language;
    }

    protected function Translate(string $text): string
    {
        return $text === 'Map' ? 'Karte' : $text;
    }
};

foreach ([[false, 18, 96, 'Markerdurchmesser in Pixeln'], [true, 4, 48, 'Markierungsradius in Pixeln']] as [$radius, $min, $max, $caption]) {
    $field = $mapDesigner->sizeField('Tile', $radius);
    assertSameValue('TileMarkerSize', $field['name'], 'Changing the unit does not change the stored property.');
    assertSameValue([$min, $max, $caption], [$field['minimum'], $field['maximum'], $field['caption']], 'The field documents the stored range and unit.');
    assertSameValue($radius ? 8 : 18, $mapDesigner->diameter(-1, $radius), 'Each profile keeps its own lower limit.');
    assertSameValue(96, $mapDesigner->diameter(PHP_INT_MAX, $radius), 'Clamp before converting a radius to avoid overflow.');
}
assertSameValue(26, $mapDesigner->diameter(13, true), 'Convert radius to diameter.');
assertSameValue(25, $mapDesigner->diameter(25), 'Odd diameters must not be rounded.');
assertSameValue('TileFontSize', $mapDesigner->fontField('Tile')['name'], 'Font setting belongs to its profile.');
assertSameValue([10, 17, 28], array_map($mapDesigner->font(...), [1, 17, 99]), 'Font size is bounded.');

$mapDesigner->language = 'en';
assertSameValue('Marker radius in pixels', $mapDesigner->sizeField('IPSView', true)['caption'], 'English unit caption.');
assertSameValue(['off', 'custom', 'all'], array_map($mapDesigner->mode(...), [0, 1, 2]), 'Numeric border values map to named modes.');
assertSameValue('custom', $mapDesigner->mode(''), 'An unset mode retains custom borders.');
assertSameValue('all', $mapDesigner->mode('', true), 'The legacy outline flag still works.');
assertSameValue('off', $mapDesigner->mode('off', true), 'An explicit mode wins.');
foreach ([['off', '', 'all'], [0, 1, 2]] as $values) {
    $border = $mapDesigner->border('Outline', array_combine(['off', 'custom', 'all'], $values));
    assertSameValue($values, array_column($border['options'], 'value'), 'Editor choices preserve the native types and old selection.');
}

assertSameValue([], $mapDesigner->zone(['color' => -1, 'hidden' => false]), 'Default drawing adds no fields.');
assertSameValue(['color' => '#377ab8'], $mapDesigner->zone(['color' => 'red', 'hidden' => 'false'], 0x377AB8), 'A fallback color does not hide a zone.');
assertSameValue(['color' => '#000000', 'hidden' => true], $mapDesigner->zone(['color' => 0, 'hidden' => true, 'radius' => 10]), 'Zero is black and geometry stays separate.');
assertSameValue('#ffffff', $mapDesigner->color(0x1000000), 'RGB color output is bounded.');

$mapFields = [['type' => 'RowLayout', 'items' => [['type' => 'SelectColor'], $mapDesigner->colorField('TileColor', 'Map')]]];
assertSameValue(['TileColor' => 'Karte'], $mapDesigner->colors($mapFields), 'Only named fields contribute to a localized guide.');
$mapGuide = $mapDesigner->guide('SampleGuide', 'Map', 'Example', 'A & B', '<circle r="2"/>', ['1 · X < Y' => 'Position'], [], []);
$mapSVG = base64_decode(explode(',', $mapGuide['items'][1]['image'], 2)[1], true);
assertTrueValue(str_contains($mapSVG, 'A &amp; B') && str_contains($mapSVG, '1 · X &lt; Y'), 'Dynamic title and field labels are XML escaped.');
assertSameValue('1 · X < Y – Position', $mapGuide['items'][2]['caption'], 'Image and text use the same label.');

$mapAssets = $mapDesigner->assets(['script' => 'base();', 'css' => '.base {}']);
foreach (['script' => 'js', 'css' => 'css'] as $key => $extension) {
    foreach (['markers', 'controls'] as $asset) {
        $contents = file_get_contents(__DIR__ . '/../src/maps/' . $asset . '.' . $extension);
        assertTrueValue($contents !== '' && substr_count($mapAssets[$key], $contents) === 1, 'Include each canonical map component once.');
    }
}
assertTrueValue(str_starts_with($mapAssets['script'], 'base();') && str_starts_with($mapAssets['css'], '.base {}'), 'The basemap precedes overlays.');
fwrite(STDOUT, "Shared map designer units, border compatibility, zone styles, color guide and asset tests passed.\n");
