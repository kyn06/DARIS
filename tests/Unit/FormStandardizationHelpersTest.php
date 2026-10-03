<?php

namespace Tests\Unit;

use App\Helpers\Courses;
use App\Helpers\Sex;
use PHPUnit\Framework\TestCase;

/** Typed Year & Section rules and the Sex field rules (no database needed). */
class FormStandardizationHelpersTest extends TestCase
{
    public function test_year_and_section_accepts_flexible_formats_for_years_one_to_six(): void
    {
        $cases = [
            'BSIT 4-2' => ['BSIT 4-2', 'Fourth Year'],
            'dvm 6-1' => ['DVM 6-1', 'Sixth Year'],
            '4-2' => ['4-2', 'Fourth Year'],
            ' 3a ' => ['3-A', 'Third Year'],
            '3 - B' => ['3-B', 'Third Year'],
            'BSIT4-2' => ['BSIT 4-2', 'Fourth Year'],
            'BS IT 4-2' => ['BS IT 4-2', 'Fourth Year'],
            'BSCE 5-12' => ['BSCE 5-12', 'Fifth Year'],
            '1-1' => ['1-1', 'First Year'],
        ];
        foreach ($cases as $typed => [$normalized, $yearLevel]) {
            $this->assertTrue(Courses::isValidSection($typed), $typed);
            $this->assertSame($normalized, Courses::normalizeSection($typed), $typed);
            $this->assertSame($yearLevel, Courses::yearLevel($typed), $typed);
        }
    }

    public function test_year_and_section_rejects_values_without_a_year_level_from_one_to_six(): void
    {
        foreach (['', '7-1', '0-1', '12-1', '4', 'Fourth Year 2', 'A-1', str_repeat('A', 31)] as $typed) {
            $this->assertFalse(Courses::isValidSection($typed), json_encode($typed));
            $this->assertSame('', Courses::yearLevel($typed), json_encode($typed));
        }
    }

    public function test_stored_sections_outside_the_new_rules_are_never_rewritten_or_dropped(): void
    {
        $this->assertSame('A-1', Courses::normalizeSection('A-1'));
        $this->assertSame(['course' => '', 'section' => 'A-1'], Courses::split('Unknown Program | A-1'));
        $this->assertSame('', Courses::combine('Not a program', '4-2'));
    }

    public function test_html_pattern_matches_the_server_rules(): void
    {
        $pattern = '/^(?:' . Courses::SECTION_HTML_PATTERN . ')$/';
        foreach (['BSIT 4-2', 'dvm 6-1', '4-2', '3A', 'BS IT 4-2'] as $valid) $this->assertMatchesRegularExpression($pattern, $valid);
        foreach (['7-1', 'A-1', '4'] as $invalid) $this->assertDoesNotMatchRegularExpression($pattern, $invalid);
    }

    public function test_other_option_requires_a_specification_except_for_unchanged_historical_records(): void
    {
        $this->assertSame('Please specify the relationship to CLSU.', \App\Helpers\OtherOption::error('Other', '  ', 'Relationship to CLSU'));
        $this->assertNull(\App\Helpers\OtherOption::error('Other', 'Neighbor', 'Relationship to CLSU'));
        $this->assertNull(\App\Helpers\OtherOption::error('Parent', '', 'Relationship to CLSU'));
        $this->assertNull(\App\Helpers\OtherOption::error('Other', '', 'Witness Type', ['Other', '']), 'Unchanged historical Other.');
        $this->assertNotNull(\App\Helpers\OtherOption::error('Other', '', 'Witness Type', ['Student', '']), 'Newly changed to Other.');
        $this->assertNotNull(\App\Helpers\OtherOption::error('Others', str_repeat('x', 101), 'Complainant Type'));
        $this->assertSame('Alumni group', \App\Helpers\OtherOption::specified('Others', "  Alumni \n group "));
        $this->assertNull(\App\Helpers\OtherOption::specified('Student', 'left over'));
        $this->assertSame('Others: Alumni group', \App\Helpers\OtherOption::label('Others', 'Alumni group'));
        $this->assertSame('Other', \App\Helpers\OtherOption::label('Other', ''));
        $this->assertSame('Student', \App\Helpers\OtherOption::label('Student', 'ignored'));
    }

    public function test_sex_only_offers_male_or_female_but_keeps_previously_recorded_values(): void
    {
        $this->assertSame(['Male', 'Female'], Sex::OPTIONS);
        $this->assertTrue(Sex::isAcceptable('Male'));
        $this->assertTrue(Sex::isAcceptable(''));
        $this->assertFalse(Sex::isAcceptable('Prefer not to say'));
        $this->assertTrue(Sex::isAcceptable('Prefer not to say', 'Prefer not to say'), 'An unchanged stored value is kept.');
        $this->assertFalse(Sex::isAcceptable('Prefer not to say', 'Male'));
        $this->assertTrue(Sex::isLegacy('Prefer not to say'));
        $this->assertFalse(Sex::isLegacy('Female'));
        $this->assertSame('', Sex::normalize('Other'));
    }
}
