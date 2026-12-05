<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DevelopmentController extends AbstractController
{
    #[Route('/health', name: 'development_health', methods: ['GET'])]
    public function health(): Response
    {
        return new Response('uxor-ready', headers: ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
