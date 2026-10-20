<?php

namespace Tests\Feature;

use App\Helpers\StudentNumber;
use App\Services\ComplaintIntake;
use Tests\TestCase;

/**
 * The student number format (App\Helpers\StudentNumber): two digits, a hyphen,
 * four digits (e.g. 23-2639). No database needed.
 */
class StudentNumberTest extends TestCase
{
    public function test_valid_and_invalid_numbers(): void
    {
        foreach (['23-2639', '20-0001', '99-9999', '  23-2639  '] as $valid) {
            $this->assertTrue(StudentNumber::isValid($valid), "'$valid' is a valid student number.");
        }
        foreach (['232639', '23-263', '23-26390', '26-11111', '2-2639', '123-2639', '23 2639', '23_2639', 'ab-cdef', 'STU-2', '23-26a9', ''] as $invalid) {
            $this->assertFalse(StudentNumber::isValid($invalid), "'$invalid' is rejected.");
        }
    }

    public function test_an_unchanged_old_number_is_kept_but_cannot_be_replaced_by_another_invalid_one(): void
    {
        $this->assertTrue(StudentNumber::isAcceptable('2019-12345', '2019-12345'), 'A number saved before the rule may be kept unchanged.');
        $this->assertFalse(StudentNumber::isAcceptable('abc', '2019-12345'), 'It cannot be changed to another invalid value.');
        $this->assertTrue(StudentNumber::isAcceptable('23-2639', '2019-12345'), 'It can be corrected.');
        $this->assertFalse(StudentNumber::isAcceptable('', ''), 'Blank is never a valid number.');
    }

    public function test_the_input_gets_the_browser_check_unless_it_holds_an_old_number(): void
    {
        $this->assertStringContainsString('pattern="[0-9]{2}-[0-9]{4}"', StudentNumber::inputAttributes());
        $this->assertStringContainsString('placeholder="e.g. 23-2639"', StudentNumber::inputAttributes());
        $this->assertStringNotContainsString('placeholder=', StudentNumber::inputAttributes('', false));
        $this->assertStringNotContainsString('pattern=', StudentNumber::inputAttributes('2019-12345'), 'An untouched old value never blocks the form.');
    }

    public function test_the_html_pattern_matches_the_server_rule(): void
    {
        $regex = '/^(?:' . StudentNumber::HTML_PATTERN . ')$/';
        foreach (['23-2639', '232639', '23-263', '26-11111', 'ab-cdef'] as $value) {
            $this->assertSame(StudentNumber::isValid($value), preg_match($regex, $value) === 1, "Browser and server agree on '$value'.");
        }
    }

    public function test_student_respondents_with_an_invalid_number_are_rejected(): void
    {
        $post = fn (string $number) => [
            'respondent_identity' => ['a' => 'known'], 'respondent_name' => ['a' => 'Sam Student'],
            'respondent_type' => ['a' => 'Student'], 'respondent_student_no' => ['a' => $number],
        ];
        $error = 'Student number for each Student respondent: ' . StudentNumber::ERROR_MESSAGE;

        $this->assertContains($error, ComplaintIntake::validateRespondents($post('STU-2')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('23-2639')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('')), 'The field stays optional for respondents.');
    }
}
