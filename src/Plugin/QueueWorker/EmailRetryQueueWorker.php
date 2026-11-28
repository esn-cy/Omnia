<?php /** @noinspection PhpUnused */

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
class EmailRetryQueueWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface
{
    public const int MAX_ATTEMPTS = 3;

    protected MailManagerInterface $mailManager;
    protected QueueFactory $queueFactory;
    protected LoggerChannelInterface $logger;

    public function __construct(
        array                  $configuration, $plugin_id, $plugin_definition,
        MailManagerInterface   $mailManager,
        QueueFactory           $queueFactory,
        LoggerChannelInterface $logger,
    )
    {
        parent::__construct($configuration, $plugin_id, $plugin_definition);
        $this->mailManager = $mailManager;
        $this->queueFactory = $queueFactory;
        $this->logger = $logger;
    }

    public static function create(
        ContainerInterface $container,
        array              $configuration, $plugin_id, $plugin_definition
    ): self
    {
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
     * {@inheritdoc}
     */
    public function processItem($data): void
    {
        if (!is_array($data) || empty($data['module']) || empty($data['key']) || empty($data['to'])) {
            return;
        }

        $retryAfter = (int)($data['retry_after'] ?? 0);
        $now = time();
        if ($retryAfter > $now) {
            throw new DelayedRequeueException($retryAfter - $now);
        }

        $attempts = (int)($data['attempts'] ?? 1);
        $result = $this->mailManager->mail(
            $data['module'],
            $data['key'],
            $data['to'],
            $data['langcode'] ?? 'en',
            $data['params'] ?? []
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
        } else {
            $this->logger->error('Permanently failed to send email (@key) to @email after @max retry attempts.', [
                '@key' => $data['key'],
                '@email' => $data['to'],
                '@max' => self::MAX_ATTEMPTS,
            ]);
        }
    }
}
