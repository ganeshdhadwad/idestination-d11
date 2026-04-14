<?php

namespace Drupal\idestination_home\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * Provides the News & Updates Block.
 *
 * D7: idestination_news_update_block in hook_block_view()
 *
 * @Block(
 *   id = "idestination_news_update_block",
 *   admin_label = @Translation("iDestination News & Updates Block"),
 *   category = @Translation("iDestination"),
 * )
 */
class NewsUpdatesBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    // TODO: This content should ideally come from a View or configurable content.
    // Migrating the static HTML from D7 for now.
    $links = [
      ['url' => 'http://textiles-apparels.cioreviewindia.com/news/top-5-omnichannel-retail-trends-in-india-nid-1514-cid-41.html', 'text' => 'TOP 5 Omni-channel Retail Trends in India'],
      ['url' => 'http://www.varindia.com/end-end-solutions-redefining-mode/', 'text' => 'End-to-End Solutions in Redefining mode'],
      ['url' => 'http://retail.franchiseindia.com/interview/retail-people/startup/Iksula-adapts-course-to-serve-needs-of-eComm-industry.i891/', 'text' => 'Iksula adapts course to serve needs of eComm industry'],
    ];

    $items = [];
    foreach ($links as $link) {
      $items[] = [
        '#markup' => '<p><a href="' . $link['url'] . '" class="news-updates" target="_blank">' . $link['text'] . '</a></p>',
      ];
    }

    return [
      '#theme' => 'item_list',
      '#items' => $items,
      '#title' => $this->t('News & Updates'),
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
