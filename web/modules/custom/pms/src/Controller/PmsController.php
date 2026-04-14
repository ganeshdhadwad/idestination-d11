<?php

namespace Drupal\pms\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for PMS module page callbacks.
 */
class PmsController extends ControllerBase {

  /**
   * The database connection.
   */
  protected Connection $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * Employee list page.
   *
   * D7: employee_list_callback()
   */
  public function employeeList(): array {
    $header = [
      ['data' => $this->t('Employee ID'), 'field' => 'u.name'],
      ['data' => $this->t('Employee Name')],
      ['data' => $this->t('Department')],
      ['data' => $this->t('Score Card')],
      ['data' => $this->t('Actions')],
    ];

    // TODO: Query users with their score card assignments.
    // D7 version queried users joined with score_card and department fields.

    $build = [];
    $build['add_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Score Card'),
      '#url' => Url::fromRoute('pms.score_card_add'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => [],
      '#empty' => $this->t('No employees found.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
    ];

    return $build;
  }

  /**
   * Score card table page.
   *
   * D7: score_card_table()
   */
  public function scoreCardTable(): array {
    $header = [
      ['data' => $this->t('ID'), 'field' => 'sc.id'],
      ['data' => $this->t('Score Card Code')],
      ['data' => $this->t('Description')],
      ['data' => $this->t('Actions')],
    ];

    $query = $this->database->select('score_card', 'sc')
      ->fields('sc')
      ->extend('\Drupal\Core\Database\Query\PagerSelectExtender')
      ->limit(25)
      ->extend('\Drupal\Core\Database\Query\TableSortExtender')
      ->orderByHeader($header);
    $results = $query->execute()->fetchAll();

    $rows = [];
    foreach ($results as $row) {
      $edit_url = Url::fromRoute('pms.score_card_edit', ['id' => $row->id]);
      $delete_url = Url::fromRoute('pms.score_card_delete', ['id' => $row->id]);
      $rows[] = [
        $row->id,
        $row->score_card_code ?? '',
        $row->description ?? '',
        Link::fromTextAndUrl($this->t('Edit'), $edit_url)->toString()
        . ' | '
        . Link::fromTextAndUrl($this->t('Delete'), $delete_url)->toString(),
      ];
    }

    $build = [];
    $build['add_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Score Card'),
      '#url' => Url::fromRoute('pms.score_card_add'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No score cards found.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
    ];

    return $build;
  }

  /**
   * Score card definition list page.
   *
   * D7: score_card_definition_list()
   */
  public function scoreCardDefinitionList(): array {
    $header = [
      ['data' => $this->t('ID')],
      ['data' => $this->t('Score Card Code')],
      ['data' => $this->t('KRA')],
      ['data' => $this->t('KRA Type')],
      ['data' => $this->t('KRA Weightage')],
      ['data' => $this->t('Actions')],
    ];

    $query = $this->database->select('score_card_definition', 'scd')
      ->fields('scd')
      ->extend('\Drupal\Core\Database\Query\PagerSelectExtender')
      ->limit(25);
    $results = $query->execute()->fetchAll();

    $rows = [];
    foreach ($results as $row) {
      $edit_url = Url::fromRoute('pms.score_definition_edit', ['id' => $row->id]);
      $delete_url = Url::fromRoute('pms.score_definition_delete', ['id' => $row->id]);
      $rows[] = [
        $row->id,
        $row->score_card_code ?? '',
        $row->kra ?? '',
        $row->kra_type ?? '',
        $row->kra_weightage ?? '',
        Link::fromTextAndUrl($this->t('Edit'), $edit_url)->toString()
        . ' | '
        . Link::fromTextAndUrl($this->t('Delete'), $delete_url)->toString(),
      ];
    }

    $build = [];
    $build['add_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Score Card Definition'),
      '#url' => Url::fromRoute('pms.score_definition_add'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No score card definitions found.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
    ];

    return $build;
  }

  /**
   * Employee score table page.
   *
   * D7: employee_score_table()
   */
  public function employeeScoreTable(): array {
    $header = [
      ['data' => $this->t('Employee Name')],
      ['data' => $this->t('Score Card Code')],
      ['data' => $this->t('KRA')],
      ['data' => $this->t('Score')],
      ['data' => $this->t('Actions')],
    ];

    // TODO: Query employee_score table joined with users and score_card_definition.
    $build = [];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => [],
      '#empty' => $this->t('No employee scores found.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
    ];

    return $build;
  }

  /**
   * Employee score card definition list.
   *
   * D7: employee_score_card_definition_list()
   */
  public function employeeScoreCardDefinitionList(): array {
    $uid = $this->currentUser()->id();

    $header = [
      ['data' => $this->t('Score Card Code')],
      ['data' => $this->t('KRA')],
      ['data' => $this->t('KRA Type')],
      ['data' => $this->t('KRA Weightage')],
    ];

    // TODO: Query score card definitions assigned to current employee.
    $build = [];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => [],
      '#empty' => $this->t('No score card definitions found for your profile.'),
    ];

    return $build;
  }

  /**
   * Employee score report page.
   *
   * D7: employee_score_report()
   */
  public function employeeScoreReport(): array {
    $header = [
      ['data' => $this->t('Employee Name')],
      ['data' => $this->t('Department')],
      ['data' => $this->t('Total Score')],
      ['data' => $this->t('Percentage')],
    ];

    // TODO: Query and aggregate employee scores for reporting.
    $build = [];
    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => [],
      '#empty' => $this->t('No score report data available.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
    ];

    return $build;
  }

}
