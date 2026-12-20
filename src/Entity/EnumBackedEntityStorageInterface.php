<?php

namespace Drupal\omnia\Entity;

use Drupal\Core\Entity\ContentEntityStorageInterface;

/**
 * Defines the interface for enum-backed entity storage handlers.
 *
 * @template T of \Drupal\omnia\Entity\EnumBackedEntityInterface
 *
 * @method T create(array $values = [])
 * @method T|null load($id)
 * @method array<int|string, T> loadByProperties(array $values = [])
 * @method array<int|string, T> loadMultiple(?array $ids = NULL)
 */
interface EnumBackedEntityStorageInterface extends ContentEntityStorageInterface {

  /**
   * Loads a single entity matching a unique field value.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   * @param string $value
   *   The value to match.
   *
   * @return T|null
   *   The matching entity, or NULL if none found.
   */
  public function getByUniqueField(FieldEnumInterface $field, string $value): ?EnumBackedEntityInterface;

  /**
   * Counts entities matching a field value.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   * @param string $value
   *   The value to match.
   *
   * @return int
   *   The number of matching entities.
   */
  public function countByField(FieldEnumInterface $field, string $value): int;

}
