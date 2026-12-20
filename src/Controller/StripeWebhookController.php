<?php

namespace Drupal\omnia\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\omnia\Event\StripeWebhookEvent;
use Drupal\omnia\Event\StripeWebhookEventType;
use Drupal\omnia\Service\StripeService;
use Exception;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles incoming Stripe webhook requests and dispatches Omnia events.
 */
class StripeWebhookController extends ControllerBase {

  /**
   * The Omnia Stripe service.
   *
   * @var \Drupal\omnia\Service\StripeService
   */
  protected StripeService $stripeService;

  /**
   * The Symfony event dispatcher service.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected EventDispatcherInterface $eventDispatcher;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs a StripeWebhookController object.
   *
   * @param \Drupal\omnia\Service\StripeService $stripeService
   *   The Omnia Stripe service.
   * @param \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    StripeService $stripeService,
    EventDispatcherInterface $eventDispatcher,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->stripeService = $stripeService;
    $this->eventDispatcher = $eventDispatcher;
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * {@inheritDoc}
   */
  public static function create(ContainerInterface $container): self {
    /** @var StripeService $stripeService */
    $stripeService = $container->get('omnia.stripe_service');

    /** @var EventDispatcherInterface $eventDispatcher */
    $eventDispatcher = $container->get('event_dispatcher');

    /** @var LoggerChannelFactoryInterface $loggerFactory */
    $loggerFactory = $container->get('logger.factory');

    return new static(
      $stripeService,
      $eventDispatcher,
      $loggerFactory,
    );
  }

  /**
   * Handles incoming Stripe webhook POST requests.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming HTTP request from Stripe.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   HTTP 200 when handled or safely ignored, 400 on invalid payload or
   *   signature, or the failure status code reported by a subscriber (e.g. 500
   *   for retry).
   */
  public function handleWebhook(Request $request): Response {
    try {
      $stripeEvent = $this->stripeService->parseWebhookEvent($request);
    }
    catch (UnexpectedValueException $e) {
      $this->logger->warning(
        'Unable to construct webhook event due to receiving an invalid payload: @message',
        ['@message' => $e->getMessage()],
      );
      return new Response('Webhook failed: Invalid payload', 400);
    }
    catch (SignatureVerificationException $e) {
      $this->logger->warning(
        'Unable to construct webhook event due to an invalid signature: @message',
        ['@message' => $e->getMessage()],
      );
      return new Response('Webhook failed: Invalid signature', 400);
    }
    catch (Exception $e) {
      $this->logger->error('Unable to construct webhook event: @message', ['@message' => $e->getMessage()]);
      return new Response('Webhook failed: Unable to construct webhook event', 400);
    }

    $eventType = StripeWebhookEventType::tryFrom($stripeEvent->type);
    if (empty($eventType)) {
      return new Response('Webhook ignored: Event is not currently supported by Omnia', 200);
    }

    $event = new StripeWebhookEvent($eventType, $stripeEvent);
    $this->eventDispatcher->dispatch($event, $eventType->value);

    if ($event->hasFailed()) {
      return new Response('Webhook processing failed: ' . $event->getErrorMessage(), $event->getResponseStatus());
    }

    if (empty($event->getHandledBy())) {
      return new Response('Webhook ignored: No subscriber handled this event', 200);
    }

    return new Response('Webhook handled by ' . implode(',', $event->getHandledBy()), 200);
  }

}
