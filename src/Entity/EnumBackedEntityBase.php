<?php

namespace Drupal\omnia\Entity;

use Drupal;
use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\file\FileInterface;
use Exception;
use LogicException;

/**
 * Base class for content entities whose base fields are defined by an enum.
 */
abstract class EnumBackedEntityBase extends ContentEntityBase implements EnumBackedEntityInterface {

  /**
   * {@inheritDoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    /** @noinspection PhpUnhandledExceptionInspection */
    $enumClass = static::getFieldEnumClass();

    /** @var FieldEnumInterface $field */
    /** @noinspection PhpUnreachableStatementInspection */
    foreach ($enumClass::cases() as $field) {
      $type = $field->type();
      $fields[$field->value] = BaseFieldDefinition::create($type)
        ->setLabel($field->label())
        ->setRequired($field->required());

      if ($field->unique()) {
        $fields[$field->value]->addConstraint('UniqueField', [
          'message' => "The {$field->label()} must be unique.",
        ]);
      }

      if ($field->unlimitedCardinality()) {
        $fields[$field->value]->setCardinality(FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED);
      }

      if (!empty($field->settings())) {
        $fields[$field->value]->setSettings($field->settings());
      }

      if ($field->default() !== NULL) {
        $fields[$field->value]->setDefaultValue($field->default());
      }
    }

    return $fields;
  }

  /**
   * {@inheritDoc}
   */
  public static function storage(
    ?EntityTypeManagerInterface $entityTypeManager = NULL,
  ): EnumBackedEntityStorageInterface {
    $entityTypeManager ??= Drupal::entityTypeManager();
    $definition = static::resolveEntityTypeDefinition($entityTypeManager);
    $entityTypeID = $definition->id();

    try {
      $storage = $entityTypeManager->getStorage($entityTypeID);
    }
    catch (InvalidPluginDefinitionException|PluginNotFoundException $e) {
      throw new LogicException(
        sprintf('Failed to load storage for entity "%s" (entity type "%s").', static::class, $entityTypeID),
        0,
        $e,
      );
    }

    $expectedStorage = $definition->getStorageClass();
    if (!$storage instanceof EnumBackedEntityStorageInterface || ($expectedStorage && !$storage instanceof $expectedStorage)) {
      throw new LogicException(
        sprintf(
          'Storage for entity "%s" must implement "%s" and be an instance of "%s", got "%s".',
          static::class,
          EnumBackedEntityStorageInterface::class,
          $expectedStorage ?: EnumBackedEntityStorageInterface::class,
          $storage::class,
        ),
      );
    }

    return $storage;
  }

  /**
   * Resolves the Drupal entity type definition for the called entity class.
   *
   * Uses the injected EntityTypeManagerInterface directly to avoid static
   * container lookups.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   *
   * @return \Drupal\Core\Entity\EntityTypeInterface
   *   The entity type definition.
   *
   * @throws \LogicException
   *   Thrown if no entity type definition matches the called class.
   */
  protected static function resolveEntityTypeDefinition(
    EntityTypeManagerInterface $entityTypeManager,
  ): EntityTypeInterface {
    foreach ($entityTypeManager->getDefinitions() as $definition) {
      if (
        $definition->getClass() === static::class
        || (method_exists($definition, 'getDecoratedClasses') && in_array(
            static::class,
            $definition->getDecoratedClasses(),
            TRUE,
          ))
      ) {
        return $definition;
      }
    }

    throw new LogicException(
      sprintf('Could not resolve entity type definition for class "%s".', static::class),
    );
  }

  /**
   * Returns the Enum class that defines the fields for this entity.
   *
   * @return class-string<\Drupal\omnia\Entity\FieldEnumInterface>
   *   The fully qualified enum class name.
   *
   * @throws \Exception
   *   Thrown if the child class does not override this method.
   */
  protected static function getFieldEnumClass(): string {
    throw new Exception('The entity class ' . static::class . ' must override the static getFieldEnumClass() method.');
  }

  /**
   * {@inheritDoc}
   */
  public function setValue(FieldEnumInterface $field, mixed $value): self {
    $this->set($field->value, $value);
    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function setNull(FieldEnumInterface $field): self {
    $this->set($field->value, NULL);
    return $this;
  }

  /**
   * Safely retrieves a DrupalDateTime object from a datetime field.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   *
   * @return \Drupal\Core\Datetime\DrupalDateTime|null
   *   The parsed datetime, or NULL if empty or invalid.
   */
  protected function getDateTimeValue(FieldEnumInterface $field): ?DrupalDateTime {
    if ($value = $this->getValue($field)) {
      $dateTime = new DrupalDateTime($value);
      if (!$dateTime->hasErrors()) {
        return $dateTime;
      }
      else {
        return NULL;
      }
    }
    else {
      return NULL;
    }
  }

  /**
   * {@inheritDoc}
   */
  public function getValue(FieldEnumInterface $field): mixed {
    $drupalField = $this->get($field->value);

    if ($field->unlimitedCardinality()) {
      $values = [];
      foreach ($drupalField as $item) {
        $values[] = match ($field->type()) {
          'entity_reference' => $item->target_id,
          default => $item->value,
        };
      }
      return $values;
    }

    return match ($field->type()) {
      'entity_reference' => $drupalField->target_id,
      default => $drupalField->value,
    };
  }

  /**
   * Safely retrieves a referenced File entity.
   *
   * @param \Drupal\omnia\Entity\FieldEnumInterface $field
   *   The field enum case.
   *
   * @return \Drupal\file\FileInterface|null
   *   The referenced file entity, or NULL if not found or empty.
   */
  protected function getFile(FieldEnumInterface $field): ?FileInterface {
    $item = $this->get($field->value);
    if ($item->isEmpty()) {
      return NULL;
    }

    $entity = $item->entity;
    return $entity instanceof FileInterface ? $entity : NULL;
  }

}
