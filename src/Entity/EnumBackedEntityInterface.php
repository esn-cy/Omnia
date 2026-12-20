<?php

namespace Drupal\omnia\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Defines the interface for enum-backed Drupal content entities.
 */
interface EnumBackedEntityInterface extends ContentEntityInterface {

  /**
   * Returns the storage handler for this entity type.
   *
   * Prefer passing an injected EntityTypeManagerInterface rather than relying
   * on the static container fallback.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface|null $entityTypeManager
   *   (optional) The entity type manager service, or NULL to fall back to
   *   \Drupal::entityTypeManager().
   *
   * @return \Drupal\omnia\Entity\EnumBackedEntityStorageInterface<static>
   *   The storage handler for this entity type.
   */
  public static function storage(
    ?EntityTypeManagerInterface $entityTypeManager = NULL,
  ): EnumBackedEntityStorageInterface;

  /**
   * Gets a field value using its field enum case.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   *
   * @return mixed
   *   The field value.
   */
  public function getValue(FieldEnumInterface $field): mixed;

  /**
   * Sets a field value using its field enum case.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   * @param mixed $value
   *   The value to set.
   *
   * @return $this
   *   The current entity instance for method chaining.
   */
  public function setValue(FieldEnumInterface $field, mixed $value): self;

  /**
   * Sets a field value to NULL.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   *
   * @return $this
   *   The current entity instance for method chaining.
   */
  public function setNull(FieldEnumInterface $field): self;

}
