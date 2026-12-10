<?php

namespace App\Enums;

enum PromiseEventKind: string
{
    case Statement = 'statement';
    case Related = 'related';
    case Introduced = 'introduced';
    case Committee = 'committee';
    case FloorVote = 'floor-vote';
    case PassedSenate = 'passed-senate';
    case PassedHouse = 'passed-house';
    case Signed = 'signed';
    case Vetoed = 'vetoed';

    public function label(): string
    {
        return match ($this) {
            self::Statement => 'Statement',
            self::Related => 'Related action',
            self::Introduced => 'Bill introduced',
            self::Committee => 'Committee action',
            self::FloorVote => 'Senate floor vote',
            self::PassedSenate => 'Passed the Senate',
            self::PassedHouse => 'Passed the House',
            self::Signed => 'Signed into law',
            self::Vetoed => 'Vetoed',
        };
    }

    /**
     * Any of these puts the bill in front of the full Senate, which is the
     * yardstick Schumer set ("We will put bills on the Senate floor").
     */
    public function reachesSenateFloor(): bool
    {
        return $this === self::FloorVote || $this === self::PassedSenate;
    }
}
