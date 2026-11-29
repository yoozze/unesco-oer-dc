<?php

declare(strict_types=1);

namespace Drupal\news_ingestion\Plugin\views\filter;

use Drupal\Core\Form\FormStateInterface;
use Drupal\news_ingestion\Service\SourcePrerequisiteService;
use Drupal\views\Plugin\views\filter\FilterPluginBase;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Exposed All / Official filter (field_news_source = oerdc when Official).
 *
 * @ViewsFilter("news_official_only")
 */
final class OfficialNewsFilter extends FilterPluginBase {

    /**
     * Exposed value meaning "show everything".
     */
    private const VALUE_ALL = 'All';

    /**
     * Exposed value meaning "official OER DC only".
     */
    private const VALUE_OFFICIAL = '1';

    public function __construct(
        array $configuration,
        $plugin_id,
        $plugin_definition,
        private readonly SourcePrerequisiteService $prerequisites,
    ) {
        parent::__construct($configuration, $plugin_id, $plugin_definition);
    }

    public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
        return new static(
            $configuration,
            $plugin_id,
            $plugin_definition,
            $container->get('news_ingestion.source_prerequisites'),
        );
    }

    public function adminSummary(): string {
        return $this->isOfficialSelected()
            ? (string) $this->t('Official')
            : (string) $this->t('All');
    }

    public function query(): void {
        if (!$this->isOfficialSelected()) {
            return;
        }

        $term = $this->prerequisites->loadTermByKey('oerdc');
        if (!$term) {
            return;
        }

        $configuration = [
            'type' => 'INNER',
            'table' => 'node__field_news_source',
            'field' => 'entity_id',
            'left_table' => 'node_field_data',
            'left_field' => 'nid',
            'operator' => '=',
        ];
        $join = Views::pluginManager('join')->createInstance('standard', $configuration);
        $alias = $this->query->addTable('node__field_news_source', $this->relationship, $join);
        $this->query->addWhere(
            $this->options['group'],
            "$alias.field_news_source_target_id",
            $term->id(),
            '=',
        );
    }

    protected function valueForm(&$form, FormStateInterface $form_state): void {
        $form['value'] = [
            '#type' => 'radios',
            '#title' => $this->t('News source'),
            '#options' => $this->getFilterOptions(),
            '#default_value' => $this->normalizeValue($this->value),
        ];
    }

    public function buildExposedForm(&$form, FormStateInterface $form_state): void {
        $identifier = $this->options['expose']['identifier'] ?? 'official_only';
        $form[$identifier] = [
            '#type' => 'radios',
            '#title' => $this->options['expose']['label'] !== ''
                ? $this->t($this->options['expose']['label'])
                : $this->t('News source'),
            '#options' => $this->getFilterOptions(),
            '#default_value' => $this->normalizeValue($this->value),
        ];
    }

    public function acceptExposedInput($input): bool {
        if (empty($this->options['exposed'])) {
            return TRUE;
        }

        $identifier = $this->options['expose']['identifier'] ?? 'official_only';
        $this->value = $this->normalizeValue($input[$identifier] ?? self::VALUE_ALL);

        // FALSE = do not apply this filter (same as Views "All" select option).
        return $this->isOfficialSelected();
    }

    /**
     * Options for the exposed All / Official control.
     *
     * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup|string>
     */
    private function getFilterOptions(): array {
        return [
            self::VALUE_ALL => $this->t('All'),
            self::VALUE_OFFICIAL => $this->t('Official'),
        ];
    }

    private function isOfficialSelected(): bool {
        return $this->normalizeValue($this->value) === self::VALUE_OFFICIAL;
    }

    /**
     * Normalize legacy checkbox (truthy) and radios values to All | 1.
     */
    private function normalizeValue(mixed $value): string {
        if (is_array($value)) {
            $value = reset($value);
        }

        if ($value === self::VALUE_OFFICIAL || $value === 1 || $value === TRUE || $value === 'true') {
            return self::VALUE_OFFICIAL;
        }

        return self::VALUE_ALL;
    }

}
