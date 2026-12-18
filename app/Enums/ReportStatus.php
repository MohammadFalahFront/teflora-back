<?php

namespace App\Enums;

/** A report is typed while "draft"; "final" locks it and the parent reads it. */
enum ReportStatus: string
{
    case Draft = 'draft';
    case Final = 'final';
}
