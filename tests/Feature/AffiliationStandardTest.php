<?php

namespace Tests\Feature;

use App\Helpers\Affiliations;
use App\Helpers\Colleges;
use App\Services\ComplaintIntake;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * The standard College/Office/Department list (App\Helpers\Affiliations), its
 * select component, and the rule that a value recorded before the list existed
 * is kept as is but cannot be newly entered. No database needed.
 */
class AffiliationStandardTest extends TestCase
{
    public function test_the_list_holds_every_college_and_no_duplicates(): void
    {
        $all = Affiliations::all();
        $this->assertSame(array_values(array_unique($all)), $all, 'Each name appears once.');
        foreach (Colleges::all() as $college) {
            $this->assertContains($college, $all, 'Employees and students share the college names.');
        }
        $this->assertContains('Office of Student Affairs', $all);
        $this->assertContains('Human Resource Management and Development Office', $all);
        $this->assertSame('Colleges', array_key_first(Affiliations::groups()));
    }

    public function test_only_list_values_or_the_unchanged_stored_value_are_accepted(): void
    {
        $this->assertTrue(Affiliations::isAcceptable('College of Engineering'));
        $this->assertFalse(Affiliations::isAcceptable('college of engineering'), 'Exact official spelling only.');
        $this->assertFalse(Affiliations::isAcceptable('Registrar Office'));
        $this->assertTrue(Affiliations::isAcceptable('Registrar Office', 'Registrar Office'), 'A historical value may be kept unchanged.');
        $this->assertFalse(Affiliations::isAcceptable('Cashier', 'Registrar Office'), 'It cannot be replaced by other free text.');
        $this->assertFalse(Affiliations::isAcceptable('', ''), 'Blank is never a valid choice.');
        $this->assertTrue(Affiliations::isLegacy('Registrar Office'));
        $this->assertFalse(Affiliations::isLegacy(''));
    }

    public function test_suggestions_only_for_unambiguous_matches(): void
    {
        $this->assertSame('College of Engineering', Affiliations::suggest('  engineering '));
        $this->assertSame('Office of Student Affairs', Affiliations::suggest('OSA'));
        $this->assertSame('Office of Student Affairs', Affiliations::suggest('Office of Student Affairs (OSA)'));
        $this->assertSame('Human Resource Management and Development Office', Affiliations::suggest('hrmdo'));
        $this->assertSame('College of Home Science and Industry', Affiliations::suggest('Home Science & Industry'));
        $this->assertNull(Affiliations::suggest('Registrar'), 'No guessing for names that are not on the list.');
        $this->assertNull(Affiliations::suggest(''));
    }

    public function test_the_select_groups_choices_and_keeps_a_historical_value(): void
    {
        $html = Blade::render('<x-forms.affiliation-select id="d" name="department" :value="$value" :required="true" />', ['value' => 'College of Science']);
        $this->assertStringContainsString('data-searchable', $html);
        $this->assertStringContainsString('<option value="">' . Affiliations::PLACEHOLDER . '</option>', $html);
        $this->assertStringContainsString('<optgroup label="Colleges">', $html);
        $this->assertStringContainsString('<optgroup label="Administrative Services Offices">', $html);
        $this->assertMatchesRegularExpression('/<option value="College of Science"[^>]*\bselected\b/', $html);
        $this->assertMatchesRegularExpression('/<select[^>]*\brequired\b/', $html);
        $this->assertStringNotContainsString('previously recorded', $html);

        $legacy = Blade::render('<x-forms.affiliation-select name="department" value="Registrar Office" :disabled="true" />');
        $this->assertMatchesRegularExpression('/<option value="Registrar Office" selected>Registrar Office \(previously recorded\)<\/option>/', $legacy);
        $this->assertMatchesRegularExpression('/<select[^>]*\bdisabled\b/', $legacy);
        $this->assertSame(1, substr_count($legacy, ' selected'), 'Only the historical value is selected.');

        // New records (registration, activation): an unlisted posted value is not offered back.
        $new = Blade::render('<x-forms.affiliation-select name="department" value="Registrar Office" :allow-legacy="false" />');
        $this->assertStringNotContainsString('Registrar Office', $new);
        $this->assertStringNotContainsString(' selected', $new);
    }

    public function test_employee_respondents_need_a_listed_department_when_one_is_given(): void
    {
        $post = fn (string $type, string $department) => [
            'respondent_identity' => ['a' => 'known'], 'respondent_name' => ['a' => 'Emma Employee'],
            'respondent_type' => ['a' => $type], 'respondent_department' => ['a' => $department],
        ];
        $error = 'Please select a college, office, or department from the list for each Employee respondent.';

        $this->assertContains($error, ComplaintIntake::validateRespondents($post('Employee', 'Registrar')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('Employee', 'Office of Admissions')));
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('Employee', '')), 'The field is optional for respondents.');
        $this->assertNotContains($error, ComplaintIntake::validateRespondents($post('Student', 'Registrar')), 'Only employee rows use it.');
    }
}
