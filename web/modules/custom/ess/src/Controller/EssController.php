<?php

namespace Drupal\ess\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Controller for ESS pages.
 */
class EssController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs an EssController object.
   */
  public function __construct(Connection $database, RequestStack $request_stack) {
    $this->database = $database;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('request_stack')
    );
  }

  /**
   * ESS main page callback - shows month/year listings.
   */
  public function essCallback() {
    $data = $this->getEssMainPageData();
    $items = [];

    foreach ($data as $value) {
      $month = $this->getTermName($value['field_essmonth_target_id'] ?? 0);
      $year = $this->getTermName($value['field_essyear_target_id'] ?? 0);
      if (!$month || !$year) {
        continue;
      }

      $url = Url::fromRoute('ess.display', ['month' => $month, 'year' => $year]);
      $items[] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ess-content-area', 'col-lg-4', 'col-md-4', 'col-sm-4', 'col-xs-12']],
        'link' => [
          '#type' => 'link',
          '#title' => $month . ' ' . $year,
          '#url' => $url,
          '#prefix' => '<div class="ess-mainpage-content-title">',
          '#suffix' => '</div>',
        ],
      ];
    }

    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['ess-mainpage-content']],
      'items' => $items,
    ];
  }

  /**
   * ESS display callback - shows ESS entries for a given month/year.
   */
  public function essDisplayCallback($month, $year) {
    $request = $this->requestStack->getCurrentRequest();
    $url_location = $request->query->get('ess_location', '');
    $url_department = $request->query->get('ess_department', '');
    $exp_department = $url_department ? explode('-', $url_department) : [];

    $year_tid = $this->getTermIdByName($year, 'ess_year');
    $month_tid = $this->getTermIdByName($month, 'ess_month');

    $query = $this->database->select('node_field_data', 'n');
    $query->join('node__field_essyear', 'ey', 'ey.entity_id = n.nid');
    $query->join('node__field_essmonth', 'em', 'em.entity_id = n.nid');
    $query->join('node__field_esslocation', 'el', 'el.entity_id = n.nid');
    $query->join('node__field_essdepartment', 'ed', 'ed.entity_id = n.nid');
    $query->fields('n', ['nid']);
    $query->fields('ed', ['field_essdepartment_target_id']);
    $query->fields('el', ['field_esslocation_target_id']);
    $query->condition('ey.field_essyear_target_id', $year_tid);
    $query->condition('em.field_essmonth_target_id', $month_tid);

    if ($url_location && $url_location !== 'all') {
      $query->condition('el.field_esslocation_target_id', $url_location);
    }
    if (!empty($exp_department) && !in_array('all', $exp_department)) {
      $query->condition('ed.field_essdepartment_target_id', $exp_department, 'IN');
    }

    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    $build = [];

    // Filter form.
    $build['filter_form'] = $this->formBuilder()->getForm('Drupal\ess\Form\EssFilterForm', $month, $year);

    $items = [];
    foreach ($results as $value) {
      $department = $this->getTermName($value['field_essdepartment_target_id']);
      $location = $this->getTermName($value['field_esslocation_target_id']);
      $node_url = Url::fromRoute('entity.node.canonical', ['node' => $value['nid']]);

      $items[] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ess-display-area', 'col-lg-4', 'col-md-4', 'col-sm-4', 'col-xs-12']],
        'link' => [
          '#type' => 'link',
          '#title' => $department . ' (' . $location . ')',
          '#url' => $node_url,
          '#prefix' => '<div class="ess-display-content-title">',
          '#suffix' => '</div>',
        ],
      ];
    }

    $build['content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ess-displaypage-content']],
      'items' => $items,
    ];

    return $build;
  }

  /**
   * Get ESS main page data (grouped by year/month).
   */
  protected function getEssMainPageData() {
    $query = $this->database->select('node_field_data', 'n');
    $query->join('node__field_essyear', 'ey', 'ey.entity_id = n.nid');
    $query->join('node__field_essmonth', 'em', 'em.entity_id = n.nid');
    $query->fields('n', ['nid']);
    $query->fields('ey', ['field_essyear_target_id']);
    $query->fields('em', ['field_essmonth_target_id']);
    $query->groupBy('ey.field_essyear_target_id');
    $query->groupBy('em.field_essmonth_target_id');
    $query->groupBy('n.nid');
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get taxonomy term name by TID.
   */
  protected function getTermName($tid) {
    if (empty($tid)) {
      return '';
    }
    $term = $this->entityTypeManager()->getStorage('taxonomy_term')->load($tid);
    return $term ? $term->getName() : '';
  }

  /**
   * Get taxonomy term ID by name and vocabulary.
   */
  protected function getTermIdByName($name, $vid) {
    if (empty($name)) {
      return 0;
    }
    $terms = $this->entityTypeManager()->getStorage('taxonomy_term')
      ->loadByProperties(['name' => $name, 'vid' => $vid]);
    $term = reset($terms);
    return $term ? $term->id() : 0;
  }

}
