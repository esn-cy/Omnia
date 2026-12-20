<?php

namespace Drupal\omnia\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

interface EnumBackedEntityInterface extends ContentEntityInterface {

  /**
   * Returns the storage handler for this entity type.
   *
   * Prefer passing an injected EntityTypeManagerInterface rather than relying on the static container fallback.
   *
   * @param EntityTypeManagerInterface|null $entityTypeManager The entity type manager service, or null to fall back to \Drupal::entityTypeManager().
   *
   * @return EnumBackedEntityStorageInterface<static>
   */
  public static function storage(
    ?EntityTypeManagerInterface $entityTypeManager = NULL,
  ): EnumBackedEntityStorageInterface;

  /**
   * Generic getter that uses the field Enum.
   * @param FieldEnumInterface $field The field enum case.
   * @return mixed The field value.
   */
  public function getValue(FieldEnumInterface $field): mixed;

  /**
   * Generic setter that uses the field Enum.
   * * @param FieldEnumInterface $field The field enum case.
   * @param mixed $value The value to set.
   * @return $this
   */
  public function setValue(FieldEnumInterface $field, mixed $value): self;

  /**
   * Sets the field value to null.
   *
   * @param FieldEnumInterface $field The field enum case.
   * @return $this
   */
  public function setNull(FieldEnumInterface $field): self;

}
