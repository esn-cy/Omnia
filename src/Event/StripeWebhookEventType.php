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
enum StripeWebhookEventType: string
{
    case PaymentIntentSucceeded = Stripe\Event::PAYMENT_INTENT_SUCCEEDED;
    case PaymentIntentFailed = Stripe\Event::PAYMENT_INTENT_PAYMENT_FAILED;
    case PaymentIntentCanceled = Stripe\Event::PAYMENT_INTENT_CANCELED;
    case ChargeRefunded = Stripe\Event::CHARGE_REFUNDED;
    case RefundUpdated = Stripe\Event::REFUND_UPDATED;
    case ChargeDisputeCreated = Stripe\Event::CHARGE_DISPUTE_CREATED;
    case ChargeDisputeClosed = Stripe\Event::CHARGE_DISPUTE_CLOSED;
    case PriceUpdated = Stripe\Event::PRICE_UPDATED;
    case ProductUpdated = Stripe\Event::PRODUCT_UPDATED;
    case CheckoutSessionCompleted = Stripe\Event::CHECKOUT_SESSION_COMPLETED;
}
