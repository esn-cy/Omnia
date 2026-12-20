<?php

declare(strict_types=1);

namespace Drupal\omnia\Attribute;

use Attribute;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\omnia\Entity\EnumBackedEntityStorage;

/**
 * Defines a content entity type attribute backed by a field enum.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class EnumBackedEntity extends ContentEntityType {

  /**
   * Constructs an EnumBackedEntity attribute.
   *
   * @param string $id
   *   The entity type machine name.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label for the entity type.
   * @param string|null $baseTable
   *   (optional) The base database table name. Defaults to the entity ID.
   * @param bool $withUUID
   *   (optional) Whether to include a UUID entity key. Defaults to FALSE.
   * @param array $entityKeys
   *   (optional) Additional entity keys to merge with defaults.
   * @param array $handlers
   *   (optional) Entity handler overrides to merge with the default storage.
   * @param array $links
   *   (optional) Entity link templates.
   * @param string|null $adminPermission
   *   (optional) The administration permission name.
   */
  public function __construct(
    string $id,
    TranslatableMarkup $label,
    ?string $baseTable = NULL,
    bool $withUUID = FALSE,
    array $entityKeys = [],
    array $handlers = [],
    array $links = [],
    ?string $adminPermission = NULL,
  ) {
    $defaultKeys = ['id' => 'id'];
    if ($withUUID) {
      $defaultKeys['uuid'] = 'uuid';
    }

    parent::__construct(
      id: $id,
      label: $label,
      entity_keys: array_merge($defaultKeys, $entityKeys),
      handlers: array_merge(['storage' => EnumBackedEntityStorage::class], $handlers),
      links: $links,
      admin_permission: $adminPermission,
      base_table: $baseTable ?? $id,
    );
  }

}
