<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Ship;

use App\Application\Query\QueryBus;
use App\Application\Ship\Query\GetShip;
use App\Domain\Ship\ShipId;
use App\Infrastructure\Http\Ship\Dto\ChristenShip;
use App\Infrastructure\Http\Ship\Form\ChristenShipType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class ChristenShipController extends AbstractController
{
    public function __construct(
        #[Autowire(service: 'command.bus')]
        private readonly MessageBusInterface $commandBus,
        private readonly QueryBus $queryBus,
    ) {}

    /**
     * @throws ExceptionInterface
     */
    #[Route('/ships/{id}/christen', name: 'ship_christen', requirements: ['id' => Requirement::UUID_V7], methods: ['GET', 'POST'])]
    public function __invoke(Request $request, string $id): Response
    {
        $shipId = ShipId::fromString($id);
        $ship = $this->queryBus->ask(new GetShip($shipId));

        if (null === $ship || $ship->isChristened()) {
            throw $this->createNotFoundException();
        }

        $dto = new ChristenShip();
        $form = $this->createForm(ChristenShipType::class, $dto, [
            'action' => $this->generateUrl('ship_christen', ['id' => $shipId]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->commandBus->dispatch($dto->toCommand($shipId));

            $this->addFlash('success', 'ship.christen.success');

            return new Response(headers: ['HX-Redirect' => $this->generateUrl('ship_list')]);
        }

        return $this->render('ship/list/_christen.htmx.twig', [
            'form' => $form,
            'ship' => $ship,
        ]);
    }
}
