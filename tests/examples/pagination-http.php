<?php

declare(strict_types=1);

use Berlioz\Http\Message\Response;
use Berlioz\Http\Message\ServerRequest;
use Berlioz\Http\Message\Uri;
use Hector\Query\QueryBuilder;

return [
    1 => function (string $code): void {
        $connection = $this->database();

        eval($code);

        $get = static fn(string $uri) => \Example\listInvoices(
            new ServerRequest('GET', Uri::create($uri)),
            new Response(),
            $connection,
            1,
            'signing-secret',
        );
        $ids = static fn($response): array => array_column(
            json_decode((string) $response->getBody(), true)['data'],
            'invoice_id',
        );
        $link = static function ($response, string $rel): ?string {
            preg_match('/<([^>]+)>; rel="' . $rel . '"/', $response->getHeaderLine('Link'), $match);

            return $match[1] ?? null;
        };

        $first = $get('https://api.test/invoices?status=open&per_page=1');
        self::assertSame(200, $first->getStatusCode());
        self::assertSame([3], $ids($first));
        self::assertNull($link($first, 'prev'));
        self::assertStringContainsString('status=open', $link($first, 'next'));

        $second = $get($link($first, 'next'));
        self::assertSame([2], $ids($second), 'The other account and other statuses stay excluded');
        self::assertSame([3], $ids($get($link($second, 'prev'))));

        self::assertSame(400, $get($link($first, 'next') . 'x')->getStatusCode(), 'Edited cursor');
        self::assertSame(400, $get('https://api.test/invoices?per_page=0')->getStatusCode());
        self::assertSame(400, $get('https://api.test/invoices?status=unknown')->getStatusCode());
    },
    2 => function (string $code): void {
        $connection = $this->database();
        $run = function (string $range) use ($code, $connection) {
            $request = (new ServerRequest('GET', Uri::create('https://api.test/invoices')))->withHeader('Range', $range);
            $response = new Response();
            $query = (new QueryBuilder($connection))
                ->from('invoice')
                ->columns('invoice_id')
                ->where('account_id', 1)
                ->orderBy('invoice_id');

            // The example returns early for an unsatisfiable range, otherwise it leaves $response.
            return eval($code) ?? $response;
        };

        $short = $run('items=2-9');
        self::assertSame(206, $short->getStatusCode());
        self::assertSame('items 2-3/4', $short->getHeaderLine('Content-Range'));

        $unsatisfiable = $run('items=10-20');
        self::assertSame(416, $unsatisfiable->getStatusCode());
        self::assertSame('items */4', $unsatisfiable->getHeaderLine('Content-Range'));
    },
];
