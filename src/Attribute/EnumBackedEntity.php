<?php

declare(strict_types=1);

namespace Drupal\omnia\Attribute;

use Attribute;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\omnia\Entity\EnumBackedEntityStorage;

#[Attribute(Attribute::TARGET_CLASS)]
class EnumBackedEntity extends ContentEntityType {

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
      base_table: $base_table ?? $id,
    );
  }

}
