<?php

namespace Drupal\contest_mailer\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for the iContest page.
 */
class ContestMailerController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ContestMailerController object.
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
   * iContest page callback.
   */
  public function icontestCallback() {
    $config = $this->config('contest_mailer.settings');
    $start = $config->get('set_start_date') ?? '';
    $end = $config->get('set_end_date') ?? '';

    $contest_start_display = $start ? date('jS F Y', strtotime($start)) : '';
    $contest_end_display = $end ? date('jS F Y', strtotime($end)) : '';

    $build = [];

    $build['add_bill'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Your Bill'),
      '#url' => Url::fromUri('internal:/node/add/contest'),
      '#attributes' => ['class' => ['btn']],
    ];

    $rules_text = "Since we'd like to give everyone a chance to win, if you've won in a particular quarter, you won't be considered for the next 3 quarters.";

    $build['info'] = [
      '#markup' => '<br>Below are the details for the contest from <span class="start-date" style="color:red;">'
        . $contest_start_display . '</span> to <span class="end-date" style="color:red;">'
        . $contest_end_display . '</span>.<br>'
        . '<h4 class="instruction-title" style="color:red;"><u>Rules to comply with:</u></h4>'
        . '<ul class="instruction-list">'
        . '<li>Please upload your bills for online purchases made between this period only.</li>'
        . '<li>Upload properly visible invoices with <b>Date, Invoice No., Your Name</b> and <b>Marketplace/Captive Website</b> clearly visible. Do not upload order confirmations.</li>'
        . '<li>Only the bills in your own name will be considered.</li>'
        . '<li>Both copies of the duplicate bills will be deleted. (You will lose out on your original bill as well).</li>'
        . '<li>This contest is applicable for online purchases only.</li>'
        . '<li><b>' . $rules_text . '</b></li></ul>',
    ];

    // Build ranking table.
    $rank_data = _contest_mailer_get_rank_data($start, $end);
    $rows = [];
    $default_picture = 'public://pictures/defaultprofile.jpg';

    foreach ($rank_data as $uid => $data) {
      $user = $this->entityTypeManager()->getStorage('user')->load($uid);
      if (!$user) {
        continue;
      }
      $name = $user->getDisplayName();
      $count = $data['count'];
      $rows[] = [$name, $count];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Name'), $this->t('Count')],
      '#rows' => $rows,
      '#empty' => $this->t('No contest data available.'),
    ];

    // Admin download link.
    if ($this->currentUser()->hasRole('administrator')) {
      $build['download'] = [
        '#markup' => '<p><em>' . $this->t('Admin: Export functionality to be implemented.') . '</em></p>',
      ];
    }

    return $build;
  }

}
