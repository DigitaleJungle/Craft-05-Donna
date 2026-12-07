<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\enums\Color;
use craft\fieldlayoutelements\CustomField;
use craft\fields\Dropdown;
use craft\fields\Lightswitch;
use craft\fields\Matrix;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use percipiolondon\colourswatches\fields\ColourSwatches;

/**
 * Creates the "Section" entry type: the page-level wrapper around a <section>
 * element. It carries only section-wide chrome (background, overlay,
 * container width, vertical spacing) plus a single "contentBlocks" Matrix
 * field where Component entry types will be added as they're built.
 */
class m261202_122135_createSectionComponent extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $fieldsService = Craft::$app->getFields();

        $imageField = $fieldsService->getFieldByHandle('image');

        $colorField = new ColourSwatches([
            'name' => 'Achtergrondkleur',
            'handle' => 'colorDefault',
            'options' => [
                ['label' => 'Wit', 'color' => '#ffffff', 'class' => 'white-bg', 'default' => true],
                ['label' => 'Grijs', 'color' => '#e9eaea', 'class' => 'gray-bg', 'default' => false],
                ['label' => 'Donker', 'color' => '#242424', 'class' => 'black-bg', 'default' => false],
            ],
        ]);
        $fieldsService->saveField($colorField);

        $overlayField = new Lightswitch([
            'name' => 'Donkere overlay',
            'handle' => 'overlay',
            'instructions' => 'Donkere overlay over de achtergrondafbeelding, voor leesbare witte tekst.',
            'default' => false,
        ]);
        $fieldsService->saveField($overlayField);

        $containerWidthField = new Dropdown([
            'name' => 'Containerbreedte',
            'handle' => 'containerWidth',
            'options' => [
                ['label' => 'Container', 'value' => 'boxed', 'default' => true],
                ['label' => 'Volledige breedte', 'value' => 'full', 'default' => false],
            ],
        ]);
        $fieldsService->saveField($containerWidthField);

        $spacingField = new Dropdown([
            'name' => 'Padding',
            'handle' => 'spacing',
            'options' => [
                ['label' => 'Geen', 'value' => '0', 'default' => false],
                ['label' => 'Klein', 'value' => '40', 'default' => false],
                ['label' => 'Gemiddeld', 'value' => '80', 'default' => true],
                ['label' => 'Groot', 'value' => '120', 'default' => false],
                ['label' => 'Extra groot', 'value' => '160', 'default' => false],
            ],
        ]);
        $fieldsService->saveField($spacingField);

        // A Matrix field can't be saved with zero allowed entry types, so the
        // minimal "Rich Text" Component (reusing the existing rich-text
        // field) is created here to unblock it. Further Components get
        // added to contentBlocks the normal way, per AGENTS.md.
        $richTextField = $fieldsService->getFieldByHandle('simpleRichTextNoH1');

        $richContentLayout = new FieldLayout(['type' => \craft\elements\Entry::class]);
        $richContentTab = new FieldLayoutTab(['name' => 'Content', 'layout' => $richContentLayout]);
        $richContentTab->setElements([new CustomField($richTextField, ['required' => false])]);
        $richContentLayout->setTabs([$richContentTab]);

        $richContentEntryType = new EntryType([
            'name' => 'Rich Text',
            'handle' => 'richContent',
            'hasTitleField' => false,
            'titleFormat' => 'Rich Text {id}',
            'showSlugField' => false,
            'showStatusField' => true,
            'icon' => 'align-left',
            'color' => Color::Teal,
        ]);
        $richContentEntryType->setFieldLayout($richContentLayout);
        Craft::$app->getEntries()->saveEntryType($richContentEntryType);

        $contentBlocksField = new Matrix([
            'name' => 'Inhoudsblokken',
            'handle' => 'contentBlocks',
            'viewMode' => Matrix::VIEW_MODE_CARDS,
        ]);
        $contentBlocksField->setEntryTypes([$richContentEntryType]);
        $fieldsService->saveField($contentBlocksField);

        $layout = new FieldLayout([
            'type' => \craft\elements\Entry::class,
        ]);

        $elements = [];
        if ($imageField) {
            $elements[] = new CustomField($imageField, ['required' => false]);
        }
        foreach ([$colorField, $overlayField, $containerWidthField, $spacingField, $contentBlocksField] as $field) {
            $elements[] = new CustomField($field, ['required' => false]);
        }

        $tab = new FieldLayoutTab([
            'name' => 'Content',
            'layout' => $layout,
        ]);
        $tab->setElements($elements);
        $layout->setTabs([$tab]);

        $entryType = new EntryType([
            'name' => 'Section',
            'handle' => 'section',
            'hasTitleField' => false,
            'titleFormat' => 'Section {id}',
            'showSlugField' => false,
            'showStatusField' => true,
            'icon' => 'layout',
            'color' => Color::Blue,
        ]);
        $entryType->setFieldLayout($layout);

        return Craft::$app->getEntries()->saveEntryType($entryType);
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        echo "m261202_122135_createSectionComponent cannot be reverted.\n";
        return false;
    }
}
