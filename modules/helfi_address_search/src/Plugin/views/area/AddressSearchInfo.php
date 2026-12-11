<?php

declare(strict_types=1);

namespace Drupal\helfi_address_search\Plugin\views\area;

use Drupal\Core\Form\FormStateInterface;
use Drupal\filter\FilterFormatRepositoryInterface;
use Drupal\views\Plugin\views\area\AreaPluginBase;

/**
 * Views area address_search_info handler.
 *
 * @ingroup views_area_handlers
 *
 * @ViewsArea("address_search_info")
 */
class AddressSearchInfo extends AreaPluginBase {

  /**
   * Constructs a new instance.
   *
   * @param array<string, mixed> $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\filter\FilterFormatRepositoryInterface $filterFormatRepository
   *   The filter format repository.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly FilterFormatRepositoryInterface $filterFormatRepository,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * Get address search success status from the view.
   *
   * @return bool|null
   *   TRUE: the search was successful
   *   FALSE: address was not found
   *   NULL: the search was not performed.
   */
  protected function getSearchStatus(): ?bool {
    if (isset($this->view->element['#address_search_succeed'])) {
      return $this->view->element['#address_search_succeed'];
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions(): array {
    $options = parent::defineOptions();
    $options['succeed'] = [
      'contains' => [
        'value' => ['default' => ''],
        'format' => ['default' => NULL],
      ],
    ];
    $options['failed'] = [
      'contains' => [
        'value' => ['default' => ''],
        'format' => ['default' => NULL],
      ],
    ];
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state): void {
    parent::buildOptionsForm($form, $form_state);

    $form['succeed'] = [
      '#title' => $this->t('Informative text for successful address search'),
      '#type' => 'text_format',
      '#default_value' => $this->options['succeed']['value'],
      '#rows' => 6,
      '#format' => $this->options['succeed']['format'] ?? $this->filterFormatRepository->getDefaultFormat()->id(),
      '#editor' => FALSE,
    ];

    $form['failed'] = [
      '#title' => $this->t('Informative text for failed address search'),
      '#type' => 'text_format',
      '#default_value' => $this->options['failed']['value'],
      '#rows' => 6,
      '#format' => $this->options['failed']['format'] ?? $this->filterFormatRepository->getDefaultFormat()->id(),
      '#editor' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function render($empty = FALSE): array {
    if ($this->getSearchStatus() === NULL) {
      return [];
    }

    $classes = ['content-list-with-count__additional-information'];
    if ($this->getSearchStatus() === TRUE) {
      $classes[] = 'content-list-with-count__address-found';
      $text = $this->options['succeed']['value'];
      $format = $this->options['succeed']['format'] ?? $this->filterFormatRepository->getDefaultFormat()->id();
    }
    else {
      $classes[] = 'content-list-with-count__address-not-found';
      $classes[] = 'hds-notification';
      $classes[] = 'hds-notification--alert';
      $text = $this->options['failed']['value'];
      $format = $this->options['failed']['format'] ?? $this->filterFormatRepository->getDefaultFormat()->id();
    }

    return [
      '#theme' => 'container',
      '#attributes' => [
        'class' => $classes,
      ],
      '#children' => [
        '#type' => 'processed_text',
        '#text' => $text,
        '#format' => $format,
      ],
    ];
  }

}
