<?php

namespace Tests\Feature;

use App\Support\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeTest extends TestCase
{
    /** @return array<int, array{?string, ?string}> */
    public static function links(): array
    {
        return [
            ['BtZ6tX41eUA', 'BtZ6tX41eUA'],
            [' https://www.youtube.com/watch?v=BtZ6tX41eUA&t=9s ', 'BtZ6tX41eUA'],
            ['https://m.youtube.com/watch?v=BtZ6tX41eUA', 'BtZ6tX41eUA'],
            ['https://youtu.be/BtZ6tX41eUA?si=abc', 'BtZ6tX41eUA'],
            ['https://www.youtube.com/shorts/BtZ6tX41eUA', 'BtZ6tX41eUA'],
            ['https://www.youtube-nocookie.com/embed/BtZ6tX41eUA', 'BtZ6tX41eUA'],
            ['https://evil.test/watch?v=BtZ6tX41eUA', null],
            ['https://youtube.com.evil.test/watch?v=BtZ6tX41eUA', null],
            ['javascript://youtube.com/watch?v=BtZ6tX41eUA', null],
            ['https://www.youtube.com/watch?v[]=BtZ6tX41eUA', null],
            ['https://www.youtube.com/watch?v=court', null],
            ["BtZ6tX41eUA\n<script>", null],
            ['', null],
            [null, null],
        ];
    }

    #[DataProvider('links')]
    public function test_it_extracts_only_valid_ids(?string $value, ?string $id): void
    {
        $this->assertSame($id, YouTube::idFrom($value));
    }
}
