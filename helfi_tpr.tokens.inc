<?php

/**
 * @file
 * Contains token data for helfi_tpr.
 */

declare(strict_types=1);

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\helfi_tpr\Entity\Service;
use Drupal\helfi_tpr\Entity\Unit;
use Drupal\token\TokenMenuLinkHelper;

/**
 * Implements hook_token_info().
 */
function helfi_tpr_token_info(): array {
  $info = [];

  $entity_types = [
    'tpr_unit',
    'tpr_service',
    'tpr_service_channel',
    'tpr_errand_service',
  ];

  foreach ($entity_types as $entity_type) {
    $definition = \Drupal::entityTypeManager()->getDefinition($entity_type);
    $info['types'][$entity_type] = [
      'name' => $definition->getLabel(),
      'description' => t('Custom tokens for @entity_type', [
        '@entity_type' => $definition->getLabel(),
      ]),
      'needs-data' => $entity_type,
    ];
    $info['tokens'][$entity_type]['label'] = [
      'name' => t('Label'),
    ];
    $info['tokens'][$entity_type]['created'] = [
      'name' => t('Date created'),
      'description' => t('The date the content was created.'),
      'type' => 'date',
    ];
    $info['tokens'][$entity_type]['changed'] = [
      'name' => t('Date changed'),
      'description' => t('The date the content was most recently updated.'),
      'type' => 'date',
    ];

    if ($entity_type == 'tpr_unit' || $entity_type == 'tpr_service') {
      $info['tokens'][$entity_type]['menu-link-parents'] = [
        'name' => t('Menu link parents'),
        'description' => t('Custom token for entity URL alias with menu parents.'),
      ];
    }
  }

  $info['tokens']['tpr_unit']['picture'] = [
    'name' => t('Picture'),
  ];
  $info['tokens']['tpr_unit']['description:value'] = [
    'name' => t('Description'),
  ];
  $info['tokens']['tpr_unit']['description:summary'] = [
    'name' => t('Description summary'),
  ];

  return $info;
}

/**
 * Implements hook_tokens().
 */
function helfi_tpr_tokens(
  $type,
  $tokens,
  array $data,
  array $options,
  BubbleableMetadata $bubbleable_metadata,
): array {
  $entity_types = [
    'tpr_unit',
    'tpr_service',
    'tpr_service_channel',
    'tpr_errand_service',
  ];

  if (!in_array($type, $entity_types) || empty($data[$type])) {
    return [];
  }
  /** @var \Drupal\helfi_tpr\Entity\TprEntityBase $entity */
  $entity = $data[$type];
  $replacements = [];
  $token_service = \Drupal::token();

  foreach ($tokens as $name => $original) {
    if ($name === 'label') {
      $replacements[$original] = $entity->label();
    }

    if ($name === 'created') {
      $replacements[$original] = \Drupal::service('date.formatter')->format($entity->getCreatedTime(), 'medium');
    }

    if ($name === 'changed') {
      $replacements[$original] = \Drupal::service('date.formatter')->format($entity->getChangedTime(), 'medium');
    }

    if ($entity instanceof Unit) {
      if ($name === 'picture') {
        $replacements[$original] = $entity->getPictureUrl();
      }
    }

    if ($entity instanceof Unit || $entity instanceof Service) {
      if ($name === 'description:value') {
        $replacements[$original] = $entity->getDescription('value');
      }
      if ($name === 'description:summary') {
        $replacements[$original] = $entity->getDescription('summary');
      }
    }

    // Custom token for entity URL alias with menu parents.
    if ($name == 'menu-link-parents') {
      // Get entity menu link.
      $menu_link_manager = \Drupal::service('plugin.manager.menu.link');
      $menu_link = $menu_link_manager->loadLinksByRoute('entity.' . $type . '.canonical', [$type => $entity->id()]);

      if (is_array($menu_link) && count($menu_link)) {
        $menu_link = reset($menu_link);
        if ($menu_link->getParent()) {
          // Get entity menu link parents.
          $parents = $menu_link_manager->getParentIds($menu_link->getParent());

          // Put the cleaned parent titles in an array.
          $titles = [];

          foreach (array_reverse($parents) as $parent) {
            $menu_link_item = $menu_link_manager->createInstance($parent);
            $titles[] = \Drupal::service('pathauto.alias_cleaner')->cleanString(
              \Drupal::service(TokenMenuLinkHelper::class)->getTranslatedTitle($menu_link_item, $options['langcode'] ?? NULL),
              $options
            );
          }

          // Return the titles as a string separated with /'s.
          $replacements[$original] = implode('/', $titles);
        }
      }
    }
  }

  if ($created_tokens = $token_service->findWithPrefix($tokens, 'created')) {
    $replacements += $token_service->generate('date', $created_tokens, ['date' => $entity->getCreatedTime()], $options, $bubbleable_metadata);
  }
  if ($changed_tokens = $token_service->findWithPrefix($tokens, 'changed')) {
    $replacements += $token_service->generate('date', $changed_tokens, ['date' => $entity->getChangedTime()], $options, $bubbleable_metadata);
  }

  return $replacements;
}
