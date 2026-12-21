<?php

namespace App\Exceptions;

class AssessmentException extends ApiException
{
    public static function notYours(): self
    {
        return new self(__('messages.assessments.not_yours'), 'not_your_assessment', 403);
    }

    public static function noAccess(): self
    {
        return new self(__('messages.assessments.no_access'), 'forbidden', 403);
    }

    public static function notSpecialist(): self
    {
        return new self(__('messages.assessments.not_specialist'), 'not_specialist', 422);
    }

    /** The child already has an assessment that is not over. */
    public static function openExists(int $id): self
    {
        return new self(__('messages.assessments.open_exists'), 'open_assessment_exists', 409, ['assessment_id' => $id]);
    }

    public static function wrongStatus(string $status): self
    {
        return new self(__('messages.assessments.wrong_status'), 'wrong_status', 409, ['status' => $status]);
    }

    /** The fee of a paid assessment is locked until the payment is undone. */
    public static function alreadyPaid(): self
    {
        return new self(__('messages.assessments.already_paid'), 'already_paid', 409);
    }

    public static function notStartedYet(): self
    {
        return new self(__('messages.booking.not_started'), 'not_started_yet', 409);
    }

    public static function pastTime(): self
    {
        return new self(__('messages.booking.past_time'), 'past_time', 422);
    }

    public static function slotUnavailable(): self
    {
        return new self(__('messages.assessments.slot_unavailable'), 'slot_unavailable', 409);
    }

    public static function consultationMismatch(): self
    {
        return new self(__('messages.assessments.consultation_mismatch'), 'consultation_mismatch', 422);
    }

    /** "Continue" needs an earlier assessment with at least one level done. */
    public static function nothingToContinue(): self
    {
        return new self(__('messages.assessments.nothing_to_continue'), 'nothing_to_continue', 422);
    }

    public static function colorUsed(): self
    {
        return new self(__('messages.assessments.color_used'), 'color_used', 422);
    }

    /** A carried 1, an item of a level already done, or one that does not exist. */
    public static function itemLocked(int $itemId): self
    {
        return new self(__('messages.assessments.item_locked'), 'item_locked', 422, ['item_id' => $itemId]);
    }

    public static function badScore(int $itemId): self
    {
        return new self(__('messages.assessments.bad_score'), 'bad_score', 422, ['item_id' => $itemId]);
    }

    public static function levelDone(int $levelId): self
    {
        return new self(__('messages.assessments.level_done'), 'level_done', 409, ['level_id' => $levelId]);
    }

    public static function unanswered(int $levelId, int $count): self
    {
        return new self(__('messages.assessments.unanswered', ['count' => $count]), 'unanswered', 422, ['level_id' => $levelId, 'count' => $count]);
    }

    /** Levels are left: close the assessment or keep it to continue later. */
    public static function decisionRequired(array $levelIds): self
    {
        return new self(__('messages.assessments.decision_required'), 'decision_required', 422, ['remaining_level_ids' => $levelIds]);
    }
}
