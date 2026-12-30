<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VisualizationThemeConfigurationHelper;

require_once __DIR__ . '/../src/VisualizationThemeConfigurationHelper.php';

class VisualizationThemeConfigurationHelperHarness
{
    use VisualizationThemeConfigurationHelper;

    /** @var array<string,int|bool> */
    private array $properties = [];

    public function register(): void
    {
        $this->RegisterVisualizationThemeProperties();
    }

    /** @return array<int,array<string,mixed>> */
    public function formItems(string $width = '260px'): array
    {
        return $this->VisualizationThemeFormItems($width);
    }

    /** @param array<int,array<string,mixed>> $elements */
    public function insert(array &$elements): bool
    {
        return $this->InsertVisualizationThemeFormItems($elements);
    }

    public function css(array $overrides = []): string
    {
        return $this->VisualizationThemeCSS($overrides);
    }

    public function set(string $name, int|bool $value): void
    {
        $this->properties[$name] = $value;
    }

    /** @return array<string,int|bool> */
    public function properties(): array
    {
        return $this->properties;
    }

    protected function RegisterPropertyBoolean(string $name, bool $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyInteger(string $name, int $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function ReadPropertyBoolean(string $name): bool
    {
        return (bool) $this->properties[$name];
    }

    protected function ReadPropertyInteger(string $name): int
    {
        return (int) $this->properties[$name];
    }

    protected function HelperTranslationLanguageOverride(): string
    {
        return 'de';
    }
}

$tileDesigner = new class() extends VisualizationThemeConfigurationHelperHarness {
    public function panel(): array
    {
        return $this->VisualizationDesignerPanel(false, 'Tile', $this->formItems(), ['type' => 'ExpansionPanel', 'items' => []], markers: [['type' => 'Label', 'caption' => 'Marker']]);
    }
    protected function VisualizationThemeFormColorRoles(): array
    {
        return ['Background', 'Text', 'Warning'];
    }
};
$tileDesigner->register();
$tileDesigner->set('VisualizationThemeUseCustomColors', true);
$tileDesigner->set('VisualizationThemeHeadingColor', 0x654321);
$panel = $tileDesigner->panel();
assertSameValue(['TileDesignerColors', 'TileDesignerMarkers', 'TileDesignerGuide'], array_column($panel['items'], 'name'), 'Empty groups are omitted in the common section order.');
assertSameValue(['Farben', 'Kartenmarker', 'Farbzuordnung'], array_column($panel['items'], 'caption'), 'Designer sections are localized.');
$rows = array_slice($panel['items'][0]['items'], 2);
assertSameValue([2, 1], array_map(static fn ($row) => count($row['items']), $rows), 'Filtered designers expose two colors per row.');
assertSameValue(['VisualizationThemeTextColor', 'VisualizationThemeBackgroundColor', 'VisualizationThemeWarningColor'], array_column(array_merge(...array_column($rows, 'items')), 'name'), 'Only selected roles appear, in the shared order.');
assertTrueValue(str_contains($tileDesigner->css(), '--symc-heading: #654321'), 'Filtering cannot drop a stored legacy value from the CSS.');

$mapped = new class() extends VisualizationThemeConfigurationHelperHarness {
    protected const TILE_DESIGNER_AREAS = [
        'Text'   => [44, 80, 'Title'],
        'Accent' => [95, 210, 'Button']
    ];

    public function Translate(string $text): string
    {
        return $text;
    }

    public function expand(array &$form): void
    {
        $this->InsertVisualizationDesigners(
            $form,
            fn (bool $ipsView, array $style): array => $this->VisualizationDesignerColorGuide(
                $ipsView,
                $style,
                'A & B',
                '<rect width="100" height="100" fill="#ddd"/>',
                static::TILE_DESIGNER_AREAS
            )
        );
    }
};
$mapped->register();
$items = [['type' => 'ExpansionPanel', 'items' => [[
    'type'  => 'ExpansionPanel', 'name' => 'TileSettings', 'caption' => 'Tile designer',
    'items' => [['type' => 'ColumnLayout', 'name' => 'DesignerLayout', 'items' => [['name' => 'ExistingControl', 'type' => 'CheckBox']]]]
]]]];
$mapped->expand($items);
$sections = $items[0]['items'][0]['items'];
assertSameValue(['TileDesignerColors', 'TileDesignerLayout', 'TileDesignerGuide'], array_column($sections, 'name'), 'Nested designers must retain static layout controls.');
assertSameValue('ExistingControl', $sections[1]['items'][0]['name'], 'Existing properties keep their names.');
assertSameValue(2, substr_count(json_encode($sections, JSON_THROW_ON_ERROR), '"type":"SelectColor"'), 'The illustrated areas restrict the selectors.');
$svg = base64_decode(explode(',', $sections[2]['items'][1]['image'], 2)[1], true);
assertTrueValue(str_contains($svg, 'A &amp; B') && str_contains($svg, '2 · Akzent'), 'Guides escape their title and use the exact localized field labels.');

$themeConfigurationHarness = new VisualizationThemeConfigurationHelperHarness();
$themeConfigurationHarness->register();

assertSameValue(10, count($themeConfigurationHarness->properties()), 'Theme configuration must register one switch and nine colors.');
assertFalseValue($themeConfigurationHarness->properties()['VisualizationThemeUseCustomColors'], 'Native Symcon colors must be the default.');
assertFalseValue(str_contains($themeConfigurationHarness->css(), '--symc-heading: #'), 'Inactive custom colors must not override native tokens.');

$formItems = $themeConfigurationHarness->formItems();
assertSameValue('Eigene Kachelfarben verwenden', $formItems[1]['caption'], 'The helper must translate its own form captions.');
assertFalseValue($formItems[2]['items'][0]['enabled'], 'Custom color controls must be disabled in native mode.');

$themeConfigurationHarness->set('VisualizationThemeUseCustomColors', true);
$defaultCustomCSS = $themeConfigurationHarness->css();
assertFalseValue(str_contains($defaultCustomCSS, '--symc-text: #202124;'), 'Default text colors must continue to follow the native Symcon token.');
assertFalseValue(str_contains($defaultCustomCSS, '--symc-background: #FFFFFF;'), 'Default backgrounds must continue to follow the native Symcon token.');
assertFalseValue(str_contains($defaultCustomCSS, '--symc-accent: #55CBB5;'), 'Default accents must continue to follow the native Symcon token.');

$themeConfigurationHarness->set('VisualizationThemeHeadingColor', 0x123456);
$customCSS = $themeConfigurationHarness->css(['--symc-accent' => '#abcdef', 'invalid' => '#000000']);
assertTrueValue(str_contains($customCSS, '--symc-heading: #123456;'), 'Configured heading colors must be emitted.');
assertFalseValue(str_contains($customCSS, '--symc-text: #202124;'), 'Unchanged colors must not be emitted beside changed colors.');
assertTrueValue(str_contains($customCSS, '--symc-accent: #ABCDEF;'), 'Explicit valid overrides must win and normalize.');
assertFalseValue(str_contains($customCSS, 'invalid: #000000'), 'Invalid token names must be ignored.');
assertTrueValue($themeConfigurationHarness->formItems()[2]['items'][0]['enabled'], 'Custom color controls must be enabled in custom mode.');

$elements = [[
    'type'  => 'ExpansionPanel',
    'items' => [[
        'type'    => 'Label',
        'caption' => 'Configure the shared Symcon tile theme used by the HTML-SDK visualization.'
    ]]
]];
assertTrueValue($themeConfigurationHarness->insert($elements), 'The shared marker must be replaced recursively.');
assertSameValue('Label', $elements[0]['items'][0]['type'], 'The inserted form must begin with its description.');

$failed = false;
try {
    $themeConfigurationHarness->formItems('  ');
} catch (InvalidArgumentException) {
    $failed = true;
}
assertTrueValue($failed, 'Empty color-control widths must be rejected.');

fwrite(STDOUT, "VisualizationThemeConfigurationHelper tests passed.\n");
