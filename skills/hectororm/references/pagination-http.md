# Paginated HTTP endpoints

Choose the order and pagination mode in `pagination.md`. With PSR-7, let one paginator from
`Hector\Pagination\Paginator` read the request and write the response headers. This keeps parameter
names, page sizes and cursor encoding consistent. Use the application's HTTP implementation.

| Client contract | Paginator | Response |
|---|---|---|
| Follow links through a changing list | `CursorPaginator` | `Link` with `first`, `prev` and `next` as available |
| Jump to `?page=3&per_page=25` | `OffsetPaginator` | `Link`; request a total for `last` and page counts |
| Request a slice such as `Range: items=25-49` | `RangePaginator` | `Link`, `Accept-Ranges` and `Content-Range` |

## A signed cursor endpoint

This GET handler uses `hectororm/query` and `hectororm/pagination` (since 1.3). It receives a fresh
PSR-7 response with a writable body, an authorized account ID and a stable signing secret from the
application. The list exposes just three columns. `per_page` must be positive and is capped at 100.

```php
use Hector\Connection\Connection;
use Hector\Pagination\Encoder\Base64CursorEncoder;
use Hector\Pagination\Encoder\SignedCursorEncoder;
use Hector\Pagination\Paginator\CursorPaginator;
use Hector\Query\QueryBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

function listInvoices(
    ServerRequestInterface $request,
    ResponseInterface $response,
    Connection $connection,
    int $accountId,
    string $secret,
): ResponseInterface {
    $params = $request->getQueryParams();
    $status = $params['status'] ?? null;
    if ($status !== null && !in_array($status, ['draft', 'open', 'paid', 'void'], true)) {
        return $response->withStatus(400);
    }
    if (isset($params['cursor']) && (!is_string($params['cursor']) || $params['cursor'] === '')) {
        return $response->withStatus(400);
    }
    if (isset($params['per_page']) && !filter_var($params['per_page'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ])) {
        return $response->withStatus(400);
    }

    $paginator = new CursorPaginator(
        defaultPerPage: 25,
        maxPerPage: 100,
        encoder: new SignedCursorEncoder(new Base64CursorEncoder(), $secret),
    );
    try {
        $pagination = $paginator->createRequest($request);
    } catch (\InvalidArgumentException $e) {
        return $response->withStatus(400);
    }

    $query = (new QueryBuilder($connection))
        ->from('invoice')
        ->columns('invoice_id', 'number', 'total_cents')
        ->where('account_id', $accountId)
        ->orderBy('invoice_id', 'DESC');
    if ($status !== null) {
        $query->where('status', $status);
    }

    $page = $query->paginate($pagination);
    $response = $paginator->prepareResponse($response, $request->getUri(), $page);
    $response->getBody()->write(json_encode(['data' => $page->getArrayCopy()], JSON_THROW_ON_ERROR));
    return $response->withHeader('Content-Type', 'application/json');
}
```

`prepareResponse()` returns a new response. It builds links from the supplied URI, preserving filters
such as `status=open`. Use the public URI with only parameters meant to travel in links. If the API
returns links in JSON instead, use `$paginator->createView($page, $request->getUri())`. Read
`getNextUri()` and `getPreviousUri()` and convert non-null URIs to strings. Serializing the cursor
page itself exposes raw positions rather than encoded links.

## Choose the cursor contract

- Base64 is readable and editable. `SignedCursorEncoder` rejects modifications but leaves the position
  readable. For confidential positions use `EncryptedCursorEncoder` with `ext-sodium` and a stable
  binary key. Generate it once with `EncryptedCursorEncoder::generateKey()`. Handle its decode failures
  (`RuntimeException`) at the request boundary.
- A signature covers the cursor payload. Reapply access rules and filters on every request. Start again
  without a cursor when the sort or filters change.
- Without PSR-7, pass a validated string or `null` to
  `CursorPaginationRequest::fromCursor($cursor, $perPage, $encoder)`. When building links yourself,
  preserve both position and direction. With a PSR-7 URI, use
  `$page->createNavigator(new CursorPaginationUriBuilder(encoder: $encoder))` for that step.

## Numbered pages and item ranges

For numbered pages, use `new OffsetPaginator(defaultPerPage: 25, maxPerPage: 100)` in the same
request/response flow. `maxPerPage: false` fixes the page size. Pass `withTotal: true` to `paginate()`
when the client needs `getTotalPages()`. For a strict API validate `page` before Hector normalizes it.

For an API that defines the custom `items` unit, a `Range` header takes precedence over `?range=0-24`
or `?offset=0&limit=25`. Validate the accepted syntax, order and bounds before `createRequest()`.
Here a GET client supplied a valid `Range: items=start-end` and `$query` is scoped and ordered:

```php
use Hector\Pagination\Paginator\RangePaginator;

$paginator = new RangePaginator(defaultLimit: 25, maxLimit: 100);
$range = $paginator->createRequest($request);
$page = $query->paginate($range, withTotal: true);
if ($page->isEmpty()) {
    return $response->withStatus(416)->withHeader('Content-Range', 'items */' . $page->getTotal());
}

$response = $paginator->prepareResponse($response, $request->getUri(), $page);
$end = $page->getStart() + count($page) - 1;
$response = $response->withHeader('Content-Range', sprintf(
    'items %d-%d/%d', $page->getStart(), $end, $page->getTotal(),
));
```

Use the actual last item for a short final slice. For `items=2-9` with four matching rows, return
`Content-Range: items 2-3/4`. Hector sets `206` when there are earlier or later items. An ordinary
empty list without a range request should still return `200` and `data: []`.

## Verify

Follow the actual `next` link, then `prev`, and compare IDs, filters and account scope. Check missing
links at the boundaries, an edited token, an oversized page, a short range and an unsatisfiable range.

Documentation: https://gethectororm.com/docs/1.x/components/pagination
