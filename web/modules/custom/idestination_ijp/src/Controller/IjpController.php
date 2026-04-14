<?php

namespace Drupal\idestination_ijp\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for IJP (Internal Job Posting) actions.
 */
class IjpController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs an IjpController object.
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
   * Status update callback for IJP jobs.
   */
  public function statusUpdate($status, NodeInterface $node) {
    $term_storage = $this->entityTypeManager()->getStorage('taxonomy_term');

    if ($status === 'Reopen') {
      $active_terms = $term_storage->loadByProperties(['name' => 'Active', 'vid' => 'ijp_status']);
      if ($active_term = reset($active_terms)) {
        $node->set('field_job_status', $active_term->id());
        $node->save();
      }
    }
    elseif ($status === 'Copy') {
      $active_terms = $term_storage->loadByProperties(['name' => 'Active', 'vid' => 'ijp_status']);
      $active_term = reset($active_terms);

      $new_node = $node->createDuplicate();
      $new_node->setTitle('Copy of-' . $node->getTitle());
      $new_node->setOwnerId($this->currentUser()->id());
      if ($active_term && $new_node->hasField('field_job_status')) {
        $new_node->set('field_job_status', $active_term->id());
      }
      $new_node->save();

      return new RedirectResponse(Url::fromRoute('entity.node.edit_form', ['node' => $new_node->id()])->toString());
    }
    elseif ($status === 'Delete') {
      $node->setPublished(FALSE);
      $node->save();
    }
    else {
      $status_terms = $term_storage->loadByProperties(['name' => $status, 'vid' => 'ijp_status']);
      if ($status_term = reset($status_terms)) {
        $node->set('field_job_status', $status_term->id());
        $node->save();
      }
    }

    return new RedirectResponse(Url::fromUri('internal:/recruiter-job-detail-page1')->toString());
  }

  /**
   * Cron callback to update job statuses based on open_til date.
   */
  public function updateStatusCron() {
    $nids = $this->database->select('node_field_data', 'n')
      ->fields('n', ['nid'])
      ->condition('type', 'recruitment_form')
      ->condition('status', 1)
      ->orderBy('created', 'ASC')
      ->execute()
      ->fetchCol();

    $current_time = time();
    $node_storage = $this->entityTypeManager()->getStorage('node');

    // Find the "Closed" taxonomy term.
    $term_storage = $this->entityTypeManager()->getStorage('taxonomy_term');
    $closed_terms = $term_storage->loadByProperties(['name' => 'Close', 'vid' => 'ijp_status']);
    $closed_term = reset($closed_terms);

    if ($closed_term) {
      foreach ($node_storage->loadMultiple($nids) as $node) {
        if ($node->hasField('field_open_til')) {
          $open_til = $node->get('field_open_til')->value;
          if ($open_til && strtotime($open_til) <= $current_time) {
            $node->set('field_job_status', $closed_term->id());
            $node->save();
          }
        }
      }
    }

    $this->messenger()->addStatus($this->t('Status Updated'));

    return [
      '#markup' => $this->t('Job status update completed.'),
    ];
  }

}
