<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VisuToolkitHelper;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/VisuToolkitHelper.php';

const IPS_KERNELSTARTED = 10001;
const OM_UNREGISTER = 10402;
const IM_CHANGESTATUS = 10505;
const IM_CHANGESETTINGS = 10506;
const CORE = '{C0B877FD-7401-CC8A-068A-14DD88B619F5}';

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
    return $module === CORE ? array_keys($GLOBALS['cores']) : [];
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
    protected const VISU_TOOLKIT_BINDINGS = [
        'warning' => ['VisualizationThemeWarningColor', 'IPSViewStyleWarningColor'],
        'event'   => [],
        'neutral' => [],
        'blue'    => ['TileDeviceColor', 'IPSViewDeviceColor']
    ];
}

$cores = $calls = $json = [];
$probe = new ToolkitProbe();
$probe->register();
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
echo "Visu Toolkit checks passed.\n";
