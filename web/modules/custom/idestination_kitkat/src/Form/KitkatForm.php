<?php

namespace Drupal\idestination_kitkat\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Kitkat suggestion/complaint form.
 */
class KitkatForm extends FormBase {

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
   * Constructs a KitkatForm object.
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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'kitkat_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $suggestion_id = NULL) {
    $current_user = \Drupal::currentUser();
    $is_admin = $current_user->hasRole('administrator');

    // Load default values if editing.
    $defaults = [];
    if ($suggestion_id) {
      $defaults = $this->getDefaultValues($suggestion_id);
    }

    // Check department/location access via cookie (legacy behavior).
    $config = \Drupal::config('idestination_kitkat.settings');
    $department_names = array_filter($config->get('select_department') ?? []);
    $display_locations = array_filter($config->get('select_location') ?? []);

    $cookie_value = $this->requestStack->getCurrentRequest()->cookies->get('my_cookie_key', '');
    $parts = explode('_', $cookie_value);
    $c_dept = $parts[0] ?? '';
    $c_loc = $parts[1] ?? '';

    $has_access = (in_array($c_dept, $department_names) && in_array($c_loc, $display_locations)) || $is_admin;

    if (!$has_access) {
      return new \Symfony\Component\HttpFoundation\RedirectResponse(Url::fromRoute('<front>')->toString());
    }

    $form['concern'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Add your Suggestion/Complaint'),
      '#required' => TRUE,
      '#default_value' => $defaults['concerns'] ?? '',
    ];

    if ($suggestion_id) {
      $form['concern']['#attributes']['readonly'] = 'readonly';
    }

    $form['suggestion_id'] = [
      '#type' => 'hidden',
      '#value' => $suggestion_id,
    ];

    // Admin-only fields.
    if ($is_admin) {
      $form['discussion'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Add Your Solution'),
        '#default_value' => $defaults['discussions'] ?? '',
      ];

      $form['responsibility'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Responsibility'),
        '#default_value' => $defaults['responsibility'] ?? '',
      ];

      $form['tat'] = [
        '#type' => 'date',
        '#title' => $this->t('TAT'),
        '#default_value' => $defaults['TAT'] ?? '',
      ];

      $form['status'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Status'),
        '#default_value' => $defaults['status'] ?? '',
      ];
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit suggestion/concern'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $suggestion_id = $form_state->getValue('suggestion_id');
    $concerns = $form_state->getValue('concern');
    $discussions = $form_state->getValue('discussion') ?? '';
    $responsibility = $form_state->getValue('responsibility') ?? '';
    $tat = $form_state->getValue('tat') ?? '';
    $status = $form_state->getValue('status') ?? '';

    $cookie_value = $this->requestStack->getCurrentRequest()->cookies->get('my_cookie_key', '');
    $parts = explode('_', $cookie_value);
    $department = $parts[0] ?? '';
    $location = $parts[1] ?? '';

    if ($suggestion_id) {
      // Update existing record.
      $this->database->update('kitkat')
        ->fields([
          'discussions' => $discussions,
          'responsibility' => $responsibility,
          'TAT' => $tat,
          'status' => $status,
        ])
        ->condition('suggesion_id', $suggestion_id)
        ->execute();

      $form_state->setRedirectUrl(Url::fromUri('internal:/ikitkat_admin_page'));
    }
    else {
      // Insert new suggestion.
      $this->messenger()->addStatus($this->t('Thank you for your suggestion.'));
      $this->database->insert('kitkat')
        ->fields([
          'concerns' => $concerns,
          'department' => $department,
          'location' => $location,
          'submited_date' => time(),
        ])
        ->execute();
    }
  }

  /**
   * Get default values for a suggestion.
   */
  protected function getDefaultValues($sid) {
    if (empty($sid)) {
      return [];
    }
    $result = $this->database->select('kitkat', 'k')
      ->fields('k', ['concerns', 'discussions', 'responsibility', 'TAT', 'status'])
      ->condition('k.suggesion_id', $sid)
      ->execute()
      ->fetchAssoc();
    return $result ?: [];
  }

}
