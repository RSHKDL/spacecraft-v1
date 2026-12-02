<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Ship\Dto;

use App\Application\Ship\Command\ChristenShip as ChristenShipCommand;
use App\Domain\Ship\ShipId;
use App\Domain\Ship\ShipName;
use Symfony\Component\Validator\Constraints as Assert;

final class ChristenShip
{
    #[Assert\NotBlank]
    public ?string $name = null;

    public function toCommand(ShipId $shipId): ChristenShipCommand
    {
        $name = $this->name ?? throw new \LogicException('toCommand() requires a validated form: name is missing.');

        return new ChristenShipCommand($shipId, ShipName::create($name));
    }
}
