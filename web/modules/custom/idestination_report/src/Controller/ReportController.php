<?php

namespace Drupal\idestination_report\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for iDestination Reports.
 */
class ReportController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReportController object.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Main report callback.
   */
  public function reportCallback() {
    $last_week = strtotime('-14 day');
    $current_week = strtotime('-7 day');
    $current_time = time();

    $rows = [];

    // Content Section.
    $content_types = ['contest', 'pehchaan_kaun', 'talent', 'dexp_portfolio', 'induction_slides', 'team'];
    $content_mapping = [
      'dexp_portfolio' => 'New Content iFamilyBoard',
      'pehchaan_kaun' => 'New Content iPehchaanKaun',
      'talent' => 'New Content MyCorner',
      'contest' => 'New Content iContest',
      'induction_slides' => 'IntroPPT/ Video',
      'team' => 'New Content iAwards',
    ];

    $last_week_counts = $this->getNodeCount($last_week, $current_week, $content_types);
    $this_week_counts = $this->getNodeCount($current_week, $current_time, $content_types);
    $counter = 0;
    foreach ($content_types as $type) {
      $label = ($counter === 0) ? 'New Content Added' : '';
      $rows[] = [
        $label,
        $content_mapping[$type] ?? $type,
        $last_week_counts[$type] ?? 0,
        $this_week_counts[$type] ?? 0,
      ];
      $counter++;
    }

    // Messages Section.
    $message_types = ['Birthday Wishes', 'Congratulations on your Work Anniversary', 'Appreciation', 'Thank you', 'Apologise'];
    $msg_last = $this->getPrivateMessageCount($last_week, $current_week, $message_types);
    $msg_this = $this->getPrivateMessageCount($current_week, $current_time, $message_types);

    $msg_labels = ['Birthday Wishes', 'Congratulations on your Work Anniversary', 'iAcknowledge'];
    $msg_counter = 0;
    foreach ($msg_labels as $type) {
      $label = ($msg_counter === 0) ? 'Messages' : '';
      $rows[] = [
        $label,
        $type,
        $msg_last[$type] ?? 0,
        $msg_this[$type] ?? 0,
      ];
      $msg_counter++;
    }

    // Emails Section.
    $email_data = $this->getEmailCounts($last_week, $current_week, $current_time);
    $rows[] = ['Emailers', 'Number of mailers sent', $email_data['last_week'], $email_data['this_week']];

    // Profiles Section.
    $profile_data = [
      'New no. of users' => [
        $this->getUsersCount($last_week, $current_week),
        $this->getUsersCount($current_week, $current_time),
      ],
      'Total no. of users' => [
        $this->getTotalUsersCount($current_week),
        $this->getTotalUsersCount($current_time),
      ],
      'New no. of Profile pics uploaded' => [
        $this->getProfileCount($last_week, $current_week),
        $this->getProfileCount($current_week, $current_time),
      ],
      'Total no. of Profile pics uploaded' => [
        $this->getTotalProfileCount($current_week),
        $this->getTotalProfileCount($current_time),
      ],
    ];
    $profile_counter = 0;
    foreach ($profile_data as $metric => $values) {
      $label = ($profile_counter === 0) ? 'Profiles' : '';
      $rows[] = [$label, $metric, $values[0], $values[1]];
      $profile_counter++;
    }

    // Comments Section.
    $comment_types = ['contest', 'pehchaan_kaun', 'talent', 'dexp_portfolio', 'induction_slides', 'awards_achievements', 'latest_news', 'merch_ops_projects'];
    $comment_mapping = [
      'dexp_portfolio' => 'New Content iFamilyBoard',
      'pehchaan_kaun' => 'New Content iPehchaanKaun',
      'talent' => 'New Content MyCorner',
      'contest' => 'New Content iContest',
      'induction_slides' => 'IntroPPT/ Video',
      'awards_achievements' => 'iAwards',
      'latest_news' => 'News & Updates',
      'merch_ops_projects' => 'MerchOps Projects',
    ];

    $comments_last = $this->getCommentCount($last_week, $current_week, $comment_types);
    $comments_this = $this->getCommentCount($current_week, $current_time, $comment_types);
    $comment_counter = 0;
    foreach ($comment_types as $type) {
      $label = ($comment_counter === 0) ? 'Comments' : '';
      $rows[] = [
        $label,
        $comment_mapping[$type] ?? $type,
        $comments_last[$type] ?? 0,
        $comments_this[$type] ?? 0,
      ];
      $comment_counter++;
    }

    $header = [
      ['data' => 'Section'],
      ['data' => 'Module'],
      ['data' => 'Last week'],
      ['data' => 'This week'],
    ];

    return [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No report data available.'),
    ];
  }

  /**
   * Win Cash Report page callback.
   */
  public function winCashReport() {
    $config = \Drupal::config('idestination_report.settings');
    $start_date = $config->get('start_date') ?? '';
    $end_date = $config->get('end_date') ?? '';

    // TODO: Implement contest win cash report logic after migration.
    return [
      '#markup' => $this->t('Contest to Win Cash Report. Date range: @start to @end', [
        '@start' => $start_date,
        '@end' => $end_date,
      ]),
    ];
  }

  /**
   * Get node count by type for a date range.
   */
  protected function getNodeCount($start, $end, array $types) {
    $query = $this->database->select('node_field_data', 'n');
    $query->fields('n', ['type']);
    $query->addExpression('COUNT(n.nid)', 'count');
    $query->condition('n.type', $types, 'IN');
    $query->condition('n.created', [$start, $end], 'BETWEEN');
    $query->groupBy('n.type');
    $result = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $counts = [];
    foreach ($result as $row) {
      $counts[$row['type']] = (int) $row['count'];
    }
    return $counts;
  }

  /**
   * Get private message count by type for a date range.
   */
  protected function getPrivateMessageCount($start, $end, array $types) {
    // TODO: Adapt to D11 private message module schema.
    return [];
  }

  /**
   * Get email counts for date ranges.
   */
  protected function getEmailCounts($last_week, $current_week, $current_time) {
    $last = 0;
    $this_week = 0;
    try {
      $result = $this->database->select('email_count', 'ec')
        ->fields('ec', ['created_at'])
        ->execute()
        ->fetchAll();

      foreach ($result as $row) {
        $time = $row->created_at;
        if ($time >= $current_week && $time <= $current_time) {
          $this_week++;
        }
        if ($time >= $last_week && $time <= $current_week) {
          $last++;
        }
      }
    }
    catch (\Exception $e) {
      // Table may not exist yet.
    }

    return ['last_week' => $last, 'this_week' => $this_week];
  }

  /**
   * Get users count for a date range.
   */
  protected function getUsersCount($start, $end) {
    return (int) $this->database->select('users_field_data', 'u')
      ->condition('u.status', 1)
      ->condition('u.created', [$start, $end], 'BETWEEN')
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Get total users count up to a date.
   */
  protected function getTotalUsersCount($end) {
    return (int) $this->database->select('users_field_data', 'u')
      ->condition('u.status', 1)
      ->condition('u.created', $end, '<=')
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Get profile picture count for a date range.
   */
  protected function getProfileCount($start, $end) {
    $query = $this->database->select('users_field_data', 'u');
    $query->join('user__field_profile_picture', 'pf', 'u.uid = pf.entity_id');
    $query->condition('u.status', 1);
    $query->condition('u.created', [$start, $end], 'BETWEEN');
    return (int) $query->countQuery()->execute()->fetchField();
  }

  /**
   * Get total profile picture count up to a date.
   */
  protected function getTotalProfileCount($end) {
    $query = $this->database->select('users_field_data', 'u');
    $query->join('user__field_profile_picture', 'pf', 'u.uid = pf.entity_id');
    $query->condition('u.status', 1);
    $query->condition('u.created', $end, '<=');
    return (int) $query->countQuery()->execute()->fetchField();
  }

  /**
   * Get comment count by node type for a date range.
   */
  protected function getCommentCount($start, $end, array $types) {
    $query = $this->database->select('comment_field_data', 'c');
    $query->join('node_field_data', 'n', 'c.entity_id = n.nid');
    $query->fields('n', ['type']);
    $query->addExpression('COUNT(c.cid)', 'count');
    $query->condition('n.type', $types, 'IN');
    $query->condition('c.created', [$start, $end], 'BETWEEN');
    $query->groupBy('n.type');
    $result = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $counts = [];
    foreach ($result as $row) {
      $counts[$row['type']] = (int) $row['count'];
    }
    return $counts;
  }

}
