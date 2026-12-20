<?php

namespace Drupal\omnia\Event;

use Stripe;

/**
 * Supported Stripe webhook event types dispatched by Omnia.
 *
 * Each case is backed directly by its corresponding \Stripe\Event constant so
 * submodules can subscribe to specific event types with full IDE and static
 * analysis support.
 */
enum StripeWebhookEventType: string {

  /**
   * Dispatched when a PaymentIntent succeeds.
   */
  case PaymentIntentSucceeded = Stripe\Event::PAYMENT_INTENT_SUCCEEDED;

  /**
   * Dispatched when a PaymentIntent payment attempt fails.
   */
  case PaymentIntentFailed = Stripe\Event::PAYMENT_INTENT_PAYMENT_FAILED;

  /**
   * Dispatched when a PaymentIntent is cancelled.
   */
  case PaymentIntentCanceled = Stripe\Event::PAYMENT_INTENT_CANCELED;

  /**
   * Dispatched when a charge is refunded.
   */
  case ChargeRefunded = Stripe\Event::CHARGE_REFUNDED;

  /**
   * Dispatched when a refund is updated.
   */
  case RefundUpdated = Stripe\Event::REFUND_UPDATED;

  /**
   * Dispatched when a customer disputes a charge.
   */
  case ChargeDisputeCreated = Stripe\Event::CHARGE_DISPUTE_CREATED;

  /**
   * Dispatched when a charge dispute is closed.
   */
  case ChargeDisputeClosed = Stripe\Event::CHARGE_DISPUTE_CLOSED;

  /**
   * Dispatched when a Stripe price is updated.
   */
  case PriceUpdated = Stripe\Event::PRICE_UPDATED;

  /**
   * Dispatched when a Stripe product is updated.
   */
  case ProductUpdated = Stripe\Event::PRODUCT_UPDATED;

  /**
   * Dispatched when a Checkout Session is completed.
   */
  case CheckoutSessionCompleted = Stripe\Event::CHECKOUT_SESSION_COMPLETED;

}
