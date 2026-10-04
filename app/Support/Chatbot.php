<?php

namespace App\Support;

/**
 * Public, rule-based SDRU Assistant.
 *
 * The chatbot deliberately has a bounded knowledge scope. It uses the
 * application's verified DARIS knowledge plus selected CLSU Student
 * Handbook procedures that are directly relevant to student discipline,
 * complaint reporting, due process, and sexual-harassment reporting.
 *
 * It does not read live case records, make disciplinary decisions, or invent
 * answers when a question is outside the approved knowledge base.
 */
class Chatbot
{
    private const MIN_MESSAGE_LENGTH = 2;
    private const MAX_MESSAGE_LENGTH = 1200;

    public static function defaultSuggestions(): array
    {
        return [
            'How do I file a complaint?',
            'What are the requirements?',
            'What happens after I submit a complaint?',
            'What do the case statuses mean?',
            'What evidence can I upload?',
        ];
    }

    public static function topics(): array
    {
        return [
            [
                'id' => 'greeting',
                'priority' => 100,
                'phrases' => ['good morning', 'good afternoon', 'good evening', 'who are you', 'what can you do'],
                'keywords' => ['hello', 'hi', 'hey', 'help', 'greetings'],
                'answer' => "Hi! I’m the DARIS Assistant. I can help with complaints, requirements, case updates, hearings, evidence, and other DARIS-related questions.'",
                'suggestions' => self::defaultSuggestions(),
            ],
            [
                'id' => 'sdru',
                'priority' => 95,
                'phrases' => ['what is sdru', 'what does sdru do', 'student discipline and reformation unit'],
                'keywords' => ['sdru', 'student discipline', 'reformation unit', 'office of student affairs', 'osa'],
                'answer' => "SDRU is the Student Discipline and Reformation Unit under the Office of Student Affairs. It handles student discipline matters and supports student reformation.'",
                'suggestions' => ['How do I file a complaint?', 'How does SDRU process a complaint?', 'What are my due-process rights?'],
            ],
            [
                'id' => 'daris',
                'priority' => 95,
                'phrases' => ['what is daris', 'what does daris do'],
                'keywords' => ['daris', 'disciplinary action and reformation information system', 'student information system'],
                'answer' => "DARIS is the Disciplinary Action and Reformation Information System.",
                'suggestions' => ['How do I file a complaint?', 'How does DARIS work?', 'What are my due-process rights?'],

            ],
            [
                'id' => 'file_complaint',
                'priority' => 100,
                'phrases' => ['how do i file a complaint', 'how can i file a complaint', 'how do i submit a complaint', 'how can i submit a complaint', 'file a complaint', 'submit a complaint'],
                'keywords' => ['complaint', 'file', 'submit', 'report', 'report someone'],
                'answer' => "Log in, complete your profile, then choose Submit Complaint. Enter the needed details, attach evidence if you have any, review your information, and submit.'",
                'suggestions' => ['What information do I need to file?', 'What evidence can I upload?', 'What happens after I submit?'],
            ],
            [
                'id' => 'who_can_file',
                'priority' => 110,
                'phrases' => ['who can file a complaint', 'who may file a complaint', 'who can report a violation', 'who may report a violation', 'can someone report a student', 'can anyone report a student'],
                'keywords' => ['who', 'file', 'complaint', 'report', 'violation'],
                'answer' => "Anyone with a complaint or cause of action against a CLSU student may report a covered matter. DARIS also provides an online complaint form for students.'",
                'suggestions' => ['Where can I file a complaint?', 'How do I file a complaint?', 'What information is required?'],
            ],
            [
                'id' => 'where_to_file',
                'priority' => 115,
                'phrases' => ['where do i file a complaint', 'where can i file a complaint', 'where should i report a violation', 'where do i report a violation'],
                'keywords' => ['where', 'file', 'complaint', 'report', 'violation'],
                'answer' => "A complaint may be reported to the Chief of the University Security Force, College Dean, or Student Discipline Board at the Office of Student Affairs. Students may also submit through DARIS.'",
                'suggestions' => ['Who can file a complaint?', 'How do I file a complaint?', 'How does SDRU process a complaint?'],
            ],
            [
                'id' => 'requirements',
                'priority' => 105,
                'phrases' => ['what are the requirements', 'what do i need', 'what information do i need', 'what should i prepare', 'documents needed', 'required documents'],
                'keywords' => ['requirements', 'needed', 'prepare', 'documents', 'information', 'details'],
                'answer' => "You’ll need your basic details, information about the incident, respondent details if known, witness details if applicable, and supporting evidence when available.'",
                'suggestions' => ['How do I file a complaint?', 'What evidence can I upload?', 'What if I do not know the respondent?'],
            ],
            [
                'id' => 'complainant_types',
                'priority' => 100,
                'phrases' => ['what details does a student complainant need', 'what details does an employee complainant need', 'what details does a private individual need'],
                'keywords' => ['complainant', 'student', 'employee', 'private individual', 'affiliation', 'relationship'],
                'answer' => "The information needed depends on who is filing. Students provide school and contact details; employees provide office details; private individuals provide their identity, relationship to CLSU, and contact information.'",
                'suggestions' => ['How do I file a complaint?', 'What information is required?', 'What respondent information is needed?'],
            ],
            [
                'id' => 'respondents',
                'priority' => 105,
                'phrases' => ['what if i do not know the respondent', 'i do not know the respondent', 'unknown respondent', 'what respondent information is needed'],
                'keywords' => ['respondent', 'respondents', 'who is the respondent', 'know the respondent'],
                'answer' => "Respondent details are optional but helpful. You can provide the name and other available details, or indicate that the respondent is unknown.'",
                'suggestions' => ['What witness information is needed?', 'What are the requirements?', 'How do I file a complaint?'],
            ],
            [
                'id' => 'witnesses',
                'priority' => 100,
                'phrases' => ['what witness information is needed', 'do i need a witness', 'how do i add a witness', 'what should a witness provide'],
                'keywords' => ['witness', 'witnesses', 'witness information', 'witness statement'],
                'answer' => "Witnesses are optional. If you have witnesses, provide their basic details and briefly describe what they saw or heard.'",
                'suggestions' => ['What evidence can I upload?', 'What are the requirements?', 'How does the investigation work?'],
            ],
            [
                'id' => 'evidence',
                'priority' => 110,
                'phrases' => ['what evidence can i upload', 'what files can i upload', 'what documents can i upload', 'what file types are accepted', 'how big can my evidence file be', 'can i attach screenshots'],
                'keywords' => ['evidence', 'supporting document', 'attachment', 'upload', 'screenshot', 'file type', 'file size', '5mb'],
                'answer' => "You can upload PDF, DOCX, JPG, JPEG, or PNG files, up to 5 MB each. If you say you have evidence, at least one file must be uploaded.'",
                'suggestions' => ['How do I file a complaint?', 'Are my files confidential?', 'Can I revise my complaint?'],
            ],
            [
                'id' => 'process',
                'priority' => 108,
                'phrases' => ['what happens after i submit', 'how does the case process work', 'how is my complaint handled', 'what is the complaint process', 'what is the case workflow'],
                'keywords' => ['process', 'workflow', 'steps', 'after', 'handled', 'procedure'],
                'answer' => "After you submit, the complaint is reviewed through the appropriate SDRU process. It may move through verification, assignment, investigation, hearing, resolution, and archiving, as needed.'",
                'suggestions' => ['What do the case statuses mean?', 'How does the investigation work?', 'What are my due-process rights?'],
            ],
            [
                'id' => 'tracking',
                'priority' => 115,
                'phrases' => ['how do i track my case', 'where is my case', 'what is my case status', 'how can i check my case', 'how do i monitor my case'],
                'keywords' => ['track', 'status', 'progress', 'monitor', 'check', 'case'],
                'answer' => "Log in and open Track My Cases to see your submitted cases and their available status updates.'",
                'suggestions' => ['What do the case statuses mean?', 'How will I receive notifications?', 'How can I message SDRU?'],
            ],
            [
                'id' => 'statuses',
                'priority' => 115,
                'phrases' => ['what do the case statuses mean', 'what does submitted mean', 'what does verified mean', 'what does returned for revision mean', 'what does rejected mean', 'what does resolved mean', 'what does archived mean'],
                'keywords' => ['status', 'submitted', 'verified', 'returned', 'revision', 'rejected', 'resolved', 'archived'],
                'answer' => "Case statuses may include Submitted, Verified, Assigned, Investigation, Hearing Scheduled, Resolved, and Archived. The status depends on the current stage of the case.'",
                'suggestions' => ['What happens after I submit?', 'How do I revise a returned complaint?', 'How do I track my case?'],
            ],
            [
                'id' => 'revision',
                'priority' => 115,
                'phrases' => ['how do i revise my complaint', 'how do i resubmit a returned complaint', 'my complaint was returned', 'my complaint got sent back', 'what can i edit after revision'],
                'keywords' => ['revise', 'revision', 'returned', 'edit', 'resubmit', 'correct'],
                'answer' => "If your complaint is returned for revision, check the instructions, update the needed information or documents, and submit it again.'",
                'suggestions' => ['What does Returned for Revision mean?', 'What evidence can I upload?', 'What happens after I resubmit?'],
            ],
            [
                'id' => 'hearing',
                'priority' => 112,
                'phrases' => ['how are hearings scheduled', 'how do i know about my hearing', 'can the hearing be online', 'what is the hearing process', 'can i have a google meet hearing'],
                'keywords' => ['hearing', 'schedule', 'scheduled', 'online', 'google meet', 'venue'],
                'answer' => "Authorized SDRU personnel schedule hearings. If a hearing is scheduled, the available details will be shown through your case records and notifications.'",
                'suggestions' => ['What happens during an investigation?', 'How will I receive notifications?', 'How do I track my case?'],
            ],
            [
                'id' => 'mediation',
                'priority' => 105,
                'phrases' => ['what is mediation', 'how does mediation work', 'can my case be mediated', 'what is a mediation session'],
                'keywords' => ['mediation', 'mediate', 'amicable', 'settle'],
                'answer' => "Mediation may be used when appropriate. Whether it applies depends on the case and the SDRU process.'",
                'suggestions' => ['How does the case process work?', 'How are hearings scheduled?', 'How do I track my case?'],
            ],
            [
                'id' => 'investigation',
                'priority' => 115,
                'phrases' => ['how does the investigation work', 'who investigates the complaint', 'what happens during investigation', 'what happens during the investigation'],
                'keywords' => ['investigation', 'investigate', 'committee', 'prima facie', 'probable cause'],
                'answer' => "SDRU personnel and the appropriate investigating committee review the complaint, statements, and available evidence according to the applicable CLSU procedure.'",
                'suggestions' => ['What are my due-process rights?', 'How long can an investigation take?', 'What happens after the hearing?'],
            ],
            [
                'id' => 'due_process',
                'priority' => 120,
                'phrases' => ['what are my due process rights', 'do i have due process', 'what rights do i have in a case', 'what rights does the respondent have'],
                'keywords' => ['due process', 'rights', 'respondent', 'notice', 'evidence', 'defense'],
                'answer' => "Students involved in a disciplinary case have due-process rights under the CLSU Student Code. For case-specific questions, please contact authorized SDRU personnel.'",
                'suggestions' => ['How does the investigation work?', 'What happens during a hearing?', 'How do I track my case?'],
            ],
            [
                'id' => 'reporting_procedure',
                'priority' => 118,
                'phrases' => ['how are violations reported', 'how do i report a violation', 'procedure for reporting violations', 'reporting violations procedure'],
                'keywords' => ['reporting', 'violation', 'complaint', 'procedure'],
                'answer' => "Under the CLSU Student Code, complaints may be reported to the Chief of the University Security Force, College Dean, or Student Discipline Board at the Office of Student Affairs. The complaint is then processed under the applicable procedure.'",
                'suggestions' => ['Who can file a complaint?', 'Where can I file a complaint?', 'How does the investigation work?'],
            ],
            [
                'id' => 'committee',
                'priority' => 115,
                'phrases' => ['which committee handles my case', 'what are the discipline committees', 'what committee handles offenses'],
                'keywords' => ['committee', 'lower offenses', 'higher offenses', 'academic', 'official business'],
                'answer' => "The CLSU Student Code provides different committees for different types of offenses. The appropriate committee depends on the nature of the case.'",
                'suggestions' => ['How does the investigation work?', 'What are my due-process rights?', 'How does SDRU work?'],
            ],
            [
                'id' => 'investigation_timing',
                'priority' => 116,
                'phrases' => ['how long does the investigation take', 'how long will my case take', 'how long is the hearing process', 'when will my case be resolved', 'how many days for a case', 'how many days does a case take'],
                'keywords' => ['how long', 'timeline', 'days', 'working days', 'resolved', 'investigation'],
                'answer' => "The CLSU Code says investigating committees should resolve cases within 15 working days from the first hearing, with a possible 5-working-day extension in certain situations. Actual timing may vary.'",
                'suggestions' => ['How does the investigation work?', 'What are my due-process rights?', 'How do I track my case?'],
            ],
            [
                'id' => 'decision',
                'priority' => 120,
                'phrases' => ['who decides the case', 'who determines guilt', 'who decides the penalty', 'can the chatbot decide my case', 'what is the punishment'],
                'keywords' => ['decision', 'verdict', 'outcome', 'guilty', 'penalty', 'punishment', 'sanction', 'penalty'],
                'answer' => "I can explain the process, but I cannot decide who is at fault or predict a case outcome. Decisions are made by the authorized university bodies.'",
                'suggestions' => ['What are my due-process rights?', 'How does the investigation work?', 'How do I track my case?'],
            ],
            [
                'id' => 'sanctions_general',
                'priority' => 110,
                'phrases' => ['what sanctions are possible', 'what are the penalties', 'what happens if a student is found responsible', 'how are penalties determined'],
                'keywords' => ['sanctions', 'penalties', 'penalty', 'offenses', 'minor offense', 'major offense'],
                'answer' => "The CLSU Student Code provides different sanctions for offenses. The appropriate sanction depends on the offense and circumstances, so I cannot predict a specific penalty.'",
                'suggestions' => ['Who decides the case?', 'What are my due-process rights?', 'How does the investigation work?'],
            ],
            [
                'id' => 'petition_reinvestigation',
                'priority' => 130,
                'phrases' => ['can i request a reinvestigation', 'how do i request reinvestigation', 'can a case be reinvestigated', 'reinvestigation of a case', 'can i ask for another investigation', 'another investigation'],
                'keywords' => ['reinvestigation', 'petition', 'decision', 'one week'],
                'answer' => "The CLSU Student Code allows a meritorious petition for reinvestigation when filed within one week after receiving the decision.'",
                'suggestions' => ['What are my due-process rights?', 'Who decides the case?', 'How do I track my case?'],
            ],
            [
                'id' => 'sexual_harassment',
                'priority' => 125,
                'requiredAny' => ['sexual harassment', 'ashu', 'codi'],
                'phrases' => ['how do i report sexual harassment', 'where do i report sexual harassment', 'how do i file a sexual harassment complaint', 'what if i experience sexual harassment', 'what is ashu'],
                'keywords' => ['sexual harassment', 'sexual harassment complaint', 'harassment', 'ashu', 'codi'],
                'answer' => "Sexual-harassment complaints follow the CLSU Anti-Sexual Harassment Code and the applicable ASHU/CODI process.'",
                'suggestions' => ['What are my due-process rights?', 'What if I do not have evidence?', 'Who can file a complaint?'],
            ],
            [
                'id' => 'sexual_harassment_evidence',
                'priority' => 130,
                'requiredAny' => ['sexual harassment', 'ashu', 'codi'],
                'phrases' => ['do i need evidence for sexual harassment', 'what evidence is needed for sexual harassment', 'can i report sexual harassment without evidence'],
                'keywords' => ['sexual harassment', 'evidence', 'without evidence', 'complaint'],
                'answer' => "If you have supporting evidence for a sexual-harassment complaint, you may provide it. Not submitting evidence does not automatically mean the complaint will be dismissed.'",
                'suggestions' => ['How do I report sexual harassment?', 'What are my due-process rights?', 'How do I contact SDRU?'],
            ],
            [
                'id' => 'sexual_harassment_timeline',
                'priority' => 125,
                'requiredAny' => ['sexual harassment', 'ashu', 'codi'],
                'phrases' => ['how long does a sexual harassment case take', 'sexual harassment case timeline', 'how long will codi take'],
                'keywords' => ['sexual harassment', 'codi', 'timeline', 'days'],
                'answer' => "The CLSU Anti-Sexual Harassment Code states that CODI should investigate and decide written complaints within 10 working days or less, excluding the appeal period. Actual timing may vary.'",
                'suggestions' => ['How do I report sexual harassment?', 'What are my due-process rights?', 'What if I do not have evidence?'],
            ],
            [
                'id' => 'messaging',
                'priority' => 108,
                'phrases' => ['how do i message sdru', 'how can i contact sdru through the system', 'can i message sdru', 'how do i send a message'],
                'keywords' => ['message', 'messaging', 'contact', 'chat with sdru'],
                'answer' => "DARIS includes case-related messaging between students and SDRU personnel. Attachments may be PDF, JPG, PNG, or DOCX files up to 5 MB.'",
                'suggestions' => ['How do I track my case?', 'How will I receive notifications?', 'Are my case records confidential?'],
            ],
            [
                'id' => 'notifications',
                'priority' => 108,
                'phrases' => ['how will i receive notifications', 'will i get a notification', 'when will i be notified', 'how do notifications work'],
                'keywords' => ['notification', 'notifications', 'alert', 'reminder', 'notified'],
                'answer' => "DARIS provides notifications for relevant complaint, case-status, hearing, assignment, and messaging updates.'",
                'suggestions' => ['How do I track my case?', 'How do I message SDRU?', 'How are hearings scheduled?'],
            ],
            [
                'id' => 'privacy',
                'priority' => 118,
                'phrases' => ['are my case records confidential', 'who can see my case', 'is my complaint private', 'is my evidence secure', 'how is my data protected', 'is this private'],
                'keywords' => ['privacy', 'confidential', 'confidentiality', 'secure', 'security', 'protected', 'data privacy'],
                'answer' => "DARIS uses role-based access to help protect case information. For your privacy, please do not share case numbers, names, evidence, passwords, or other confidential information in the chatbot.'",
                'suggestions' => ['How do I track my case?', 'How do I message SDRU?', 'What evidence can I upload?'],
            ],
            [
                'id' => 'profile',
                'priority' => 105,
                'phrases' => ['why do i need to complete my profile', 'how do i complete my profile', 'what profile information is required', 'my profile is incomplete'],
                'keywords' => ['profile', 'complete profile', 'settings', 'student number', 'course', 'section'],
                'answer' => "Please complete your DARIS profile before submitting a complaint. You can update the required information in Settings.'",
                'suggestions' => ['How do I file a complaint?', 'What are the requirements?', 'How do I track my case?'],
            ],
            [
                'id' => 'colleges',
                'priority' => 90,
                'phrases' => ['what colleges are in clsu', 'list of clsu colleges', 'what are the colleges of clsu'],
                'keywords' => ['colleges', 'college', 'clsu colleges'],
                'answer' => "DARIS includes CLSU’s colleges, such as Agriculture, Arts and Social Sciences, Business and Accountancy, Education, Engineering, Fisheries, Home Science and Industry, Science, and Veterinary Science and Medicine.'",
                'suggestions' => ['How do I file a complaint?', 'What are the requirements?', 'What does SDRU do?'],
            ],
            [
                'id' => 'google_calendar',
                'priority' => 105,
                'phrases' => ['how does google meet scheduling work', 'how is google meet scheduled', 'does sdru use google calendar'],
                'keywords' => ['google calendar', 'google meet', 'calendar', 'meeting link'],
                'answer' => "Authorized SDRU personnel can use Google Calendar for hearing schedules. The system can also create a Google Meet link when applicable.'",
                'suggestions' => ['How are hearings scheduled?', 'How will I receive notifications?', 'How do I track my case?'],
            ],
            [
                'id' => 'live_case',
                'priority' => 140,
                'phrases' => ['what is the status of case', 'what happened to my complaint', 'why was my complaint rejected', 'why was my complaint returned', 'when is my hearing', 'what did sdru decide'],
                'keywords' => ['case number', 'specific case', 'current status', 'live case'],
                'answer' => "I can’t view live case records. Please check Track My Cases or use DARIS messaging to contact authorized SDRU personnel about a specific case.'",
                'suggestions' => ['How do I track my case?', 'How do I message SDRU?', 'What do the case statuses mean?'],
            ],
            [
                'id' => 'limitations',
                'priority' => 135,
                'phrases' => ['what can the chatbot do', 'what can you help me with', 'can you decide my case', 'can you see my case'],
                'keywords' => ['chatbot', 'can you', 'help', 'live case', 'decide'],
                'answer' => "I can help with general SDRU/DARIS procedures and relevant CLSU discipline rules. I can’t view live cases, share confidential information, decide cases, or provide legal advice.'",
                'suggestions' => self::defaultSuggestions(),
            ],
        ];
    }

    public static function respond(string $message): array
    {
        $message = trim($message);

        if (self::length($message) < self::MIN_MESSAGE_LENGTH) {
            return self::result(
                'Please type a complete question so I can help you. You can ask about complaint filing, requirements, case status, evidence, hearings, investigations, due process, privacy, or other general SDRU procedures.',
                self::defaultSuggestions()
            );
        }

        if (self::length($message) > self::MAX_MESSAGE_LENGTH) {
            return self::result(
                'Please shorten the question and remove confidential case details. I can answer general SDRU procedures and CLSU discipline-related questions, but I cannot review live case records.',
                self::defaultSuggestions()
            );
        }

        $normalized = self::normalize($message);
        $tokens = self::tokens($normalized);

        if (self::looksLikeSensitiveCaseData($normalized)) {
            return self::result(
                'Please do not enter confidential case details here. I cannot access live case records. For a specific case, log in to DARIS to check your case or message authorized SDRU personnel.',
                ['How do I track my case?', 'How do I message SDRU?', 'What do the case statuses mean?']
            );
        }

        $scored = [];
        foreach (self::topics() as $topic) {
            $score = self::scoreTopic($normalized, $tokens, $topic);
            if ($score > 0) {
                $scored[] = ['topic' => $topic, 'score' => $score];
            }
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['score'] === $b['score']) {
                return ($b['topic']['priority'] ?? 0) <=> ($a['topic']['priority'] ?? 0);
            }
            return $b['score'] <=> $a['score'];
        });

        if ($scored === [] || $scored[0]['score'] < 6) {
            return self::fallback();
        }

        $primary = $scored[0];
        $answer = $primary['topic']['answer'];
        $suggestions = $primary['topic']['suggestions'] ?? self::defaultSuggestions();

        // If a user clearly asks two related questions in one message, combine
        // only the second strong match. This avoids dumping unrelated FAQs.
        if (self::containsMultiQuestionSignal($normalized) && isset($scored[1])) {
            $secondary = $scored[1];
            if ($secondary['score'] >= 8 && $secondary['score'] >= ($primary['score'] * 0.55)) {
                $answer .= "\n\n" . $secondary['topic']['answer'];
                $suggestions = array_values(array_unique(array_merge(
                    $suggestions,
                    $secondary['topic']['suggestions'] ?? []
                )));
            }
        }

        return self::result($answer, array_slice($suggestions, 0, 5));
    }

    private static function result(string $answer, array $suggestions): array
    {
        return [
            'answer' => "$answer",
            'suggestions' => array_values(array_unique(array_slice($suggestions, 0, 5))),
        ];
    }

    private static function fallback(): array
    {
    return self::result(
        'I don’t have enough approved information to answer that question. I can help with general SDRU procedures, complaints, case processes, hearings, mediation, evidence, privacy, and related matters. For specific case concerns, please log in to DARIS or contact authorized SDRU personnel.',
        self::defaultSuggestions()
    );
    }

    private static function scoreTopic(string $normalized, array $tokens, array $topic): int
    {
        if (!empty($topic['requiredAny'])) {
            $hasRequired = false;
            foreach ($topic['requiredAny'] as $required) {
                if (str_contains($normalized, self::normalize($required))) {
                    $hasRequired = true;
                    break;
                }
            }
            if (!$hasRequired) {
                return 0;
            }
        }

        $score = 0;

        foreach ($topic['phrases'] ?? [] as $phrase) {
            $phraseNormalized = self::normalize($phrase);
            if ($phraseNormalized !== '' && str_contains($normalized, $phraseNormalized)) {
                $score += max(12, min(28, self::length($phraseNormalized) / 2));
            }
        }

        foreach ($topic['keywords'] ?? [] as $keyword) {
            $keywordNormalized = self::normalize($keyword);
            if ($keywordNormalized === '') {
                continue;
            }

            if (str_contains($normalized, $keywordNormalized)) {
                $wordCount = count(self::tokens($keywordNormalized));
                $isWholeMessage = $normalized === $keywordNormalized;
                $score += $isWholeMessage ? 10 : ($wordCount > 1 ? 5 : 3);
            }
        }

        // Token overlap rewards natural wording such as "can I report someone"
        // even when the exact phrase is not in the topic definition.
        $topicTokens = [];
        foreach (array_merge($topic['phrases'] ?? [], $topic['keywords'] ?? []) as $term) {
            foreach (self::tokens(self::normalize($term)) as $token) {
                $topicTokens[$token] = true;
            }
        }

        $overlap = 0;
        foreach ($tokens as $token) {
            if (isset($topicTokens[$token])) {
                $overlap++;
            }
        }

        $score += min(12, $overlap * 2);
        $score += (int) (($topic['priority'] ?? 0) / 50);

        // Penalize vague one-word matches for broad topics.
        if (count($tokens) <= 2 && $overlap <= 1) {
            $score -= 4;
        }

        return max(0, $score);
    }

    private static function containsMultiQuestionSignal(string $normalized): bool
    {
        return str_contains($normalized, ' and ')
            || str_contains($normalized, '? and')
            || substr_count($normalized, '?') > 1;
    }

    private static function looksLikeSensitiveCaseData(string $normalized): bool
    {
        $patterns = [
            '/\b(case|complaint)\s*(no|number|#)\s*[:\-]?\s*[a-z0-9\-]{5,}/i',
            '/\bmy\s+(case|complaint)\s+number\b/i',
            '/\b(student|employee)\s*(number|id)\s*[:\-]?\s*[a-z0-9\-]{5,}/i',
            '/\bpassword\b/i',
            '/\b\d{10,}\b/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized)) {
                return true;
            }
        }

        return false;
    }

    private static function normalize(string $value): string
    {
        $value = self::lower($value);

        // Normalize common contractions and system aliases.
        $value = str_replace(
            ["can't", "cannot", "what's", "what're", "how's", "i'm", "i've", "don't", "doesn't", "didn't", "isn't", "aren't", "won't", "wouldn't", "shouldn't"],
            ['can not', 'can not', 'what is', 'what are', 'how is', 'i am', 'i have', 'do not', 'does not', 'did not', 'is not', 'are not', 'will not', 'would not', 'should not'],
            $value
        );

        $value = str_replace(['sicms', 'daris', 'sicms/daris'], 'system', $value);
        $value = preg_replace('/[^\pL\pN\s?]/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private static function tokens(string $value): array
    {
        $stop = [
            'a', 'an', 'the', 'is', 'are', 'am', 'be', 'to', 'of', 'for', 'in', 'on', 'at', 'and',
            'or', 'my', 'me', 'i', 'we', 'you', 'your', 'can', 'could', 'would', 'should', 'do', 'does',
            'did', 'how', 'what', 'where', 'when', 'who', 'why', 'which', 'please', 'tell', 'about', 'with',
            'this', 'that', 'it', 'from', 'through', 'after', 'before', 'will', 'be', 'have', 'has', 'had',
        ];

        $tokens = preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_map(static function (string $token): string {
            return trim($token, '?');
        }, $tokens);

        return array_values(array_filter($tokens, static function (string $token) use ($stop): bool {
            return $token !== '' && !in_array($token, $stop, true) && self::length($token) >= 2;
        }));
    }

    private static function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
