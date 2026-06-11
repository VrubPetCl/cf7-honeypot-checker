<?php

use PHPUnit\Framework\TestCase;

class CF7SFLoggerTest extends TestCase {

    protected function setUp(): void {
        global $mock_options, $update_option_calls, $error_log_calls, $set_transient_calls;
        $mock_options = [];
        $update_option_calls = [];
        $error_log_calls = [];
        $set_transient_calls = [];

        // Reset $_SERVER vars
        unset($_SERVER['HTTP_CF_CONNECTING_IP']);
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
        unset($_SERVER['REMOTE_ADDR']);
    }

    public function test_log_to_db_caps_at_100() {
        global $mock_options, $update_option_calls;

        // Setup initial state: 100 entries in the log
        $initial_log = array_fill(0, 100, ['dummy' => 'entry']);
        $mock_options['cf7sf_recent_log'] = $initial_log;

        // Use ReflectionClass to call private method log_to_db
        $reflection = new ReflectionClass('CF7SF_Logger');
        $method = $reflection->getMethod('log_to_db');
        $method->setAccessible(true);

        $new_entry = ['test' => 'new_entry'];
        $method->invoke(null, $new_entry);

        // Assertions
        $this->assertCount(1, $update_option_calls, "update_option should be called exactly once");
        $this->assertEquals('cf7sf_recent_log', $update_option_calls[0]['option']);

        $saved_log = $update_option_calls[0]['value'];
        $this->assertCount(100, $saved_log, "The saved log should have exactly 100 entries");
        $this->assertEquals($new_entry, $saved_log[0], "The new entry should be at the beginning of the array");
    }

    public function test_log_to_db_less_than_100() {
        global $mock_options, $update_option_calls;

        // Setup initial state: 50 entries in the log
        $initial_log = array_fill(0, 50, ['dummy' => 'entry']);
        $mock_options['cf7sf_recent_log'] = $initial_log;

        $reflection = new ReflectionClass('CF7SF_Logger');
        $method = $reflection->getMethod('log_to_db');
        $method->setAccessible(true);

        $new_entry = ['test' => 'new_entry'];
        $method->invoke(null, $new_entry);

        // Assertions
        $this->assertCount(1, $update_option_calls, "update_option should be called exactly once");

        $saved_log = $update_option_calls[0]['value'];
        $this->assertCount(51, $saved_log, "The saved log should have 51 entries");
        $this->assertEquals($new_entry, $saved_log[0], "The new entry should be at the beginning of the array");
    }

    public function test_log_to_db_empty() {
        global $mock_options, $update_option_calls;

        // Setup initial state: not an array (e.g. false when option doesn't exist)
        $mock_options['cf7sf_recent_log'] = false;

        $reflection = new ReflectionClass('CF7SF_Logger');
        $method = $reflection->getMethod('log_to_db');
        $method->setAccessible(true);

        $new_entry = ['test' => 'new_entry'];
        $method->invoke(null, $new_entry);

        // Assertions
        $this->assertCount(1, $update_option_calls, "update_option should be called exactly once");

        $saved_log = $update_option_calls[0]['value'];
        $this->assertCount(1, $saved_log, "The saved log should have 1 entry");
        $this->assertEquals($new_entry, $saved_log[0], "The new entry should be at the beginning of the array");
    }
}
