<?php

namespace Drupal\ess\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * ESS filter form for location and department.
 */
class EssFilterForm extends FormBase {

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
   * Constructs an EssFilterForm object.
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
    return 'ess_filter_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $month = NULL, $year = NULL) {
    $request = $this->requestStack->getCurrentRequest();
    $url_location = $request->query->get('ess_location', '');
    $url_department = $request->query->get('ess_department', '');
    $exp_department = $url_department ? explode('-', $url_department) : [];

    $locations = ['all' => 'All'] + $this->getTermsByVocabulary('ess_location');
    $departments = ['all' => 'All'] + $this->getTermsByVocabulary('ess_department');

    $form['ess_department'] = [
      '#title' => $this->t('Department'),
      '#type' => 'select',
      '#multiple' => TRUE,
      '#options' => $departments,
      '#default_value' => $exp_department,
      '#attributes' => ['class' => ['ess-department-filter']],
    ];

    $form['ess_location'] = [
      '#title' => $this->t('Location'),
      '#type' => 'select',
      '#options' => $locations,
      '#default_value' => $url_location,
      '#attributes' => ['class' => ['ess-location-filter']],
    ];

    $form['month'] = [
      '#type' => 'hidden',
      '#value' => $month,
    ];

    $form['year'] = [
      '#type' => 'hidden',
      '#value' => $year,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $month = $form_state->getValue('month');
    $year = $form_state->getValue('year');
    $location = $form_state->getValue('ess_location');
    $department = $form_state->getValue('ess_department');
    $imp_department = is_array($department) ? implode('-', $department) : $department;

    $form_state->setRedirectUrl(Url::fromRoute('ess.display', [
      'month' => $month,
      'year' => $year,
    ], [
      'query' => [
        'ess_location' => $location,
        'ess_department' => $imp_department,
      ],
    ]));
  }

  /**
   * Get all terms from a vocabulary as tid => name.
   */
  protected function getTermsByVocabulary($vid) {
    $terms = [];
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    $term_entities = $term_storage->loadByProperties(['vid' => $vid]);
    foreach ($term_entities as $term) {
      $terms[$term->id()] = $term->getName();
    }
    return $terms;
  }

}
