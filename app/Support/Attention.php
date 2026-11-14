<?php

namespace App\Support;

use App\Api\CampusApi;
use Throwable;

/**
 * What is waiting on the signed-in person (GET me/attention), read once per request and shared by the
 * home page and the sidebar badges. Never breaks a page: on any API problem it is simply empty.
 */
class Attention
{
    /** @var list<array{key: string, label: string, count: int, urgent: bool, hint: string|null, link: string}>|null */
    private ?array $items = null;

    public function __construct(private CampusApi $api) {}

    /**
     * @return list<array{key: string, label: string, count: int, urgent: bool, hint: string|null, link: string}>
     */
    public function items(): array
    {
        if ($this->items === null) {
            try {
                $this->items = array_values((array) ($this->api->get('me/attention', memoize: true)->data()['items'] ?? []));
            } catch (Throwable) {
                $this->items = [];
            }
        }

        return $this->items;
    }

    /**
     * @return array<string, int> key => count
     */
    public function counts(): array
    {
        return array_column($this->items(), 'count', 'key');
    }
}
