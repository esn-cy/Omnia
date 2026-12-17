<?php

/**
 * @file
 *
 * @noinspection PhpUnused
 */

namespace Drupal\omnia\Event;

use Drupal\omnia\Service\StripeService;
use Stripe;
use Stripe\StripeObject;
use Symfony\Contracts\EventDispatcher;

/**
 * Event dispatched when a verified Stripe webhook is received by Omnia.
 *
 * Subscribers receive the typed event enum and the underlying Stripe event
 * object, and can report handling status or failures back to the controller.
 */
class StripeWebhookEvent extends EventDispatcher\Event
{
    /**
     * Machine names of modules that handled this webhook event.
     *
     * @var string[]
     */
    private array $handledBy = [];

    /**
     * HTTP status code to return if a subscriber reported a failure.
     */
    private ?int $responseStatus = null;

    /**
     * Error message to return if a subscriber reported a failure.
     */
    private ?string $errorMessage = null;

    /**
     * The supported Omnia Stripe webhook event type.
     */
    public readonly StripeWebhookEventType $type;

    /**
     * The verified Stripe event payload.
     */
    public readonly Stripe\Event $stripeEvent;

    public function __construct(
        StripeWebhookEventType $type,
        Stripe\Event           $stripeEvent,
    )
    {
        $this->type = $type;
        $this->stripeEvent = $stripeEvent;
    }

    /**
     * Gets the primary Stripe object from the event data payload.
     *
     * @return StripeObject The Stripe resource associated with this event (e.g. PaymentIntent, Charge, Price).
     */
    public function getObject(): StripeObject
    {
        return $this->stripeEvent->data->object;
    }

    /**
     * Retrieves a metadata value from the event's primary Stripe object.
     *
     * @param string $key The metadata key to look up.
     *
     * @return ?string The metadata value, or null if not present.
     */
    public function getMetadata(string $key): ?string
    {
        $object = $this->getObject();
        return $object->metadata[$key] ?? null;
    }

    /**
     * Gets the Omnia module machine name recorded in the object's metadata.
     *
     * @return ?string The module machine name, or null if the object is not tagged.
     */
    public function getSourceModule(): ?string
    {
        return $this->getMetadata(StripeService::METADATA_MODULE_KEY);
    }

    /**
     * Checks whether this event's Stripe object is tagged for the given module.
     *
     * @param string $module The Drupal module machine name to match against.
     *
     * @return bool TRUE if the object's metadata matches the given module, FALSE otherwise.
     */
    public function isForModule(string $module): bool
    {
        return $this->getSourceModule() === $module;
    }

    /**
     * Gets the list of modules that marked this event as handled.
     *
     * @return string[] The module machine names that handled this event.
     */
    public function getHandledBy(): array
    {
        return $this->handledBy;
    }

    /**
     * Records that a module handled this webhook event.
     *
     * @param string $module The Drupal module machine name that processed the event.
     */
    public function markHandled(string $module): void
    {
        $this->handledBy[] = $module;
    }

    /**
     * Marks webhook processing as failed so the controller returns an error status.
     *
     * @param string $message A concise error message describing the failure.
     * @param int $status The HTTP status code to return to Stripe (defaults to 500 so Stripe retries).
     */
    public function setFailure(string $message, int $status = 500): void
    {
        $this->errorMessage = $message;
        $this->responseStatus = $status;
    }

    /**
     * Checks whether any subscriber reported a failure.
     *
     * @return bool TRUE if a 4xx/5xx failure status was recorded, FALSE otherwise.
     */
    public function hasFailed(): bool
    {
        return $this->responseStatus !== null && $this->responseStatus >= 400;
    }

    /**
     * Gets the HTTP response status code for this event.
     *
     * @return int The recorded failure status code, or 200 if no failure occurred.
     */
    public function getResponseStatus(): int
    {
        return $this->responseStatus ?? 200;
    }

    /**
     * Gets the recorded failure error message, if any.
     *
     * @return ?string The error message, or null if no failure occurred.
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}