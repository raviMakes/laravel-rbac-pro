<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RaviMakes\RbacPro\Support\WildcardMatcher;

class WildcardMatcherTest extends TestCase
{
    public function test_exact_match(): void
    {
        $this->assertTrue(WildcardMatcher::matches('posts.edit', 'posts.edit'));
        $this->assertFalse(WildcardMatcher::matches('posts.edit', 'posts.delete'));
    }

    public function test_global_wildcard_matches_everything(): void
    {
        $this->assertTrue(WildcardMatcher::matches('*', 'posts.edit'));
        $this->assertTrue(WildcardMatcher::matches('*', 'billing.invoices.export'));
    }

    public function test_prefix_and_suffix_wildcards(): void
    {
        $this->assertTrue(WildcardMatcher::matches('posts.*', 'posts.create'));
        $this->assertTrue(WildcardMatcher::matches('posts.*', 'posts.comments.delete'));
        $this->assertFalse(WildcardMatcher::matches('posts.*', 'users.create'));

        $this->assertTrue(WildcardMatcher::matches('*.view', 'posts.view'));
        $this->assertTrue(WildcardMatcher::matches('*.view', 'billing.invoices.view'));
        $this->assertFalse(WildcardMatcher::matches('*.view', 'posts.edit'));
    }

    public function test_matches_any_helper(): void
    {
        $patterns = ['users.view', 'posts.*'];

        $this->assertTrue(WildcardMatcher::matchesAny('posts.publish', $patterns));
        $this->assertTrue(WildcardMatcher::matchesAny('users.view', $patterns));
        $this->assertFalse(WildcardMatcher::matchesAny('users.delete', $patterns));
    }
}
