<?php

namespace App\Enums;

enum BenchmarkResult: string
{
    case Pending = 'pending';
    case Met = 'met';
    case NotMet = 'not-met';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Met => 'Met',
            self::NotMet => 'Not met',
        };
    }
}
