<?php

namespace Drupal\role_switcher_session;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\role_switcher_session\Service\RoleSwitcherManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Toolbar integration handler.
 */
class ToolbarHandler implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * The current user.
   */
  protected AccountProxyInterface $account;

  /**
   * The role switcher manager.
   */
  protected RoleSwitcherManager $manager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    $instance = new static();
    $instance->account = $container->get('current_user');
    $instance->manager = $container->get('role_switcher_session.manager');
    $instance->stringTranslation = $container->get('string_translation');
    return $instance;
  }

  /**
   * Hook bridge.
   *
   * @return array
   *   The role switcher toolbar items render array.
   *
   * @see hook_toolbar()
   */
  public function toolbar(): array {
    $items['role_switcher_session'] = [
      '#cache' => [
        'contexts' => [
          'user.roles',
          'session',
        ],
      ],
    ];

    if (!$this->account->isAuthenticated()) {
      return $items;
    }

    $options = $this->manager->getSwitchableRoles($this->account->getAccount());
    if (count($options) < 1) {
      return $items;
    }

    $items['role_switcher_session'] += [
      '#type' => 'toolbar_item',
      '#weight' => 150,
      'tab' => [
        '#type' => 'link',
        '#title' => $this->t('Acting as'),
        '#url' => Url::fromRoute('<front>'),
        '#options' => [
          'attributes' => [
            'title' => $this->t('Switch active role for this session'),
            'class' => [
              'toolbar-icon',
              'toolbar-icon-role-switcher',
            ],
          ],
        ],
      ],
      'tray' => [
        '#heading' => $this->t('Acting as'),
        'role_switcher_menu' => [
          '#lazy_builder' => [
            'role_switcher_session.lazy_builders:renderToolbarMenu',
            [],
          ],
          '#create_placeholder' => TRUE,
          '#lazy_builder_preview' => [
            '#markup' => '<span class="toolbar-tray-lazy-placeholder-link">&nbsp;</span>',
          ],
        ],
      ],
      '#attached' => [
        'library' => [
          'role_switcher_session/role_switcher_toolbar',
        ],
      ],
    ];

    return $items;
  }

}