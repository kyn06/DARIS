<?php

namespace Tests\Feature;

use App\Helpers\EmployeeNumber;
use App\Services\ComplaintIntake;
use Tests\TestCase;

/**
 * The employee number format (App\Helpers\EmployeeNumber): letters, digits and
 * hyphens, 4-20 characters, at least one digit. No database needed.
 */
class EmployeeNumberTest extends TestCase
{
    public function test_valid_and_invalid_numbers(): void
    {
        foreach (['2019-0123', '123456', 'EMP-1234', 'CLSU-2019-0123', 'emp-7', 'SG-1', '  2019-0123  '] as $valid) {
            $this->assertTrue(EmployeeNumber::isValid($valid), "'$valid' is a valid employee number.");
        }
        foreach (['dcscsdsc', 'EMP-NEW', 'ab', 'E-1', '12 34', '----', '-2019', '2019-', '2019_0123', '2019/0123', '', str_repeat('1', 21), '1234567890-1234567890'] as $invalid) {
            $this->assertFalse(EmployeeNumber::isValid($invalid), "'$invalid' is rejected.");
        }
    }

    public function test_an_unchanged_old_number_is_kept_but_cannot_be_replaced_by_another_invalid_one(): void
    {
        $this->assertTrue(EmployeeNumber::isAcceptable('abc', 'abc'), 'A number saved before the rule may be kept unchanged.');
        $this->assertFalse(EmployeeNumber::isAcceptable('xyz', 'abc'), 'It cannot be changed to another invalid value.');
        $this->assertTrue(EmployeeNumber::isAcceptable('2019-0123', 'abc'), 'It can be corrected.');
        $this->assertFalse(EmployeeNumber::isAcceptable('', ''), 'Blank is never a valid number.');
    }

    public function test_the_input_gets_the_browser_check_unless_it_holds_an_old_number(): void
    {
        $this->assertStringContainsString('pattern="', EmployeeNumber::inputAttributes());
        $this->assertStringContainsString('maxlength="20"', EmployeeNumber::inputAttributes('2019-0123'));
        $this->assertStringNotContainsString('pattern=', EmployeeNumber::inputAttributes('abc'), 'An untouched old value never blocks the form.');
    }

    public function test_the_html_pattern_matches_the_server_rule(): void
    {
        $regex = '/^(?:' . str_replace('\-', '-', EmployeeNumber::HTML_PATTERN) . ')$/';
        foreach (['2019-0123', 'EMP-1234', 'dcscsdsc', 'ab', '-2019', 'EMP-NEW', '123456'] as $value) {
            $this->assertSame(EmployeeNumber::isValid($value), preg_match($regex, $value) === 1, "Browser and server agree on '$value'.");
        }
    }

    public function test_employee_respondents_with_an_invalid_number_are_rejected(): void
    {
        $post = fn (string $number) => [
            'respondent_identity' => ['a' => 'known'], 'respondent_name' => ['a' => 'Emma Employee'],
            'respondent_type' => ['a' => 'Employee'], 'respondent_employee_no' => ['a' => $number],
        ];
        $error = 'Employee number for each Employee respondent: ' . EmployeeNumber::ERROR_MESSAGE;

        $this->assertContains($error, ComplaintIntake::validateRespondents($post('dcscsdsc')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('2019-0123')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('')), 'The field stays optional for respondents.');
    }
}
