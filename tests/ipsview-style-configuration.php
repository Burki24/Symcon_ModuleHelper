<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\IPSViewStyleConfigurationHelper;

require_once __DIR__ . '/../src/IPSViewStyleConfigurationHelper.php';

class IPSViewStyleConfigurationHelperHarness
{
    use IPSViewStyleConfigurationHelper;

    /** @var array<string,mixed> */
    private array $properties = [];

    /** @var array<string,int> */
    private array $attributes = [];

    private ?string $translationLanguage = null;

    private string $styleDocument = '';

    /** @var array<string,array<string,mixed>> */
    private array $formUpdates = [];

    /** @var ?list<string> */
    private ?array $nativeFamilyNames = null;

    public function register(): void
    {
        $this->RegisterIPSViewStyleProperties();
    }

    /** @return array<int,array<string,mixed>> */
    public function formItems(string $width = '240px'): array
    {
        return $this->IPSViewStyleFormItems($width);
    }

    /** @param array<int,array<string,mixed>> $elements */
    public function insertFormItems(array &$elements): bool
    {
        return $this->InsertIPSViewStyleFormItems($elements);
    }

    /** @return array<string,string> */
    public function overrides(): array
    {
        return $this->IPSViewStyleNativeColorOverrides();
    }

    /** @return array<string,mixed> */
    public function nativeTheme(): array
    {
        return $this->IPSViewStyleNativeTheme();
    }

    /** @return array<string,string|float> */
    public function resolvedStyle(?string $document = null): array
    {
        return $this->IPSViewResolvedStyle($document);
    }

    /** @return array<string,string> */
    public function overrideProperties(): array
    {
        return $this->IPSViewStyleNativeOverrideProperties();
    }

    public function setTranslationLanguage(?string $language): void
    {
        $this->translationLanguage = $language;
    }

    /** @param ?list<string> $families */
    public function setNativeFamilyNames(?array $families): void
    {
        $this->nativeFamilyNames = $families;
    }

    public function setProperty(string $name, mixed $value): void
    {
        $this->properties[$name] = $value;
    }

    public function setStyleDocument(string $document): void
    {
        $this->styleDocument = $document;
    }

    /** @return array<string,array<string,mixed>> */
    public function formUpdates(): array
    {
        return $this->formUpdates;
    }

    public function discardForm(): void
    {
        $this->formUpdates = [];
    }

    public function applyForm(): void
    {
        foreach ($this->formUpdates as $name => $updates) {
            if (array_key_exists('value', $updates) && array_key_exists($name, $this->properties)) {
                $this->setProperty($name, $updates['value']);
            }
        }
        $this->discardForm();
    }

    /** @return array<string,mixed> */
    public function properties(): array
    {
        return $this->properties;
    }

    protected function ReadIPSViewStyleMediaContent(): string
    {
        return $this->styleDocument;
    }

    protected function ReadIPSViewStyleProfileMediaContent(): string
    {
        return $this->styleDocument;
    }

    protected function UpdateFormField(string $name, string $parameter, mixed $value): bool
    {
        $this->formUpdates[$name][$parameter] = $value;
        return true;
    }

    protected function HelperTranslationLanguageOverride(): ?string
    {
        return $this->translationLanguage;
    }

    /** @return list<string> */
    protected function IPSViewStyleNativeFamilyNames(): array
    {
        return $this->nativeFamilyNames ?? array_keys(
            \Burki24\SymconModuleHelper\IPSViewControlThemeHelper::families()
        );
    }

    protected function RegisterPropertyInteger(string $name, int $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyBoolean(string $name, bool $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyString(string $name, string $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyFloat(string $name, float $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterAttributeInteger(string $name, int $default): void
    {
        $this->attributes[$name] = $default;
    }

    protected function ReadPropertyInteger(string $name): int
    {
        $value = $this->properties[$name] ?? 0;

        return is_int($value) ? $value : 0;
    }

    protected function ReadPropertyBoolean(string $name): bool
    {
        return ($this->properties[$name] ?? false) === true;
    }

    protected function ReadPropertyString(string $name): string
    {
        $value = $this->properties[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    protected function ReadPropertyFloat(string $name): float
    {
        $value = $this->properties[$name] ?? 0.0;

        return is_float($value) || is_int($value) ? (float) $value : 0.0;
    }

    protected function ReadAttributeInteger(string $name): int
    {
        return $this->attributes[$name] ?? 0;
    }

    protected function WriteAttributeInteger(string $name, int $value): void
    {
        $this->attributes[$name] = $value;
    }

    protected function RegisterMessage(int $senderID, int $message): void
    {
        unset($senderID, $message);
    }

    protected function UnregisterMessage(int $senderID, int $message): void
    {
        unset($senderID, $message);
    }
}

/** @param array<int,array<string,mixed>> $items */
function findStyleConfigurationItem(array $items, string $name): ?array
{
    foreach ($items as $item) {
        if (($item['name'] ?? null) === $name) {
            return $item;
        }
        if (isset($item['items']) && is_array($item['items'])) {
            $found = findStyleConfigurationItem($item['items'], $name);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

$filtered = new class() extends IPSViewStyleConfigurationHelperHarness {
    protected function IPSViewStyleFormColorRoles(): array
    {
        return ['ViewBackground', 'Shadow', 'Text'];
    }
};
$filtered->register();
$filtered->setNativeFamilyNames([]);
$filtered->setProperty('IPSViewStyleCriticalColor', 0x123456);
$filtered->setProperty('IPSViewStylePopupShadowOpacity', 29);
$filtered->setProperty('IPSViewStyleNativeBaseColors', '[{"Key":"ColorView","Color":66051}]');
foreach ([$filtered::IPSVIEW_STYLE_SOURCE_CUSTOM, $filtered::IPSVIEW_STYLE_SOURCE_DARK] as $source) {
    $filtered->setProperty('IPSViewStyleSource', $source);
    $items = $filtered->formItems();
    foreach (['IPSViewStyleViewBackgroundColor', 'IPSViewStyleViewBackgroundOpacity', 'IPSViewStyleShadowOpacity', 'IPSViewStyleTextColor'] as $name) {
        if (findStyleConfigurationItem($items, $name) === null) {
            throw new RuntimeException('Missing filtered style control ' . $name);
        }
    }
    foreach (['IPSViewStyleNativeColorsPanel', 'IPSViewStyleCriticalColor', 'IPSViewStylePopupShadowOpacity', 'IPSViewStyleLineOpacity'] as $name) {
        if (findStyleConfigurationItem($items, $name) !== null) {
            throw new RuntimeException('Unexpected filtered style control ' . $name);
        }
    }
}
$before = $filtered->properties();
$filtered->IPSViewStageCustomStyle();
$updates = $filtered->formUpdates();
if (!isset($updates['IPSViewStyleTextColor']['value'], $updates['IPSViewStyleShadowOpacity']['value'])
    || array_intersect(['IPSViewStyleCriticalColor', 'IPSViewStylePopupShadowOpacity', 'IPSViewStyleNativeActiveFields', 'IPSViewStyleNativeCustomFields'], array_keys($updates)) !== []) {
    throw new RuntimeException('Copy must stage only fields offered by the HTML designer.');
}
$filtered->discardForm();
if ($before !== $filtered->properties()) {
    throw new RuntimeException('Discarding a staged preset must restore all values.');
}
$filtered->IPSViewStageCustomStyle();
$filtered->applyForm();
foreach (['IPSViewStyleCriticalColor', 'IPSViewStylePopupShadowOpacity', 'IPSViewStyleNativeBaseColors'] as $name) {
    if ($filtered->properties()[$name] !== $before[$name]) {
        throw new RuntimeException('Applying a preset changed a hidden value ' . $name);
    }
}

$illustrated = new class() extends IPSViewStyleConfigurationHelperHarness {
    protected const IPSVIEW_DESIGNER_AREAS = ['Text' => [21, 33, 'Name'], 'Accent' => [120, 23, 'Focus']];
};
$illustrated->register();
$illustrated->setProperty('IPSViewStyleSource', $illustrated::IPSVIEW_STYLE_SOURCE_DARK);
$illustrated->setNativeFamilyNames([]);
$illustrated->IPSViewStageCustomStyle();
if (!isset($illustrated->formUpdates()['IPSViewStyleAccentColor']) || isset($illustrated->formUpdates()['IPSViewStyleCriticalColor'])) {
    throw new RuntimeException('An illustrated designer must copy only mapped colors.');
}

$harness = new IPSViewStyleConfigurationHelperHarness();
$harness->register();
$properties = $harness->properties();
$overrideProperties = $harness->overrideProperties();

if (count($overrideProperties) !== 15) {
    throw new RuntimeException('The shared IPSView configuration must register all 15 native color families.');
}
foreach ($overrideProperties as $propertyName) {
    if (($properties[$propertyName] ?? null) !== '[]') {
        throw new RuntimeException('A native IPSView override property was not registered with an empty default list.');
    }
}

$formItems = $harness->formItems();
$nativePanel = findStyleConfigurationItem($formItems, 'IPSViewStyleNativeColorsPanel');
if ($nativePanel === null || ($nativePanel['expanded'] ?? true) !== false) {
    throw new RuntimeException('The advanced native IPSView color panel must exist and be collapsed by default.');
}

$switchPanel = findStyleConfigurationItem($formItems, 'IPSViewStyleNativeFamily_switch');
if ($switchPanel === null) {
    throw new RuntimeException('The shared IPSView configuration is missing the Switch family.');
}
$switchList = $switchPanel['items'][0] ?? null;
if (!is_array($switchList) || ($switchList['name'] ?? null) !== 'IPSViewStyleNativeSwitchColors') {
    throw new RuntimeException('The Switch family does not use the shared native override property.');
}
$rows = $switchList['values'] ?? [];
if (count($rows) !== 4) {
    throw new RuntimeException('The Switch family must expose all four native IPSView switch colors.');
}

$harness->setNativeFamilyNames([
    \Burki24\SymconModuleHelper\IPSViewControlThemeHelper::FAMILY_BASE,
    \Burki24\SymconModuleHelper\IPSViewControlThemeHelper::FAMILY_SWITCH
]);
$filteredFormItems = $harness->formItems();
if (findStyleConfigurationItem($filteredFormItems, 'IPSViewStyleNativeFamily_switch') === null
    || findStyleConfigurationItem($filteredFormItems, 'IPSViewStyleNativeFamily_calendar') !== null) {
    throw new RuntimeException('Consumers must be able to restrict native IPSView families without changing the shared catalogue.');
}
$harness->setNativeFamilyNames(null);

$harness->setProperty(
    'IPSViewStyleNativeSwitchColors',
    json_encode(
        [
            [
                'Override'    => true,
                'Field'       => 'SwitchTrackColorActive',
                'DerivedFrom' => 'Accent color',
                'Color'       => 0x123456
            ],
            [
                'Override'    => false,
                'Field'       => 'SwitchTrackColorInactive',
                'DerivedFrom' => 'Inactive control background',
                'Color'       => 0x654321
            ]
        ],
        JSON_THROW_ON_ERROR
    )
);
$overrides = $harness->overrides();
if (($overrides['SwitchTrackColorActive'] ?? null) !== '#123456') {
    throw new RuntimeException('An enabled native IPSView color override was not resolved.');
}
if (array_key_exists('SwitchTrackColorInactive', $overrides)) {
    throw new RuntimeException('A disabled native IPSView color override must continue to inherit its base color.');
}

$nativeTheme = $harness->nativeTheme();
if (count($nativeTheme['colors'] ?? []) !== 109) {
    throw new RuntimeException('The shared IPSView configuration must resolve the complete 109-field native theme.');
}
if (($nativeTheme['colors']['SwitchTrackColorActive']['R'] ?? null) !== 0x12
    || ($nativeTheme['colors']['SwitchTrackColorActive']['G'] ?? null) !== 0x34
    || ($nativeTheme['colors']['SwitchTrackColorActive']['B'] ?? null) !== 0x56) {
    throw new RuntimeException('The native IPSView theme does not contain the enabled Switch override.');
}
if (($nativeTheme['colors']['ShadowColor']['R'] ?? null) !== 0
    || ($nativeTheme['colors']['ShadowColor']['G'] ?? null) !== 0
    || ($nativeTheme['colors']['ShadowColor']['B'] ?? null) !== 0) {
    throw new RuntimeException('The shared CSS shadow color was not bridged to the native IPSView ShadowColor field.');
}

$harness->setProperty('IPSViewStyleSource', IPSViewStyleConfigurationHelperHarness::IPSVIEW_STYLE_SOURCE_MEDIA);
$mediaWithoutView = json_encode(
    [
        'ColorPage' => [
            'A'       => 255,
            'R'       => 0,
            'G'       => 255,
            'B'       => 255,
            'Type'    => 0,
            'Pattern' => '12'
        ]
    ],
    JSON_THROW_ON_ERROR
);
$mediaStyle = $harness->resolvedStyle($mediaWithoutView);
if (($mediaStyle['ViewBackground'] ?? null) !== '#404040') {
    throw new RuntimeException('A current IPSView without ColorView must retain the native #404040 View background.');
}
if (($mediaStyle['PageBackground'] ?? null) !== '#00FFFF') {
    throw new RuntimeException('ColorPage must remain the independent IPSView page background.');
}

$mediaWithSeparateView = json_encode(
    [
        'ColorView' => [
            'A'       => 255,
            'R'       => 255,
            'G'       => 0,
            'B'       => 255,
            'Type'    => 0,
            'Pattern' => '12'
        ],
        'ColorPage' => [
            'A'       => 255,
            'R'       => 0,
            'G'       => 255,
            'B'       => 255,
            'Type'    => 0,
            'Pattern' => '12'
        ]
    ],
    JSON_THROW_ON_ERROR
);
$mediaStyle = $harness->resolvedStyle($mediaWithSeparateView);
if (($mediaStyle['ViewBackground'] ?? null) !== '#FF00FF') {
    throw new RuntimeException('ColorView must be imported as the independent IPSView View background.');
}
if (($mediaStyle['PageBackground'] ?? null) !== '#00FFFF') {
    throw new RuntimeException('ColorPage must not be reinterpreted when ColorView is present.');
}

$harness->setProperty('IPSViewStyleSource', IPSViewStyleConfigurationHelperHarness::IPSVIEW_STYLE_SOURCE_DARK);
if ($harness->overrides() !== []) {
    throw new RuntimeException('Native overrides must only modify the editable custom style source.');
}
$darkStyle = $harness->resolvedStyle();
if (($darkStyle['ShadowColor'] ?? null) !== 'rgba(0, 0, 0, 0.320)') {
    throw new RuntimeException('The resolved dark style must preserve its semantic ShadowColor source field.');
}
$darkNativeTheme = $harness->nativeTheme();
if (($darkNativeTheme['colors']['ShadowColor']['R'] ?? null) !== 0
    || ($darkNativeTheme['colors']['ShadowColor']['G'] ?? null) !== 0
    || ($darkNativeTheme['colors']['ShadowColor']['B'] ?? null) !== 0) {
    throw new RuntimeException('The dark preset form must derive the native ShadowColor without parsing its box shadow.');
}

$harness->setTranslationLanguage('de');
$germanPanel = findStyleConfigurationItem($harness->formItems(), 'IPSViewStyleNativeColorsPanel');
if (($germanPanel['caption'] ?? null) !== 'Erweiterte IPSView-Farben') {
    throw new RuntimeException('The shared native IPSView color panel is not translated by the helper catalog.');
}

$elements = [
    [
        'type'    => 'Label',
        'caption' => 'Configure the shared IPSView style used by the standalone HTML page.'
    ]
];
if (!$harness->insertFormItems($elements)
    || findStyleConfigurationItem($elements, 'IPSViewStyleNativeColorsPanel') === null) {
    throw new RuntimeException('The existing style-form marker did not expand to the complete shared configuration.');
}

$themed = new class() extends IPSViewStyleConfigurationHelperHarness {
    public array $design = [];

    public function css(): string
    {
        return $this->IPSViewStyleCSSVariables('.widget');
    }

    public function copyValues(): array
    {
        return $this->IPSViewStyleCustomPropertyValues();
    }

    protected function VisuToolkitDesign(bool $ipsView): array
    {
        return $ipsView ? $this->design : [];
    }
};
$themed->register();
$themed->setProperty('IPSViewStyleTransparentBackground', true);
$themed->setProperty('IPSViewStylePageBackgroundOpacity', 35);
$themed->setProperty('IPSViewStyleControlActiveBackgroundOpacity', 0);
$themed->setProperty('IPSViewStyleCriticalColor', 0x993311);
$themed->setProperty('IPSViewStyleNativeChartColors', '[{"Field":"ChartGraphFillColor","Override":true,"Color":1193046}]');
$localProperties = $themed->properties();
$copy = $themed->copyValues();
$localStyle = $themed->resolvedStyle();
$localCSS = $themed->css();
$themed->design = [
    'primaryBackgroundColor'   => '#172839',
    'primaryTextColor'         => '#FFFEDD',
    'secondaryBackgroundColor' => '#334455',
    'secondaryTextColor'       => '#F0F0F0',
    'defaultCardColor'         => '#102030',
    'onDefaultCardColor'       => '#FEDCBA',
    'onDarkCardColor'          => '#FFFFFF',
    'onLightCardColor'         => '#000000',
    'accentColor'              => '#445566',
    'onAccentColor'            => '#FFFFCC',
    'errorColor'               => '#770000',
    'onErrorColor'             => '#FFEEDD',
    'defaultChartColor'        => '#AB6712',
    'borderRadius'             => 3,
    'titleSizeStrategy'        => 0,
    'fixedTitleSizeIndex'      => 1
];
$style = $themed->resolvedStyle();
foreach ([
    'ViewBackground'          => '#334455',
    'PageBackground'          => 'rgba(16, 32, 48, 0.350)',
    'ControlBackground'       => '#102030',
    'ControlActiveOpacity'    => 0.0,
    'ColorScheme'             => 'dark',
    'Text'                    => '#FEDCBA',
    'LabelText'               => '#FEDCBA',
    'Accent'                  => '#445566',
    'AccentSoft'              => 'rgba(68, 85, 102, 0.180)',
    'AccentContrast'          => '#FFFFCC',
    'TextActive'              => '#FFFFCC',
    'Critical'                => '#993311',
    'BorderRadius'            => 9.0,
    'Shadow'                  => $localStyle['Shadow'],
    'BorderWidth'             => $localStyle['BorderWidth'],
    'FontSize'                => $localStyle['FontSize']
] as $field => $expected) {
    assertSameValue($expected, $style[$field], 'Resolve design before deriving ' . $field);
}
$css = $themed->css();
foreach (['background: transparent', 'appbar-background: #172839', 'appbar-text: #FFFEDD', 'view-text: #F0F0F0',
    'on-dark-card: #FFFFFF', 'on-light-card: #000000', 'error-background: #770000', 'on-error: #FFEEDD',
    'chart: #AB6712', 'role-chart: var(--ipsview-chart)', 'title-size-strategy: 0', 'fixed-title-size-index: 1', 'radius: 9px'] as $declaration) {
    assertTrueValue(str_contains($css, '--ipsview-' . $declaration . ';'), 'Missing IPSView design token ' . $declaration);
}
$native = $themed->nativeTheme()['colors'];
$chartRows = array_column(findStyleConfigurationItem($themed->formItems(), 'IPSViewStyleNativeChartColors')['values'], 'Color', 'Field');
foreach (['ChartGraphFillColor' => 0x123456, 'ChartGraphLineColor' => 0xAB6712, 'ChartGraphLineColorMin' => 0x445566, 'ChartGraphLineColorMax' => 0x993311] as $field => $expected) {
    $color = $native[$field];
    assertSameValue($expected, ($color['R'] << 16) | ($color['G'] << 8) | $color['B'], 'Native color priority for ' . $field);
    assertSameValue($expected, $chartRows[$field], 'Native preview matches output for ' . $field);
}
assertSameValue($localProperties, $themed->properties(), 'Design resolution never writes local preferences');
assertSameValue($copy, $themed->copyValues(), 'Keep the editable copy independent of the design');
foreach ([$themed::IPSVIEW_STYLE_SOURCE_DARK, $themed::IPSVIEW_STYLE_SOURCE_MEDIA, $themed::IPSVIEW_STYLE_SOURCE_PROFILE, $themed::IPSVIEW_STYLE_SOURCE_PRESET_WARM] as $source) {
    $themed->setProperty('IPSViewStyleSource', $source);
    $design = $themed->design;
    $themed->design = [];
    $protectedCSS = $themed->css();
    $themed->design = $design;
    assertSameValue($protectedCSS, $themed->css(), 'Protected source ignores external design ' . $source);
}
$themed->setProperty('IPSViewStyleSource', $themed::IPSVIEW_STYLE_SOURCE_CUSTOM);
$themed->design = ['borderRadius' => 0, 'accentColor' => '#FFFFFF'];
assertSameValue(0.0, $themed->resolvedStyle()['BorderRadius'], 'Zero radius remains square');
assertSameValue('#000000', $themed->resolvedStyle()['AccentContrast'], 'Missing accent foreground uses the calculated contrast');
assertSameValue($localStyle['PageBackground'], $themed->resolvedStyle()['PageBackground'], 'Partial design preserves local opacity and color');
$themed->design = [];
assertSameValue($localCSS, $themed->css(), 'Clearing the design restores byte-identical local CSS');

fwrite(STDOUT, "IPSView shared style configuration checks passed.\n");
