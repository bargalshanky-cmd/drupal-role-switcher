<?php

declare(strict_types=1);

namespace Drupal\Tests\role_switcher_session\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\role_switcher_session\Service\RoleSwitcherManager;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a switched role only applies to the account that switched.
 *
 * @group role_switcher_session
 */
#[Group('role_switcher_session')]
#[RunTestsInSeparateProcesses]
class RoleSwitcherOtherAccountTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'role_switcher_session',
  ];

  /**
   * The logged-in user, holding both roles.
   */
  protected UserInterface $user;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    Role::create(['id' => 'editor', 'label' => 'Editor'])
      ->grantPermission('access content')
      ->save();
    Role::create(['id' => 'manager', 'label' => 'Manager'])
      ->grantPermission('access user profiles')
      ->save();
    $this->user = User::create(['uid' => 2, 'name' => 'both', 'roles' => ['editor', 'manager']]);
    $this->user->save();
    $this->container->get('current_user')->setAccount($this->user);

    $session = $this->currentSession();
    $session->set('uid', $this->user->id());
    $session->set(RoleSwitcherManager::SESSION_KEY, 'editor');
  }

  /**
   * Checking a user without the switched role must not undo the switch.
   */
  public function testCheckingUserWithoutRoleKeepsSwitch(): void {
    $other = User::create(['uid' => 3, 'name' => 'other', 'roles' => ['manager']]);
    $other->save();

    $this->assertTrue($other->hasPermission('access user profiles'));
    $this->assertFalse($other->hasPermission('access content'));

    $this->assertSame('editor', $this->currentSession()->get(RoleSwitcherManager::SESSION_KEY));
    $this->assertSame(['authenticated', 'editor'], $this->container->get('current_user')->getRoles());
  }

  /**
   * A user sharing the switched role must keep all of their own roles.
   */
  public function testSharedRoleDoesNotMixPermissions(): void {
    $both = User::create(['uid' => 3, 'name' => 'other both', 'roles' => ['editor', 'manager']]);
    $both->save();
    $editor = User::create(['uid' => 4, 'name' => 'editor only', 'roles' => ['editor']]);
    $editor->save();

    $this->assertTrue($both->hasPermission('access user profiles'));
    $this->assertFalse($editor->hasPermission('access user profiles'));
    $this->assertFalse($this->user->hasPermission('access user profiles'));
  }

  /**
   * A switched role the user no longer holds is still dropped.
   */
  public function testRemovedRoleIsCleared(): void {
    $this->user->removeRole('editor')->save();
    $current_user = $this->container->get('current_user');
    $current_user->setAccount($this->user);

    $this->assertSame(['authenticated', 'manager'], $current_user->getRoles());
    $this->assertNull($this->currentSession()->get(RoleSwitcherManager::SESSION_KEY));
  }

  /**
   * An administrator keeps the administrator role while switched.
   */
  public function testAdministratorIsKept(): void {
    Role::create(['id' => 'administrator', 'label' => 'Administrator', 'is_admin' => TRUE])->save();
    $this->user->addRole('administrator')->save();
    $current_user = $this->container->get('current_user');
    $current_user->setAccount($this->user);

    $this->assertSame(['authenticated', 'editor', 'administrator'], $current_user->getRoles());
    $this->assertTrue($this->user->hasPermission('administer users'));
  }

  /**
   * Returns the session of the current request.
   */
  protected function currentSession() {
    return $this->container->get('request_stack')->getCurrentRequest()->getSession();
  }

}
