<?php

namespace Drupal\inotes\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Controller for iNotes module.
 */
class InotesController extends ControllerBase {

  protected Connection $database;
  protected RequestStack $requestStack;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    $instance->requestStack = $container->get('request_stack');
    return $instance;
  }

  /**
   * Preview feedback page.
   *
   * D7: input_notes_callback()
   */
  public function previewFeedback(string $uid): array {
    $session = $this->requestStack->getCurrentRequest()->getSession();
    $feedback = $session->get('inotes_feedback', '');

    $build = [];
    $build['title'] = [
      '#markup' => '<div class="inotes-preview-page-title"><p class="inotes-preview-page-title-text">Please preview the comments before submitting</p></div>',
    ];
    $build['preview'] = [
      '#markup' => '<div class="comments-preview">' . $feedback . '</div>',
    ];
    $build['form'] = $this->formBuilder()->getForm('\Drupal\inotes\Form\FeedbackFinalSubmitForm', $uid);

    return $build;
  }

  /**
   * Feedback preview page.
   *
   * D7: preview_page_callback()
   */
  public function feedbackPreviewPage(string $uid): array {
    return $this->previewFeedback($uid);
  }

  /**
   * iNotes view page - display feedback entries with filters.
   *
   * D7: inotes_view_callback()
   */
  public function inotesView(): array {
    $current_user = $this->currentUser();
    $request = $this->requestStack->getCurrentRequest();

    $filter_user_id = $request->query->get('user_id', 'all');
    $filter_start_date = $request->query->get('start_date', '');
    $filter_end_date = $request->query->get('end_date', '');

    $build = [];

    // Filter form.
    $build['filter_form'] = $this->formBuilder()->getForm('\Drupal\inotes\Form\InotesViewFilterForm');

    // Query feedback entries.
    $query = $this->database->select('inotes_feedback', 'inf');
    $query->fields('inf');
    $query->orderBy('inf.feedback_date_time', 'DESC');

    if ($filter_user_id && $filter_user_id !== 'all') {
      $query->condition('inf.user_id', $filter_user_id);
    }

    if ($filter_start_date) {
      $query->condition('inf.feedback_date_time', strtotime($filter_start_date), '>=');
    }
    if ($filter_end_date) {
      $query->condition('inf.feedback_date_time', strtotime($filter_end_date . ' 23:59:59'), '<=');
    }

    // Check access - only show feedback for users under current user's hierarchy.
    $uid = $current_user->id();
    $roles = $current_user->getRoles();
    if (!in_array('administrator', $roles)) {
      $employees = idestination_handler_get_employees_under_user($uid);
      if (!empty($employees)) {
        $query->condition('inf.user_id', $employees, 'IN');
      }
      else {
        // No employees under this user - return empty.
        $build['empty'] = ['#markup' => '<p>' . $this->t('No feedback entries found.') . '</p>'];
        return $build;
      }
    }

    $query = $query->extend('\Drupal\Core\Database\Query\PagerSelectExtender')->limit(20);
    $results = $query->execute()->fetchAll();

    $header = [
      $this->t('For'),
      $this->t('Feedback'),
      $this->t('Author'),
      $this->t('Date'),
    ];

    $rows = [];
    foreach ($results as $row) {
      $user_entity = $this->entityTypeManager()->getStorage('user')->load($row->user_id);
      $author_entity = $this->entityTypeManager()->getStorage('user')->load($row->feedback_author_uid);
      $rows[] = [
        $user_entity ? ($user_entity->get('field_first_name')->value . ' ' . $user_entity->get('field_last_name')->value) : $row->user_id,
        ['data' => ['#markup' => $row->feedback]],
        $author_entity ? ($author_entity->get('field_first_name')->value . ' ' . $author_entity->get('field_last_name')->value) : $row->feedback_author_uid,
        date('Y-m-d H:i', $row->feedback_date_time),
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No feedback entries found.'),
    ];
    $build['pager'] = ['#type' => 'pager'];

    // Download link.
    $build['download'] = [
      '#type' => 'link',
      '#title' => $this->t('Download as Excel'),
      '#url' => Url::fromRoute('inotes.download_excel', [], [
        'query' => [
          'user_id' => $filter_user_id,
          'start_date' => $filter_start_date,
          'end_date' => $filter_end_date,
        ],
      ]),
      '#attributes' => ['class' => ['button']],
    ];

    return $build;
  }

  /**
   * Download feedback data as Excel.
   *
   * D7: download_data_in_excel_callback() - used PHPExcel, now PhpSpreadsheet.
   */
  public function downloadExcel(): BinaryFileResponse|array {
    $request = $this->requestStack->getCurrentRequest();
    $filter_user_id = $request->query->get('user_id', 'all');
    $filter_start_date = $request->query->get('start_date', '');
    $filter_end_date = $request->query->get('end_date', '');

    // Check if PhpSpreadsheet is available.
    if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
      return ['#markup' => $this->t('PhpSpreadsheet library is not installed. Please run: composer require phpoffice/phpspreadsheet')];
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('iNotes Feedback');

    // Header row.
    $sheet->setCellValue('A1', 'For Employee');
    $sheet->setCellValue('B1', 'Feedback');
    $sheet->setCellValue('C1', 'Author');
    $sheet->setCellValue('D1', 'Date');

    // Query data.
    $query = $this->database->select('inotes_feedback', 'inf');
    $query->fields('inf');
    $query->orderBy('inf.feedback_date_time', 'DESC');

    if ($filter_user_id && $filter_user_id !== 'all') {
      $query->condition('inf.user_id', $filter_user_id);
    }
    if ($filter_start_date) {
      $query->condition('inf.feedback_date_time', strtotime($filter_start_date), '>=');
    }
    if ($filter_end_date) {
      $query->condition('inf.feedback_date_time', strtotime($filter_end_date . ' 23:59:59'), '<=');
    }

    $results = $query->execute()->fetchAll();

    $row_num = 2;
    foreach ($results as $row) {
      $user_entity = $this->entityTypeManager()->getStorage('user')->load($row->user_id);
      $author_entity = $this->entityTypeManager()->getStorage('user')->load($row->feedback_author_uid);

      $sheet->setCellValue('A' . $row_num, $user_entity ? ($user_entity->get('field_first_name')->value . ' ' . $user_entity->get('field_last_name')->value) : $row->user_id);
      $sheet->setCellValue('B' . $row_num, strip_tags($row->feedback));
      $sheet->setCellValue('C' . $row_num, $author_entity ? ($author_entity->get('field_first_name')->value . ' ' . $author_entity->get('field_last_name')->value) : $row->feedback_author_uid);
      $sheet->setCellValue('D' . $row_num, date('Y-m-d H:i', $row->feedback_date_time));
      $row_num++;
    }

    $temp_file = \Drupal::service('file_system')->getTempDirectory() . '/inotes_export_' . time() . '.xlsx';
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save($temp_file);

    $response = new BinaryFileResponse($temp_file);
    $response->setContentDisposition(
      ResponseHeaderBag::DISPOSITION_ATTACHMENT,
      'inotes_feedback_' . date('Y-m-d') . '.xlsx'
    );
    $response->deleteFileAfterSend(TRUE);

    return $response;
  }

  /**
   * iNotes reports page.
   *
   * D7: inotes_report_callback()
   */
  public function inotesReports(): array {
    // TODO: Migrate the reports logic from D7.
    return [
      '#markup' => '<div>' . $this->t('iNotes Reports') . '</div>',
    ];
  }

}
