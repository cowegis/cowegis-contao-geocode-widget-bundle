<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Widget;

use Contao\BackendTemplate;
use Contao\StringUtil;
use Contao\Widget;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\CoordinateStorage;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\IncompleteCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\TextStorage;
use Cowegis\GeoJson\Position\Coordinates;
use LogicException;
use Override;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_map;
use function array_values;
use function assert;
use function class_exists;
use function floatval;
use function get_debug_type;
use function implode;
use function is_a;
use function is_array;
use function is_string;
use function max;
use function sprintf;
use function ucfirst;

/**
 * @property int             $size
 * @property bool            $multiple
 * @property bool            $mandatory
 * @property string          $radius
 * @property mixed           $coordinateInput
 * @property string|null     $coordinateStorage
 * @property string|int|null $mapMaxZoom
 * @property string|int|null $mapMinZoom
 * @property string|int|null $mapDefaultZoom
 * @property string|null     $query_pattern
 * @property array|null      $mapCenter
 * @property string|null     $attribution
 * @property string|null     $urlTemplate
 * @psalm-suppress PropertyNotSetInConstructor
 * @psalm-suppress ClassMustBeFinal
 */
class GeocodeWidget extends Widget
{
    /**
     * Submit user input.
     *
     * @var bool
     */
    // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
    protected $blnSubmitInput = true;

    /**
     * Add a for attribute.
     *
     * @var bool
     */
    // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
    protected $blnForAttribute = true;

    /**
     * Template.
     *
     * @var string
     */
    // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
    protected $strTemplate = 'be_widget';

    /**
     * Template name.
     */
    protected string $widgetTemplate = 'be_widget_cowegis_geocode';

    /**
     * The submitted input values. They are rendered again if the validation fails.
     *
     * @var list<array<string, string>>|null
     */
    private array|null $submittedValues = null;

    #[Override]
    public function validate(): void
    {
        $input   = $this->coordinateInput();
        $storage = $this->coordinateStorage();
        $entries = $this->submittedEntries($this->getPost($this->strName));
        $values  = [];
        $empty   = true;

        $this->submittedValues = [];

        foreach ($entries as $entry) {
            $normalized              = $input->normalize($entry);
            $this->submittedValues[] = $normalized;

            try {
                $coordinates = $input->parse($normalized);
            } catch (IncompleteCoordinates) {
                $this->addError($this->translate('ERR.cowegisIncompleteCoordinate', [], 'contao_default'));
                continue;
            } catch (InvalidCoordinates) {
                $this->addError(
                    $this->translate('ERR.cowegisInvalidCoordinate', [implode(',', $normalized)], 'contao_default'),
                );
                continue;
            }

            $empty    = $empty && ! $coordinates instanceof Coordinates;
            $values[] = $storage->encode($coordinates);
        }

        if ($empty && $this->mandatory && ! $this->hasErrors()) {
            $this->addError(
                $this->strLabel === ''
                    ? $this->translate('ERR.mdtryNoLabel', [], 'contao_default')
                    : $this->translate('ERR.mandatory', [$this->strLabel], 'contao_default'),
            );
        }

        if ($this->hasErrors()) {
            $this->class = 'error';

            return;
        }

        $this->submittedValues = null;
        $this->varValue        = $this->isMultiple() ? $values : ($values[0] ?? $storage->encode(null));
    }

    #[Override]
    public function generate(): string
    {
        $input          = $this->coordinateInput();
        $storage        = $this->coordinateStorage();
        $values         = $this->submittedValues ?? $this->storedValues($input, $storage);
        $size           = $this->isMultiple() ? $this->size : 1;
        $wrapperClasses = ['wizard', 'tl_cowegis_geocode_' . $input->value];

        if ($size > 1) {
            $wrapperClasses[] = 'wizard_' . $size;
        }

        $buffer = '';

        for ($index = 0; $index < $size; $index++) {
            $fieldId = $this->strId . ($size > 1 ? '_' . $index : '');
            $name    = $this->strName . ($size > 1 ? '[]' : '');
            $fields  = [];

            foreach ($input->fields($name, $fieldId) as $field) {
                $field['value'] = StringUtil::specialchars($values[$index][$field['key']] ?? '');
                $field['label'] = $input === CoordinateInput::Split
                    ? $this->translate('MSC.cowegis' . ucfirst($field['key']), [], 'contao_default')
                    : null;
                $fields[]       = $field;
            }

            $template = new BackendTemplate($this->widgetTemplate);
            $template->setData(
                [
                    'wrapperClass' => implode(' ', $wrapperClasses),
                    'widget'       => $this,
                    'fields'       => $fields,
                    'class'        => $this->strClass ? ' ' . $this->strClass : '',
                    'id'           => $fieldId,
                    'attributes'   => $this->getAttributes(),
                    'wizard'       => $this->wizard,
                    'label'        => $this->strLabel,
                    'input'        => $input->value,
                    'radius'       => $this->buildRadiusOptions(),
                    'geocode'      => $this->buildGeocodeOptions(),
                    'mapOptions'   => $this->buildMapOptions(),
                    'attribution'  => $this->attribution ?? '',
                    'urlTemplate'  => $this->urlTemplate ?? self::getContainer()
                            ->getParameter('cowegis_contao_geocode_widget.url_template'),
                ],
            );

            $buffer .= $template->parse();
        }

        return $buffer;
    }

    private function isMultiple(): bool
    {
        return $this->multiple && $this->size > 1;
    }

    /**
     * Get the configured input mode.
     *
     * @throws LogicException When the configuration is invalid.
     */
    private function coordinateInput(): CoordinateInput
    {
        $input = $this->coordinateInput ?? CoordinateInput::Combined;

        if (! $input instanceof CoordinateInput) {
            throw new LogicException(
                sprintf(
                    'Field "%s" has to configure the coordinate input as "%s", "%s" given.',
                    $this->strName,
                    CoordinateInput::class,
                    get_debug_type($input),
                ),
            );
        }

        if ($input !== CoordinateInput::Combined && $this->isMultiple()) {
            throw new LogicException(
                sprintf('Field "%s" supports the "multiple" option only with the combined input.', $this->strName),
            );
        }

        return $input;
    }

    /**
     * Create the configured coordinate storage.
     *
     * @throws LogicException When the configuration is invalid.
     */
    private function coordinateStorage(): CoordinateStorage
    {
        $class = $this->coordinateStorage ?? '';
        if ($class === '') {
            $class = TextStorage::class;
        }

        if (! class_exists($class) || ! is_a($class, CoordinateStorage::class, true)) {
            throw new LogicException(
                sprintf(
                    'Field "%s" has to configure a class implementing "%s" as coordinate storage, "%s" given.',
                    $this->strName,
                    CoordinateStorage::class,
                    $class,
                ),
            );
        }

        if ($this->isMultiple() && ! is_a($class, TextStorage::class, true)) {
            throw new LogicException(
                sprintf('Field "%s" supports the "multiple" option only with the text storage.', $this->strName),
            );
        }

        return new $class();
    }

    /**
     * Get the submitted entries. In multiple mode each entry contains one coordinate.
     *
     * @return list<mixed>
     */
    private function submittedEntries(mixed $submitted): array
    {
        if (! $this->isMultiple()) {
            return [$submitted];
        }

        return is_array($submitted) ? array_values($submitted) : [$submitted];
    }

    /**
     * Get the input values of the stored value.
     *
     * @return list<array<string, string>>
     */
    private function storedValues(CoordinateInput $input, CoordinateStorage $storage): array
    {
        $stored = $this->isMultiple() ? StringUtil::deserialize($this->value, true) : [$this->value];
        $values = [];

        foreach (array_values($stored) as $value) {
            try {
                $values[] = $input->format($storage->decode($value));
            } catch (InvalidCoordinates) {
                // Show invalid text values as they are, so that the user is able to correct them.
                $values[] = $input === CoordinateInput::Combined && is_string($value)
                    ? ['combined' => $value]
                    : $input->format(null);
            }
        }

        return $values;
    }

    /**
     * Build the geocode options.
     *
     * @return array<string, array<string>|string>|null
     */
    private function buildGeocodeOptions(): array|null
    {
        if ($this->query_pattern !== null) {
            return ['queryPattern' => $this->query_pattern];
        }

        return null;
    }

    /**
     * Build the radius options.
     *
     * @return array<string, string|int>|null
     *
     * @SuppressWarnings(PHPMD.Superglobals)
     */
    private function buildRadiusOptions(): array|null
    {
        if (! $this->radius || ! isset($GLOBALS['TL_DCA'][$this->strTable]['fields'][$this->radius])) {
            return null;
        }

        $options = [
            'element' => 'ctrl_' . $this->radius,
            'min'     => 1,
            'max'     => 0,
            'default' => 0,
            'steps'   => 0,
        ];

        if (isset($GLOBALS['TL_DCA'][$this->strTable]['fields'][$this->radius]['eval'])) {
            $config = $GLOBALS['TL_DCA'][$this->strTable]['fields'][$this->radius]['eval'];

            $options['min']     = max(1, (int) ($config['minval'] ?? $options['min']));
            $options['max']     = (int) ($config['maxval'] ?? $options['max']);
            $options['default'] = (int) ($config['default'] ?? $options['default']);
            $options['steps']   = (int) ($config['steps'] ?? $options['steps']);
        }

        return $options;
    }

    /** @return array<string, mixed> */
    private function buildMapOptions(): array
    {
        $options = [
            'maxZoom' => 18,
            'minZoom' => 2,
            'center'  => [0,0],
            'zoom'    => 2,
        ];

        if ($this->mapMaxZoom > 0) {
            $options['maxZoom'] = (int) $this->mapMaxZoom;
        }

        if ($this->mapMinZoom > 0) {
            $options['minZoom'] = (int) $this->mapMinZoom;
        }

        if ($this->mapDefaultZoom > 0) {
            $options['zoom'] = (int) $this->mapDefaultZoom;
        }

        if (is_array($this->mapCenter)) {
            $options['center'] = array_map(floatval(...), $this->mapCenter);
        }

        return $options;
    }

    /** @param array<array-key, string|int> $parameters */
    private function translate(string $key, array $parameters = [], string|null $domain = null): string
    {
        $translator = self::getContainer()->get('translator');
        assert($translator instanceof TranslatorInterface);

        return $translator->trans($key, $parameters, $domain);
    }
}
