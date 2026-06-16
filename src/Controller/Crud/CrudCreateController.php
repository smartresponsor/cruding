<?php

declare(strict_types=1);

namespace App\Cruding\Controller\Crud;

use App\Cruding\ServiceInterface\Crud\Operation\CrudCreateOperationInterface;
use App\Cruding\Value\CrudContract;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CrudCreateController extends AbstractController
{
    public function __construct(
        private readonly CrudCreateOperationInterface $operation,
    ) {
    }

    public function __invoke(Request $request): Response|CrudContract
    {
        return $this->operation->handle($request);
    }
}
