<?php

namespace App\Exceptions;

class ReportException extends ApiException
{
    /** Nothing was picked, or what was picked is not the child's finished work. */
    public static function nothingPicked(): self
    {
        return new self(__('messages.reports.nothing_picked'), 'nothing_picked', 422);
    }

    public static function badItems(array $consultations, array $assessments): self
    {
        return new self(__('messages.reports.bad_items'), 'bad_items', 422, ['consultation_ids' => array_values($consultations), 'assessment_ids' => array_values($assessments)]);
    }

    /** Approved reports are locked; unlock first. */
    public static function locked(): self
    {
        return new self(__('messages.reports.locked'), 'report_locked', 409);
    }

    public static function notFinal(): self
    {
        return new self(__('messages.reports.not_final'), 'report_not_final', 409);
    }

    /** The parent already has it. */
    public static function alreadySent(): self
    {
        return new self(__('messages.reports.already_sent'), 'report_already_sent', 409);
    }
}
