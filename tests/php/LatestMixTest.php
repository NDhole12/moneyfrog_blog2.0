<?php

namespace MoneyfrogCore\Tests;

use MoneyfrogCore\Config;
use MoneyfrogCore\LatestMix;
use PHPUnit\Framework\TestCase;

/** 13 Dec revisions: "All" mixes articles, outlooks and guides; enquiry and call buttons. */
final class LatestMixTest extends TestCase
{
    private const ORDER = ['article', 'outlook', 'guide'];

    public function test_takes_one_of_each_kind_in_turn(): void
    {
        $queues = ['article' => [1, 2, 3], 'outlook' => [10, 11, 12], 'guide' => [20, 21, 22]];
        $this->assertSame([1, 10, 20, 2, 11, 21, 3, 12, 22], LatestMix::interleave($queues, self::ORDER, []));
    }

    public function test_never_two_outlooks_in_a_row_while_other_kinds_remain(): void
    {
        $queues = ['article' => [1, 2], 'outlook' => [10, 11, 12, 13, 14], 'guide' => [20, 21]];
        $mixed  = LatestMix::interleave($queues, self::ORDER, []);
        $this->assertSame([1, 10, 20, 2, 11, 21, 12, 13, 14], $mixed);
    }

    public function test_skips_excluded_posts_and_duplicates(): void
    {
        $queues = ['article' => [1, 2], 'outlook' => [10, 1], 'guide' => [20, 21]];
        $this->assertSame([1, 20, 2, 21], LatestMix::interleave($queues, self::ORDER, [10]));
    }

    public function test_empty_queues_give_an_empty_list(): void
    {
        $this->assertSame([], LatestMix::interleave(['article' => [], 'outlook' => [], 'guide' => []], self::ORDER, []));
        $this->assertSame([5], LatestMix::interleave(['guide' => [5]], self::ORDER, []));
    }

    public function test_call_and_enquiry_targets(): void
    {
        $this->assertSame('tel:+919004932221', Config::BOOK_CALL_URL);
        $this->assertStringStartsWith(Config::ENQUIRY_ORIGIN . '/', Config::ENQUIRY_ENDPOINT);
        $this->assertStringEndsWith('/api/v1/public-forms/consultation', Config::ENQUIRY_ENDPOINT);
        $this->assertStringStartsWith('https://play.google.com/', Config::APP_PLAY_URL);
        $this->assertStringStartsWith('https://apps.apple.com/', Config::APP_STORE_URL);
    }
}
