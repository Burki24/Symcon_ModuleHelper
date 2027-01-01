<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\IPSViewStyleConfigurationHelper;
use Burki24\SymconModuleHelper\VisualizationThemeConfigurationHelper;
use Burki24\SymconModuleHelper\VisualizationThemeHelper;
use Burki24\SymconModuleHelper\VisuToolkitHelper;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/VisuToolkitHelper.php';
require_once __DIR__ . '/../src/VisualizationThemeHelper.php';
require_once __DIR__ . '/../src/VisualizationThemeConfigurationHelper.php';
require_once __DIR__ . '/../src/IPSViewStyleConfigurationHelper.php';

const IPS_KERNELSTARTED = 10001;
const OM_UNREGISTER = 10402;
const CORE = '{C0B877FD-7401-CC8A-068A-14DD88B619F5}';
const TILE_VISU = '{B5B875BB-9B76-45FD-4E67-2607E45B3AC4}';

function IPS_GetProperty(int $id, string $key): int
{
    $GLOBALS['lookups'][] = [$id, $key];
    return $GLOBALS['links'][$id] ?? throw new RuntimeException('Property unavailable');
}

function IPS_InstanceExists(int $id): bool
{
    return isset($GLOBALS['cores'][$id]);
}

function IPS_GetInstance(int $id): array
{
    return $GLOBALS['cores'][$id];
}

function IPS_GetInstanceListByModuleID(string $module): array
{
    return array_keys(array_filter($GLOBALS['cores'], static fn (array $instance): bool => $instance['ModuleInfo']['ModuleID'] === $module));
}

function WWXVT_GetColors(int $id): string
{
    $GLOBALS['calls'][] = $id;
    return $GLOBALS['json'][$id] ?? throw new RuntimeException('Offline');
}

function IPS_GetName(int $id): string
{
    return 'Core ' . $id;
}

class ToolkitProbe
{
    use VisuToolkitHelper {
        RegisterVisuToolkitProperties as public register;
        ApplyVisuToolkit as public apply;
        HandleVisuToolkitMessage as public notify;
        VisuToolkitDecode as public decode;
        VisuToolkitDesign as public design;
        VisuToolkitSelectionColors as public selectionColors;
        VisuToolkitStatusCSS as public css;
        VisuToolkitReferences as public references;
        VisuToolkitTileHTML as public render;
        VisuToolkitIPSViewStyle as public custom;
        VisuToolkitForm as public form;
    }

    protected const VISU_TOOLKIT_ROLES = ['info', 'ok', 'warning', 'error'];
    protected const VISU_TOOLKIT_IPSVIEW_ROLES = ['warning'];
    private const IPSVIEW_STYLE_SOURCE_CUSTOM = 0;
    private const IPSVIEW_STYLE_CUSTOM_DEFAULTS = ['Warning' => 0xE6A93F];
    public array $properties = ['IPSViewStyleWarningColor' => 0xE6A93F];
    public array $local = [];
    public int $source = 0;
    public array $messages = [7 => [1]];
    public array $refs = [7];
    public array $payloads = [];
    public array $updates = [];
    private array $buffers = [];

    public function GetVisualizationTile(): string
    {
        return $this->render('<body></body>');
    }

    protected function RefreshVisuToolkitPages(bool $tile, bool $ips): void
    {
        $this->updates[] = [$tile, $ips];
    }

    protected function RegisterPropertyInteger(string $name, int $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function ReadPropertyInteger(string $name): int
    {
        return $this->properties[$name];
    }

    protected function GetMessageList(): array
    {
        return $this->messages;
    }

    protected function RegisterMessage(int $sender, int $message): void
    {
        $this->messages[$sender][] = $message;
    }

    protected function UnregisterMessage(int $sender, int $message): void
    {
        $this->messages[$sender] = array_diff($this->messages[$sender], [$message]);
    }

    protected function GetReferenceList(): array
    {
        return $this->refs;
    }

    protected function RegisterReference(int $id): void
    {
        $this->refs[] = $id;
    }

    protected function UnregisterReference(int $id): void
    {
        $this->refs = array_diff($this->refs, [$id]);
    }

    protected function SetBuffer(string $name, string $value): void
    {
        $this->buffers[$name] = $value;
    }

    protected function GetBuffer(string $name): string
    {
        return $this->buffers[$name] ?? '';
    }

    protected function VisualizationThemeColorOverrides(): array
    {
        return $this->local;
    }

    protected function IPSViewStyleSource(): int
    {
        return $this->source;
    }

    protected function HelperTranslationLanguageOverride(): string
    {
        return 'en';
    }

    protected function UpdateVisualizationValue(string $json): void
    {
        $this->payloads[] = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
    }
}

final class AutomaticToolkitProbe extends ToolkitProbe
{
    use VisualizationThemeHelper;

    protected const VISU_TOOLKIT_BINDINGS = [
        'warning' => ['VisualizationThemeWarningColor', 'IPSViewStyleWarningColor'],
        'event'   => [],
        'neutral' => [],
        'blue'    => ['TileDeviceColor', 'IPSViewDeviceColor']
    ];
    public array $designEnabled = [false, false];

    protected function VisuToolkitDesignEnabled(bool $ipsView): bool
    {
        return $this->designEnabled[(int) $ipsView];
    }
}

$cores = $calls = $json = [];
$probe = new ToolkitProbe();
$probe->register();
// Sensor-only hosts may provide no instance message constants before a core is linked.
assertFalseValue($probe->notify(7, 10603), 'Leave unrelated variable updates to the host without any toolkit link');
const IM_CHANGESTATUS = 10505;
const IM_CHANGESETTINGS = 10506;
$probe->apply();
$form = ['elements' => [['name' => 'TileDesignerColors', 'items' => []], ['name' => 'IPSViewDesignerStyle', 'items' => []]]];
assertSameValue($form, $probe->form($form), 'No picker when no core is installed');
assertSameValue([], $calls, 'No lookup without an explicit assignment');
foreach (['', '[]', 'null', 'not JSON', '{"version":2,"roles":{"info":"#123456"}}', '{"version":1,"roles":{"info":"#123456;bad"}}'] as $invalid) {
    assertSameValue([], ToolkitProbe::decode($invalid), 'Reject invalid schemas and CSS');
}
foreach ([0.49, 0.5, 0.9, 0.91, '0.5'] as $threshold) {
    $result = ToolkitProbe::decode(json_encode(['version' => 1, 'contrast' => $threshold, 'roles' => ['ok' => '#aaaabb']]));
    assertSameValue(in_array($threshold, [0.5, 0.9], true) ? $threshold : 0.72, $result['contrast'], 'Check threshold boundaries without coercion');
}
$cores[11] = $cores[12] = ['ModuleInfo' => ['ModuleID' => CORE], 'InstanceStatus' => 102];
$cores[13] = ['ModuleInfo' => ['ModuleID' => 'other'], 'InstanceStatus' => 102];
$json[11] = '{"version":1,"roles":{"warning":"#FFFF00","info":"#000011","ok":"#000011","neutral":"#000000","error":"malformed"}}';
$json[12] = '{"version":1,"roles":{"warning":"#aa0011"}}';
assertSameValue([CORE], $probe->form($form)['elements'][0]['items'][0]['validModules'], 'Only a core can be selected');
$probe->properties['VisuToolkitInstance'] = 13;
$probe->apply();
assertSameValue([], $calls, 'Do not read a foreign module');
$probe->properties['VisuToolkitInstance'] = 11;
$probe->properties['IPSViewVisuToolkitInstance'] = 12;
$probe->apply();
assertSameValue([11, 12], $calls, 'Independent sources');
assertSameValue('#AA0011', $probe->custom([])['Warning'], 'Custom IPSView uses the selected second source');
$json[12] = '{"version":1,"contrast":0.5,"roles":{"warning":"#757575"}}';
$probe->notify(12, IM_CHANGESETTINGS);
$json[12] = '{"version":1,"contrast":0.9,"roles":{"warning":"#757575"}}';
$probe->notify(12, IM_CHANGESETTINGS);
assertSameValue([[false, true], [false, true]], $probe->updates, 'An IPSView-only change of contrast refreshes the stored page');
$probe->source = 1;
assertSameValue([], $probe->custom([]), 'IPSView media is protected');
$probe->source = 0;
$probe->properties['IPSViewStyleWarningColor'] = 0;
assertSameValue([], $probe->custom([]), 'Explicit black takes priority');
$html = $probe->GetVisualizationTile();
assertTrueValue(str_contains($html, '--symc-on-warning:#000000') && str_contains($html, '--symc-on-info:#FFFFFF'), 'Light and dark filled surfaces');
assertTrueValue(str_contains($html, '--symc-success:#000011') && !str_contains($html, '--symc-danger:'), 'Only valid role overrides');
assertTrueValue(str_contains(json_encode($probe->form($form)), 'Visu Core'), 'Color origin is available');
assertSameValue([11, 12, 12, 12], $calls, 'No access per render');
assertFalseValue($probe->notify(7, OM_UNREGISTER), 'Preserve unrelated handling');
$probe->notify(11, IM_CHANGESETTINGS);
assertSameValue(1, count($probe->payloads), 'Do not push unchanged colors');
$probe->local = ['--symc-warning' => '#112233'];
$probe->apply();
assertFalseValue(str_contains($probe->GetVisualizationTile(), '--symc-warning:'), 'Local color wins');
$probe->local = [];
$probe->apply();
$cores[11]['InstanceStatus'] = 104;
$probe->notify(11, IM_CHANGESTATUS);
assertSameValue([], end($probe->payloads)['colors'], 'Remove old overrides while inactive');
$cores[11]['InstanceStatus'] = 102;
$probe->notify(11, IM_CHANGESTATUS);
assertSameValue('#FFFF00', end($probe->payloads)['colors']['--symc-warning'], 'Resume automatically');
unset($json[11]);
$probe->notify(11, IM_CHANGESETTINGS);
assertSameValue([], end($probe->payloads)['colors'], 'Provider exceptions fall back');
$probe->properties['VisuToolkitInstance'] = 12;
$probe->apply();
assertSameValue([], $probe->messages[11], 'Old source released');
assertSameValue(3, count($probe->messages[12]), 'One subscription for shared source');
assertFalseValue($probe->notify(0, IPS_KERNELSTARTED), 'Kernel handling continues');
$probe->notify(12, OM_UNREGISTER);
assertSameValue([7], $probe->refs, 'Keep unrelated references');
assertSameValue([1], $probe->messages[7], 'Keep unrelated messages');
$probe->properties['VisuToolkitInstance'] = $probe->properties['IPSViewVisuToolkitInstance'] = 0;
$probe->apply();
assertSameValue([], $probe->messages[0], 'Only owned kernel subscription is released');
$allRoles = ['info', 'ok', 'warning', 'error', 'event', 'task', 'neutral', 'all'];
$allColors = ['green', 'blue', 'yellow', 'orange', 'red', 'violet', 'gray', 'brown'];
$full = ToolkitProbe::decode(json_encode([
    'version' => 1,
    'roles'   => array_fill_keys([...$allRoles, 'blue', 'unknown'], '#abcdef'),
    'palette' => array_fill_keys([...$allColors, 'warning', 'malicious'], '#123456')
], JSON_THROW_ON_ERROR));
assertSameValue($allRoles, array_keys($full['roles']), 'Keep all eight role names in their own namespace');
assertSameValue($allColors, array_keys($full['palette']), 'Keep only the eight palette colors');
$automatic = new AutomaticToolkitProbe();
$automatic->register();
$cores = [11 => $cores[11]];
$json[11] = '{"version":1,"roles":{"warning":"#C0FFEE","event":"#AB00FF","task":"#000000"},"palette":{"blue":"#001122","orange":"#FFFFFF"}}';
$picker = $automatic->form($form)['elements'][0]['items'][0];
assertSameValue([-1, 11], array_column($picker['options'], 'value'), 'One click selects the only core without changing its ID');
$automatic->local = ['--symc-warning' => '#000000'];
$automatic->properties['VisuToolkitColorSource'] = 11;
$automatic->properties['IPSViewVisuToolkitInstance'] = 11;
$automatic->apply();
$rules = end($automatic->payloads)['colors'];
assertSameValue(['--visu-toolkit-warning' => '#C0FFEE', '--visu-toolkit-event' => '#AB00FF', '--visu-toolkit-blue' => '#001122'], $rules, 'Only bound values are published');
assertSameValue('#C0FFEE', $automatic->custom([])['Warning'], 'Independent legacy IPSView assignment');
$automatic->properties['IPSViewStyleWarningColor'] = 0;
assertSameValue([], $automatic->custom([]), 'Legacy local values still win');
$automatic->properties['IPSViewVisuToolkitColorSource'] = 11;
$automatic->apply();
assertSameValue('#C0FFEE', $automatic->custom(['Warning' => '#000000'])['Warning'], 'The new mode temporarily overrides the local color');
$automatic->source = 1;
assertSameValue([], $automatic->custom([]), 'Protected profiles stay protected');
$automatic->source = 0;
$cores[12] = $cores[11];
assertSameValue([0, 11, 12], array_column($automatic->form($form)['elements'][0]['items'][0]['options'], 'value'), 'Multiple sources never auto-switch');
$json[11] = '{"version":1,"roles":{"warning":"#C0FFEE","event":"#AB00FF"},"palette":{"blue":"#102030"}}';
$automatic->notify(11, IM_CHANGESETTINGS);
assertSameValue('#102030', end($automatic->payloads)['colors']['--visu-toolkit-blue'], 'Palette-only updates reach the browser');
$json[11] = '{"version":1,"roles":{"warning":"#C0FFEE"},"palette":{"blue":"#ABCDEF;bad"}}';
$automatic->notify(11, IM_CHANGESETTINGS);
assertSameValue(['--visu-toolkit-warning' => '#C0FFEE'], end($automatic->payloads)['colors'], 'Remove missing and malformed entries independently');
$automatic->properties['VisuToolkitColorSource'] = $automatic->properties['IPSViewVisuToolkitColorSource'] = 0;
$automatic->apply();
assertSameValue([], end($automatic->payloads)['colors'], 'Disabling restores the underlying tile colors');
assertSameValue([7], $automatic->refs, 'Disabling overrides the stored legacy selection and releases the core');
assertSameValue(0, $automatic->properties['IPSViewStyleWarningColor'], 'Never rewrite stored colors');

// Public Visu Core README example, with synthetic instance IDs. Keep field types and zero values exact.
$example = [
    'primaryBackgroundColor'   => '#111C2D',
    'primaryTextColor'         => '#FFFFFF',
    'secondaryBackgroundColor' => '#E9E9E9',
    'secondaryTextColor'       => '#000000',
    'accentColor'              => '#00CDAB',
    'onAccentColor'            => '#FFFFFF',
    'defaultCardColor'         => '#FFFFFF',
    'onDefaultCardColor'       => '#000000',
    'onDarkCardColor'          => '#FFFFFF',
    'onLightCardColor'         => '#000000',
    'errorColor'               => '#F44336',
    'onErrorColor'             => '#FFFFFF',
    'defaultChartColor'        => '#00CDAB',
    'borderRadius'             => 3,
    'titleSizeStrategy'        => 2,
    'fixedTitleSizeIndex'      => 2
];
$response = static fn (mixed $design): string => json_encode(['version' => 1, 'roles' => ['warning' => '#C0FFEE'], 'design' => $design], JSON_THROW_ON_ERROR);
assertSameValue($example, ToolkitProbe::decode($response($example))['design'], 'Keep all 16 documented design parameters');
foreach ([null, false, 1, 'bad', [], ['unknown' => '#ABCDEF']] as $invalid) {
    assertSameValue([], ToolkitProbe::decode($response($invalid))['design'], 'An optional design may be empty or invalid');
}
$partial = ['accentColor' => '#abcdef', 'primaryTextColor' => '#123456;bad', 'otherColor' => '#000000', 'onErrorColor' => 1, 'borderRadius' => 0, 'titleSizeStrategy' => 0, 'fixedTitleSizeIndex' => 0];
assertSameValue(['accentColor' => '#ABCDEF', 'borderRadius' => 0, 'titleSizeStrategy' => 0, 'fixedTitleSizeIndex' => 0], ToolkitProbe::decode($response($partial))['design'], 'Normalize only known colors and retain zeros');
foreach ([-1, 11, true, '2', 1.5, []] as $invalid) {
    $bad = array_fill_keys(['borderRadius', 'titleSizeStrategy', 'fixedTitleSizeIndex'], $invalid);
    assertSameValue([], ToolkitProbe::decode($response($bad))['design'], 'Reject invalid sizes without coercion');
}
assertSameValue(['borderRadius' => 10], ToolkitProbe::decode($response(['borderRadius' => 10, 'titleSizeStrategy' => 3, 'fixedTitleSizeIndex' => 3]))['design'], 'Radius and title indices have separate ranges');

$design = new AutomaticToolkitProbe();
$design->register();
$cores[21] = $cores[22] = ['ModuleInfo' => ['ModuleID' => TILE_VISU], 'InstanceStatus' => 102];
$links = [11 => 21, 12 => 22];
$lookups = [];
$json[11] = $response($example);
$json[12] = $response(null);
$design->properties['VisuToolkitColorSource'] = 11;
$design->properties['IPSViewVisuToolkitColorSource'] = 12;
$design->apply();
assertSameValue([], $lookups, 'Color-only consumers never probe visualization properties');
assertSameValue([], $design->design(false), 'No design in existing automatic mode');
assertFalseValue(isset(end($design->payloads)['design']), 'Existing browser payload stays unchanged');
assertFalseValue(isset(end($design->payloads)['theme']), 'Color-only consumers have no additional CSS');
$design->designEnabled = [true, true];
$design->apply();
assertSameValue([11, 12, 21, 22], $design->references(), 'Keep both references even while one visualization has no design');
assertSameValue($example, $design->design(false), 'Initial tile design');
assertSameValue($example, end($design->payloads)['design'], 'Initial push matches the cached values');
$theme = [
    '--symc-appbar-background'      => '#111C2D',
    '--symc-appbar-text'            => '#FFFFFF',
    '--symc-page-background'        => '#E9E9E9',
    '--symc-page-text'              => '#000000',
    '--symc-background'             => '#FFFFFF',
    '--symc-text'                   => '#000000',
    '--symc-on-dark-card'           => '#FFFFFF',
    '--symc-on-light-card'          => '#000000',
    '--symc-accent'                 => '#00CDAB',
    '--symc-on-accent'              => '#FFFFFF',
    '--symc-error-background'       => '#F44336',
    '--symc-on-error'               => '#FFFFFF',
    '--symc-chart'                  => '#00CDAB',
    '--symc-radius-small'           => '6px',
    '--symc-radius-medium'          => '9px',
    '--symc-radius-large'           => '12px',
    '--symc-title-size-strategy'    => '2',
    '--symc-fixed-title-size-index' => '2'
];
assertSameValue($theme, end($design->payloads)['theme'], 'Separate card, page, app bar and error surfaces from role colors');
$initial = $design->GetVisualizationTile();
foreach ($theme as $name => $value) {
    assertTrueValue(str_contains($initial, $name . ':' . $value . ';'), 'Initial tile and push agree on ' . $name);
}
$json[11] = str_replace('#C0FFEE', '#ABCD00', $response($example));
$design->notify(11, IM_CHANGESETTINGS);
assertSameValue($theme, end($design->payloads)['theme'], 'A palette-only update keeps the full design layer');
assertFalseValue(isset(end($design->payloads)['design']), 'No spurious design event');
$json[11] = $response($example);
$design->notify(11, IM_CHANGESETTINGS);
$design->updates = [];
assertSameValue([], $design->design(true), 'No borrowing from another output');
$calls = $design->payloads = [];
$json[12] = $response(['borderRadius' => 0]);
assertTrueValue($design->notify(22, IM_CHANGESETTINGS), 'Recognize edits to the underlying visualization');
assertSameValue([12], $calls, 'Only reread the affected provider');
assertSameValue(['borderRadius' => 0], $design->design(true), 'Design added after startup');
assertSameValue([[false, true]], $design->updates, 'A radius-only change refreshes only IPSView');
assertSameValue([], $design->payloads, 'No tile push for an IPSView-only change');
$json[11] = $response(array_reverse($example, true) + ['unknown' => 1]);
$design->notify(21, IM_CHANGESETTINGS);
assertSameValue([], $design->payloads, 'Equivalent design and unknown fields do not trigger pushes');
$json[11] = $response(null);
$design->notify(21, IM_CHANGESETTINGS);
assertSameValue([], end($design->payloads)['design'], 'Clearing the design explicitly clears the browser');
assertFalseValue(isset(end($design->payloads)['theme']), 'Clear the complete CSS overlay');
assertFalseValue(str_contains($design->GetVisualizationTile(), '--symc-background:'), 'No stale card background on reload');
assertSameValue(['--visu-toolkit-warning' => '#C0FFEE'], end($design->payloads)['colors'], 'Keep the independent role bindings');
$links[11] = 22;
$json[11] = $json[12];
$design->notify(11, IM_CHANGESETTINGS);
assertSameValue(['--symc-radius-small' => '0px', '--symc-radius-medium' => '0px', '--symc-radius-large' => '0px'], end($design->payloads)['theme'], 'Only the three square radii survive a partial design');
assertFalseValue($design->notify(21, IM_CHANGESETTINGS), 'Ignore the previous visualization');
assertSameValue([], $design->messages[21], 'Release the previous visualization');
assertSameValue(3, count($design->messages[22]), 'Share visualization subscriptions');
$calls = [];
$json[11] = $json[12] = $response(['titleSizeStrategy' => 1]);
$design->notify(22, IM_CHANGESETTINGS);
assertSameValue([11, 12], $calls, 'A shared visualization updates both linked cores once');
assertSameValue([true, true], end($design->updates), 'Both outputs see a title-only change');
$cores[22]['InstanceStatus'] = 104;
$design->notify(22, IM_CHANGESTATUS);
assertSameValue([], $design->design(true), 'Clear an inactive visualization even if its file can still be read');
$cores[22]['InstanceStatus'] = 102;
$design->notify(22, IM_CHANGESTATUS);
assertSameValue(['titleSizeStrategy' => 1], $design->design(false), 'Resume on visualization recovery');
unset($json[11]);
$design->notify(11, IM_CHANGESETTINGS);
assertSameValue([], $design->design(false), 'A failed provider cannot leave stale design overrides');
$json[11] = $json[12];
$design->notify(22, IM_CHANGESETTINGS);
assertSameValue(['titleSizeStrategy' => 1], $design->design(false), 'The visualization can trigger recovery after a failed read');
$json[12] = $response(['accentColor' => '#FFFF00']);
assertFalseValue($design->notify(0, IPS_KERNELSTARTED), 'Kernel handling remains available to the host');
assertSameValue([false, true], end($design->updates), 'Refresh a design first available at kernel start');
$design->notify(22, OM_UNREGISTER);
assertSameValue([], $design->design(false), 'A removed visualization cannot keep stale design fields');
assertSameValue([], $design->design(true), 'Remove stale IPSView fields too');
assertSameValue([11, 12], $design->references(), 'Keep the two color providers after removal');
$links[11] = 12;
unset($links[12]);
$design->apply();
assertSameValue([11, 12], $design->references(), 'Ignore foreign modules and unavailable properties');
$links[11] = $links[12] = 21;
$design->source = 1;
$design->refs[] = 21;
$design->messages[21] = [IM_CHANGESETTINGS];
$design->apply();
assertSameValue([], $design->design(true), 'Existing media and presets remain protected');
assertFalseValue($design->notify(21, IM_CHANGESETTINGS), 'A borrowed message still reaches the host');
$design->properties['VisuToolkitColorSource'] = 0;
$design->apply();
assertSameValue([IM_CHANGESETTINGS], $design->messages[21], 'Preserve the host subscription');
assertTrueValue(in_array(21, $design->refs, true), 'Preserve a pre-existing host reference');
$design->source = 0;
$lookups = [];
$json[12] = '{"version":1,"roles":{"warning":"#C0FFEE"}}';
$design->apply();
assertSameValue([], $lookups, 'Older cores do not need a Visualization property');
assertSameValue([], $design->design(true), 'Older providers still work without design');
$design->properties['VisuToolkitColorSource'] = -1;
$design->properties['VisuToolkitInstance'] = 11;
$design->apply();
assertSameValue([], $design->design(false), 'A status-only selection never opts into design');
assertSameValue([], $lookups, 'Legacy selection does not register visualization observers');

class DesignerToolkitProbe extends ToolkitProbe
{
    use VisualizationThemeConfigurationHelper;
    use IPSViewStyleConfigurationHelper;

    protected const VISU_TOOLKIT_BINDINGS = ['warning' => ['VisualizationThemeWarningColor', 'IPSViewStyleWarningColor']];
    protected const VISU_TOOLKIT_DESIGN_OUTPUTS = ['tile', 'ipsview'];

    public function __construct()
    {
        $this->register();
        $this->RegisterVisualizationThemeProperties();
        $this->RegisterIPSViewStyleProperties();
    }

    public function designers(): array
    {
        $guide = ['type' => 'ExpansionPanel', 'items' => [['type' => 'Label', 'caption' => 'Module guide']]];
        $form = $this->form(['elements' => [
            $this->VisualizationDesignerPanel(false, 'Tile', $this->VisualizationThemeFormItems(), $guide),
            $this->VisualizationDesignerPanel(true, 'IPSView', $this->IPSViewStyleFormItems(), $guide)
        ]]);
        $items = json_decode(json_encode($form['elements'], JSON_THROW_ON_ERROR), true, 64, JSON_THROW_ON_ERROR);
        $named = [];
        while ($items) {
            $item = array_pop($items);
            if (isset($item['name'])) {
                $named[$item['name']] = $item;
            }
            array_push($items, ...($item['items'] ?? []));
        }
        return $named;
    }

    public function select(array $option): void
    {
        foreach ($option['value'] as $binding) {
            assertTrueValue(array_key_exists($binding['name'], $this->properties), 'Every option targets a registered property');
            $this->properties[$binding['name']] = $binding['value'];
        }
        $this->apply();
    }

    protected function HelperTranslationLanguageOverride(): string
    {
        return 'de';
    }

    protected function RegisterPropertyBoolean(string $name, bool $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyFloat(string $name, float $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterPropertyString(string $name, string $default): void
    {
        $this->properties[$name] = $default;
    }

    protected function RegisterAttributeInteger(string $name, int $default): void
    {
    }

    protected function ReadPropertyBoolean(string $name): bool
    {
        return $this->properties[$name];
    }

    protected function ReadPropertyString(string $name): string
    {
        return $this->properties[$name];
    }

    protected function ReadPropertyFloat(string $name): float
    {
        return $this->properties[$name];
    }
}

$designer = new DesignerToolkitProbe();
$designer->properties['VisualizationThemeUseCustomColors'] = true;
$designer->properties['VisualizationThemeBackgroundColor'] = 0x123456;
$designer->properties['IPSViewStyleBorderRadius'] = 17.0;
$core = $cores[11];
$visu = $cores[21];
$cores = [];
$tileSelect = 'VisuToolkitDesignSelection';
$ipsSelect = 'IPSViewVisuToolkitDesignSelection';
assertFalseValue(isset($designer->designers()[$tileSelect]), 'No picker without an available or assigned core');
$cores = [11 => $core, 21 => $visu];
$links[11] = 21;
$json[11] = $response($example);
$calls = [];
$before = $designer->properties;
$fields = $designer->designers();
$modes = ['Eigene Gestaltung verwenden', 'Farben aus Visu Toolkit übernehmen', 'Vollständiges Design aus Visu Toolkit übernehmen'];
assertSameValue('Module guide', $fields['TileDesignerGuide']['items'][0]['caption'], 'Keep the module-specific tile guide');
assertSameValue('Module guide', $fields['IPSViewDesignerGuide']['items'][0]['caption'], 'Keep the module-specific IPSView guide');
foreach ([$tileSelect => '', $ipsSelect => 'IPSView'] as $select => $prefix) {
    $options = $fields[$select]['options'];
    assertSameValue($modes, array_column($options, 'caption'), 'Three localized modes for ' . $select);
    foreach ($options as $option) {
        assertSameValue([$prefix . 'VisuToolkitColorSource', $prefix . 'VisuToolkitUseDesign'], array_column($option['value'], 'name'), 'Each option has identical binding names');
    }
    assertSameValue([-1, false], array_column($options[0]['value'], 'value'), 'Default configuration matches the first option');
}
assertSameValue($before, $designer->properties, 'Opening both designers preserves all settings');
assertSameValue([], $calls, 'Opening the form does not read remote colors');
$designer->select($fields[$tileSelect]['options'][2]);
$designer->select($fields[$ipsSelect]['options'][1]);
$fields = $designer->designers();
assertSameValue($example, $designer->design(false), 'One selection activates the complete tile design');
assertSameValue([], $designer->design(true), 'Colors alone never activate the IPSView design');
assertFalseValue($fields['VisualizationThemeBackgroundColor']['enabled'], 'Lock the applied card color');
assertTrueValue($fields['VisualizationThemeHeadingColor']['enabled'], 'Local heading remains editable');
assertFalseValue($fields['IPSViewStyleWarningColor']['enabled'], 'Retain existing palette locks');
assertTrueValue($fields['IPSViewStyleBorderRadius']['enabled'] ?? true, 'Keep local radius in color-only mode');
$tilePanel = json_encode($fields['TileDesignerColors'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
assertTrueValue(str_contains($tilePanel, '16/16') && str_contains($tilePanel, $fields['VisualizationThemeBackgroundColor']['caption'] . ' · #FFFFFF'), 'Design preview uses the existing field caption and effective value');
$image = $fields['TileDesignerColors']['items'][2]['items'][1]['image'];
$svg = base64_decode(explode(',', $image, 2)[1], true);
assertTrueValue(str_contains($svg, $fields['VisualizationThemeBackgroundColor']['caption'] . ' · #FFFFFF') && str_contains($svg, 'fill="#FFFFFF"'), 'Preview swatches match localized colors');
$cores[12] = $core;
$cores[22] = $visu;
$links[12] = 22;
$json[12] = $response(['borderRadius' => 0, 'secondaryBackgroundColor' => '#110022']);
$options = $designer->designers()[$ipsSelect]['options'];
assertSameValue(5, count($options), 'Offer both modes per core without automatic reassignment');
assertTrueValue(str_contains($options[4]['caption'], 'Core 12 · #12'), 'Core names and IDs distinguish multiple sources');
$designer->select($options[4]);
$fields = $designer->designers();
assertSameValue([11, 12], [$designer->properties['VisuToolkitColorSource'], $designer->properties['IPSViewVisuToolkitColorSource']], 'Selections remain independent');
assertFalseValue($fields['IPSViewStyleBorderRadius']['enabled'], 'Zero is a supplied radius');
assertFalseValue($fields['IPSViewStyleViewBackgroundColor']['enabled'], 'Lock the outer background');
foreach (['IPSViewStylePageBackgroundColor', 'IPSViewStyleViewBackgroundOpacity', 'IPSViewStyleBorderWidth', 'IPSViewStyleTextColor'] as $name) {
    assertTrueValue(isset($fields[$name]) && ($fields[$name]['enabled'] ?? true), 'Partial design keeps ' . $name . ' editable');
}
$ipsPanel = json_encode($fields['IPSViewDesignerStyle'], JSON_UNESCAPED_UNICODE);
assertTrueValue(str_contains($ipsPanel, 'unvollständig') && str_contains($ipsPanel, ' · 0 px'), 'Explain partial design and show zero radius');
$json[12] = $response(null);
$designer->notify(22, IM_CHANGESETTINGS);
$fields = $designer->designers();
assertTrueValue(str_contains(json_encode($fields['IPSViewDesignerStyle']), 'Kein eigenes Design'), 'Explain fallback for an empty design');
assertTrueValue($fields['IPSViewStyleBorderRadius']['enabled'] ?? true, 'Release missing design fields');
assertFalseValue($fields['IPSViewStyleWarningColor']['enabled'], 'Available role still applies');
$json[12] = '{"version":1,"roles":{"warning":"#C0FFEE"}}';
$designer->notify(12, IM_CHANGESETTINGS);
$fields = $designer->designers();
assertTrueValue(str_contains(json_encode($fields['IPSViewDesignerStyle']), 'Version 1.5'), 'Older toolkit needs a different hint from a missing design');
assertFalseValue($fields['IPSViewStyleWarningColor']['enabled'], 'An older toolkit still provides colors');
$designer->properties['IPSViewStyleSource'] = $designer::IPSVIEW_STYLE_SOURCE_DARK;
$designer->apply();
assertFalseValue($designer->designers()[$ipsSelect]['enabled'], 'Presets protect IPSView settings');
unset($cores[11]);
$designer->notify(11, OM_UNREGISTER);
$fields = $designer->designers();
assertSameValue([11, true], array_column(end($fields[$tileSelect]['options'])['value'], 'value'), 'Keep the unavailable source and its selected mode');
$designer->select($fields[$tileSelect]['options'][0]);
assertSameValue([0, false], [$designer->properties['VisuToolkitColorSource'], $designer->properties['VisuToolkitUseDesign']], 'Local mode clears the design and automatic link');
assertSameValue(0x123456, $designer->properties['VisualizationThemeBackgroundColor'], 'Keep the saved local tile color');
assertSameValue(17.0, $designer->properties['IPSViewStyleBorderRadius'], 'Keep the saved local radius');
$designer->properties['VisuToolkitInstance'] = 12;
$designer->properties['VisuToolkitColorSource'] = -1;
$designer->apply();
$options = $designer->designers()[$tileSelect]['options'];
assertSameValue([-1, false], array_column($options[0]['value'], 'value'), 'Legacy selection remains selected');
assertSameValue([0, false], array_column($options[1]['value'], 'value'), 'Explicit local mode can disable a legacy selection');
$single = new class() extends DesignerToolkitProbe {
    protected const VISU_TOOLKIT_DESIGN_OUTPUTS = ['tile'];

    protected function HelperTranslationLanguageOverride(): string
    {
        return 'en';
    }
};
$single->properties['VisuToolkitColorSource'] = 12;
$single->apply();
$fields = $single->designers();
assertSameValue('Use full design from Visu Toolkit', $fields[$tileSelect]['options'][2]['caption'], 'English design option');
assertSameValue([12, false], array_column($fields[$tileSelect]['options'][1]['value'], 'value'), 'Pre-existing automatic source remains in color mode');
assertFalseValue(isset($single->properties['IPSViewVisuToolkitUseDesign']), 'Opt in per output');
assertSameValue([-1, 12], array_column($fields['IPSViewVisuToolkitColorSource']['options'], 'value'), 'Unchanged IPSView picker uses scalar IDs');
assertFalseValue(isset($designer->properties['TileAutoSelectionContrast']), 'Design-only hosts keep their existing controls');
$selection = new class() extends DesignerToolkitProbe {
    protected const VISU_TOOLKIT_SELECTION_OUTPUTS = ['tile', 'ipsview'];
};
$cores[11] = $core;
$cores[21] = $visu;
$links[11] = 21;
$json[11] = $response($example);
foreach (['Tile', 'IPSView'] as $output) {
    $prefix = $output === 'Tile' ? '' : 'IPSView';
    $selection->properties[$prefix . 'VisuToolkitColorSource'] = 11;
    assertFalseValue($selection->properties[$output . 'AutoSelectionContrast'], 'Contrast correction defaults to off');
    $selection->properties[$prefix . 'VisuToolkitUseDesign'] = true;
}
$selection->apply();
$fields = $selection->designers();
assertSameValue('CheckBox', $fields['TileAutoSelectionContrast']['type'], 'Tile opt-in');
assertTrueValue($fields['IPSViewAutoSelectionContrast']['enabled'], 'Custom IPSView opt-in');
assertSameValue('#D1F6F0', $selection->selectionColors(false)['--visu-toolkit-selection'], 'Composite 18 percent over white');
assertSameValue('#FFFFFF', $selection->selectionColors(true)['--visu-toolkit-selection-text'], 'Preserve supplied white by default');
$selection->properties['IPSViewAutoSelectionContrast'] = true;
$selection->apply();
assertSameValue('#000000', $selection->selectionColors(true)['--visu-toolkit-selection-text'], 'Correct white on turquoise');
assertSameValue('#FFFFFF', $selection->selectionColors(false)['--visu-toolkit-on-accent'], 'Independent tile setting');
assertTrueValue(str_contains($selection->css(true), '--visu-toolkit-design-accent:#00CDAB'), 'Publish the accent separately');
$selection->properties['TileAutoSelectionContrast'] = true;
$selection->apply();
$last = end($selection->payloads);
assertSameValue('#000000', $last['colors']['--visu-toolkit-on-accent'], 'Refresh open tiles when only the switch changes');
$json[11] = $response(['accentColor' => '#000011', 'onAccentColor' => '#FFEEEE', 'defaultCardColor' => '#000000', 'onDefaultCardColor' => '#111111']);
$selection->notify(21, IM_CHANGESETTINGS);
assertSameValue('#FFEEEE', $selection->selectionColors(true)['--visu-toolkit-selection-text'], 'Keep legible text');
assertSameValue('#FFFFFF', $selection->selectionColors(false)['--visu-toolkit-selection-text'], 'Correct dark text on a dark card');
$selection->properties['IPSViewStyleSource'] = $selection::IPSVIEW_STYLE_SOURCE_DARK;
$selection->apply();
assertFalseValue($selection->designers()['IPSViewAutoSelectionContrast']['enabled'], 'Protect presets');
assertSameValue([], $selection->selectionColors(true), 'No overrides for presets');
$json[11] = $response(['borderRadius' => 0]);
$selection->notify(21, IM_CHANGESETTINGS);
assertSameValue([], $selection->selectionColors(false), 'Release all selection tokens when the accent disappears');
$selection->properties['VisuToolkitUseDesign'] = false;
$json[11] = $response($example);
$selection->apply();
assertSameValue([], $selection->selectionColors(false), 'No overrides for palette mode');
echo "Visu Toolkit checks passed.\n";
