<?php

namespace Drupal\idestination_ijp\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Form for uploading CV to apply for a job.
 */
class UploadCvForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'upload_cv_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, NodeInterface $node = NULL) {
    if (!$node) {
      return $form;
    }

    $current_user = \Drupal::currentUser();

    // Check if user already applied.
    $database = \Drupal::database();
    $query = $database->select('node_field_data', 'n');
    $query->join('node__field_job_node', 'fd', 'n.nid = fd.entity_id');
    $query->fields('n', ['nid', 'uid']);
    $query->condition('n.uid', $current_user->id());
    $query->condition('fd.field_job_node_target_id', $node->id());
    $existing = $query->execute()->fetchAll();

    if (!empty($existing)) {
      $this->messenger()->addError($this->t('You have already applied for this job.'));
      return $form;
    }

    // Check if job is active.
    if ($node->hasField('field_job_status')) {
      $status_tid = $node->get('field_job_status')->target_id;
      $term = $status_tid ? \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($status_tid) : NULL;
      if (!$term || $term->getName() !== 'Active') {
        $this->messenger()->addError($this->t('Oops!! Time Expired'));
        return $form;
      }
    }

    // Build job details table.
    $rows = [];
    $rows[] = [$this->t('Job Title'), $node->getTitle()];

    if ($node->hasField('field_job_description')) {
      $rows[] = [$this->t('Job Description'), $node->get('field_job_description')->value ?? ''];
    }
    if ($node->hasField('field_candidate_profile')) {
      $rows[] = [$this->t('Candidate Profile'), $node->get('field_candidate_profile')->value ?? ''];
    }
    if ($node->hasField('field_department1')) {
      $dept_tid = $node->get('field_department1')->target_id;
      $dept_term = $dept_tid ? \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($dept_tid) : NULL;
      $rows[] = [$this->t('Department'), $dept_term ? $dept_term->getName() : ''];
    }
    if ($node->hasField('field_no_of_vacancies')) {
      $rows[] = [$this->t('No of open vacancies'), $node->get('field_no_of_vacancies')->value ?? ''];
    }
    if ($node->hasField('field_reporting_to')) {
      $reporting_uid = $node->get('field_reporting_to')->target_id;
      $reporting_user = $reporting_uid ? \Drupal::entityTypeManager()->getStorage('user')->load($reporting_uid) : NULL;
      $reporting_name = '';
      if ($reporting_user) {
        $fn = $reporting_user->hasField('field_first_name') ? ($reporting_user->get('field_first_name')->value ?? '') : '';
        $ln = $reporting_user->hasField('field_last_name') ? ($reporting_user->get('field_last_name')->value ?? '') : '';
        $reporting_name = trim($fn . ' ' . $ln);
      }
      $rows[] = [$this->t('Reporting To'), $reporting_name];
    }
    if ($node->hasField('field_location1')) {
      $loc_tid = $node->get('field_location1')->target_id;
      $loc_term = $loc_tid ? \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($loc_tid) : NULL;
      $rows[] = [$this->t('Location'), $loc_term ? $loc_term->getName() : ''];
    }
    $rows[] = [$this->t('Open Since'), date('d-M-Y', $node->getCreatedTime())];
    if ($node->hasField('field_open_til')) {
      $open_til = $node->get('field_open_til')->value;
      $rows[] = [$this->t('Open Till'), $open_til ? date('d-M-Y', strtotime($open_til)) : ''];
    }

    $form['job_details'] = [
      '#type' => 'table',
      '#rows' => $rows,
    ];

    $form['uploadcv'] = [
      '#type' => 'file',
      '#title' => $this->t('Choose a file'),
    ];

    $form['job_nid'] = [
      '#type' => 'hidden',
      '#value' => $node->id(),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Upload CV'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $validators = ['file_validate_extensions' => ['pdf doc docx jpeg']];
    $file = file_save_upload('uploadcv', $validators, 'public://', 0);
    if ($file) {
      $form_state->set('uploaded_file', $file);
    }
    else {
      $form_state->setErrorByName('uploadcv', $this->t('No file was uploaded.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $file = $form_state->get('uploaded_file');
    $job_nid = $form_state->getValue('job_nid');
    $current_user = \Drupal::currentUser();

    $job_node = \Drupal::entityTypeManager()->getStorage('node')->load($job_nid);
    $username = $current_user->getAccountName();

    // Create applicant node.
    $node = \Drupal::entityTypeManager()->getStorage('node')->create([
      'type' => 'applicant_form',
      'title' => ($job_node ? $job_node->getTitle() : 'Job') . '-' . $username,
      'uid' => $current_user->id(),
      'status' => 1,
      'field_job_node' => ['target_id' => $job_nid],
      'field_upload_cv' => [
        'target_id' => $file->id(),
        'display' => 1,
      ],
    ]);
    $node->save();

    // Make the file permanent.
    $file->setPermanent();
    $file->save();

    $this->messenger()->addStatus($this->t('Thank You for applying @title', [
      '@title' => $job_node ? $job_node->getTitle() : '',
    ]));

    $form_state->setRedirectUrl(Url::fromUri('internal:/applicant-job-detail-page'));
  }

}
