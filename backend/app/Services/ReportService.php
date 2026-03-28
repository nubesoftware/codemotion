<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\Report;
use App\Models\TrustedContact;
use App\Services\AI\ResponseService;

class ReportService
{
    public function __construct(
        private ResponseService $responseService,
        private EncryptionService $encryption,
    ) {}

    /**
     * Generate and save a report for a trusted contact.
     */
    public function createReport(Analysis $analysis, TrustedContact $contact, string $type = 'summary'): Report
    {
        $scoringResult = $analysis->risk_details;
        $reportContent = $this->responseService->generateReportSummary($scoringResult, $type);

        return Report::create([
            'analysis_id' => $analysis->id,
            'user_id' => $analysis->user_id,
            'trusted_contact_id' => $contact->id,
            'type' => $type,
            'content' => ['text' => $reportContent, 'scoring' => $scoringResult],
            'status' => 'pending',
        ]);
    }
}
