<?php

namespace App\Modules\Pacient\Enums;

enum PacientTipo: string
{
    case Um = 'um';
    case Dois = 'dois';
    case Tres = 'tres';
    case Quatro = 'quatro';

    /** Posição do tipo na classificação; quanto maior, mais alto no rank. */
    public function weight(): int
    {
        return match ($this) {
            self::Um => 1,
            self::Dois => 2,
            self::Tres => 3,
            self::Quatro => 4,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Um => 'Um',
            self::Dois => 'Dois',
            self::Tres => 'Três',
            self::Quatro => 'Quatro',
        };
    }
}
