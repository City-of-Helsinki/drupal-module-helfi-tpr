<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_tpr\Kernel;

use Drupal\helfi_address_search\Plugin\views\filter\AddressSearch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\helfi_api_base\Traits\ApiTestTrait;
use Drupal\Tests\helfi_api_base\Traits\TestLoggerTrait;
use Drupal\views\Plugin\views\pager\PagerPluginBase;
use Drupal\views\ViewExecutable;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the address search.
 */
#[Group('helfi_tpr')]
#[RunTestsInSeparateProcesses]
class AddressSearchTest extends KernelTestBase {

  use ApiTestTrait;
  use TestLoggerTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'helfi_address_search',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp() : void {
    parent::setUp();
    $this->setUpMockLogger();
  }

  /**
   * Sorts an empty view by address.
   *
   * @param array<\Psr\Http\Message\ResponseInterface|\GuzzleHttp\Exception\GuzzleException> $responses
   *   The responses.
   * @param array<mixed> $history
   *   The HTTP history.
   * @param string $address
   *   The searched address.
   *
   * @return bool
   *   Whether the address search succeeded.
   */
  private function search(array $responses, array &$history = [], string $address = 'Mannerheimintie 1') : bool {
    $this->container->set('http_client', $this->createMockHistoryMiddlewareHttpClient($history, $responses));
    $plugin = $this->container->get('plugin.manager.views.filter')
      ->createInstance('address_search');
    $this->assertInstanceOf(AddressSearch::class, $plugin);

    $view = $this->createMock(ViewExecutable::class);
    $view->method('getExposedInput')
      ->willReturn(['address_search' => $address]);
    $view->pager = $this->createMock(PagerPluginBase::class);
    $view->result = [];
    $view->element = [];

    return $plugin->sortByAddress($view)->element['#address_search_succeed'];
  }

  /**
   * Tests a successful address search.
   */
  public function testSearch() : void {
    $body = json_encode([
      'results' => [
        ['location' => ['coordinates' => [24.94, 60.17]]],
      ],
    ], JSON_THROW_ON_ERROR);
    $history = [];

    $this->assertTrue($this->search([
      new Response(body: $body),
      new Response(body: $body),
    ], $history, 'Mannerheimintie (1) & 2!'));
    $this->assertCount(2, $history);

    foreach ($history as $item) {
      $this->assertSame(AddressSearch::TIMEOUT, $item['options']['timeout']);
      $this->assertStringStartsWith(AddressSearch::BASE_URL . 'search', (string) $item['request']->getUri());
      // The characters the API doesn't allow are removed.
      parse_str($item['request']->getUri()->getQuery(), $query);
      $this->assertSame('Mannerheimintie 1 & 2', $query['q']);
    }
  }

  /**
   * Tests that no request is made when nothing searchable is left.
   */
  #[DataProvider('unsearchableAddressProvider')]
  public function testUnsearchableAddress(string $address) : void {
    $history = [];
    $this->assertFalse($this->search([], $history, $address));
    $this->assertEmpty($history);
  }

  /**
   * Data provider for testUnsearchableAddress().
   *
   * @return array<string, array{string}>
   *   The test data.
   */
  public static function unsearchableAddressProvider() : array {
    return [
      'only spaces' => ['   '],
      'only invalid characters' => ['((!?))'],
      'only markup' => ['<>'],
      'invalid utf-8' => ["\xff"],
    ];
  }

  /**
   * Make sure the failed requests don't throw an exception and aren't logged.
   */
  public function testFailedRequest() : void {
    $this->assertFalse($this->search([
      new Response(500),
      new Response(500),
    ]));
    $this->assertFalse($this->search([
      new ClientException('Bad request', new Request('GET', AddressSearch::BASE_URL), new Response(400)),
      new ClientException('Bad request', new Request('GET', AddressSearch::BASE_URL), new Response(400)),
    ]));
    $this->assertFalse($this->search([
      new ConnectException('Timeout', new Request('GET', AddressSearch::BASE_URL)),
      new ConnectException('Timeout', new Request('GET', AddressSearch::BASE_URL)),
    ]));
  }

}
