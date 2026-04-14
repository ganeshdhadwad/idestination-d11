<?php

namespace Drupal\idestination_kitkat\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin configuration form for KitKat display settings.
 */
class KitkatDisplayForm extends ConfigFormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a KitkatDisplayForm object.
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
  protected function getEditableConfigNames() {
    return ['idestination_kitkat.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'kitkat_display_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('idestination_kitkat.settings');
    $department_names = $this->getDepartmentGroupNames();

    $form['select_department'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select department'),
      '#options' => $department_names,
      '#default_value' => $config->get('select_department') ?? [],
    ];

    $form['select_location'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select Location'),
      '#options' => [
        'mumbai' => $this->t('Mumbai'),
        'indore' => $this->t('Indore'),
      ],
      '#default_value' => $config->get('select_location') ?? [],
    ];

    $form['kitkat_start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Start Date'),
      '#default_value' => $config->get('kitkat_start_date') ?? '',
    ];

    $form['kitkat_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('End Date'),
      '#default_value' => $config->get('kitkat_end_date') ?? '',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('idestination_kitkat.settings')
      ->set('select_department', $form_state->getValue('select_department'))
      ->set('select_location', $form_state->getValue('select_location'))
      ->set('kitkat_start_date', $form_state->getValue('kitkat_start_date'))
      ->set('kitkat_end_date', $form_state->getValue('kitkat_end_date'))
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Get department group names from user field data.
   */
  protected function getDepartmentGroupNames() {
    $departments = [];
    $query = $this->database->select('users_field_data', 'u');
    $query->distinct();
    $query->leftJoin('user__field_department_group', 'dg', 'dg.entity_id = u.uid');
    $query->leftJoin('taxonomy_term_field_data', 'ttd', 'ttd.tid = dg.field_department_group_target_id');
    $query->fields('ttd', ['name']);
    $result = $query->execute()->fetchCol();
    foreach (array_filter($result) as $value) {
      $departments[$value] = $value;
    }
    return $departments;
  }

}
