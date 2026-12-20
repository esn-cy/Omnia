<?php /** @noinspection PhpUnused */

namespace Drupal\omnia\Entity;

use Drupal\Core\Entity\Sql\SqlContentEntityStorage;

/**
 * @template T of EnumBackedEntityInterface
 * @implements EnumBackedEntityStorageInterface<T>
 *
 * @method T create(array $values = [])
 * @method T|null load($id)
 * @method array<int|string, T> loadByProperties(array $values = [])
 * @method array<int|string, T> loadMultiple(?array $ids = NULL)
 */
class EnumBackedEntityStorage extends SqlContentEntityStorage implements EnumBackedEntityStorageInterface {

  /**
   * @return T|null
   */
  public function getByUniqueField(FieldEnumInterface $field, string $value): ?EnumBackedEntityInterface {
    $ids = $this->getQuery()
      ->accessCheck(FALSE)
      ->condition($field->value, $value)
      ->range(0, 1)
      ->execute();

    if (empty($ids)) {
      return NULL;
    }

    $entity = $this->load(reset($ids));
    if (!$entity instanceof EnumBackedEntityInterface) {
      return NULL;
    }
    return $entity;
  }

  public function countByField(FieldEnumInterface $field, string $value): int {
    return $this->getQuery()
      ->accessCheck(FALSE)
      ->condition($field->value, $value)
      ->count()
      ->execute();
  }

}
