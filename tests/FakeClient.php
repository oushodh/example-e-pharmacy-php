<?php

declare(strict_types=1);

namespace App\Tests;

use Oushodh\Client;
use Oushodh\Exception\ServerException;
use Oushodh\Model\MedicineDetail;

/** Answers from arrays and never touches the network. */
final class FakeClient extends Client
{
    public bool $down = false;
    /** @var array<string, mixed> */
    public array $detail = [];

    public function __construct()
    {
        parent::__construct('test-key');
    }

    public function getMedicine(string $ref): MedicineDetail
    {
        if ($this->down) {
            throw new ServerException('down', 500);
        }

        return new MedicineDetail($this->detail + Fixtures::medicine(['uuid' => $ref]));
    }
}
