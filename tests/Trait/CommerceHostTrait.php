<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Trait;

use Contenir\Commerce\Payment\PaymentGatewayInterface;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handle;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Api\Testing\FrozenClock;
use Contenir\Extension\Api\Testing\InMemoryHost;
use Contenir\Extension\Api\Testing\InMemoryTemplates;
use Contenir\Extension\Commerce\CommerceExtension;
use Contenir\Extension\Commerce\Persistence\SiteDatabase;
use Contenir\Extension\Commerce\Tests\TestAsset\Database\Schema;
use Contenir\Extension\Commerce\Tests\TestAsset\Payment\RecordingGateway;
use DateTimeImmutable;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PDO;
use PhpDb\Adapter\Adapter;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Sqlite;

use function array_keys;
use function array_values;
use function count;
use function dirname;
use function implode;
use function in_array;
use function str_contains;
use function str_repeat;

/**
 * The add-on on the API's in-memory host, over a fresh in-memory SQLite site
 * database holding contenir-commerce's tables, with a payment provider that
 * records refunds; and orders, zones and emails put straight into its
 * tables, as the shop would have written them. Call setUpHost() from
 * setUp().
 */
trait CommerceHostTrait
{
    private AdapterInterface $database;

    private RecordingGateway $gateway;

    private InMemoryHost $host;

    /**
     * Which of the markup the HTML holds, as [what is expected, what is
     * found]: each of $present should be there and none of $absent.
     *
     * @param list<string> $present
     * @param list<string> $absent
     *
     * @return array{array<string, bool>, array<string, bool>}
     */
    private static function holds(string $html, array $present, array $absent): array
    {
        $expected = [];
        $found    = [];
        foreach ([...$present, ...$absent] as $markup) {
            $expected[$markup] = in_array($markup, $present, strict: true);
            $found[$markup]    = str_contains($html, $markup);
        }

        return [$expected, $found];
    }

    /**
     * Adds an email sent about an order.
     */
    private function addEmail(
        int $order,
        string $subject,
        string $at,
        string $status = 'sent',
        ?string $error = null,
    ): void {
        $this->insert('email_log', [
            'order_id'  => $order,
            'recipient' => 'buyer@example.com',
            'subject'   => $subject,
            'status'    => $status,
            'error'     => $error,
            'created'   => $at,
        ]);
    }

    /**
     * Adds an order, paid for \$120 by default, and its lines, returning its id.
     *
     * @param array<string, scalar|null>                                    $columns
     * @param list<array{title: string, quantity?: int, unit_price?: int}> $lines
     */
    private function addOrder(array $columns = [], array $lines = []): int
    {
        $id = $this->insert('commerce_order', [
            'order_ref'                => 'ORD-2027-0001',
            'customer_name'            => 'Alex Buyer',
            'customer_email'           => 'buyer@example.com',
            'status'                   => 'paid',
            'total'                    => 12_000,
            'stripe_payment_intent_id' => 'pi_test',
            'paid_at'                  => '2027-02-02 21:40:00',
            'created'                  => '2027-02-02 21:39:00',
            ...$columns,
        ]);
        foreach ($lines as $line) {
            $this->insert('commerce_order_item', ['order_id' => $id] + $line);
        }

        return $id;
    }

    /**
     * Adds a shipping zone holding the countries, returning its id.
     *
     * @param list<string> $countries
     */
    private function addZone(string $name, array $countries): int
    {
        $zone = $this->insert('shipping_zone', ['name' => $name]);
        foreach ($countries as $country) {
            $this->insert('shipping_zone_country', ['shipping_zone_id' => $zone, 'country_code' => $country]);
        }

        return $zone;
    }

    /**
     * @param array<string, object> $lent     what the host lends the add-on besides the site's database
     * @param string                $sitePath the site's root, one of the sites in TestAsset/Site for its config
     */
    private function boot(array $lent, string $sitePath = '/site'): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $driver         = new Sqlite\Pdo\Driver(connection: new Sqlite\Pdo\Connection($pdo));
        $this->database = new Adapter($driver, new Sqlite\AdapterPlatform($driver));
        foreach (Schema::create() as $table) {
            $this->database->query($table, Adapter::QUERY_MODE_EXECUTE);
        }

        $http       = new Psr17Factory();
        $this->host = new InMemoryHost(
            $http,
            $http,
            new FrozenClock(new DateTimeImmutable('2027-02-04 10:00')),
            sitePath: $sitePath,
        );
        $this->host->boot(
            [CommerceExtension::HANDLE => new CommerceExtension()],
            [CommerceExtension::HANDLE],
            [SiteDatabase::SERVICE => $this->database] + $lent,
        );
    }

    private function context(): ExtensionContextInterface
    {
        return $this->host->context(CommerceExtension::HANDLE);
    }

    /**
     * The template a result answered with, drawn as a host would.
     */
    private function drawn(HandlerResult $result): string
    {
        $template = $result->template ?? throw new LogicException('Not a template answer');

        return (new InMemoryTemplates(
            new Handle(CommerceExtension::HANDLE),
            dirname(__DIR__, levels: 2) . '/templates',
            $template->tabs,
        ))->render($template->name, $template->values);
    }

    /**
     * @param array<string, scalar|null> $columns
     */
    private function insert(string $table, array $columns): int
    {
        $this->database->query(
            "INSERT INTO {$table} ("
                . implode(', ', array_keys($columns))
                . ') VALUES (?'
                . str_repeat(', ?', count($columns) - 1)
                . ')',
            array_values($columns),
        );

        return (int) $this->database->getDriver()->getLastGeneratedValue();
    }

    /**
     * The handler's answer to a request with the query and body.
     *
     * @param class-string<HandlerInterface> $handler
     * @param array<string, scalar>          $query
     * @param array<string, mixed>           $body
     */
    private function page(string $handler, string $method = 'GET', array $query = [], array $body = []): HandlerResult
    {
        return (new $handler())->handle(
            (new ServerRequest($method, '/admin/extension/commerce/' . $handler::NAME))->withQueryParams($query)
                ->withParsedBody($body),
            $this->context(),
        );
    }

    /**
     * The host lends the add-on a payment provider that records refunds.
     */
    private function setUpHost(): void
    {
        $this->gateway = new RecordingGateway();
        $this->boot([PaymentGatewayInterface::class => $this->gateway]);
    }

    /**
     * The host lends the add-on no payment provider.
     */
    private function setUpHostLendingNoGateway(): void
    {
        $this->gateway = new RecordingGateway();
        $this->boot([]);
    }

    /**
     * The host lends the add-on a payment provider that records refunds, on
     * the site in TestAsset/Site/$site.
     */
    private function setUpHostOnSite(string $site): void
    {
        $this->gateway = new RecordingGateway();
        $this->boot(
            [PaymentGatewayInterface::class => $this->gateway],
            dirname(__DIR__) . "/TestAsset/Site/{$site}",
        );
    }

    /**
     * The order's row as stored now.
     *
     * @return array<string, mixed>
     */
    private function storedOrder(int $id): array
    {
        $rows = $this->database->query('SELECT * FROM commerce_order WHERE order_id = ?', [$id])->toArray();

        return $rows[0] ?? throw new LogicException("No order {$id}");
    }
}
