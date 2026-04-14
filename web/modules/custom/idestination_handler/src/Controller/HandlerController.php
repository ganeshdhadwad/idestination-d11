<?php

namespace Drupal\idestination_handler\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Controller for iDestination Handler module.
 */
class HandlerController extends ControllerBase {

  protected Connection $database;
  protected RequestStack $requestStack;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    $instance->requestStack = $container->get('request_stack');
    return $instance;
  }

  /**
   * Autocomplete callback for user search.
   *
   * D7: find_autocomplete_user()
   */
  public function autocompleteUser(): JsonResponse {
    $request = $this->requestStack->getCurrentRequest();
    $text = $request->query->get('q', '');
    $results = [];

    if (strlen($text) >= 2) {
      $query = $this->database->select('user__field_first_name', 'fn');
      $query->leftJoin('user__field_last_name', 'ln', 'fn.entity_id = ln.entity_id');
      $query->leftJoin('users_field_data', 'u', 'u.uid = fn.entity_id');
      $query->fields('fn', ['entity_id', 'field_first_name_value']);
      $query->fields('ln', ['field_last_name_value']);

      $or = $query->orConditionGroup()
        ->condition('fn.field_first_name_value', $text . '%', 'LIKE')
        ->condition('ln.field_last_name_value', $text . '%', 'LIKE');
      $query->condition($or);
      $query->condition('u.status', 1);
      $query->range(0, 15);
      $rows = $query->execute()->fetchAll();

      foreach ($rows as $row) {
        $label = $row->field_first_name_value . ' ' . $row->field_last_name_value;
        $results[] = [
          'value' => $label . ':' . $row->entity_id,
          'label' => $label,
        ];
      }
    }

    return new JsonResponse($results);
  }

  /**
   * List all year events for a given term.
   *
   * D7: list_all_year_events()
   */
  public function listAllYearEvents(string $term_id): array {
    $event_type = idestination_handler_get_term_name($term_id);

    // TODO: Migrate the full event querying logic from D7.
    // Query events by type, group by year, display thumbnails.
    $build = [];
    $build['#attached']['library'][] = 'idestination_handler/isotope';
    $build['content'] = [
      '#markup' => '<div class="dexp-grid-items grid-lg-4 grid-md-4 grid-sm-4 grid-xs-1"><div class="row">'
        . $this->t('Events for @type', ['@type' => $event_type])
        . '</div></div>',
    ];

    return $build;
  }

  /**
   * List all events.
   *
   * D7: list_all_events()
   */
  public function listAllEvents(): array {
    $build = [];
    $build['#attached']['library'][] = 'idestination_handler/isotope';
    $build['#attached']['library'][] = 'idestination_handler/custom';

    // Query distinct event types from events content type.
    $query = $this->database->select('node__field_event_type', 'event');
    $query->distinct();
    $query->join('node_field_data', 'n', 'event.entity_id = n.nid');
    $query->condition('n.type', 'events');
    $query->fields('n', ['nid']);
    $query->fields('event', ['field_event_type_target_id']);
    $query->orderBy('n.nid', 'DESC');
    $results = $query->execute()->fetchAll();

    $final_result = [];
    foreach ($results as $value) {
      $tid = $value->field_event_type_target_id;
      if (!isset($final_result[$tid])) {
        $final_result[$tid] = $value->nid;
      }
    }

    $items = [];
    foreach ($final_result as $tid => $nid) {
      $node = $this->entityTypeManager()->getStorage('node')->load($nid);
      if ($node) {
        $items[] = [
          '#theme' => 'list_all_events',
          '#listing' => $node,
        ];
      }
    }

    $build['events'] = [
      '#prefix' => '<div class="view view-portfolio view-id-portfolio events-isotope"><div class="portfolio-filters"><div class="view-content">',
      '#suffix' => '</div></div></div>',
      'items' => $items,
    ];

    return $build;
  }

  /**
   * List event years.
   *
   * D7: list_event_years()
   */
  public function listEventYears(string $term_id): array {
    $build = [];
    $build['#attached']['library'][] = 'idestination_handler/isotope';
    $build['#attached']['library'][] = 'idestination_handler/custom';

    $request = $this->requestStack->getCurrentRequest();
    $year_term = $request->query->get('year_term');

    // TODO: Migrate the full event years listing logic.
    // Query events by type and year, display with thumbnails.
    $event_type = idestination_handler_get_term_name($term_id);

    $build['content'] = [
      '#markup' => '<div class="view view-portfolio view-id-portfolio events-isotope">'
        . '<div class="portfolio-filters"><div class="view-content grid">'
        . $this->t('Events: @type', ['@type' => $event_type])
        . '</div></div></div>',
    ];

    return $build;
  }

  /**
   * List event years listing.
   *
   * D7: list_event_years_listing()
   */
  public function listEventYearsListing(string $term_id, string $year_id): array {
    return [
      '#markup' => '<div>' . $this->t('Event years listing for type @type, year @year', [
        '@type' => $term_id,
        '@year' => $year_id,
      ]) . '</div>',
    ];
  }

  /**
   * List event years type listing.
   *
   * D7: list_event_years_listing_type_listing()
   */
  public function listEventYearsTypeListing(string $term_id, string $year_id): array {
    return [
      '#markup' => '<div>' . $this->t('Event type listing') . '</div>',
    ];
  }

  /**
   * List event years by type.
   *
   * D7: list_event_years_listing_type()
   */
  public function listEventYearsType(string $term_id, string $year_id, string $type_id): array {
    return [
      '#markup' => '<div>' . $this->t('Events by type') . '</div>',
    ];
  }

  /**
   * Download profile images as ZIP.
   *
   * D7: profile_download_image()
   */
  public function profileDownloadImage(string $uid): BinaryFileResponse|array {
    $user = $this->entityTypeManager()->getStorage('user')->load($uid);
    if (!$user) {
      return ['#markup' => $this->t('User not found.')];
    }

    $first_name = $user->get('field_first_name')->value ?? 'user';
    $last_name = $user->get('field_last_name')->value ?? $uid;
    $zip_filename = 'Download_image_' . $first_name . '_' . $last_name . '.zip';
    $zip_path = \Drupal::service('file_system')->getTempDirectory() . '/' . $zip_filename;

    $zip = new \ZipArchive();
    if ($zip->open($zip_path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
      return ['#markup' => $this->t('Could not create ZIP file.')];
    }

    if ($user->hasField('field_image_gallery') && !$user->get('field_image_gallery')->isEmpty()) {
      foreach ($user->get('field_image_gallery') as $item) {
        $file = $item->entity;
        if ($file) {
          $file_uri = $file->getFileUri();
          $real_path = \Drupal::service('file_system')->realpath($file_uri);
          if ($real_path && file_exists($real_path)) {
            $zip->addFile($real_path, 'images/' . $file->getFilename());
          }
        }
      }
    }

    $zip->close();

    if (file_exists($zip_path)) {
      $response = new BinaryFileResponse($zip_path);
      $response->setContentDisposition(
        ResponseHeaderBag::DISPOSITION_ATTACHMENT,
        $first_name . '_' . $last_name . '.zip'
      );
      $response->deleteFileAfterSend(TRUE);
      return $response;
    }

    return ['#markup' => $this->t('No images found to download.')];
  }

  /**
   * Image gallery page.
   *
   * D7: image_gallery()
   */
  public function imageGallery(): array {
    $header = [
      ['data' => $this->t('Employee Id'), 'field' => 'u.name'],
      ['data' => $this->t('Employee Name')],
      ['data' => $this->t('Download Link')],
    ];

    $query = $this->database->select('users_field_data', 'u');
    $query->join('user__field_image_gallery', 'ig', 'u.uid = ig.entity_id');
    $query->condition('u.uid', 0, '!=');
    $query->fields('u', ['uid', 'name']);
    $query->distinct();
    $query->orderBy('u.name', 'ASC');
    $query = $query->extend('\Drupal\Core\Database\Query\PagerSelectExtender')->limit(50);
    $results = $query->execute()->fetchAll();

    $rows = [];
    foreach ($results as $val) {
      $user_entity = $this->entityTypeManager()->getStorage('user')->load($val->uid);
      $employee_name = '';
      if ($user_entity) {
        $first = $user_entity->get('field_first_name')->value ?? '';
        $last = $user_entity->get('field_last_name')->value ?? '';
        $employee_name = trim($first . ' ' . $last);
      }
      $download_url = Url::fromRoute('idestination_handler.profile_download_image', ['uid' => $val->uid])->toString();
      $rows[] = [
        $val->name,
        $employee_name,
        '<a href="' . $download_url . '" class="btn">Download Images</a>',
      ];
    }

    $build = [];
    $build['#attached']['library'][] = 'idestination_handler/custom';
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No images found.'),
      '#attributes' => ['class' => ['table', 'table-bordered', 'table-hover']],
    ];
    $build['pager'] = ['#type' => 'pager'];

    return $build;
  }

}
