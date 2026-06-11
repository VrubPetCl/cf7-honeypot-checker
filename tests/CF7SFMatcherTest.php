<?php

use PHPUnit\Framework\TestCase;

class CF7SFMatcherTest extends TestCase {

    // test valid regex matches
    public function test_test_value_valid_regex_matches() {
        $result = CF7SF_Matcher::test_value('spam', 'regex', 'spam');
        $this->assertTrue($result);
    }

    // test valid regex doesn't match
    public function test_test_value_valid_regex_no_match() {
        $result = CF7SF_Matcher::test_value('ham', 'regex', 'spam');
        $this->assertFalse($result);
    }

	public function test_test_value_invalid_regex_returns_false() {
        // We expect it to log, but how can we verify it without mocking error_log?
        // We can just verify it returns false as stated in the rationale.
        // "Rationale: Testing invalid regex is simple and doesn't require mocking, we can just check if it returns false and logs an error."
		$result = CF7SF_Matcher::test_value( 'test value', 'regex', '[' ); // Invalid regex: unclosed bracket
		$this->assertFalse( $result );
	}

    // Test the rest of the switch statement
    public function test_test_value_contains() {
        $this->assertTrue(CF7SF_Matcher::test_value('test value', 'contains', 'val'));
        $this->assertFalse(CF7SF_Matcher::test_value('test value', 'contains', 'foo'));
    }

    public function test_test_value_starts_with() {
        $this->assertTrue(CF7SF_Matcher::test_value('test value', 'starts_with', 'test'));
        $this->assertFalse(CF7SF_Matcher::test_value('test value', 'starts_with', 'val'));
    }

    public function test_test_value_ends_with() {
        $this->assertTrue(CF7SF_Matcher::test_value('test value', 'ends_with', 'value'));
        $this->assertFalse(CF7SF_Matcher::test_value('test value', 'ends_with', 'test'));
    }

    public function test_test_value_exact() {
        $this->assertTrue(CF7SF_Matcher::test_value('test value', 'exact', 'test value'));
        $this->assertFalse(CF7SF_Matcher::test_value('test value', 'exact', 'test'));
    }

    public function test_test_value_domain() {
        $this->assertTrue(CF7SF_Matcher::test_value('test@example.com', 'domain', 'example.com'));
        $this->assertTrue(CF7SF_Matcher::test_value('test@sub.example.com', 'domain', '.example.com'));
        $this->assertFalse(CF7SF_Matcher::test_value('test@example.org', 'domain', 'example.com'));
    }

    public function test_test_value_default() {
        $this->assertFalse(CF7SF_Matcher::test_value('test value', 'invalid_match_type', 'test'));
    }
}
