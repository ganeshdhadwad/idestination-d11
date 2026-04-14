<?php

namespace Drupal\pms_importer\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for importing employee data from CSV.
 */
class EmployeeDataForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs an EmployeeDataForm object.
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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'employee_data_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['csvfile'] = [
      '#title' => $this->t('Import Employee Data CSV File'),
      '#type' => 'file',
      '#description' => $this->t('Select a CSV file from your local system.'),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Employee Data Import'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $validators = ['file_validate_extensions' => ['csv']];
    $file = file_save_upload('csvfile', $validators, 'public://', 0);

    if ($file) {
      $form_state->set('csvupload', $file->getFileUri());
    }
    else {
      $form_state->setErrorByName('csvfile', $this->t('Unable to upload file.'));
      return;
    }

    $filepath = $form_state->get('csvupload');
    if ($handle = fopen($filepath, 'r')) {
      $line = fgetcsv($handle, 4096);
      if ($line && count($line) != 5) {
        $form_state->setErrorByName('csvfile', $this->t('This file has the incorrect number of columns. Expecting 5.'));
      }
      fclose($handle);
    }
    else {
      $form_state->setErrorByName('csvfile', $this->t('Unable to read uploaded file @filepath.', ['@filepath' => $filepath]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $filepath = $form_state->get('csvupload');

    if ($handle = fopen($filepath, 'r')) {
      // Skip header row.
      fgetcsv($handle, 4096);

      while ($line = fgetcsv($handle, 4096)) {
        $employee_id = $line[0];
        $score_card_code = $line[1];
        $kra = $line[2];
        $kra_period = $line[3];
        $data = $line[4];

        // Look up score card definition ID.
        $kra_def_id = $this->database->select('score_card_definition', 'scd')
          ->fields('scd', ['score_card_def_id'])
          ->condition('kra', $kra)
          ->condition('score_card_id', $score_card_code)
          ->execute()
          ->fetchField();

        $this->database->insert('employee_kra_data')
          ->fields([
            'employee_id' => $employee_id,
            'score_card_code' => $score_card_code,
            'kra' => $kra,
            'kra_id' => $kra_def_id ?: '',
            'kra_period' => $kra_period,
            'kra_data' => $data,
            'measure_grid' => '',
            'comments' => '',
          ])
          ->execute();
      }
      fclose($handle);
    }

    $this->messenger()->addStatus($this->t('The CSV import has been completed.'));
  }

}
