<?php

namespace Drupal\omnia\Plugin\QueueWorker;

use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\DelayedRequeueException;
use Drupal\Core\Queue\QueueFactory;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\omnia\Service\EmailService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Processes failed emails queued for retry.
 */
#[QueueWorker(
  id: 'omnia_email_retry',
  title: new TranslatableMarkup('Omnia Email Retry Queue'),
  cron: ['time' => 30],
)]
class EmailRetryQueueWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /**
   * Maximum number of retry attempts before logging a permanent failure.
   */
  public const int MAX_ATTEMPTS = 3;

  /**
   * The Drupal mail manager service.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected MailManagerInterface $mailManager;

  /**
   * The Drupal queue factory service.
   *
   * @var \Drupal\Core\Queue\QueueFactory
   */
  protected QueueFactory $queueFactory;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs an EmailRetryQueueWorker object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Mail\MailManagerInterface $mailManager
   *   The mail manager service.
   * @param \Drupal\Core\Queue\QueueFactory $queueFactory
   *   The queue factory service.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The Omnia logger channel.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    MailManagerInterface $mailManager,
    QueueFactory $queueFactory,
    LoggerChannelInterface $logger,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->mailManager = $mailManager;
    $this->queueFactory = $queueFactory;
    $this->logger = $logger;
  }

  /**
   * {@inheritDoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition,
  ): self {
    /** @var MailManagerInterface $mailManager */
    $mailManager = $container->get('plugin.manager.mail');

    /** @var QueueFactory $queueFactory */
    $queueFactory = $container->get('queue');

    /** @var LoggerChannelInterface $logger */
    $logger = $container->get('logger.channel.omnia');

    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $mailManager,
      $queueFactory,
      $logger,
    );
  }

  /**
   * {@inheritDoc}
   */
  public function processItem($data): void {
    if (!is_array($data) || empty($data['module']) || empty($data['key']) || empty($data['to'])) {
      return;
    }

    $retryAfter = (int) ($data['retry_after'] ?? 0);
    $now = time();
    if ($retryAfter > $now) {
      throw new DelayedRequeueException($retryAfter - $now);
    }

    $attempts = (int) ($data['attempts'] ?? 1);
    $result = $this->mailManager->mail(
      $data['module'],
      $data['key'],
      $data['to'],
      $data['langcode'] ?? 'en',
      $data['params'] ?? [],
    );

    if (!empty($result['result'])) {
      $this->logger->info('Queued email (@key) sent successfully to @email on retry attempt @attempt.', [
        '@key' => $data['key'],
        '@email' => $data['to'],
        '@attempt' => $attempts,
      ]);
      return;
    }

    if ($attempts < self::MAX_ATTEMPTS) {
      $data['attempts'] = $attempts + 1;
      $data['retry_after'] = time() + EmailService::RETRY_DELAY_SECONDS;
      $this->queueFactory->get(EmailService::RETRY_QUEUE_NAME)->createItem($data);
      $this->logger->warning('Retry attempt @attempt failed for email (@key) to @email. Re-queued for next cron run.', [
        '@attempt' => $attempts,
        '@key' => $data['key'],
        '@email' => $data['to'],
      ]);
    }
    else {
      $this->logger->error('Permanently failed to send email (@key) to @email after @max retry attempts.', [
        '@key' => $data['key'],
        '@email' => $data['to'],
        '@max' => self::MAX_ATTEMPTS,
      ]);
    }
  }

}
