<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\IPSViewFontCatalogHelper;
use Burki24\SymconModuleHelper\IPSViewStylePresetHelper;

/** @return array<string,mixed>|null */
function ipsViewStyleCustomCopyFindControl(array $items, string $caption): ?array
{
    foreach ($items as $item) {
        if (($item['caption'] ?? '') === $caption) {
            return $item;
        }
        if (is_array($item['items'] ?? null)) {
            $result = ipsViewStyleCustomCopyFindControl($item['items'], $caption);
            if ($result !== null) {
                return $result;
            }
        }
    }

    return null;
}

$copyHarness = new IPSViewStyleHelperHarness();
$copyHarness->register();
$copyProperties = $copyHarness->properties();

assertSameValue(
    IPSViewFontCatalogHelper::STYLE_REGULAR,
    $copyProperties['IPSViewStyleFontStyle'] ?? null,
    'The custom style must default to the regular font cut.'
);

$copyHarness->setProperty('IPSViewStyleViewBackgroundColor', 0x010203);
$copyHarness->setProperty(
    'IPSViewStyleSource',
    IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_PRESET_WATER
);
$waterPalette = IPSViewStylePresetHelper::palette(IPSViewStylePresetHelper::PRESET_WATER);
$waterViewColor = (int) hexdec(substr($waterPalette[IPSViewStylePresetHelper::ROLE_VIEW_BACKGROUND], 1));
$waterForm = $copyHarness->formItems();
$viewControl = ipsViewStyleCustomCopyFindControl($waterForm, 'View background');
assertSameValue(false, $viewControl['enabled'] ?? null, 'Preset color values must be read-only.');
assertSameValue($waterViewColor, $viewControl['value'] ?? null, 'Preset colors must show their effective values.');
assertFalseValue(isset($viewControl['name']), 'Read-only preset previews must not be bound to custom properties.');
assertSameValue(
    0x010203,
    $copyHarness->properties()['IPSViewStyleViewBackgroundColor'],
    'Displaying a preset must not overwrite the stored custom style.'
);

$mediaControl = ipsViewStyleCustomCopyFindControl($waterForm, 'IPSView media object');
$profileControl = ipsViewStyleCustomCopyFindControl($waterForm, 'Style profile media object');
assertSameValue(false, $mediaControl['visible'] ?? null, 'The IPSView media selector must be hidden for presets.');
assertSameValue(false, $profileControl['visible'] ?? null, 'The profile media selector must be hidden for presets.');

$copyButton = ipsViewStyleCustomCopyFindControl($waterForm, 'Copy to custom style');
assertSameValue('Button', $copyButton['type'] ?? null, 'Preset sources must offer a copy-to-custom action.');
$copyScript = $copyButton['onClick'] ?? '';
assertTrueValue(str_contains($copyScript, '_IPSViewStageCustomStyle'), 'The button must call the consumer module’s form action.');
assertFalseValue(str_contains($copyScript, 'IPS_SetProperty') || str_contains($copyScript, 'IPS_ApplyChanges'), 'Copy must not save any properties.');

$mediaColors = [
    'ColorView' => ['A' => 128, 'R' => 255, 'G' => 0, 'B' => 255, 'Type' => 0, 'Pattern' => '12'],
    'ColorPage' => ['A' => 255, 'R' => 0, 'G' => 255, 'B' => 255, 'Type' => 0, 'Pattern' => '12']
];
$copyCases = [
    'preset'                  => [IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_PRESET_WATER, '', $waterViewColor, []],
    'IPSView media'           => [IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_MEDIA, json_encode($mediaColors, JSON_THROW_ON_ERROR), 0xFF00FF,
        ['IPSViewStylePageBackgroundColor' => 0x00FFFF, 'IPSViewStyleViewBackgroundOpacity' => 50]],
    'media without ColorView' => [IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_MEDIA, json_encode(['ColorPage' => $mediaColors['ColorPage']], JSON_THROW_ON_ERROR), 0x404040,
        ['IPSViewStylePageBackgroundColor' => 0x00FFFF, 'IPSViewStyleViewBackgroundOpacity' => 100]],
    'style profile'           => [IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_PROFILE, $profileJSON, 0x123456,
        ['IPSViewStyleViewBackgroundOpacity' => 85, 'IPSViewStyleFontScale' => 125, 'IPSViewStyleFontStyle' => IPSViewFontCatalogHelper::STYLE_BOLD_ITALIC]]
];
foreach ($copyCases as $case => [$source, $document, $viewColor, $expected]) {
    $draft = new IPSViewStyleConfigurationHelperHarness();
    $draft->register();
    $draft->setStyleDocument($document);
    $draft->setProperty('IPSViewStyleSource', $source);
    $draft->setProperty('IPSViewStyleViewBackgroundColor', 0x010203);
    $draft->setProperty('IPSViewStyleMediaID', 12345);
    $draft->setProperty('IPSViewStyleProfileMediaID', 12346);
    $draft->setProperty('IPSViewStyleTransparentBackground', true);
    $draft->setProperty('IPSViewStyleNativeSwitchColors', '[{"Field":"SwitchTrackColorActive","Override":true,"Color":17}]');
    $saved = $draft->properties();
    $form = $draft->formItems();
    $preview = ipsViewStyleCustomCopyFindControl($form, 'View background');
    assertSameValue($viewColor, $preview['value'] ?? null, "The preview must show the expected View color for {$case}.");
    assertSameValue(false, findStyleConfigurationItem($form, 'IPSViewStyleCustomFields')['visible'] ?? null, 'Custom fields remain hidden before copying.');

    $draft->IPSViewStageCustomStyle();
    $updates = $draft->formUpdates();
    foreach (array_keys($updates) as $name) {
        assertTrueValue(findStyleConfigurationItem($form, $name) !== null, "The draft action must target a control in the original form: {$name}.");
    }
    $expected += ['IPSViewStyleSource' => 0, 'IPSViewStyleViewBackgroundColor' => $viewColor];
    foreach ($expected as $name => $value) {
        assertSameValue($value, $updates[$name]['value'] ?? null, "Copy stages the expected {$name} for {$case}.");
    }
    assertSameValue(false, $updates['IPSViewStyleActiveFields']['visible'] ?? null, 'The copy action hides the active-style preview.');
    assertSameValue(true, $updates['IPSViewStyleCustomFields']['visible'] ?? null, 'The copy action shows the editable custom fields.');
    assertSameValue(true, $updates['IPSViewStyleNativeCustomFields']['visible'] ?? null, 'The copy action shows the editable native override fields.');
    if ($source !== IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_PROFILE) {
        assertFalseValue(isset($updates['IPSViewStyleFontScale']), 'Copy leaves the independently editable font-scale draft alone.');
    }
    assertSameValue($saved, $draft->properties(), "Copy never commits the {$case} draft.");
    $draft->discardForm();
    assertSameValue($form, $draft->formItems(), "Discard restores the original {$case} form.");
    assertSameValue($saved, $draft->properties(), "Discard preserves the {$case} configuration.");

    $draft->IPSViewStageCustomStyle();
    $values = [];
    foreach ($draft->formUpdates() as $name => $update) {
        if (array_key_exists('value', $update)) {
            $values[$name] = $update['value'];
        }
    }
    $draft->applyForm();
    assertSameValue(array_replace($saved, $values), $draft->properties(), "Apply saves only the staged style fields for {$case}.");
    assertSameValue($viewColor, $draft->properties()['IPSViewStyleViewBackgroundColor'], "Apply retains the staged View color for {$case}.");
    assertSameValue(null, ipsViewStyleCustomCopyFindControl($draft->formItems(), 'Copy to custom style'), 'The copied custom style can now be edited directly.');
}

$copyHarness->setProperty('IPSViewStyleSource', IPSViewStyleHelperHarness::IPSVIEW_STYLE_SOURCE_CUSTOM);
$customForm = $copyHarness->formItems();
$customViewControl = ipsViewStyleCustomCopyFindControl($customForm, 'View background');
assertSameValue(
    'IPSViewStyleViewBackgroundColor',
    $customViewControl['name'] ?? null,
    'The custom source must keep its editable property binding.'
);
assertFalseValue(isset($customViewControl['enabled']), 'Custom color controls must remain editable.');
assertSameValue(null, ipsViewStyleCustomCopyFindControl($customForm, 'Copy to custom style'), 'The copy action must be hidden for the custom source.');

$copyHarness->setProperty('IPSViewStyleFontFamily', 'Roboto');
$copyHarness->setProperty('IPSViewStyleFontStyle', IPSViewFontCatalogHelper::STYLE_BOLD);
assertSameValue(
    IPSViewFontCatalogHelper::STYLE_BOLD,
    $copyHarness->style()['FontStyle'],
    'The custom source must preserve a valid selected font cut.'
);
assertTrueValue(
    str_contains($copyHarness->css(), '--ipsview-font-weight: 700;'),
    'A copied or selected bold font cut must reach the generated CSS.'
);

$copyHarness->setProperty('IPSViewStyleFontFamily', 'Dancing Script');
$copyHarness->setProperty('IPSViewStyleFontStyle', IPSViewFontCatalogHelper::STYLE_ITALIC);
assertSameValue(
    IPSViewFontCatalogHelper::STYLE_REGULAR,
    $copyHarness->style()['FontStyle'],
    'Unsupported font cuts must fall back safely to regular.'
);

fwrite(STDOUT, "IPSView active-style preview and custom-copy tests passed.\n");
